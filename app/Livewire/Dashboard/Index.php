<?php

namespace App\Livewire\Dashboard;

use App\Services\AlertasDePreventiva;
use App\Services\FilialAtual;
use App\Services\Indicadores;
use App\Services\Relatorios\Inconsistencias;
use App\Services\VisaoGeral;
use App\Support\Dinheiro;
use App\Support\PeriodoRelatorio;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Visão geral: um card por filial com o faturamento do período (soma das comissões das viagens concluídas).
 * Clicar num card abre a filial. Quem acessa uma única filial (perfil Filial) vai direto para ela.
 */
#[Layout('components.layouts.app')]
#[Title('Visão geral')]
class Index extends Component
{
    /** Chave de `PeriodoRelatorio::atalhosDoDashboard()`; sem escolha (ou inválida) vale o mês atual. */
    #[Url(history: true)]
    public string $periodo = '';

    public function mount(FilialAtual $filiais): void
    {
        $usuario = Auth::user();

        // Motorista não usa o painel administrativo: vai direto para o portal (RN-21).
        if ($usuario->hasRole('motorista')) {
            $this->redirectRoute('portal.dashboard');

            return;
        }

        $permitidas = $filiais->permitidas();

        if ($usuario->can('dashboard.ver') && is_array($permitidas) && count($permitidas) === 1) {
            $this->redirectRoute('dashboard.filial', ['filial' => $permitidas[0]]);

            return;
        }

        $this->periodo = $this->periodoValido();
    }

    private function periodoValido(): string
    {
        return array_key_exists($this->periodo, PeriodoRelatorio::atalhosDoDashboard())
            ? $this->periodo
            : PeriodoRelatorio::chaveDoMes(now()->month);
    }

    public function render(): View
    {
        $usuario = Auth::user();

        if (! $usuario->can('dashboard.ver')) {
            return view('livewire.dashboard.index', ['completo' => false]);
        }

        $periodo = PeriodoRelatorio::deAtalho($this->periodoValido());
        $filiais = app(VisaoGeral::class)->porFilial($periodo->inicio, $periodo->fim);
        $indicadores = app(Indicadores::class);

        return view('livewire.dashboard.index', [
            'completo' => true,
            'saudacao' => $this->saudacao(),
            'primeiroNome' => strtok(trim($usuario->name), ' '),
            'periodoEscolhido' => $periodo,
            'atalhos' => PeriodoRelatorio::atalhosDoDashboard(),
            'parcial' => $indicadores->emAndamento($periodo),
            'filiais' => $filiais,
            'total' => Dinheiro::total($filiais->pluck('faturamento')->all()),
            'totalViagens' => $filiais->sum('viagens'),
            'preventivas' => $usuario->can('manutencoes.ver') ? app(AlertasDePreventiva::class)->handle() : collect(),
            'inconsistencias' => $usuario->can('relatorios.ver') ? app(Inconsistencias::class)->linhas($periodo)->count() : null,
            'aguardandoConferencia' => $usuario->can('viagens.ver') ? $indicadores->viagensAguardandoConferencia() : 0,
            'semanasPendentes' => $usuario->can('fechamentos.ver') ? $indicadores->semanasSemFechamento() : null,
        ]);
    }

    private function saudacao(): string
    {
        $hora = (int) now()->format('G');

        return match (true) {
            $hora < 12 => 'Bom dia',
            $hora < 18 => 'Boa tarde',
            default => 'Boa noite',
        };
    }
}
