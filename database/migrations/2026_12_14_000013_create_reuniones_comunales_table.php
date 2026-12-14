<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reuniones_comunales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->unique()->constrained(table: 'documentos')->restrictOnDelete();
            $table->string('tipo_red', 50);
            $table->date('fecha');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reuniones_comunales');
    }
};
