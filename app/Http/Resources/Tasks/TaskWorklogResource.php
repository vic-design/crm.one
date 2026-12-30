<?php

namespace App\Http\Resources\Tasks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskWorklogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentUser = $request->user();

        return [
            'id' => $this->id,
            'date' => $this->date,
            'minutes' => $this->minutes,
            'description' => $this->description,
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
