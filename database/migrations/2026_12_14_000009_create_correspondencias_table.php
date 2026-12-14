<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondencias', function (Blueprint $table) {
            $table->id();
            // Vacío mientras el número está reservado (BRIEF §15, D6)
            $table->foreignId('documento_id')->nullable()->unique()->constrained(table: 'documentos')->restrictOnDelete();
            $table->string('clase', 10);
            $table->unsignedInteger('folio');
            $table->unsignedSmallInteger('anio_escolar');
            $table->string('emisor')->nullable();
            $table->string('destinatario')->nullable();
            $table->string('materia')->nullable();
            $table->string('motivo_reserva')->nullable();
            $table->foreignId('reservada_por')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['clase', 'folio', 'anio_escolar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondencias');
    }
};
