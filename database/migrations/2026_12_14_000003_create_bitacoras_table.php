<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La referencia al documento se agrega en la Fase 3, junto con la tabla documentos
        Schema::create('bitacoras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->string('accion', 50)->index();
            $table->foreignId('user_afectado_id')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->foreignId('rol_id')->nullable()->constrained(table: 'roles')->restrictOnDelete();
            $table->text('detalle')->nullable();
            // Registros de gestión de roles: solo los ve Dirección
            $table->boolean('reservado')->default(false);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacoras');
    }
};
