<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class TaskAssigneeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeAssignee', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
