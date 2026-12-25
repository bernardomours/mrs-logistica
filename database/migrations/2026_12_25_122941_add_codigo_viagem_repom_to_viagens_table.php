<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Código da viagem no contrato Repom (importação de PDFs). Sem índice único: viagem excluída (soft delete)
     * não pode impedir importar o contrato de novo; a importação confere a duplicidade.
     */
    public function up(): void
    {
        Schema::table('viagens', function (Blueprint $table) {
            $table->string('codigo_viagem_repom', 30)->nullable()->after('tarifa_rota_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('viagens', function (Blueprint $table) {
            $table->dropIndex(['codigo_viagem_repom']);
            $table->dropColumn('codigo_viagem_repom');
        });
    }
};
