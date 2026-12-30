<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class TaskWorklogStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('worklog', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }
}
