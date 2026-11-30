<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\ComoPortalDoMotorista;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Forms\ViagemDoMotoristaForm;
use App\Models\Local;
use App\Services\PerfilDoMotorista;
use App\Services\SugestorDeFrete;
use App\Support\Dinheiro;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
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
        abort_unless(Auth::user()->can('portal.registrar_viagens'), 403);

        $this->form->data_viagem = now()->toDateString();
    }

    public function registrar(): void
    {
        abort_unless(Auth::user()->can('portal.registrar_viagens'), 403);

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
            'locais' => Local::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'previa' => $this->previa((string) $motorista->comissao_percentual),
        ]);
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
