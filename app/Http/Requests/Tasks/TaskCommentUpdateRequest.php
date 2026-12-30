<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class TaskCommentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $comment = $this->route('comment');

        return $user->hasRole('admin') || $comment->user_id === $user->id;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => strip_tags(
            (string) $this->input('body'),
            '<p><br><b><strong><i><em><u><s><ul><ol><li><a><h2><h3><h4><blockquote><code><pre><span>'
        )]);
    }
}
