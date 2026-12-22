<?php

namespace App\Livewire\Portal;

use App\Actions\Viagens\RegistrarViagemDoMotorista;
use App\Livewire\Concerns\ComoPortalDoMotorista;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Forms\ViagemDoMotoristaForm;
use App\Models\Local;
use App\Models\Scopes\FilialScope;
use App\Models\Viagem;
use App\Services\PerfilDoMotorista;
use App\Services\SugestorDeFrete;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * O motorista registra uma viagem (RN-21). Escolhe data, origem e destino; o veículo é o dele e o frete vem da
 * tarifa. A viagem fica aguardando conferência do escritório.
 */
#[Layout('components.layouts.portal')]
#[Title('Registrar viagem')]
class RegistrarViagem extends Component
{
    use ComoPortalDoMotorista, EmiteToast;

    public ViagemDoMotoristaForm $form;

    /** Viagem em edição (nula ao registrar uma nova). */
    #[Locked]
    public ?int $viagemId = null;

    public function mount(?int $viagem = null): void
    {
        $this->autorizarPortal();

        if ($viagem === null) {
            $this->form->data_viagem = now()->toDateString();

            return;
        }

        $this->viagemId = $viagem;
        $this->form->preencher($this->viagemEditavel());
    }

    public function registrar(): void
    {
        $this->autorizarPortal();

        if ($this->viagemId !== null) {
            $this->form->editar($this->viagemEditavel());
            $this->toastNaProximaPagina('Viagem alterada. Aguardando conferência.');
        } else {
            $this->form->registrar();
            $this->toastNaProximaPagina('Viagem registrada. Aguardando conferência.');
        }

        $this->redirectRoute('portal.viagens', navigate: true);
    }

    public function render(): View
    {
        $motorista = $this->motorista();
        $veiculo = app(PerfilDoMotorista::class)->veiculoDoMotorista($motorista);

        return view('livewire.portal.registrar-viagem', [
            'veiculo' => $veiculo,
            'editando' => $this->viagemId !== null,
            'dataMinima' => $this->dataMinima(),
            'locais' => Local::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'previa' => $this->previa((string) $motorista->comissao_percentual),
        ]);
    }

    /** O motorista lança viagens da semana anterior e da atual. */
    private function dataMinima(): string
    {
        return app(TravaDeSemana::class)->inicioDaJanelaDoMotorista()->toDateString();
    }

    /** A viagem em edição, se ainda for do motorista e editável; senão 404. */
    private function viagemEditavel(): Viagem
    {
        $viagem = Viagem::withoutGlobalScope(FilialScope::class)->find($this->viagemId);

        abort_if($viagem === null || ! app(RegistrarViagemDoMotorista::class)->podeEditar($this->motorista(), $viagem), 404);

        return $viagem;
    }

    /**
     * Frete e comissão estimados para a rota escolhida, só para o motorista conferir antes de enviar.
     *
     * @return array{frete: ?string, comissao: ?string}|null
     */
    private function previa(string $percentual): ?array
    {
        $f = $this->form;

        if ($f->origem_local_id === '' || $f->destino_local_id === '' || $f->origem_local_id === $f->destino_local_id || ! strtotime($f->data_viagem)) {
            return null;
        }

        $tarifa = app(SugestorDeFrete::class)->paraRota((int) $f->origem_local_id, (int) $f->destino_local_id, $f->data_viagem);

        return $tarifa === null
            ? ['frete' => null, 'comissao' => null]
            : ['frete' => (string) $tarifa->valor_frete, 'comissao' => Dinheiro::percentual((string) $tarifa->valor_frete, $percentual)];
    }
}
