<?php

namespace App\Livewire\Arla;

use App\Actions\Arla\ExcluirCompraArla;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Concerns\WithFiltros;
use App\Livewire\Concerns\WithOrdenacao;
use App\Models\CompraArla;
use App\Models\Veiculo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Compras de ARLA 32: custo do veículo, fora da média km/l e do acerto da semana. */
#[Layout('components.layouts.app')]
#[Title('ARLA 32')]
class Index extends Component
{
    use EmiteToast, WithFiltros, WithOrdenacao;

    #[Url(history: true)]
    public string $veiculo = '';

    #[Url(history: true)]
    public string $de = '';

    #[Url(history: true)]
    public string $ate = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', CompraArla::class);
    }

    protected function filtrosPadrao(): array
    {
        return ['busca' => '', 'veiculo' => '', 'de' => '', 'ate' => ''];
    }

    protected function colunasOrdenaveis(): array
    {
        return ['data_compra', 'litros', 'valor_total'];
    }

    protected function ordenacaoPadrao(): string
    {
        return 'data_compra';
    }

    public function updatedVeiculo(): void
    {
        $this->resetPage();
    }

    public function updatedDe(): void
    {
        $this->resetPage();
    }

    public function updatedAte(): void
    {
        $this->resetPage();
    }

    public function excluir(int $id): void
    {
        $compra = CompraArla::query()->findOrFail($id);

        Gate::authorize('delete', $compra);

        app(ExcluirCompraArla::class)->handle($compra, Auth::user());

        $this->toast('Compra de ARLA excluída.');
    }

    private function consulta(): Builder
    {
        return CompraArla::query()
            ->when($this->busca !== '', function (Builder $q) {
                $termo = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($this->busca)).'%';

                $q->where(fn (Builder $b) => $b
                    ->whereHas('veiculo', fn ($v) => $v->where('placa', 'like', $termo))
                    ->orWhereHas('motorista', fn ($m) => $m->where('nome', 'like', $termo))
                    ->orWhereHas('posto', fn ($p) => $p->where('nome', 'like', $termo))
                    ->orWhere('nota_fiscal', 'like', $termo));
            })
            ->when($this->veiculo !== '', fn (Builder $q) => $q->where('veiculo_id', (int) $this->veiculo))
            ->when($this->de !== '', fn (Builder $q) => $q->whereDate('data_compra', '>=', $this->de))
            ->when($this->ate !== '', fn (Builder $q) => $q->whereDate('data_compra', '<=', $this->ate));
    }

    public function render(): View
    {
        $consulta = $this->consulta();

        $totais = (clone $consulta)
            ->selectRaw('count(*) as quantidade, coalesce(sum(litros), 0) as litros, coalesce(sum(valor_total), 0) as valor')
            ->toBase()->first();

        return view('livewire.arla.index', [
            'compras' => $consulta
                ->with(['veiculo:id,placa', 'motorista:id,nome', 'posto:id,nome'])
                ->orderBy($this->colunaAtual(), $this->ordenarPor === '' ? 'desc' : $this->direcaoAtual())
                ->orderByDesc('id')
                ->paginate(15),
            'totais' => $totais,
            'veiculos' => Veiculo::query()->orderBy('placa')->get(['id', 'placa']),
        ]);
    }
}
