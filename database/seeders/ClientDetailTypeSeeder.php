<?php

namespace Database\Seeders;

use App\Enums\ClientDetailTypeScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClientDetailTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            // Для физических лиц
            ['name' => 'Серия и номер паспорта', 'scope' => ClientDetailTypeScope::INDIVIDUAL],
            ['name' => 'Дата выдачи паспорта', 'scope' => ClientDetailTypeScope::INDIVIDUAL],
            ['name' => 'Кем выдан паспорт', 'scope' => ClientDetailTypeScope::INDIVIDUAL],
            ['name' => 'СНИЛС', 'scope' => ClientDetailTypeScope::INDIVIDUAL],
            ['name' => 'Дата рождения', 'scope' => ClientDetailTypeScope::INDIVIDUAL],

            // Для юридических лиц
            ['name' => 'ИНН', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'КПП', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'ОГРН', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'Юридический адрес', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'Фактический адрес', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'ФИО Генерального директора', 'scope' => ClientDetailTypeScope::LEGAL],
            ['name' => 'Банк и БИК', 'scope' => ClientDetailTypeScope::LEGAL],

            // Для сотрудников
            ['name' => 'Должность', 'scope' => ClientDetailTypeScope::EMPLOYEE],
            ['name' => 'Табельный номер', 'scope' => ClientDetailTypeScope::EMPLOYEE],
            ['name' => 'Дата приёма', 'scope' => ClientDetailTypeScope::EMPLOYEE],
            ['name' => 'Отдел', 'scope' => ClientDetailTypeScope::EMPLOYEE],
            ['name' => 'Внутренний телефон', 'scope' => ClientDetailTypeScope::EMPLOYEE],
            ['name' => 'Рабочий email', 'scope' => ClientDetailTypeScope::EMPLOYEE],

            // Универсальные (и для физлиц, и для сотрудников)
            ['name' => 'Телефон', 'scope' => ClientDetailTypeScope::BOTH],
            ['name' => 'Email', 'scope' => ClientDetailTypeScope::BOTH],
        ];

        foreach ($types as $type) {
            $scope = $type['scope'];
            $clientTypes = $scope === ClientDetailTypeScope::BOTH
                ? ['individual', 'legal', 'employee']
                : [$scope->value];

            DB::table('client_detail_types')->insert([
                'name' => $type['name'],
                'client_types' => json_encode($clientTypes),
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
