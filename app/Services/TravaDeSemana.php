<?php

namespace App\Services;

use App\Enums\ViagemStatus;
use App\Models\Abastecimento;
use App\Models\FechamentoSemanal;
use App\Models\Scopes\FilialScope;
use App\Models\User;
use App\Models\Viagem;
use App\Support\SemanaIso;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;

/**
 * RN-11: semana fechada (ou paga) de um motorista trava os lançamentos dele naquela semana.
 * Consultada pelas Policies (para esconder botões) e pelas Actions (defesa em profundidade).
 * O resultado fica em memória durante a requisição; `FechamentoSemanal` o descarta ao salvar/excluir.
 */
class TravaDeSemana
{
    /** @var array<string, bool> */
    private array $fechadas = [];

    public function semanaFechada(int $motoristaId, DateTimeInterface|string $data): bool
    {
        $semana = SemanaIso::deData($data);
        $chave = $motoristaId.'|'.$semana->chave();

        return $this->fechadas[$chave] ??= FechamentoSemanal::withoutGlobalScope(FilialScope::class)
            ->where('motorista_id', $motoristaId)->daSemana($semana)->exists();
    }

    /** Recusa a operação se a semana da data estiver fechada para o motorista. */
    public function garantirAberta(int $motoristaId, DateTimeInterface|string $data, string $campo): void
    {
        if ($this->semanaFechada($motoristaId, $data)) {
            $semana = SemanaIso::deData($data);

            throw ValidationException::withMessages([
                $campo => "A semana {$semana->semana}/{$semana->ano} deste motorista está fechada. Reabra o fechamento para alterar lançamentos.",
            ]);
        }
    }

    /**
     * Trava automática por data: depois que a semana termina (domingo + `frota.travar_semana_apos_dias`),
     * as viagens dela não mudam mais, nem de valor nem de situação, sem precisar fechar o acerto.
     */
    public function semanaEncerrada(DateTimeInterface|string $data): bool
    {
        $limite = SemanaIso::deData($data)->fim->addDays((int) config('frota.travar_semana_apos_dias', 0));

        return CarbonImmutable::now()->startOfDay()->greaterThan($limite);
    }

    /** Quem pode reabrir fechamentos (administrador) também corrige semanas travadas por data. */
    public function podeAlterarSemanaEncerrada(User $usuario): bool
    {
        return $usuario->can('fechamentos.reabrir');
    }

    /**
     * Viagem concluída ou cancelada de semana encerrada. As ainda não conferidas (pendentes, planejadas, em trânsito)
     * não entram: precisam poder ser confirmadas ou canceladas para a semana ser fechada.
     */
    public function viagemTravadaPorData(Viagem $viagem): bool
    {
        return in_array($viagem->status, [ViagemStatus::Concluida, ViagemStatus::Cancelada], true)
            && $this->semanaEncerrada($viagem->data_viagem);
    }

    /** Recusa criar ou mover uma viagem para uma semana que já terminou (exceto administrador). */
    public function garantirDataLivre(User $usuario, DateTimeInterface|string $data, string $campo): void
    {
        if ($this->semanaEncerrada($data) && ! $this->podeAlterarSemanaEncerrada($usuario)) {
            throw $this->recusaPorData($data, $campo);
        }
    }

    /** Recusa alterar, cancelar ou excluir uma viagem já conferida de semana encerrada (exceto administrador). */
    public function garantirViagemEditavel(User $usuario, Viagem $viagem, string $campo = 'data_viagem'): void
    {
        if ($this->viagemTravadaPorData($viagem) && ! $this->podeAlterarSemanaEncerrada($usuario)) {
            throw $this->recusaPorData($viagem->data_viagem, $campo);
        }
    }

    /** Primeiro dia em que o motorista ainda registra ou edita viagens: a segunda-feira da semana anterior. */
    public function inicioDaJanelaDoMotorista(): CarbonImmutable
    {
        return SemanaIso::atual()->anterior()->inicio;
    }

    /** A data está na semana anterior ou na atual, sem passar de hoje? */
    public function dentroDaJanelaDoMotorista(DateTimeInterface|string $data): bool
    {
        $dia = CarbonImmutable::parse($data)->startOfDay();

        return ! $dia->lessThan($this->inicioDaJanelaDoMotorista()) && ! $dia->greaterThan(CarbonImmutable::today());
    }

    /** O motorista só registra ou edita viagens da semana anterior e da atual. */
    public function garantirJanelaDoMotorista(DateTimeInterface|string $data, string $campo): void
    {
        if (CarbonImmutable::parse($data)->startOfDay()->greaterThan(CarbonImmutable::today())) {
            throw ValidationException::withMessages([$campo => 'A data da viagem não pode ser no futuro.']);
        }

        if (! $this->dentroDaJanelaDoMotorista($data)) {
            throw ValidationException::withMessages([$campo => 'Só é possível lançar viagens da semana anterior ou da atual.']);
        }
    }

    private function recusaPorData(DateTimeInterface|string $data, string $campo): ValidationException
    {
        $semana = SemanaIso::deData($data);

        return ValidationException::withMessages([
            $campo => "A semana {$semana->semana}/{$semana->ano} já terminou e está travada. Só um administrador altera viagens dela.",
        ]);
    }

    /**
     * Inserir, mover ou excluir um abastecimento muda o km inicial e a média do abastecimento seguinte do
     * veículo (cadeia de hodômetro, RN-07). Se esse seguinte está em semana fechada, a operação é recusada.
     */
    public function garantirSucessorLivre(int $veiculoId, string $odometro, ?int $ignorarId = null): void
    {
        $sucessor = Abastecimento::withoutGlobalScope(FilialScope::class)
            ->where('veiculo_id', $veiculoId)->where('odometro_km', '>', $odometro)
            ->when($ignorarId !== null, fn ($q) => $q->whereKeyNot($ignorarId))
            ->orderBy('odometro_km')->first(['id', 'motorista_id', 'data_abastecimento']);

        if ($sucessor !== null && $this->semanaFechada($sucessor->motorista_id, $sucessor->data_abastecimento)) {
            throw ValidationException::withMessages([
                'odometro_km' => 'Este lançamento alteraria o km e a média de um abastecimento de uma semana já fechada. Reabra esse fechamento primeiro.',
            ]);
        }
    }

    public function esquecer(): void
    {
        $this->fechadas = [];
    }
}
