<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClientDetailTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            // Для физических лиц
            ['name' => 'Серия и номер паспорта', 'client_type' => 'individual', 'is_system' => true],
            ['name' => 'Дата выдачи паспорта', 'client_type' => 'individual', 'is_system' => true],
            ['name' => 'Кем выдан паспорт', 'client_type' => 'individual', 'is_system' => true],
            ['name' => 'СНИЛС', 'client_type' => 'individual', 'is_system' => true],
            ['name' => 'Дата рождения', 'client_type' => 'individual', 'is_system' => true],

            // Для юридических лиц
            ['name' => 'ИНН', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'КПП', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'ОГРН', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'Юридический адрес', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'Фактический адрес', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'ФИО Генерального директора', 'client_type' => 'legal', 'is_system' => true],
            ['name' => 'Банк и БИК', 'client_type' => 'legal', 'is_system' => true],

            // Для сотрудников
            ['name' => 'Должность', 'client_type' => 'employee', 'is_system' => true],
            ['name' => 'Внутренний телефон', 'client_type' => 'employee', 'is_system' => true],
            ['name' => 'Рабочий email', 'client_type' => 'employee', 'is_system' => true],
            ['name' => 'Отдел', 'client_type' => 'employee', 'is_system' => true],
        ];

        foreach ($types as $type) {
            DB::table('client_detail_types')->insert([
                'name' => $type['name'],
                'client_type' => $type['client_type'],
                'is_system' => $type['is_system'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
