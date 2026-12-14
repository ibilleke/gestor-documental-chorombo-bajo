<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_rol', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(table: 'users')->restrictOnDelete();
            $table->foreignId('rol_id')->constrained(table: 'roles')->restrictOnDelete();
            $table->string('accion', 20);
            $table->string('estado', 20)->default('Pendiente')->index();
            $table->foreignId('solicitada_por')->constrained(table: 'users')->restrictOnDelete();
            $table->foreignId('resuelta_por')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->timestamp('resuelta_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_rol');
    }
};
