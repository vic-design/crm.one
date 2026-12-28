<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientType;
use App\Enums\ClientUserRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ClientUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $client = $this->route('client');

        return $user->hasRole('admin')
            || ($user->can('edit clients') && $user->can('update', $client));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:' . implode(',', ClientType::values())],
            'parent_id' => ['nullable', 'integer', 'exists:clients,id'],
            'is_active' => ['boolean'],

            'bio' => ['nullable', 'string'],

            'details' => ['array'],
            'details.*.id' => ['nullable', 'exists:client_profile_details,id'],
            'details.*.client_detail_type_id' => ['nullable', 'exists:client_detail_types,id'],
            'details.*.custom_type_name' => ['nullable', 'string', 'max:255'],
            'details.*.value' => ['required', 'string', 'max:255'],
            'details.*.details' => ['nullable', 'string'],

            'contacts' => ['array'],
            'contacts.*.type' => ['required', 'string'],
            'contacts.*.value' => ['required', 'string', 'max:255'],
            'contacts.*.description' => ['nullable', 'string', 'max:255'],

            'managers' => ['nullable', 'array'],
            'managers.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'managers.*.role' => ['required', 'in:' . implode(',', ClientUserRole::values())],

            'avatar' => ['nullable', 'image', 'max:2048'],

            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();
            $client = $this->route('client');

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

            if (!is_array($this->input('managers'))) {
                return;
            }

            $managers = collect($this->input('managers'));

            $ids = $managers->pluck('user_id')->map(fn ($id) => (int) $id);
            if ($ids->duplicates()->isNotEmpty()) {
                $validator->errors()->add('managers', 'Один менеджер не может быть указан дважды');
            }

            $creators = $managers->where('role', ClientUserRole::CREATOR->value);
            if ($creators->count() !== 1) {
                $validator->errors()->add('managers', 'В списке должен быть ровно один создатель');
            }

            $owners = $managers->where('role', ClientUserRole::OWNER->value);
            if ($owners->count() > 1) {
                $validator->errors()->add('managers', 'Владелец может быть только один');
            }

            foreach ($owners as $ownerRow) {
                if (User::find($ownerRow['user_id'])?->hasRole('admin')) {
                    $validator->errors()->add('managers', 'Администратор не может быть владельцем клиента');
                    break;
                }
            }

            if (!$user->hasRole('admin') && $creators->count() === 1) {
                $currentCreatorId = $client->managers()
                    ->wherePivot('role', ClientUserRole::CREATOR->value)
                    ->value('users.id');

                if ($currentCreatorId !== null
                    && (int) $creators->first()['user_id'] !== (int) $currentCreatorId) {
                    $validator->errors()->add('managers', 'Создателя может изменить только администратор');
                }
            }
        });
    }
}
