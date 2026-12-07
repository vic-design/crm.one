<?php

use App\Enums\ClientDetailTypeScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_detail_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('client_type', ClientDetailTypeScope::values());
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->index('client_type');
            $table->index('is_system');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_detail_types');
    }
};
