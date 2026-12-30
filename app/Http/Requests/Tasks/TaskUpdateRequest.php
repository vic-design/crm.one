<?php

namespace App\Http\Requests\Tasks;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TaskUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'client_ids' => ['nullable', 'array'],
            'client_ids.*' => ['integer', 'distinct', 'exists:clients,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('description')) {
            $this->merge(['description' => strip_tags(
                (string) $this->input('description'),
                '<p><br><b><strong><i><em><u><s><ul><ol><li><a><h2><h3><h4><blockquote><code><pre><span>'
            )]);
        }
    }

    /**
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $task = $this->route('task');
            $assignee = $task->assignee;
            if (!$assignee) {
                return;
            }

            foreach ((array) $this->input('client_ids', []) as $clientId) {
                if (!Client::whereKey($clientId)->visibleTo($assignee)->exists()) {
                    $validator->errors()->add('client_ids', 'Клиент недоступен исполнителю');
                    break;
                }
            }
        });
    }
}
