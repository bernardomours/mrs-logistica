<?php

namespace App\Services;

use App\Enums\ViagemStatus;
use App\Models\Filial;
use App\Models\Motorista;
use App\Models\Scopes\FilialScope;
use App\Models\Viagem;
use App\Support\Dinheiro;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Números da Visão geral. "Faturamento" aqui é a soma das comissões das viagens concluídas (o mesmo valor que o
 * motorista vê como faturamento no portal). Viagens pendentes, planejadas ou em trânsito não somam (RN-03).
 *
 * As consultas não dependem da filial escolhida no menu: usam só as filiais que o usuário acessa (RN-18).
 */
class VisaoGeral
{
    public function __construct(private readonly FilialAtual $filiais) {}

    /**
     * Um item por filial acessível e ativa, do maior faturamento para o menor.
     *
     * @return Collection<int, array{filial: Filial, faturamento: string, viagens: int, motoristas: int, participacao: float}>
     */
    public function porFilial(CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        $permitidas = $this->filiais->permitidas();

        $filiais = Filial::query()->ativas()
            ->when($permitidas !== null, fn (Builder $q) => $q->whereKey($permitidas))
            ->orderBy('nome')->get();

        $totais = $this->viagensConcluidas($de, $ate)
            ->whereIn('filial_id', $filiais->modelKeys())
            ->groupBy('filial_id')
            ->selectRaw('filial_id, count(*) as qtd, coalesce(sum(comissao_valor), 0) as faturamento')
            ->toBase()->get()->keyBy('filial_id');

        $motoristas = Motorista::withoutGlobalScope(FilialScope::class)->where('ativo', true)
            ->whereIn('filial_id', $filiais->modelKeys())
            ->groupBy('filial_id')->selectRaw('filial_id, count(*) as qtd')
            ->toBase()->pluck('qtd', 'filial_id');

        $geral = Dinheiro::total($totais->pluck('faturamento')->map(fn ($v) => (string) $v)->all());

        return $filiais->map(function (Filial $filial) use ($totais, $motoristas, $geral) {
            $faturamento = Dinheiro::total([(string) ($totais[$filial->id]->faturamento ?? '0')]);

            return [
                'filial' => $filial,
                'faturamento' => $faturamento,
                'viagens' => (int) ($totais[$filial->id]->qtd ?? 0),
                'motoristas' => (int) ($motoristas[$filial->id] ?? 0),
                'participacao' => bccomp($geral, '0', 2) > 0 ? round((float) $faturamento / (float) $geral * 100, 1) : 0.0,
            ];
        })->sortByDesc(fn (array $item) => (float) $item['faturamento'])->values();
    }

    /**
     * Um item por motorista da filial (ativos, ou com viagem no período), do maior faturamento para o menor.
     *
     * @return Collection<int, array{motorista: Motorista, faturamento: string, viagens: int, pendentes: int}>
     */
    public function porMotorista(Filial $filial, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        $doPeriodo = fn (): Builder => Viagem::withoutGlobalScope(FilialScope::class)
            ->where('filial_id', $filial->id)
            ->whereDate('data_viagem', '>=', $de->toDateString())
            ->whereDate('data_viagem', '<=', $ate->toDateString());

        $concluidas = $doPeriodo()->where('status', ViagemStatus::Concluida->value)
            ->groupBy('motorista_id')
            ->selectRaw('motorista_id, count(*) as qtd, coalesce(sum(comissao_valor), 0) as faturamento')
            ->toBase()->get()->keyBy('motorista_id');

        $pendentes = $doPeriodo()->whereIn('status', array_map(fn (ViagemStatus $s) => $s->value, ViagemStatus::emAberto()))
            ->groupBy('motorista_id')->selectRaw('motorista_id, count(*) as qtd')
            ->toBase()->pluck('qtd', 'motorista_id');

        $comMovimento = $concluidas->keys()->merge($pendentes->keys())->unique()->all();

        return Motorista::withoutGlobalScope(FilialScope::class)
            ->where('filial_id', $filial->id)
            ->where(fn (Builder $q) => $q->where('ativo', true)->orWhereKey($comMovimento))
            ->orderBy('nome')->get()
            ->map(fn (Motorista $motorista) => [
                'motorista' => $motorista,
                'faturamento' => Dinheiro::total([(string) ($concluidas[$motorista->id]->faturamento ?? '0')]),
                'viagens' => (int) ($concluidas[$motorista->id]->qtd ?? 0),
                'pendentes' => (int) ($pendentes[$motorista->id] ?? 0),
            ])
            ->sortByDesc(fn (array $item) => (float) $item['faturamento'])->values();
    }

    /**
     * Viagens de um motorista da filial no período (sem as canceladas), da mais recente para a mais antiga.
     *
     * @return Collection<int, Viagem>
     */
    public function viagensDoMotorista(Filial $filial, int $motoristaId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return Viagem::withoutGlobalScope(FilialScope::class)
            ->with(['origem:id,nome', 'destino:id,nome'])
            ->where('filial_id', $filial->id)->where('motorista_id', $motoristaId)
            ->where('status', '!=', ViagemStatus::Cancelada->value)
            ->whereDate('data_viagem', '>=', $de->toDateString())
            ->whereDate('data_viagem', '<=', $ate->toDateString())
            ->orderByDesc('data_viagem')->orderByDesc('id')->get();
    }

    private function viagensConcluidas(CarbonImmutable $de, CarbonImmutable $ate): Builder
    {
        return Viagem::withoutGlobalScope(FilialScope::class)
            ->where('status', ViagemStatus::Concluida->value)
            ->whereDate('data_viagem', '>=', $de->toDateString())
            ->whereDate('data_viagem', '<=', $ate->toDateString());
    }
}
