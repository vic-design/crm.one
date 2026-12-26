<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientType;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ClientStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create clients');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', ClientType::values())],
            'parent_id' => ['nullable', 'exists:clients,id'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['boolean'],

            'bio' => ['nullable', 'string'],

            'details' => ['array'],
            'details.*.client_detail_type_id' => ['nullable', 'exists:client_detail_types,id'],
            'details.*.custom_type_name' => ['nullable', 'string', 'max:255'],
            'details.*.value' => ['required', 'string', 'max:255'],
            'details.*.details' => ['nullable', 'string'],

            'contacts' => ['array'],
            'contacts.*.type' => ['required', 'string'],
            'contacts.*.value' => ['required', 'string', 'max:255'],
            'contacts.*.description' => ['nullable', 'string', 'max:255'],

            'avatar' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('type') === ClientType::EMPLOYEE->value && !$this->input('parent_id')) {
                $validator->errors()->add('parent_id', 'Сотрудник должен быть привязан к компании');
            }

            if ($this->input('parent_id')) {
                $parent = Client::find($this->input('parent_id'));
                if ($parent && $parent->type !== ClientType::LEGAL) {
                    $validator->errors()->add('parent_id', 'Родительская запись должна быть организацией');
                }
            }
        });
    }
}
