<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funcionarios', function (Blueprint $table) {
            $table->id();
            // Sin puntos y con guion: 12345678-5
            $table->string('run', 12)->unique();
            $table->string('nombre');
            $table->string('cargo', 100);
            // Días hábiles por año calendario (BRIEF §15, D5)
            $table->decimal('dias_permiso_anuales', 4, 1)->default(6);
            // Cuenta con que solicita sus permisos; los asistentes pueden no tener una (D13)
            $table->foreignId('user_id')->nullable()->unique()->constrained(table: 'users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funcionarios');
    }
};
