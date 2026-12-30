<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\TaskAttachmentStoreRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class TaskAttachmentsController extends Controller
{
    /**
     * @param \App\Http\Requests\Tasks\TaskAttachmentStoreRequest $request
     * @param \App\Models\Task $task
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TaskAttachmentStoreRequest $request, Task $task): RedirectResponse
    {
        foreach ($request->file('files') as $file) {
            $task->addMedia($file)->toMediaCollection('attachments');
        }

        return back();
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @param \Spatie\MediaLibrary\MediaCollections\Models\Media $media
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, Media $media): RedirectResponse
    {
        $task = $media->model;
        $user = $request->user();

        abort_unless(
            $user->hasRole('admin') || $task->isCreatedBy($user) || $task->isAssignedTo($user),
            403
        );

        $media->delete();

        return back();
    }
}
