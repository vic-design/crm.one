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
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $search = $request->input('search');
        $type = $request->input('type');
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
            ->with(['parent', 'managers'])
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($type, function ($query, $type) {
                $query->where('type', $type);
            })
            ->when($managerId, function ($query, $managerId) {
                $query->whereHas('managers', function ($q) use ($managerId) {
                    $q->where('users.id', $managerId);
                });
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clientList' => $clients,
            'availableTypes' => ClientType::options(),
            'availableManagers' => User::select('id', 'name')->get(),
            'availableDetailTypes' => ClientDetailType::all(),
            'availableContactTypes' => ContactType::all(),
            'availableCompanies' => Client::where('type', ClientType::LEGAL)
                ->select('id', 'name')
                ->get(),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'manager_id' => $managerId,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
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
        $currentUser = Auth::user();

        $client = Client::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Всегда добавляем создателя
        $client->managers()->attach($currentUser->id, [
            'role' => ClientUserRole::CREATOR->value,
        ]);

        // Если указан ДРУГОЙ владелец (не сам создатель) — добавляем его
        if (!empty($validated['owner_id']) && $validated['owner_id'] !== $currentUser->id) {
            $ownerUser = User::find($validated['owner_id']);
            // Админ не может быть владельцем
            if (!$ownerUser?->hasRole('admin')) {
                $client->managers()->attach($validated['owner_id'], [
                    'role' => ClientUserRole::OWNER->value,
                ]);
            }
        }

        $profile = ClientProfile::create([
            'client_id' => $client->id,
            'bio' => $validated['bio'] ?? null,
        ]);

        if (!empty($validated['details'])) {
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

        if (!empty($validated['contacts'])) {
            $profile->syncContacts($validated['contacts']);
        }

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

        if (!empty($validated['details'])) {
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

        if (!empty($validated['contacts'])) {
            $client->profile->syncContacts($validated['contacts']);
        } else {
            $client->profile->contacts()->delete();
        }

        if ($request->hasFile('avatar')) {
            $client->clearMediaCollection('avatars');
            $client->addMediaFromRequest('avatar')->toMediaCollection('avatars');
        }

        if (isset($validated['managers'])) {
            $currentUser = Auth::user();
            $isAdmin = $currentUser->hasRole('admin');

            $currentManagers = $client->managers()->get()->keyBy('id');
            $creatorRecord = $currentManagers->firstWhere('pivot.role', ClientUserRole::CREATOR->value);
            $creatorId = $creatorRecord?->id;

            $newManagerIds = [];

            foreach ($validated['managers'] as $managerData) {
                $userId = (int) $managerData['user_id'];
                $role = $managerData['role'];

                $targetUser = User::find($userId);
                if ($role === ClientUserRole::OWNER->value && $targetUser?->hasRole('admin')) {
                    continue;
                }

                if (!$isAdmin && $userId === $creatorId) {
                    $newManagerIds[] = $creatorId;
                    continue;
                }

                $newManagerIds[] = $userId;

                if ($currentManagers->has($userId)) {
                    $client->managers()->updateExistingPivot($userId, ['role' => $role]);
                } else {
                    $client->managers()->attach($userId, ['role' => $role]);
                }
            }

            $toDetach = array_diff(
                $currentManagers->keys()->toArray(),
                $newManagerIds
            );

            if (!$isAdmin && $creatorId) {
                $toDetach = array_diff($toDetach, [$creatorId]);
            }

            if (!empty($toDetach)) {
                $client->managers()->detach($toDetach);
            }
        }

        return redirect()->back()
            ->with('success', 'Клиент обновлен успешно');
    }

    /**
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Client $client): RedirectResponse
    {
        if (Auth::user()->can('delete clients')) {
            $client->delete();
            return redirect()->route('clients.index')
                ->with('success', 'Клиент удален');
        }

        abort(403);
    }

    /**
     * @param \App\Models\Client $client
     * @return \Inertia\Response
     */
    public function show(Client $client): Response
    {
        $client->load([
            'profile.details.type',
            'profile.contacts',
            'parent',
            'children',
            'managers',
        ]);

        return Inertia::render('Clients/Show', [
                    'client' => $client,
                    'availableContactTypes' => ContactType::all(),
                    'availableDetailTypes' => ClientDetailType::all(),
                    'availableCompanies' => Client::where('type', ClientType::LEGAL)
                ->where('id', '!=', $client->id)
                ->select('id', 'name')
                ->get(),
            ]);
    }

    /**
     * Returns full clients data
     *
     * @param \App\Models\Client $client
     * @return \Illuminate\Http\JsonResponse
     */
    public function editData(Client $client): JsonResponse
    {
        $client->load([
            'profile.details.type',
            'profile.contacts',
            'managers',
        ]);

        $managers = $client->managers->map(fn($manager) => [
            'id' => $manager->id,
            'name' => $manager->name,
            'role' => $manager->pivot->role,
        ]);

        $hasOwner = $managers->contains('role', ClientUserRole::OWNER->value);
        $creator = $managers->firstWhere('role', ClientUserRole::CREATOR->value);

        if (!$hasOwner && $creator) {
            $managers->push([
                'id' => $creator['id'],
                'name' => $creator['name'],
                'role' => ClientUserRole::OWNER->value,
                'is_virtual' => true, // флаг для UI: не показывать дважды
            ]);
        }

        return response()->json([
            'profile' => $client->profile,
            'managers' => $managers->values(),
        ]);
    }
}
