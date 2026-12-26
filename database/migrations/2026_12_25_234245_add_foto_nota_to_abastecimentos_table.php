<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abastecimentos', function (Blueprint $table) {
            $table->string('foto_nota')->nullable()->after('nota_fiscal');
            $table->index('nota_fiscal');
        });
    }

    public function down(): void
    {
        Schema::table('abastecimentos', function (Blueprint $table) {
            $table->dropIndex(['nota_fiscal']);
            $table->dropColumn('foto_nota');
        });
    }
};
