<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acuerdos_apoderados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->unique()->constrained(table: 'documentos')->restrictOnDelete();
            $table->foreignId('estudiante_id')->constrained(table: 'estudiantes')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->string('ambito', 100);
            // Solo los acuerdos y las entrevistas se firman
            $table->date('fecha_firma')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acuerdos_apoderados');
    }
};
