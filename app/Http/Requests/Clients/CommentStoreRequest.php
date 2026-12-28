<?php

namespace App\Http\Requests\Clients;

use App\Models\ClientComment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CommentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('client'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:client_comments,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $parentId = $this->input('parent_id');
            if ($parentId) {
                $parent = ClientComment::find($parentId);
                if (!$parent || $parent->client_id !== (int) $this->route('client')->id) {
                    $v->errors()->add('parent_id', 'Комментарий для ответа не найден');
                }
            }
        });
    }
}
