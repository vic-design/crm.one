<?php

namespace App\Http\Requests\Tasks;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TaskStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Task::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'deadline' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'client_ids' => ['nullable', 'array'],
            'client_ids.*' => ['integer', 'distinct', 'exists:clients,id'],
            'observers' => ['nullable', 'array'],
            'observers.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('description')) {
            $this->merge(['description' => $this->cleanHtml($this->input('description'))]);
        }
    }

    /**
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $assignee = User::find($this->input('assignee_id'));
            if (!$assignee) {
                return;
            }

            // Клиенты только из тех, кого видит исполнитель
            foreach ((array) $this->input('client_ids', []) as $clientId) {
                $visible = Client::whereKey($clientId)->visibleTo($assignee)->exists();
                if (!$visible) {
                    $validator->errors()->add('client_ids', 'Клиент недоступен исполнителю');
                    break;
                }
            }
        });
    }

    /**
     * @param string|null $html
     * @return string|null
     */
    private function cleanHtml(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        return strip_tags($html, '<p><br><b><strong><i><em><u><s><ul><ol><li><a><h2><h3><h4><blockquote><code><pre><span>');
    }
}
