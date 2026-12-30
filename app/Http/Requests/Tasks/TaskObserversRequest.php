<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class TaskObserversRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageObservers', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'observers' => ['nullable', 'array'],
            'observers.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }
}
