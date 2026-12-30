<?php

namespace App\Http\Resources\Tasks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentUser = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'can_view' => $currentUser->hasRole('admin')
                || $this->isVisibleTo($currentUser),
        ];
    }
}
