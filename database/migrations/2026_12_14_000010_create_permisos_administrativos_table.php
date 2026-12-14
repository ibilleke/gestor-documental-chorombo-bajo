<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos_administrativos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->unique()->constrained(table: 'documentos')->restrictOnDelete();
            $table->foreignId('funcionario_id')->constrained(table: 'funcionarios')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_termino');
            // Admite medios días
            $table->decimal('dias', 4, 1);
            $table->string('estado', 30)->default('Pendiente de V°B°')->index();
            // Permiso de quien dirige la escuela: lo autoriza el sostenedor (D4)
            $table->boolean('autorizado_por_sostenedor')->default(false);
            $table->foreignId('resuelto_por')->nullable()->constrained(table: 'users')->restrictOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->index(['funcionario_id', 'fecha_inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos_administrativos');
    }
};
