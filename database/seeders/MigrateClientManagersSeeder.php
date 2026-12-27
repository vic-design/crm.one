<?php

namespace Database\Seeders;

use App\Enums\ClientUserRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MigrateClientManagersSeeder extends Seeder
{
    public function run(): void
    {
        $adminIds = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
            ->pluck('id')->all();
        $isAdmin = fn (int $id) => in_array($id, $adminIds, true);

        $fallbackUserId = User::query()->orderBy('id')->value('id');

        Client::withTrashed()->orderBy('id')->each(function (Client $client) use ($isAdmin, $fallbackUserId) {
            $rows = DB::table('client_user')
                ->where('client_id', $client->id)
                ->orderBy('user_id')
                ->get();

            // Нет менеджеров — назначаем создателя по умолчанию
            if ($rows->isEmpty()) {
                if ($fallbackUserId) {
                    DB::table('client_user')->insert([
                        'client_id' => $client->id,
                        'user_id' => $fallbackUserId,
                        'role' => ClientUserRole::CREATOR->value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                return;
            }

            // 1. Ровно один создатель: существующий creator → первый owner → первый менеджер
            $creatorRow = $rows->firstWhere('role', ClientUserRole::CREATOR->value)
                ?? $rows->firstWhere('role', ClientUserRole::OWNER->value)
                ?? $rows->first();

            DB::table('client_user')
                ->where('client_id', $client->id)
                ->where('user_id', $creatorRow->user_id)
                ->update(['role' => ClientUserRole::CREATOR->value]);

            // 2. Владелец: максимум один, не админ, не создатель
            $ownerRow = $rows
                ->where('role', ClientUserRole::OWNER->value)
                ->reject(fn ($r) => $r->user_id === $creatorRow->user_id)
                ->reject(fn ($r) => $isAdmin((int) $r->user_id))
                ->first();

            foreach ($rows as $r) {
                if ($r->user_id === $creatorRow->user_id) {
                    continue;
                }
                $newRole = ($ownerRow && $r->user_id === $ownerRow->user_id)
                    ? ClientUserRole::OWNER->value
                    : ClientUserRole::OBSERVER->value;

                if ($r->role !== $newRole) {
                    DB::table('client_user')
                        ->where('client_id', $client->id)
                        ->where('user_id', $r->user_id)
                        ->update(['role' => $newRole]);
                }
            }
        });

        $this->command->info('Менеджеры нормализованы: 1 creator, ≤1 owner (не админ), остальные observer.');
    }
}
