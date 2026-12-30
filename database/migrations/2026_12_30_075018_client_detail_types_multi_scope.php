<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_detail_types', function (Blueprint $table) {
            $table->json('client_types')->nullable()->after('name');
        });

        $map = [
            'individual' => ['individual'],
            'legal' => ['legal'],
            'employee' => ['employee'],
            'both' => ['individual', 'legal', 'employee'],
        ];

        foreach (DB::table('client_detail_types')->get() as $row) {
            $types = $map[$row->client_type] ?? ['individual', 'legal', 'employee'];
            DB::table('client_detail_types')
                ->where('id', $row->id)
                ->update(['client_types' => json_encode($types)]);
        }

        Schema::table('client_detail_types', function (Blueprint $table) {
            $table->dropColumn('client_type');
        });
    }

    public function down(): void
    {
        Schema::table('client_detail_types', function (Blueprint $table) {
            $table->string('client_type')->default('both');
        });

        foreach (DB::table('client_detail_types')->get() as $row) {
            $types = json_decode($row->client_types ?? '[]', true);
            $scope = count($types) === 3 ? 'both' : ($types[0] ?? 'both');
            DB::table('client_detail_types')
                ->where('id', $row->id)
                ->update(['client_type' => $scope]);
        }

        Schema::table('client_detail_types', function (Blueprint $table) {
            $table->dropColumn('client_types');
        });
    }
};
