<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compromisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_comunal_id')->constrained(table: 'reuniones_comunales')->cascadeOnDelete();
            $table->string('descripcion');
            $table->date('fecha_limite')->index();
            $table->string('estado', 20)->default('Pendiente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compromisos');
    }
};
