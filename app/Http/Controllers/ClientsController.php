<?php

namespace App\Http\Controllers;

use App\Enums\ClientType;
use App\Http\Requests\Clients\ClientStoreRequest;
use App\Http\Requests\Clients\ClientUpdateRequest;
use App\Models\Client;
use App\Models\ClientDetailType;
use App\Models\ClientProfile;
use App\Models\ClientProfileDetail;
use App\Models\User;
use Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientsController extends Controller
{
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
            ->with(['profile', 'parent', 'managers'])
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

    public function store(ClientStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Создаем клиента
        $client = Client::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Создаем профиль
        $profile = ClientProfile::create([
            'client_id' => $client->id,
            'bio' => $validated['bio'] ?? null,
        ]);

        // Обрабатываем детали
        if (!empty($validated['details'])) {
            foreach ($validated['details'] as $detailData) {
                // Если type_id не указан, но есть custom_type_name - создаем новый тип
                if (empty($detailData['client_detail_type_id']) && !empty($detailData['custom_type_name'])) {
                    $type = ClientDetailType::firstOrCreate(
                        ['name' => $detailData['custom_type_name']],
                        [
                            'client_type' => $client->type === ClientType::EMPLOYEE
                                ? \App\Enums\ClientDetailTypeScope::EMPLOYEE
                                : $client->type->value,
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

        // Обрабатываем контакты
        if (!empty($validated['contacts'])) {
            $profile->syncContacts($validated['contacts']);
        }

        // Обрабатываем аватар
        if ($request->hasFile('avatar')) {
            $client->addMediaFromRequest('avatar')->toMediaCollection('avatars');
        }

        return redirect()->route('clients.index')
            ->with('success', 'Клиент создан успешно');
    }

    public function update(ClientUpdateRequest $request, Client $client): RedirectResponse
    {
        $validated = $request->validated();

        // Обновляем клиента
        $client->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Обновляем профиль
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

        // Обновляем детали
        if (!empty($validated['details'])) {
            // Удаляем старые детали, которых нет в новых
            $existingDetailIds = collect($validated['details'])->pluck('id')->filter();
            $client->profile->details()
                ->whereNotIn('id', $existingDetailIds)
                ->delete();

            foreach ($validated['details'] as $detailData) {
                // Если type_id не указан, но есть custom_type_name - создаем новый тип
                if (empty($detailData['client_detail_type_id']) && !empty($detailData['custom_type_name'])) {
                    $type = ClientDetailType::firstOrCreate(
                        ['name' => $detailData['custom_type_name']],
                        [
                            'client_type' => $client->type === ClientType::EMPLOYEE
                                ? \App\Enums\ClientDetailTypeScope::EMPLOYEE
                                : $client->type->value,
                            'is_system' => false,
                        ]
                    );
                    $detailData['client_detail_type_id'] = $type->id;
                }

                if (!empty($detailData['id'])) {
                    // Обновляем существующую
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
                    // Создаем новую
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
            // Если details пустой - удаляем все
            $client->profile->details()->delete();
        }

        // Обновляем контакты
        if (!empty($validated['contacts'])) {
            $client->profile->syncContacts($validated['contacts']);
        } else {
            $client->profile->contacts()->delete();
        }

        // Обновляем аватар
        if ($request->hasFile('avatar')) {
            $client->clearMediaCollection('avatars');
            $client->addMediaFromRequest('avatar')->toMediaCollection('avatars');
        }

        return redirect()->back()
            ->with('success', 'Клиент обновлен успешно');
    }

    public function destroy(Client $client): RedirectResponse
    {
        if (Auth::user()->can('delete clients')) {
            $client->delete();
            return redirect()->route('clients.index')
                ->with('success', 'Клиент удален');
        }

        abort(403);
    }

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
        ]);
    }
}
