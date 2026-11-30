<?php

namespace App\Livewire\Forms;

use App\Actions\Viagens\RegistrarViagemDoMotorista;
use App\Models\Viagem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Formulário do motorista para registrar uma viagem: só data, rota e uma observação. O resto é decidido no servidor. */
class ViagemDoMotoristaForm extends FormularioBase
{
    public string $data_viagem = '';

    public string $origem_local_id = '';

    public string $destino_local_id = '';

    public string $observacoes = '';

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'data_viagem' => ['required', 'date', 'before_or_equal:today'],
            'origem_local_id' => ['required', Rule::exists('locais', 'id')],
            'destino_local_id' => ['required', Rule::exists('locais', 'id'), 'different:origem_local_id'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'data_viagem' => 'data da viagem',
            'origem_local_id' => 'origem',
            'destino_local_id' => 'destino',
            'observacoes' => 'observações',
        ];
    }

    public function registrar(): Viagem
    {
        $this->validate();

        return $this->executar(fn () => app(RegistrarViagemDoMotorista::class)->handle(Auth::user(), [
            'data_viagem' => $this->data_viagem,
            'origem_local_id' => (int) $this->origem_local_id,
            'destino_local_id' => (int) $this->destino_local_id,
            'observacoes' => $this->observacoes !== '' ? $this->observacoes : null,
        ]));
    }
}
