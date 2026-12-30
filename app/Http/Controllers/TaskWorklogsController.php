<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\TaskWorklogStoreRequest;
use App\Http\Requests\Tasks\TaskWorklogUpdateRequest;
use App\Models\Task;
use App\Models\TaskWorklog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskWorklogsController extends Controller
{
    /**
     * @param \App\Http\Requests\Tasks\TaskWorklogStoreRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TaskWorklogStoreRequest $request, Task $task): RedirectResponse
    {
        $task->worklogs()->create([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\TaskWorklog $worklog
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, TaskWorklog $worklog): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $worklog->user_id === $user->id, 403);

        $worklog->delete();

        return back();
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskWorklogUpdateRequest $request
     * @param \App\Models\TaskWorklog $worklog
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(TaskWorklogUpdateRequest $request, TaskWorklog $worklog): RedirectResponse
    {
        $worklog->update($request->validated());

        return back();
    }
}
