<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_acopio_diario', function (Blueprint $table) {
            $table->unsignedBigInteger('fk_id_solicitud')
                ->nullable()
                ->after('fk_id_usuario_registra');

            $table->foreign('fk_id_solicitud', 'registro_solicitud_fk')
                ->references('id')
                ->on('solicitudes_acopio')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registros_acopio_diario', function (Blueprint $table) {
            $table->dropForeign('registro_solicitud_fk');
            $table->dropColumn('fk_id_solicitud');
        });
    }
};