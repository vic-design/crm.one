<?php

namespace App\Http\Requests\ClientDetailTypes;

use App\Enums\ClientDetailTypeScope;
use Illuminate\Foundation\Http\FormRequest;

class ClientDetailTypeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage client detail types');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:client_detail_types,name'],
            'client_type' => ['required', 'in:' . implode(',', ClientDetailTypeScope::values())],
            'is_system' => ['boolean'],
        ];
    }
}
