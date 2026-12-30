<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

class TaskWorklogUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $worklog = $this->route('worklog');

        return $user->hasRole('admin') || $worklog->user_id === $user->id;
    }

    public function rules(): array
    {
        return [
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }
}
