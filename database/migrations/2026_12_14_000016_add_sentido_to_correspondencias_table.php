<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correspondencias', function (Blueprint $table) {
            $table->string('sentido', 10)->default('Emitida')->after('documento_id');
            // La recibida no usa los folios de la escuela: conserva el número de quien la envió
            $table->unsignedInteger('folio')->nullable()->change();
            $table->string('numero_origen', 50)->nullable()->after('folio');
        });
    }

    public function down(): void
    {
        Schema::table('correspondencias', function (Blueprint $table) {
            $table->dropColumn(['sentido', 'numero_origen']);
            $table->unsignedInteger('folio')->nullable(false)->change();
        });
    }
};
