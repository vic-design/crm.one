<?php

use App\Enums\ClientUserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('client_user')
            ->whereNull('role')
            ->update(['role' => ClientUserRole::OBSERVER->value]);

        Schema::table('client_user', function (Blueprint $table) {
            $table->enum('role', ClientUserRole::values())
                ->nullable(false)
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('client_user', function (Blueprint $table) {
            $table->enum('role', ClientUserRole::values())
                ->nullable()
                ->default(ClientUserRole::OWNER->value)
                ->change();
        });
    }
};
