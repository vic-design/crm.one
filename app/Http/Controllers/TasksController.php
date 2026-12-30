<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Concerns\ProvidesTaskFormOptions;
use App\Http\Requests\Tasks\TaskAssigneeRequest;
use App\Http\Requests\Tasks\TaskObserversRequest;
use App\Http\Requests\Tasks\TaskStatusRequest;
use App\Http\Requests\Tasks\TaskStoreRequest;
use App\Http\Requests\Tasks\TaskUpdateRequest;
use App\Http\Resources\Tasks\TaskAttachmentResource;
use App\Http\Resources\Tasks\TaskClientResource;
use App\Http\Resources\Tasks\TaskCommentResource;
use App\Http\Resources\Tasks\TaskWorklogResource;
use App\Models\Client;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TasksController extends Controller
{
    use ProvidesTaskFormOptions;

    /**
     * Bard, status columns, current user's tasks by default
     * @param \Illuminate\Http\Request $request
     * @return \Inertia\Response
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        $currentUser = $request->user();

        $assigneeFilter = $request->input('assignee', (string) $currentUser->id);
        $statusFilter = $request->input('status');
        $createdFrom = $request->input('created_from');
        $createdTo = $request->input('created_to');
        $includeArchive = $request->boolean('include_archive');

        $tasks = Task::query()
            ->with(['assignee:id,name', 'clients:id,name'])
            ->withCount('comments')
            ->when($assigneeFilter !== 'all', fn ($query) => $query->where('assignee_id', (int) $assigneeFilter))
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->when($createdFrom, fn ($query) => $query->whereDate('created_at', '>=', $createdFrom))
            ->when($createdTo, fn ($query) => $query->whereDate('created_at', '<=', $createdTo))
            ->when(!$includeArchive, fn ($query) => $query->where('status', '!=', TaskStatus::ARCHIVE->value))
            ->latest()
            ->get();

        $tasks->each(function (Task $task) use ($currentUser) {
            $task->setAttribute('can_update', $currentUser->can('update', $task));
        });

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'filters' => [
                'assignee' => $assigneeFilter,
                'status' => $statusFilter,
                'created_from' => $createdFrom,
                'created_to' => $createdTo,
                'include_archive' => $includeArchive,
            ],
            ...$this->taskFormOptions($request),
            'canCreate' => $currentUser->can('create', Task::class),
        ]);
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Task $task
     * @return \Inertia\Response
     */
    public function show(Request $request, Task $task): Response
{
    $this->authorize('view', $task);

    $currentUser = $request->user();

    $task->load([
        'creator:id,name',
        'assignee:id,name',
        'observers:id,name',
        'clients' => fn ($query) => $query->select('clients.id', 'clients.name', 'clients.type'),
        'comments.user:id,name',
        'worklogs.user:id,name',
        'media',
    ]);

    return Inertia::render('Tasks/Show', [
        'task' => $task,
        'clients' => TaskClientResource::collection($task->clients)->resolve(),
        'comments' => TaskCommentResource::collection($task->comments)->resolve(),
        'worklogs' => TaskWorklogResource::collection($task->worklogs)->resolve(),
        'attachments' => TaskAttachmentResource::collection($task->getMedia('attachments'))->resolve(),
        ...$this->taskFormOptions($request),
        'canUpdate' => $currentUser->can('update', $task),
        'canDelete' => $currentUser->can('delete', $task),
        'canChangeAssignee' => $currentUser->can('changeAssignee', $task),
        'canAttach' => $currentUser->can('attach', $task),
        'isObserving' => $task->observers->contains('id', $currentUser->id),
        'canManageObservers' => $currentUser->can('manageObservers', $task),
    ]);
}

    /**
     * @param \App\Http\Requests\Tasks\TaskStoreRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TaskStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $currentUser = $request->user();

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => TaskStatus::NEW,
            'is_active' => $validated['is_active'] ?? true,
            'creator_id' => $currentUser->id,
            'creator_name' => $currentUser->name,
            'assignee_id' => $validated['assignee_id'],
            'assigned_at' => now(),
            'deadline' => $validated['deadline'] ?? null,
        ]);

        $task->clients()->sync($validated['client_ids'] ?? []);
        $task->observers()->sync($validated['observers'] ?? []);

        return redirect()->route('tasks.show', $task)->with('success', 'Задача создана');
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskUpdateRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(TaskUpdateRequest $request, Task $task): RedirectResponse
    {
        $validated = $request->validated();

        $task->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'is_active' => $validated['is_active'] ?? $task->is_active,
        ]);

        $task->clients()->sync($validated['client_ids'] ?? []);

        return back()->with('success', 'Задача обновлена');
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskStatusRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function status(TaskStatusRequest $request, Task $task): RedirectResponse
    {
        $task->update(['status' => $request->validated()['status']]);

        return back();
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskAssigneeRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function assignee(TaskAssigneeRequest $request, Task $task): RedirectResponse
    {
        $assigneeId = (int) $request->validated()['assignee_id'];

        if ($task->assignee_id !== $assigneeId) {
            $task->update([
                'assignee_id' => $assigneeId,
                'assigned_at' => now(),
            ]);
        }

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function observe(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('observe', $task);
        $task->observers()->syncWithoutDetaching([$request->user()->id]);

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function unobserve(Request $request, Task $task): RedirectResponse
    {
        $task->observers()->detach($request->user()->id);

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Задача удалена');
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskObserversRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function observers(TaskObserversRequest $request, Task $task): RedirectResponse
    {
        // Creator and performer can't be an observers
        $observerIds = collect($request->validated()['observers'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $task->creator_id || $id === $task->assignee_id)
            ->values()
            ->all();

        $task->observers()->sync($observerIds);

        return back();
    }
}
