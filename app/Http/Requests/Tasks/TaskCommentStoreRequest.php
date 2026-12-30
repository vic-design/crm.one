<?php

namespace App\Http\Requests\Tasks;

use App\Models\TaskComment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TaskCommentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('comment', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
            'reply_to_id' => ['nullable', 'integer', 'exists:task_comments,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['body' => strip_tags(
            (string) $this->input('body'),
            '<p><br><b><strong><i><em><u><s><ul><ol><li><a><h2><h3><h4><blockquote><code><pre><span>'
        )]);
    }

    /**
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $replyToId = $this->input('reply_to_id');
            if (!$replyToId) {
                return;
            }

            $parent = TaskComment::find($replyToId);
            if (!$parent || $parent->task_id !== $this->route('task')->id) {
                $validator->errors()->add('reply_to_id', 'Комментарий для ответа не найден');
            }
        });
    }
}
