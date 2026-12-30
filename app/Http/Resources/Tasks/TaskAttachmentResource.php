<?php

namespace App\Http\Resources\Tasks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentUser = $request->user();
        $task = $this->model;

        return [
            'id' => $this->id,
            'name' => $this->file_name,
            'size' => $this->size,
            'mime' => $this->mime_type,
            'url' => $this->getUrl(),
            'created_at' => $this->created_at,
            'can_delete' => $currentUser->hasRole('admin')
                || $task->isCreatedBy($currentUser)
                || $task->isAssignedTo($currentUser),
        ];
    }
}
