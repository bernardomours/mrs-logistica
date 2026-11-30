<?php

namespace App\Actions\Viagens;

use App\Enums\ViagemStatus;
use App\Models\Local;
use App\Models\Scopes\FilialScope;
use App\Models\User;
use App\Models\Viagem;
use App\Services\PerfilDoMotorista;
use App\Services\SugestorDeFrete;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * O motorista registra uma viagem pelo portal (RN-21). A viagem entra como "aguardando conferência": não soma no
 * faturamento nem na comissão até o escritório confirmar. Tudo que importa é decidido aqui, no servidor:
 * o motorista é o do usuário logado, o veículo é o dele, o frete vem da tarifa vigente (ou fica a definir) e a
 * comissão usa a porcentagem do cadastro dele (snapshot, RN-02).
 */
class RegistrarViagemDoMotorista
{
    public function __construct(
        private readonly PerfilDoMotorista $perfil,
        private readonly SugestorDeFrete $sugestor,
        private readonly TravaDeSemana $trava,
    ) {}

    /**
     * @param  array{data_viagem: string, origem_local_id: int, destino_local_id: int, observacoes?: ?string}  $dados
     */
    public function handle(User $usuario, array $dados): Viagem
    {
        if (! $usuario->can('portal.registrar_viagens')) {
            throw new AuthorizationException('Você não tem permissão para registrar viagens.');
        }

        $motorista = $this->perfil->motoristaDoUsuario($usuario)
            ?? throw new AuthorizationException('Seu usuário não está vinculado a um motorista.');

        if (! $motorista->ativo) {
            throw new AuthorizationException('Motorista inativo não registra viagens.');
        }

        $veiculo = $this->perfil->veiculoDoMotorista($motorista);

        if ($veiculo === null) {
            throw ValidationException::withMessages([
                'veiculo' => 'Você ainda não tem um veículo ligado ao seu cadastro. Peça ao escritório para vincular o seu caminhão.',
            ]);
        }

        $origemId = (int) $dados['origem_local_id'];
        $destinoId = (int) $dados['destino_local_id'];

        if ($origemId === $destinoId) {
            throw ValidationException::withMessages(['destino_local_id' => 'Origem e destino não podem ser iguais.']);
        }

        if (Local::query()->whereKey([$origemId, $destinoId])->where('ativo', true)->count() !== 2) {
            throw ValidationException::withMessages(['origem_local_id' => 'Escolha origem e destino da lista.']);
        }

        $data = CarbonImmutable::parse($dados['data_viagem'])->startOfDay();

        if ($data->greaterThan(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['data_viagem' => 'A data da viagem não pode ser no futuro.']);
        }

        $this->trava->garantirAberta($motorista->id, $data, 'data_viagem');

        $repetida = Viagem::withoutGlobalScope(FilialScope::class)
            ->where('motorista_id', $motorista->id)->whereDate('data_viagem', $data->toDateString())
            ->where('origem_local_id', $origemId)->where('destino_local_id', $destinoId)
            ->where('status', '!=', ViagemStatus::Cancelada->value)->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['data_viagem' => 'Você já registrou uma viagem igual nesta data.']);
        }

        $tarifa = $this->sugestor->paraRota($origemId, $destinoId, $data);
        $frete = $tarifa !== null ? (string) $tarifa->valor_frete : '0.00';
        $percentual = (string) $motorista->comissao_percentual;

        $viagem = new Viagem([
            'filial_id' => $motorista->filial_id,
            'motorista_id' => $motorista->id,
            'veiculo_id' => $veiculo->id,
            'origem_local_id' => $origemId,
            'destino_local_id' => $destinoId,
            'tarifa_rota_id' => $tarifa?->id,
            'data_viagem' => $data->toDateString(),
            'valor_frete' => $frete,
            'comissao_percentual' => $percentual,
            'comissao_valor' => Dinheiro::percentual($frete, $percentual),
            'status' => ViagemStatus::Pendente->value,
            'observacoes' => filled($dados['observacoes'] ?? null) ? trim((string) $dados['observacoes']) : null,
        ]);
        $viagem->created_by = $usuario->id;
        $viagem->save();

        return $viagem;
    }
}
