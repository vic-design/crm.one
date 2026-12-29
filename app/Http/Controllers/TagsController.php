<?php

namespace App\Http\Controllers;

use App\Enums\ClientType;
use App\Enums\TaggableType;
use App\Http\Requests\Tags\TagStoreRequest;
use App\Http\Requests\Tags\TagUpdateRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TagsController extends Controller
{
    /**
     * Summary of index
     * @param Request $request
     * @return \Inertia\Response
     */
    public function index(Request $request): Response
    {
        $search = $request->input('search');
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

        $tags = Tag::query()
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $counts = DB::table('taggables')
            ->select('tag_id', DB::raw('COUNT(*) as cnt'))
            ->whereIn('tag_id', $tags->pluck('id'))
            ->groupBy('tag_id')
            ->pluck('cnt', 'tag_id');

        $tags->getCollection()->transform(function ($tag) use ($counts) {
            $tag->total_usage_count = (int) ($counts[$tag->id] ?? 0);
            return $tag;
        });

        return Inertia::render('Tags/Index', [
            'tagList' => $tags,
            'filters' => [
                'search' => $search,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'perPageOptions' => $allowedPerPage,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     * @param TagStoreRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TagStoreRequest $request): RedirectResponse
    {
        // slug/color нормализуются в модели/реквесте; создаём из validated
        Tag::create($request->validated());

        return redirect()->route('tags.index')
            ->with('success', 'Тег успешно создан!');
    }

    /**
     * Update the specified resource in storage.
     * @param TagUpdateRequest $request
     * @param Tag $tag
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(TagUpdateRequest $request, Tag $tag): RedirectResponse
    {
        // Инстанс-метод над конкретной моделью (не статический Tag::update)
        $tag->update($request->validated());

        return redirect()->route('tags.index')
            ->with('success', 'Тег успешно обновлен!');
    }

    /**
     * Remove the specified resource from storage.
     * @param Tag $tag
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Tag $tag): RedirectResponse
    {
        // taggables чистятся каскадом/событием модели; связь не рвём вручную
        $tag->delete();

        return redirect()->route('tags.index')
            ->with('success', 'Тег успешно удален!');
    }

    /**
     * Summary of all
     * @return JsonResponse
     */
    public function all(): JsonResponse
    {
        // color нужен фронту для цветных чипов (TagSelector/TagLink)
        return response()->json(Tag::select(['id', 'name', 'slug', 'color'])->get());
    }

        /**
     * Summary of show
     * @param Request $request
     * @param Tag $tag
     * @return \Inertia\Response
     */
    public function show(Request $request, Tag $tag): Response
    {
        $user = $request->user();

        // Пользователей показываем только при праве view users (management — админский раздел)
        $canViewUsers = $user->can('view users');

        // Клиенты режутся по правам просмотра; пользователи грузятся только при праве
        $tag->load([
            'clients' => fn ($q) => $q->visibleTo($user)->with('parent'),
        ]);
        if ($canViewUsers) {
            $tag->load('users');
        }

        // Секции из enum: relation/label/subtitle — всё спрашиваем у TaggableType
        $sections = collect(TaggableType::cases())->map(function ($type) use ($tag) {
            $relation = $type->relation();

            // Только загруженная связь: users без права не загружен → пустая секция, без утечки
            $items = $tag->relationLoaded($relation) ? $tag->getRelation($relation) : collect();

            return [
                'type' => $type->value,
                'label' => $type->label(),
                'items' => $items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'avatar_url' => $item->avatar_url ?? null,
                    'subtitle' => $type->subtitle($item),
                ])->values(),
            ];
        })->values();

        return Inertia::render('Tags/Show', [
            'tag' => $tag,
            'sections' => $sections,
        ]);
    }
}
