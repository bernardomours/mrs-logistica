<?php

namespace App\Livewire\Dashboard;

use App\Services\AlertasDePreventiva;
use App\Services\FilialAtual;
use App\Services\Indicadores;
use App\Services\Relatorios\ConsumoPorVeiculo;
use App\Services\Relatorios\FaturamentoPorRota;
use App\Services\Relatorios\Inconsistencias;
use App\Support\PeriodoRelatorio;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard')]
class Index extends Component
{
    /** Chave de `PeriodoRelatorio::atalhosDoDashboard()`; sem escolha (ou inválida) vale o mês atual. */
    #[Url(history: true)]
    public string $periodo = '';

    /** Filial do filtro: id ou "todas". É a mesma filial ativa do seletor do menu (RN-18). */
    public string $filial = 'todas';

    public function mount(FilialAtual $filiais): void
    {
        // Motorista não usa o painel administrativo: vai direto para o portal (RN-21).
        if (Auth::user()->hasRole('motorista')) {
            $this->redirectRoute('portal.dashboard');

            return;
        }

        $this->filial = (string) ($filiais->selecionada() ?? 'todas');
        $this->periodo = $this->periodoValido();
    }

    private function periodoValido(): string
    {
        return array_key_exists($this->periodo, PeriodoRelatorio::atalhosDoDashboard())
            ? $this->periodo
            : PeriodoRelatorio::chaveDoMes(now()->month);
    }

    /**
     * Trocar a filial aqui troca a filial ativa do sistema inteiro (a mesma do menu lateral), sempre
     * dentro das filiais que o usuário acessa. A página recarrega para todos os componentes respeitarem o escopo.
     */
    public function updatedFilial(string $valor, FilialAtual $filiais): void
    {
        $filiais->selecionar($valor === 'todas' ? null : (int) $valor);

        $this->js('window.location.reload()');
    }

    public function render(): View
    {
        $usuario = Auth::user();

        if (! $usuario->can('dashboard.ver')) {
            return view('livewire.dashboard.index', ['completo' => false]);
        }

        $periodo = PeriodoRelatorio::deAtalho($this->periodoValido());
        $indicadores = app(Indicadores::class);
        $filiais = app(FilialAtual::class);
        $disponiveis = $filiais->disponiveis();

        return view('livewire.dashboard.index', [
            'completo' => true,
            'filiaisDisponiveis' => $disponiveis,
            'podeVerTodas' => $filiais->permitidas() === null || $disponiveis->count() > 1,
            'filialAtual' => $filiais->selecionada() !== null ? $disponiveis->firstWhere('id', $filiais->selecionada()) : null,
            'periodoEscolhido' => $periodo,
            'atalhos' => PeriodoRelatorio::atalhosDoDashboard(),
            'parcial' => $indicadores->emAndamento($periodo),
            'kpis' => $indicadores->paraPeriodo($periodo),
            'topRotas' => $usuario->can('viagens.ver_valores') ? app(FaturamentoPorRota::class)->linhas($periodo)->take(5) : collect(),
            'consumo' => $usuario->can('abastecimentos.ver') ? app(ConsumoPorVeiculo::class)->linhas($periodo)->sortByDesc(fn ($l) => (float) $l['litros'])->take(5)->values() : collect(),
            'preventivas' => $usuario->can('manutencoes.ver') ? app(AlertasDePreventiva::class)->handle() : collect(),
            'inconsistencias' => $usuario->can('relatorios.ver') ? app(Inconsistencias::class)->linhas($periodo)->count() : null,
            'aguardandoConferencia' => $usuario->can('viagens.ver') ? $indicadores->viagensAguardandoConferencia() : 0,
            'semanasPendentes' => $usuario->can('fechamentos.ver') ? $indicadores->semanasSemFechamento() : null,
        ]);
    }
}
