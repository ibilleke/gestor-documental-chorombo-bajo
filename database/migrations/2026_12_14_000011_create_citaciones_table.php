<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->unique()->constrained(table: 'documentos')->restrictOnDelete();
            $table->foreignId('estudiante_id')->constrained(table: 'estudiantes')->restrictOnDelete();
            // Apoderado citado: se conserva aunque el estudiante cambie de apoderado
            $table->foreignId('apoderado_id')->constrained(table: 'apoderados')->restrictOnDelete();
            $table->foreignId('funcionario_id')->constrained(table: 'funcionarios')->restrictOnDelete();
            $table->dateTime('fecha_hora')->index();
            $table->string('motivo', 30);
            $table->string('estado', 30)->default('Programada')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citaciones');
    }
};
