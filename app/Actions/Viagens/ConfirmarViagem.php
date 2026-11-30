<?php

namespace App\Actions\Viagens;

use App\Enums\ViagemStatus;
use App\Models\User;
use App\Models\Viagem;
use App\Services\FilialAtual;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * O escritório confere uma viagem registrada pelo motorista: passa de "aguardando conferência" para "concluída"
 * e então ela entra no faturamento e na comissão. Sem valor de frete definido não confirma (use Editar).
 */
class ConfirmarViagem
{
    public function __construct(private readonly TravaDeSemana $trava, private readonly FilialAtual $filiais) {}

    public function handle(Viagem $viagem, User $usuario): Viagem
    {
        if (! $usuario->can('viagens.editar') || ! $this->filiais->podeAcessar($viagem->filial_id, $usuario)) {
            throw new AuthorizationException('Você não tem permissão para confirmar viagens.');
        }

        if ($viagem->status !== ViagemStatus::Pendente) {
            throw ValidationException::withMessages(['status' => 'Esta viagem não está aguardando conferência.']);
        }

        if (Dinheiro::comparar((string) $viagem->valor_frete, '0') <= 0) {
            throw ValidationException::withMessages(['valor_frete' => 'Defina o valor do frete (Editar) antes de confirmar a viagem.']);
        }

        $this->trava->garantirAberta($viagem->motorista_id, $viagem->data_viagem, 'data_viagem');

        $viagem->status = ViagemStatus::Concluida;
        $viagem->comissao_valor = Dinheiro::percentual((string) $viagem->valor_frete, (string) $viagem->comissao_percentual);
        $viagem->updated_by = $usuario->id;
        $viagem->save();

        return $viagem;
    }
}
