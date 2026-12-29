<?php

namespace App\Http\Resources\Clients;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->file_name,
            'size' => $this->size,
            'mime' => $this->mime_type,
            'url' => $this->getUrl(),
            'created_at' => $this->created_at,
            'can_delete' => $user->hasRole('admin') || $this->model->isManagedBy($user),
        ];
    }
}
