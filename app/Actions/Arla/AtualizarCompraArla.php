<?php

namespace App\Actions\Arla;

use App\Actions\Lancamentos\ResolverMotoristaEVeiculo;
use App\Models\CompraArla;
use App\Models\User;

class AtualizarCompraArla
{
    public function __construct(
        private readonly ResolverMotoristaEVeiculo $vinculos,
        private readonly CriarCompraArla $criar,
    ) {}

    /** @param  array<string, mixed>  $dados  os mesmos de `CriarCompraArla` */
    public function handle(CompraArla $compra, array $dados, User $usuario): CompraArla
    {
        // Precisa acessar a filial de origem e a de destino.
        $this->vinculos->handle($compra->motorista_id, $compra->veiculo_id, $compra->motorista_id, $compra->veiculo_id, $usuario);
        [$motorista, $veiculo] = $this->vinculos->handle((int) $dados['motorista_id'], (int) $dados['veiculo_id'], $compra->motorista_id, $compra->veiculo_id, $usuario);

        $this->criar->garantirNotaNova($dados['nota_fiscal'] ?? null, $compra->id);

        $compra->fill(CriarCompraArla::valores($dados) + [
            'filial_id' => $motorista->filial_id,
            'veiculo_id' => $veiculo->id,
            'motorista_id' => $motorista->id,
            'posto_id' => $dados['posto_id'] ?? null,
            'data_compra' => $dados['data_compra'],
            'nota_fiscal' => $dados['nota_fiscal'] ?? null,
            'observacoes' => $dados['observacoes'] ?? null,
        ]);

        if (array_key_exists('foto_nota', $dados) && $dados['foto_nota'] !== null) {
            $compra->foto_nota = $dados['foto_nota'];
        }

        $compra->updated_by = $usuario->id;
        $compra->save();

        return $compra;
    }
}
