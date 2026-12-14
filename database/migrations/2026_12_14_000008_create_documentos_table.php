<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(table: 'users')->restrictOnDelete();
            // Rol emisor: no cambia aunque la persona deje ese rol después
            $table->foreignId('rol_id')->constrained(table: 'roles')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->string('titulo');
            $table->date('fecha');
            // Opcional: una citación o un permiso se registran antes de contar con el respaldo firmado
            $table->string('archivo_ruta')->nullable();
            $table->string('archivo_nombre')->nullable();
            $table->unsignedInteger('tamano_kb')->nullable();
            $table->boolean('confidencial')->default(false);
            $table->timestamps();
            $table->softDeletes('eliminado_en');
            $table->foreignId('eliminado_por')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->string('motivo_eliminacion')->nullable();

            $table->index(['tipo', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
