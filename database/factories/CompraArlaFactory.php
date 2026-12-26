<?php

namespace Database\Factories;

use App\Models\CompraArla;
use App\Models\Filial;
use App\Models\Motorista;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cria motorista e veículo na MESMA filial (RN-19).
 *
 * @extends Factory<CompraArla>
 */
class CompraArlaFactory extends Factory
{
    protected $model = CompraArla::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $filial = Filial::factory()->create();

        return [
            'filial_id' => $filial->id,
            'veiculo_id' => Veiculo::factory()->for($filial),
            'motorista_id' => Motorista::factory()->for($filial),
            'posto_id' => null,
            'data_compra' => '2026-12-22',
            'quantidade' => '2.000',
            'unidade' => 'UN',
            'litros' => '40.000',
            'valor_unitario' => '93.000',
            'valor_total' => '186.00',
            'created_by' => User::factory(),
        ];
    }

    public function daFilial(Filial $filial): static
    {
        return $this->state(fn () => [
            'filial_id' => $filial->id,
            'veiculo_id' => Veiculo::factory()->for($filial),
            'motorista_id' => Motorista::factory()->for($filial),
        ]);
    }
}
