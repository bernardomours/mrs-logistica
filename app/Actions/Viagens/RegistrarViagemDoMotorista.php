<?php

namespace App\Actions\Viagens;

use App\Enums\ViagemStatus;
use App\Models\Local;
use App\Models\Motorista;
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
 * O motorista registra ou edita as próprias viagens pelo portal (RN-23). Só vale para a semana anterior e a atual,
 * e toda inclusão ou edição fica "aguardando conferência": não soma no faturamento até o escritório confirmar.
 * Tudo que importa é decidido aqui, no servidor: o motorista é o do usuário logado, o veículo é o dele, o frete
 * vem da tarifa vigente (ou fica a definir) e a comissão usa a porcentagem do cadastro dele (snapshot, RN-02).
 */
class RegistrarViagemDoMotorista
{
    public function __construct(
        private readonly PerfilDoMotorista $perfil,
        private readonly SugestorDeFrete $sugestor,
        private readonly TravaDeSemana $trava,
    ) {}

    /**
     * @param  array{data_viagem: string, origem_local_id: int, destino_local_id: int}  $dados
     */
    public function handle(User $usuario, array $dados): Viagem
    {
        $motorista = $this->motoristaAtivo($usuario);

        $veiculo = $this->perfil->veiculoDoMotorista($motorista);

        if ($veiculo === null) {
            throw ValidationException::withMessages([
                'veiculo' => 'Você ainda não tem um veículo ligado ao seu cadastro. Peça ao escritório para vincular o seu caminhão.',
            ]);
        }

        [$data, $origemId, $destinoId] = $this->validar($motorista, $dados);

        $viagem = new Viagem([
            'filial_id' => $motorista->filial_id,
            'motorista_id' => $motorista->id,
            'veiculo_id' => $veiculo->id,
            'status' => ViagemStatus::Pendente->value,
        ]);
        $this->aplicarRota($viagem, $motorista, $data, $origemId, $destinoId);
        $viagem->created_by = $usuario->id;
        $viagem->save();

        return $viagem;
    }

    /**
     * Edita uma viagem do próprio motorista. Ela volta para "aguardando conferência".
     *
     * @param  array{data_viagem: string, origem_local_id: int, destino_local_id: int}  $dados
     */
    public function editar(User $usuario, Viagem $viagem, array $dados): Viagem
    {
        $motorista = $this->motoristaAtivo($usuario);

        if (! $this->podeEditar($motorista, $viagem)) {
            throw new AuthorizationException('Esta viagem não pode mais ser editada.');
        }

        [$data, $origemId, $destinoId] = $this->validar($motorista, $dados, $viagem->id);

        $mudouRota = $data->toDateString() !== $viagem->data_viagem->toDateString()
            || $origemId !== $viagem->origem_local_id || $destinoId !== $viagem->destino_local_id;

        if ($mudouRota) {
            $this->aplicarRota($viagem, $motorista, $data, $origemId, $destinoId);
        }

        $viagem->status = ViagemStatus::Pendente;
        $viagem->updated_by = $usuario->id;
        $viagem->save();

        return $viagem;
    }

    /** A viagem é do motorista, não foi cancelada, está na semana anterior ou na atual e a semana não foi fechada. */
    public function podeEditar(Motorista $motorista, Viagem $viagem): bool
    {
        return $viagem->motorista_id === $motorista->id
            && $viagem->status !== ViagemStatus::Cancelada
            && $this->trava->dentroDaJanelaDoMotorista($viagem->data_viagem)
            && ! $this->trava->semanaFechada($motorista->id, $viagem->data_viagem);
    }

    private function motoristaAtivo(User $usuario): Motorista
    {
        $motorista = $this->perfil->motoristaDoUsuario($usuario)
            ?? throw new AuthorizationException('Seu usuário não está vinculado a um motorista.');

        if (! $motorista->ativo) {
            throw new AuthorizationException('Motorista inativo não registra viagens.');
        }

        return $motorista;
    }

    /**
     * @param  array{data_viagem: string, origem_local_id: int, destino_local_id: int}  $dados
     * @return array{0: CarbonImmutable, 1: int, 2: int}
     */
    private function validar(Motorista $motorista, array $dados, ?int $ignorarId = null): array
    {
        $origemId = (int) $dados['origem_local_id'];
        $destinoId = (int) $dados['destino_local_id'];

        if ($origemId === $destinoId) {
            throw ValidationException::withMessages(['destino_local_id' => 'Origem e destino não podem ser iguais.']);
        }

        if (Local::query()->whereKey([$origemId, $destinoId])->where('ativo', true)->count() !== 2) {
            throw ValidationException::withMessages(['origem_local_id' => 'Escolha origem e destino da lista.']);
        }

        $data = CarbonImmutable::parse($dados['data_viagem'])->startOfDay();

        $this->trava->garantirJanelaDoMotorista($data, 'data_viagem');
        $this->trava->garantirAberta($motorista->id, $data, 'data_viagem');

        $repetida = Viagem::withoutGlobalScope(FilialScope::class)
            ->where('motorista_id', $motorista->id)->whereDate('data_viagem', $data->toDateString())
            ->where('origem_local_id', $origemId)->where('destino_local_id', $destinoId)
            ->where('status', '!=', ViagemStatus::Cancelada->value)
            ->when($ignorarId !== null, fn ($q) => $q->whereKeyNot($ignorarId))
            ->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['data_viagem' => 'Você já registrou uma viagem igual nesta data.']);
        }

        return [$data, $origemId, $destinoId];
    }

    private function aplicarRota(Viagem $viagem, Motorista $motorista, CarbonImmutable $data, int $origemId, int $destinoId): void
    {
        $tarifa = $this->sugestor->paraRota($origemId, $destinoId, $data);
        $frete = $tarifa !== null ? (string) $tarifa->valor_frete : '0.00';
        $percentual = (string) $motorista->comissao_percentual;

        $viagem->fill([
            'origem_local_id' => $origemId,
            'destino_local_id' => $destinoId,
            'tarifa_rota_id' => $tarifa?->id,
            'data_viagem' => $data->toDateString(),
            'valor_frete' => $frete,
            'comissao_percentual' => $percentual,
            'comissao_valor' => Dinheiro::percentual($frete, $percentual),
        ]);
    }
}
