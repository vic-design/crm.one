<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientType;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ClientStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user->hasRole('admin') || $user->can('create clients');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', ClientType::values())],
            'parent_id' => ['nullable', 'integer', 'exists:clients,id'],
            'is_active' => ['boolean'],

            'owner_id' => ['required', 'integer', 'exists:users,id'],

            'observers' => ['nullable', 'array'],
            'observers.*' => ['integer', 'distinct', 'exists:users,id'],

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

            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();

            $ownerId = (int) $this->input('owner_id');
            if ($ownerId && User::find($ownerId)?->hasRole('admin')) {
                $validator->errors()->add('owner_id', 'Администратор не может быть владельцем клиента');
            }

            if ($this->input('type') === ClientType::EMPLOYEE->value && !$this->input('parent_id')) {
                $validator->errors()->add('parent_id', 'Сотрудник должен быть привязан к компании');
            }

            if ($this->input('parent_id')) {
                $parent = Client::find($this->input('parent_id'));

                if ($parent && $parent->type !== ClientType::LEGAL) {
                    $validator->errors()->add('parent_id', 'Родительская запись должна быть организацией');
                }

                if ($parent && !$user->hasRole('admin')
                    && !$parent->managers()->where('user_id', $user->id)->exists()) {
                    $validator->errors()->add('parent_id', 'Родительская компания вам недоступна');
                }
            }
        });
    }
}
