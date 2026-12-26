<?php

namespace Database\Seeders;

use App\Enums\ClientUserRole;
use App\Models\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MigrateClientManagersSeeder extends Seeder
{
    public function run(): void
    {
        Client::whereHas('managers', function ($q) {
            $q->where('role', ClientUserRole::OWNER->value);
        })->each(function (Client $client) {
            $firstOwner = $client->managers()
                ->where('role', ClientUserRole::OWNER->value)
                ->orderBy('user_id')
                ->first();

            if ($firstOwner) {
                DB::table('client_user')
                    ->where('client_id', $client->id)
                    ->where('user_id', $firstOwner->id)
                    ->update(['role' => ClientUserRole::CREATOR->value]);
            }
        });

        $this->command->info('Миграция менеджеров завершена: владельцы стали создателями.');
    }
}
