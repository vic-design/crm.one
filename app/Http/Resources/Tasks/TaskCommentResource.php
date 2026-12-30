<?php

namespace App\Http\Resources\Tasks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentUser = $request->user();

        return [
            'id' => $this->id,
            'body' => $this->body,
            'reply_to_id' => $this->reply_to_id,
            'created_at' => $this->created_at,
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'can_delete' => $currentUser->hasRole('admin')
                || $this->user_id === $currentUser->id,
            'can_edit' => $currentUser->hasRole('admin')
                || $this->user_id === $currentUser->id,
        ];
    }
}
