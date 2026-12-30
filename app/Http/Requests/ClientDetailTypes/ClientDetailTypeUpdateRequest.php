<?php

namespace App\Http\Requests\ClientDetailTypes;

use App\Enums\ClientDetailTypeScope;
use App\Enums\ClientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientDetailTypeUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage client detail types');
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('client_detail_types', 'name')
                    ->ignore($this->route('client_detail_type')),
            ],
            'client_types' => ['required', 'array', 'min:1'],
            'client_types.*' => ['in:' . implode(',', ClientType::values())],
            'is_system' => ['boolean'],
        ];
    }
}
