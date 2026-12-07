<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\ComoPortalDoMotorista;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Forms\ViagemDoMotoristaForm;
use App\Models\Local;
use App\Services\PerfilDoMotorista;
use App\Services\SugestorDeFrete;
use App\Services\TravaDeSemana;
use App\Support\Dinheiro;
use App\Support\SemanaIso;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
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

    public function mount(): void
    {
        $this->autorizarPortal();

        $this->form->data_viagem = now()->toDateString();
    }

    public function registrar(): void
    {
        $this->autorizarPortal();

        $this->form->registrar();

        $this->toastNaProximaPagina('Viagem registrada. Ela aguarda a conferência do escritório.');

        $this->redirectRoute('portal.viagens', navigate: true);
    }

    public function render(): View
    {
        $motorista = $this->motorista();
        $veiculo = app(PerfilDoMotorista::class)->veiculoDoMotorista($motorista);

        return view('livewire.portal.registrar-viagem', [
            'veiculo' => $veiculo,
            'dataMinima' => $this->dataMinima(),
            'locais' => Local::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'previa' => $this->previa((string) $motorista->comissao_percentual),
        ]);
    }

    /** Primeiro dia ainda aceito: semanas que já terminaram estão travadas (RN-24). */
    private function dataMinima(): string
    {
        $semana = SemanaIso::atual();

        if (! app(TravaDeSemana::class)->semanaEncerrada($semana->anterior()->inicio)) {
            $semana = $semana->anterior();
        }

        return $semana->inicio->toDateString();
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
