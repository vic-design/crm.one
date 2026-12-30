<?php

namespace App\Http\Resources\Clients;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'body' => $this->body,
            'created_at' => $this->created_at,
            'author' => ['id' => $this->user->id, 'name' => $this->user->name],
            'can_delete' => $user->hasRole('admin') || $this->user_id === $user->id,
            'reply_to_name' => $this->parent?->user?->name,
            // children проставлены через setRelation в контроллере — без доп. запросов
            'replies' => ClientCommentResource::collection($this->children)->resolve(),
        ];
    }
}
