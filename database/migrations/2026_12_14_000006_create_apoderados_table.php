<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apoderados', function (Blueprint $table) {
            $table->id();
            $table->string('run', 12)->unique();
            $table->string('nombre');
            $table->string('telefono', 20)->nullable();
            // Cuenta del portal de apoderados, prevista para la segunda versión (D14)
            $table->foreignId('user_id')->nullable()->unique()->constrained(table: 'users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apoderados');
    }
};
