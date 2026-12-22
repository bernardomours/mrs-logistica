<?php

namespace App\Livewire\Forms;

use App\Actions\Viagens\RegistrarViagemDoMotorista;
use App\Models\Viagem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Formulário do motorista para registrar uma viagem: só data e rota. O resto é decidido no servidor. */
class ViagemDoMotoristaForm extends FormularioBase
{
    public string $data_viagem = '';

    public string $origem_local_id = '';

    public string $destino_local_id = '';

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'data_viagem' => ['required', 'date', 'before_or_equal:today'],
            'origem_local_id' => ['required', Rule::exists('locais', 'id')],
            'destino_local_id' => ['required', Rule::exists('locais', 'id'), 'different:origem_local_id'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'data_viagem' => 'data da viagem',
            'origem_local_id' => 'origem',
            'destino_local_id' => 'destino',
        ];
    }

    public function preencher(Viagem $viagem): void
    {
        $this->data_viagem = $viagem->data_viagem->toDateString();
        $this->origem_local_id = (string) $viagem->origem_local_id;
        $this->destino_local_id = (string) $viagem->destino_local_id;
    }

    public function editar(Viagem $viagem): Viagem
    {
        $this->validate();

        return $this->executar(fn () => app(RegistrarViagemDoMotorista::class)->editar(Auth::user(), $viagem, $this->dados()));
    }

    public function registrar(): Viagem
    {
        $this->validate();

        return $this->executar(fn () => app(RegistrarViagemDoMotorista::class)->handle(Auth::user(), $this->dados()));
    }

    /** @return array{data_viagem: string, origem_local_id: int, destino_local_id: int} */
    private function dados(): array
    {
        return [
            'data_viagem' => $this->data_viagem,
            'origem_local_id' => (int) $this->origem_local_id,
            'destino_local_id' => (int) $this->destino_local_id,
        ];
    }
}
