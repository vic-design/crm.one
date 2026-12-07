<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_profile_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_profile_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('client_detail_type_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('custom_type_name')->nullable();
            $table->string('value');
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index('client_profile_id');
            $table->index('client_detail_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_profile_details');
    }
};
