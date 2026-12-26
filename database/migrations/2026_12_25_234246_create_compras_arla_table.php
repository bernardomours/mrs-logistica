<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras_arla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filial_id')->constrained('filiais')->restrictOnDelete();
            $table->foreignId('veiculo_id')->constrained('veiculos')->restrictOnDelete();
            $table->foreignId('motorista_id')->constrained('motoristas')->restrictOnDelete();
            $table->foreignId('posto_id')->nullable()->constrained('postos')->restrictOnDelete();
            $table->date('data_compra');
            $table->decimal('quantidade', 9, 3);
            $table->string('unidade', 5)->default('UN');
            $table->decimal('litros', 9, 3);
            $table->decimal('valor_unitario', 10, 3);
            $table->decimal('valor_total', 12, 2);
            $table->string('nota_fiscal', 50)->nullable();
            $table->string('foto_nota')->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['veiculo_id', 'data_compra']);
            $table->index(['motorista_id', 'data_compra']);
            $table->index(['filial_id', 'data_compra']);
            $table->index('nota_fiscal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras_arla');
    }
};
