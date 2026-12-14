<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bitacoras', function (Blueprint $table) {
            $table->foreignId('documento_id')->nullable()->after('accion')->constrained(table: 'documentos')->restrictOnDelete();
            $table->foreignId('estudiante_id')->nullable()->after('documento_id')->constrained(table: 'estudiantes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bitacoras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estudiante_id');
            $table->dropConstrainedForeignId('documento_id');
        });
    }
};
