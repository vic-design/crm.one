<?php

namespace App\Http\Controllers;

use App\Enums\ClientType;
use App\Enums\ClientUserRole;
use App\Enums\ContactType;
use App\Http\Requests\Clients\ClientStoreRequest;
use App\Http\Requests\Clients\ClientUpdateRequest;
use App\Models\Client;
use App\Models\ClientDetailType;
use App\Models\ClientProfile;
use App\Models\ClientProfileDetail;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientsController extends Controller
{
    /**
     * @param \Illuminate\Http\Request $request
     * @return \Inertia\Response
     */
    public function index(Request $request): Response
    {
        $currentUser = $request->user();
        $isAdmin = $currentUser->hasRole('admin');

        $search = $request->input('search');
        $type = $request->input('type');
        $tags = $request->input('tags', []);
        $managerId = $request->input('manager_id');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        $perPage = (int) $request->input('per_page', config('pagination.default_per_page'));
        $allowedPerPage = config('pagination.per_page_options');
        if (!in_array($perPage, $allowedPerPage)) {
            $perPage = config('pagination.default_per_page');
        }

        $allowedSorts = ['name', 'created_at'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? strtolower($direction) : 'asc';

        $clients = Client::query()
            ->visibleTo($currentUser)
            ->with([
                'parent' => fn ($q) => $q->select('id', 'name', 'type', 'parent_id')
                    ->withExists(['managers as can_view' => fn ($m) => $m->where('user_id', $currentUser->id)]),
                'managers',
                'tags',
            ])
            ->when($search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($type, fn ($q, $t) => $q->where('type', $t))
            ->when($managerId, fn ($q, $m) => $q->whereHas('managers', fn ($qq) => $qq->where('users.id', $m)))
            ->when(!empty($tags), fn ($q) => $q->whereHas('tags', fn ($qq) => $qq->whereIn('tags.id', $tags)))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        if ($isAdmin) {
            $clients->getCollection()->each(
                fn ($client) => $client->parent?->setAttribute('can_view', true)
            );
        }

        return Inertia::render('Clients/Index', [
            'clientList' => $clients,
            'availableTypes' => ClientType::options(),
            'availableManagers' => User::select('id', 'name')->get(),
            'availableDetailTypes' => ClientDetailType::all(),
            'availableContactTypes' => ContactType::all(),
            'availableCompanies' => Client::where('type', ClientType::LEGAL)
                ->visibleTo($currentUser)
                ->select('id', 'name')
                ->get(),
            'availableOwners' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
                ->select('id', 'name')->orderBy('name')->get(),
            'availableUsers' => User::select('id', 'name')->orderBy('name')->get(),
            'availableTags' => Tag::select('id', 'name', 'color')->get(),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'manager_id' => $managerId,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
                'tags' => $tags,
            ],
            'perPageOptions' => $allowedPerPage,
        ]);
    }

    /**
     * @param \App\Http\Requests\Clients\ClientStoreRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(ClientStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $currentUser = $request->user();

        $client = DB::transaction(function () use ($validated, $currentUser) {
            $client = Client::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'parent_id' => $validated['parent_id'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $creatorId = (int) $currentUser->id;
            $ownerId = (int) $validated['owner_id'];

            $client->managers()->attach($creatorId, [
                'role' => ClientUserRole::CREATOR->value,
            ]);

            // Владелец = создатель → одной записи достаточно (effectiveOwner fallback)
            if ($ownerId !== $creatorId) {
                $client->managers()->attach($ownerId, [
                    'role' => ClientUserRole::OWNER->value,
                ]);
            }

            // Наблюдатели: dedupe с создателем и владельцем
            $observerIds = collect($validated['observers'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => in_array($id, [$creatorId, $ownerId], true))
                ->values();

            if ($observerIds->isNotEmpty()) {
                $client->managers()->attach(
                    $observerIds->mapWithKeys(
                        fn ($id) => [$id => ['role' => ClientUserRole::OBSERVER->value]]
                    )->all()
                );
            }

            $profile = ClientProfile::create([
                'client_id' => $client->id,
                'bio' => $validated['bio'] ?? null,
            ]);

            if (array_key_exists('details', $validated)) {
                foreach ($validated['details'] as $detailData) {
                    if (empty($detailData['client_detail_type_id']) && !empty($detailData['custom_type_name'])) {
                        $type = ClientDetailType::firstOrCreate(
                            ['name' => $detailData['custom_type_name']],
                            [
                                'client_type' => $client->type->value,
                                'is_system' => false,
                            ]
                        );
                        $detailData['client_detail_type_id'] = $type->id;
                    }

                    ClientProfileDetail::create([
                        'client_profile_id' => $profile->id,
                        'client_detail_type_id' => $detailData['client_detail_type_id'] ?? null,
                        'custom_type_name' => $detailData['custom_type_name'] ?? null,
                        'value' => $detailData['value'],
                        'details' => $detailData['details'] ?? null,
                    ]);
                }
            }

            if (array_key_exists('contacts', $validated)) {
                $profile->syncContacts($validated['contacts'] ?? []);
            }
            if (array_key_exists('tags', $validated)) {
                $client->syncTags($validated['tags'] ?? []);
            }

            return $client;
        });

        // Файлы — после коммита: откат транзакции не удалит файл с диска
        if ($request->hasFile('avatar')) {
            $client->addMediaFromRequest('avatar')->toMediaCollection('avatars');
        }

        return redirect()->route('clients.index')
            ->with('success', 'Клиент создан успешно');
    }

    /**
     * @param \App\Http\Requests\Clients\ClientUpdateRequest $request
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(ClientUpdateRequest $request, Client $client): RedirectResponse
    {
        $validated = $request->validated();
        $currentUser = $request->user();

        DB::transaction(function () use ($validated, $client, $currentUser) {
            $client->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'parent_id' => $validated['parent_id'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            if ($client->profile) {
                $client->profile->update([
                    'bio' => $validated['bio'] ?? null,
                ]);
            } else {
                ClientProfile::create([
                    'client_id' => $client->id,
                    'bio' => $validated['bio'] ?? null,
                ]);
            }

            if (array_key_exists('details', $validated)) {
                $existingDetailIds = collect($validated['details'])->pluck('id')->filter();
                $client->profile->details()
                    ->whereNotIn('id', $existingDetailIds)
                    ->delete();

                foreach ($validated['details'] as $detailData) {
                    if (empty($detailData['client_detail_type_id']) && !empty($detailData['custom_type_name'])) {
                        $type = ClientDetailType::firstOrCreate(
                            ['name' => $detailData['custom_type_name']],
                            [
                                'client_type' => $client->type->value,
                                'is_system' => false,
                            ]
                        );
                        $detailData['client_detail_type_id'] = $type->id;
                    }

                    if (!empty($detailData['id'])) {
                        $detail = ClientProfileDetail::find($detailData['id']);
                        if ($detail) {
                            $detail->update([
                                'client_detail_type_id' => $detailData['client_detail_type_id'] ?? null,
                                'custom_type_name' => $detailData['custom_type_name'] ?? null,
                                'value' => $detailData['value'],
                                'details' => $detailData['details'] ?? null,
                            ]);
                        }
                    } else {
                        ClientProfileDetail::create([
                            'client_profile_id' => $client->profile->id,
                            'client_detail_type_id' => $detailData['client_detail_type_id'] ?? null,
                            'custom_type_name' => $detailData['custom_type_name'] ?? null,
                            'value' => $detailData['value'],
                            'details' => $detailData['details'] ?? null,
                        ]);
                    }
                }
            } else {
                $client->profile->details()->delete();
            }

            if (array_key_exists('contacts', $validated)) {
                $client->profile->syncContacts($validated['contacts'] ?? []);
            } else {
                $client->profile->contacts()->delete();
            }

            if (array_key_exists('managers', $validated) && is_array($validated['managers'])) {
                $this->syncManagers($client, $validated['managers'], $currentUser);
            }

            if (array_key_exists('tags', $validated)) {
                $client->syncTags($validated['tags'] ?? []);
            }
        });

        if ($request->hasFile('avatar')) {
            $client->clearMediaCollection('avatars');
            $client->addMediaFromRequest('avatar')->toMediaCollection('avatars');
        }

        return redirect()->back()
            ->with('success', 'Клиент обновлен успешно');
    }

    /**
     * Инварианты состава гарантированы ClientUpdateRequest:
     * ровно 1 creator, ≤1 owner (не админ), без дублей, создатель не-админом не подменяется.
     * Здесь — применение diff и дополнительная защита записи создателя.
     *
     * @param \App\Models\Client $client
     * @param array $managers
     * @param \App\Models\User $currentUser
     * @return void
     */
    private function syncManagers(Client $client, array $managers, User $currentUser): void
    {
        $isAdmin = $currentUser->hasRole('admin');

        $current = $client->managers()->get()->keyBy('id');
        $currentCreatorId = $current->firstWhere('pivot.role', ClientUserRole::CREATOR->value)?->id;

        $desired = collect($managers)
            ->mapWithKeys(fn ($row) => [(int) $row['user_id'] => $row['role']]);

        foreach ($desired as $userId => $role) {
            // Не-админ не трогает запись создателя даже теоретически
            if (!$isAdmin && $userId === $currentCreatorId) {
                continue;
            }

            if ($current->has($userId)) {
                if ($current[$userId]->pivot->role !== $role) {
                    $client->managers()->updateExistingPivot($userId, ['role' => $role]);
                }
            } else {
                $client->managers()->attach($userId, ['role' => $role]);
            }
        }

        $toDetach = $current->keys()->diff($desired->keys());

        if (!$isAdmin && $currentCreatorId !== null) {
            $toDetach = $toDetach->reject(fn ($id) => $id === $currentCreatorId);
        }

        if ($toDetach->isNotEmpty()) {
            $client->managers()->detach($toDetach->all());
        }
    }

    /**
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Клиент удален');
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Client $client
     * @return \Inertia\Response
     */
    public function show(Request $request, Client $client): Response
    {
        $this->authorize('view', $client);

        $currentUser = $request->user();
        $isAdmin = $currentUser->hasRole('admin');
        $canManage = $isAdmin || $client->isManagedBy($currentUser);

        $withCanView = fn ($q) => $q
            ->select('id', 'name', 'type', 'parent_id')
            ->withExists(['managers as can_view' => fn ($m) => $m->where('user_id', $currentUser->id)]);

        $client->load([
            'profile.details.type', 'profile.contacts', 'managers', 'tags', 'media',
            'parent' => $withCanView, 'children' => $withCanView,
        ]);

        if ($isAdmin) {
            $client->parent?->setAttribute('can_view', true);
            $client->children->each->setAttribute('can_view', true);
        }

        $all = $client->comments()->with(['user', 'parent.user'])->oldest()->get();
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);
        $build = function (int $parentId) use (&$build, $byParent, $isAdmin, $currentUser) {
            return ($byParent[$parentId] ?? collect())->map(fn ($c) => [
                'id' => $c->id,
                'body' => $c->body,
                'created_at' => $c->created_at,
                'author' => ['id' => $c->user->id, 'name' => $c->user->name],
                'can_delete' => $isAdmin || $c->user_id === $currentUser->id,
                'reply_to_name' => $c->parent?->user?->name,
                'replies' => $build($c->id),
            ])->values();
        };

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'availableTypes' => ClientType::options(),
            'availableContactTypes' => ContactType::all(),
            'availableDetailTypes' => ClientDetailType::all(),
            'availableCompanies' => Client::where('type', ClientType::LEGAL)->where('id', '!=', $client->id)
                ->visibleTo($currentUser)->select('id', 'name')->get(),
            'availableOwners' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
                ->select('id', 'name')->orderBy('name')->get(),
            'availableUsers' => User::select('id', 'name')->orderBy('name')->get(),
            'availableTags' => Tag::select('id', 'name', 'color')->get(),
            'canUpdate' => $currentUser->can('update', $client),
            'canDelete' => $currentUser->can('delete', $client),
            'comments' => $build(0),
            'attachments' => $client->getMedia('attachments')->map(fn ($m) => [
                'id' => $m->id, 'name' => $m->file_name, 'size' => $m->size, 'mime' => $m->mime_type,
                'url' => $m->getUrl(), 'created_at' => $m->created_at, 'can_delete' => $canManage,
            ])->values(),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\JsonResponse
     */
    public function editData(Request $request, Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        $client->load([
            'profile.details.type',
            'profile.contacts',
            'managers',
        ]);

        $owner = $client->effectiveOwner();
        $currentUser = $request->user();

        // Одна запись на человека: роль из pivot + флаг владельства.
        // Никаких виртуальных строк — дедупликация на фронте не нужна.
        $managers = $client->managers->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'role' => $m->pivot->role,
            'is_owner' => $m->id === $owner?->id,
        ])->values();

        return response()->json([
            'profile' => $client->profile,
            'managers' => $managers,
            'effective_owner_id' => $owner?->id,
            'can_manage_managers' => $currentUser->hasRole('admin') || $client->isManagedBy($currentUser),
            'can_edit_creator' => $currentUser->hasRole('admin'),
            'tag_ids' => $client->tags->pluck('id'),
        ]);
    }
}
