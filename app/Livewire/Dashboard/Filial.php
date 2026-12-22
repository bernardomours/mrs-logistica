<?php

namespace App\Livewire\Dashboard;

use App\Models\Filial as FilialModel;
use App\Models\Motorista;
use App\Models\Scopes\FilialScope;
use App\Services\FilialAtual;
use App\Services\VisaoGeral;
use App\Support\Dinheiro;
use App\Support\SemanaIso;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Visão geral de uma filial na semana escolhida: um card por motorista com o faturamento (soma das comissões das
 * viagens concluídas). Filtro por motorista mostra as viagens dele na semana.
 */
#[Layout('components.layouts.app')]
#[Title('Visão geral da filial')]
class Filial extends Component
{
    #[Locked]
    public int $filialId;

    /** Semana ISO no formato 2026-W51; inválida ou futura vira a atual. */
    #[Url(history: true)]
    public string $semana = '';

    /** Id do motorista do filtro ('' = todos). */
    #[Url(history: true)]
    public string $motorista = '';

    public function mount(FilialModel $filial): void
    {
        abort_unless(Auth::user()->can('dashboard.ver'), 403);
        abort_unless(app(FilialAtual::class)->podeAcessar($filial->id), 404);

        $this->filialId = $filial->id;
        $this->semana = $this->semanaValida()->chave();
    }

    public function irParaSemana(string $direcao): void
    {
        $atual = $this->semanaValida();
        $nova = $direcao === 'anterior' ? $atual->anterior() : $atual->proxima();

        if ($nova->inicio->lessThanOrEqualTo(now())) {
            $this->semana = $nova->chave();
        }
    }

    public function filtrarMotorista(int $id): void
    {
        $this->motorista = (string) $id;
    }

    private function semanaValida(): SemanaIso
    {
        $semana = SemanaIso::daChave($this->semana);

        return $semana === null || $semana->inicio->greaterThan(now()) ? SemanaIso::atual() : $semana;
    }

    public function render(): View
    {
        $filial = FilialModel::query()->findOrFail($this->filialId);
        $semana = $this->semanaValida();
        $visao = app(VisaoGeral::class);
        $motoristas = $visao->porMotorista($filial, $semana->inicio, $semana->fim);

        $escolhido = $this->motorista !== '' ? $motoristas->first(fn (array $m) => (string) $m['motorista']->id === $this->motorista) : null;

        $opcoesDeSemana = collect(range(0, 25))->map(fn (int $i) => SemanaIso::atual()->inicio->subWeeks($i))
            ->map(fn ($inicio) => SemanaIso::deData($inicio));

        if ($opcoesDeSemana->doesntContain(fn (SemanaIso $s) => $s->chave() === $semana->chave())) {
            $opcoesDeSemana->push($semana);
        }

        return view('livewire.dashboard.filial', [
            'filial' => $filial,
            'semanaAtual' => $semana,
            'ehSemanaAtual' => $semana->chave() === SemanaIso::atual()->chave(),
            'opcoesDeSemana' => $opcoesDeSemana,
            'motoristas' => $motoristas,
            'listaDeMotoristas' => Motorista::withoutGlobalScope(FilialScope::class)->where('filial_id', $filial->id)->orderBy('nome')->get(['id', 'nome']),
            'escolhido' => $escolhido,
            'viagens' => $escolhido ? $visao->viagensDoMotorista($filial, $escolhido['motorista']->id, $semana->inicio, $semana->fim) : collect(),
            'total' => Dinheiro::total($motoristas->pluck('faturamento')->all()),
            'totalViagens' => $motoristas->sum('viagens'),
            'totalPendentes' => $motoristas->sum('pendentes'),
            'voltarParaGeral' => app(FilialAtual::class)->permitidas() === null || count(app(FilialAtual::class)->permitidas()) > 1,
        ]);
    }
}
