<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('filiais', function (Blueprint $table) {
            $table->string('acesso_responsavel', 20)->default('visualizar')->after('telefone');
        });
    }

    public function down(): void
    {
        Schema::table('filiais', function (Blueprint $table) {
            $table->dropColumn('acesso_responsavel');
        });
    }
};
