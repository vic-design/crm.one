<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('contactable_id')->nullable()->after('id');
            $table->string('contactable_type')->nullable()->after('contactable_id');
        });

        DB::table('contacts')
            ->whereNull('contactable_type')
            ->whereNotNull('user_profile_id')
            ->update([
                'contactable_type' => 'App\Models\UserProfile',
                'contactable_id' => DB::raw('user_profile_id'),
            ]);

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['user_profile_id']);
            $table->dropColumn('user_profile_id');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('contactable_id')->nullable(false)->change();
            $table->string('contactable_type')->nullable(false)->change();

            $table->index(['contactable_type', 'contactable_id'], 'contacts_contactable_index');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('user_profile_id')->nullable()->after('id');
        });

        DB::table('contacts')
            ->where('contactable_type', 'App\Models\UserProfile')
            ->update([
                'user_profile_id' => DB::raw('contactable_id'),
            ]);

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['contactable_id', 'contactable_type']);
            $table->dropIndex('contacts_contactable_index');

            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
        });
    }
};
