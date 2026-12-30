<?php

namespace App\Http\Controllers;

use App\Enums\ContactType;
use App\Http\Concerns\ProvidesUserFormOptions;
use App\Http\Requests\Users\UsersCreateRequest;
use App\Http\Requests\Users\UsersUpdateRequest;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class UsersController extends Controller
{
    use ProvidesUserFormOptions;

    /**
     * Summary of index
     * @return Response
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $roles = $request->input('roles', []);
        $tags = $request->input('tags', []);
        $direction = $request->input('direction', 'asc');

        $perPage = (int) $request->input('per_page', config('pagination.default_per_page'));
        $allowedPerPage = config('pagination.per_page_options');

        if (!in_array($perPage, $allowedPerPage)) {
            $perPage = config('pagination.default_per_page');
        }

        $allowedSorts = ['name', 'email'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'name';
        }
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? strtolower($direction) : 'asc';

        $users = User::query()
            ->with([
                'roles:id,name',
                'tags:id,name,color',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(!empty($roles), function ($query) use ($roles) {
                $query->whereHas('roles', function ($q) use ($roles) {
                    $q->whereIn('name', $roles);
                });
            })
            ->when(!empty($tags), function ($query) use ($tags) {
                $query->whereHas('tags', function ($q) use ($tags) {
                    $q->whereIn('tags.id', $tags);
                });
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'userList' => $users,
            ...$this->userFormOptions(),
            'filters' => [
                'search' => $search,
                'roles' => $roles,
                'tags' => $tags,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'perPageOptions' => $allowedPerPage,
        ]);
    }

    /**
     * Summary of store
     * @param UsersCreateRequest $request
     * @return RedirectResponse
     */
    public function store(UsersCreateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $result = DB::transaction(function () use ($validated, $request) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-!=+';
            $randomPassword = '';
            $maxIndex = strlen($chars) - 1;

            for ($i = 0; $i < 8; $i++) {
                $randomPassword .= $chars[random_int(0, $maxIndex)];
            }
            $userData['password'] = Hash::make($randomPassword);

            $user = User::create($userData);

            if (!$user->profile || !$user->profile->exists) {
                $user->profile()->create();
                $user->load('profile');
            }

            $user->profile()->update(['bio' => $validated['bio'] ?? null]);
            if (array_key_exists('contacts', $validated)) {
                $user->profile->syncContacts($validated['contacts']);
            }

            if ($request->hasFile('avatar')) {
                $user->addMediaFromRequest('avatar')->toMediaCollection('avatars');
            }

            if (array_key_exists('roles', $validated)) {
                $user->syncRoles($validated['roles']);
            }

            if (array_key_exists('tags', $validated)) {
                $user->syncTags($validated['tags']);
            }

            return ['user' => $user, 'password' => $randomPassword];
        });

        return redirect()->route('management.users.show', $result['user']->id)
            ->with('success', 'Пользователь создан! Пароль: ' . $result['password']);
    }

    /**
     * Summary of update
     * @param UsersUpdateRequest $request
     * @param User $user
     * @return RedirectResponse
     */
    public function update(UsersUpdateRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $result = DB::transaction(function () use ($validated, $request, $user) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            if (!$user->profile || !$user->profile->exists) {
                $user->profile()->create();
                $user->load('profile');
            }

            $user->profile->update([
                'bio' => $validated['bio'] ?? null,
            ]);

            if (array_key_exists('contacts', $validated)) {
                $user->profile->syncContacts($validated['contacts'] ?? []);
            }

            if ($request->hasFile('avatar')) {
                $user->clearMediaCollection('avatars');
                $user->addMediaFromRequest('avatar')->toMediaCollection('avatars');
            }

            if (array_key_exists('roles', $validated)) {
                $oldRoles = $user->roles->pluck('name')->sort()->values()->toArray();
                $newRoles = collect($validated['roles'])->sort()->values()->toArray();

                if ($oldRoles !== $newRoles) {
                    $currentUser = Auth::user();
                    Activity::create([
                        'log_name' => 'roles',
                        'description' => "Роли пользователя '{$user->name}' изменены",
                        'subject_type' => User::class,
                        'subject_id' => $user->id,
                        'causer_type' => $currentUser ? get_class($currentUser) : null,
                        'causer_id' => $currentUser?->id,
                        'properties' => [
                            'old' => $oldRoles,
                            'new' => $newRoles,
                        ],
                    ]);
                }

                $user->syncRoles($validated['roles']);
            }

            if (array_key_exists('tags', $validated)) {
                $user->syncTags($validated['tags']);
            }
        });

        return redirect()->back()
            ->with('success', 'Пользователь ' . $user->name . ' успешно обновлен.');
    }

    /**
     * Summary of destroy
     * @param User $user
     * @return RedirectResponse
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return redirect()->route('management.users.index')
            ->with('success', 'Пользователь удален!');
    }

    /**
     * Summary of show
     * @param User $user
     * @return \Inertia\Response
     */
    public function show(User $user): Response
    {
        $this->authorize('view', $user);

        $user->load([
            'roles:id,name',
            'tags:id,name,color',
            'media',
            'profile.contacts',
        ]);

        return Inertia::render('Users/Show', [
            'user' => $user,
            ...$this->userFormOptions(),
            'canUpdate' => Auth::user()->can('edit users'),
            'canDelete' => Auth::user()->can('delete users')
                && $user->id !== Auth::id()
                && !$user->hasRole('admin'),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\User $user
     * @return \Illuminate\Http\JsonResponse
     */
    public function editData(Request $request, User $user): JsonResponse
    {
        $this->authorize('view', $user);

        $user->load([
            'profile.contacts',
            'roles:id,name',
            'tags:id,name,color',
        ]);

        return response()->json([
            'profile' => $user->profile,
            'roles' => $user->roles->pluck('name'),
            'tags' => $user->tags->pluck('id'),
            'can_manage_roles' => $request->user()->can('edit users'),
        ]);
    }
}
