<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\TaskCommentStoreRequest;
use App\Http\Requests\Tasks\TaskCommentUpdateRequest;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskCommentsController extends Controller
{
    /**
     * @param \App\Http\Requests\Tasks\TaskCommentStoreRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TaskCommentStoreRequest $request, Task $task): RedirectResponse
    {
        $validated = $request->validated();

        $task->comments()->create([
            'user_id' => $request->user()->id,
            'reply_to_id' => $validated['reply_to_id'] ?? null,
            'body' => $validated['body'],
        ]);

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\TaskComment $comment
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, TaskComment $comment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $comment->user_id === $user->id, 403);

        $comment->delete();

        return back();
    }

    /**
     * @param \App\Http\Requests\Tasks\TaskCommentUpdateRequest $request
     * @param \App\Models\TaskComment $comment
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(TaskCommentUpdateRequest $request, TaskComment $comment): RedirectResponse
    {
        $comment->update([
            'body' => $request->validated()['body'],
        ]);

        return back();
    }
}
