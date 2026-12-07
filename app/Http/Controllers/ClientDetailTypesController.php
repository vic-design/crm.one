<?php

namespace App\Http\Controllers;

use App\Enums\ClientDetailTypeScope;
use App\Http\Requests\ClientDetailTypes\ClientDetailTypeStoreRequest;
use App\Http\Requests\ClientDetailTypes\ClientDetailTypeUpdateRequest;
use App\Models\ClientDetailType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientDetailTypesController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->input('search');
        $clientType = $request->input('client_type');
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

        $types = ClientDetailType::query()
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($clientType, function ($query, $clientType) {
                $query->where('client_type', $clientType);
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('ClientDetailTypes/Index', [
            'typeList' => $types,
            'availableClientTypes' => ClientDetailTypeScope::options(),
            'filters' => [
                'search' => $search,
                'client_type' => $clientType,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'perPageOptions' => $allowedPerPage,
        ]);
    }

    public function store(ClientDetailTypeStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        ClientDetailType::create([
            'name' => $validated['name'],
            'client_type' => $validated['client_type'],
            'is_system' => $validated['is_system'] ?? false,
        ]);

        return redirect()->route('client-detail-types.index')
            ->with('success', 'Тип детали создан');
    }

    public function update(ClientDetailTypeUpdateRequest $request, ClientDetailType $clientDetailType): RedirectResponse
    {
        // Запрещаем редактировать системные типы
        if ($clientDetailType->is_system) {
            return redirect()->back()
                ->with('error', 'Системные типы нельзя редактировать');
        }

        $validated = $request->validated();

        $clientDetailType->update([
            'name' => $validated['name'],
            'client_type' => $validated['client_type'],
            'is_system' => $validated['is_system'] ?? false,
        ]);

        return redirect()->back()
            ->with('success', 'Тип детали обновлен');
    }

    public function destroy(ClientDetailType $clientDetailType): RedirectResponse
    {
        // Запрещаем удалять системные типы
        if ($clientDetailType->is_system) {
            return redirect()->back()
                ->with('error', 'Системные типы нельзя удалять');
        }

        $clientDetailType->delete();

        return redirect()->route('client-detail-types.index')
            ->with('success', 'Тип детали удален');
    }
}
