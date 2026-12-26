<?php

namespace App\Livewire\Arla;

use App\Livewire\Concerns\ComFotoDaNota;
use App\Livewire\Concerns\EmiteToast;
use App\Livewire\Forms\CompraArlaForm;
use App\Models\CompraArla;
use App\Models\Motorista;
use App\Models\Posto;
use App\Models\Veiculo;
use App\Support\Numero;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/** Compra de ARLA 32 lançada à parte do abastecimento (fora da média km/l e do acerto da semana). */
#[Layout('components.layouts.app')]
#[Title('Nova compra de ARLA')]
class Create extends Component
{
    use ComFotoDaNota, EmiteToast;

    public CompraArlaForm $form;

    public function mount(): void
    {
        Gate::authorize('create', CompraArla::class);

        $this->form->data_compra = now()->toDateString();
    }

    /** Ao escolher o veículo, sugere o motorista padrão dele (mesma filial). */
    public function updatedFormVeiculoId(): void
    {
        $veiculo = Veiculo::query()->find((int) $this->form->veiculo_id);

        if ($veiculo === null) {
            return;
        }

        $serve = $this->form->motorista_id !== ''
            && Motorista::query()->whereKey((int) $this->form->motorista_id)->where('filial_id', $veiculo->filial_id)->exists();

        if (! $serve) {
            $padrao = $veiculo->motorista_padrao_id;
            $this->form->motorista_id = $padrao !== null && Motorista::query()->ativos()->whereKey($padrao)->exists() ? (string) $padrao : '';
        }
    }

    public function updatedFormPostoId(): void
    {
        if ($this->form->posto_id !== '') {
            $this->postoNovo = null;
        }
    }

    public function salvar(): void
    {
        Gate::authorize('create', CompraArla::class);

        $this->gravarComNota(fn (?string $foto) => $this->form->criar($foto));

        $this->toastNaProximaPagina('Compra de ARLA lançada.');
        $this->redirectRoute('arla.index', navigate: true);
    }

    /** @param  callable(?string): CompraArla  $gravar */
    protected function gravarComNota(callable $gravar): CompraArla
    {
        $this->form->validate();
        $foto = $this->guardarFotoDaNota();
        $postoEscolhido = $this->form->posto_id;

        try {
            return DB::transaction(function () use ($gravar, $foto, $postoEscolhido) {
                $this->form->posto_id = (string) ($this->postoParaGravar($postoEscolhido) ?? '');

                return $gravar($foto);
            });
        } catch (Throwable $erro) {
            $this->form->posto_id = $postoEscolhido;
            $this->descartarFotoGuardada($foto);

            throw $erro;
        }
    }

    protected function autorizarFotoDaNota(): void
    {
        $this->form->compra !== null
            ? Gate::authorize('update', $this->form->compra)
            : Gate::authorize('create', CompraArla::class);
    }

    protected function aplicarNotaLida(array $dados): void
    {
        $f = $this->form;

        if ($dados['arla'] === null) {
            $this->addError('fotoNota', 'Não encontrei ARLA 32 nesta nota. Diesel se lança em Abastecimentos.');

            return;
        }

        if ($dados['data'] !== null) {
            $f->data_compra = $dados['data'];
        }

        if ($dados['chave'] !== null) {
            $f->nota_fiscal = $dados['chave'];
        }

        $f->posto_id = $this->postoDaNota($dados['posto']);

        $arla = $dados['arla'];
        $f->unidade = $arla['unidade'];
        $f->quantidade = Numero::paraCampo($arla['quantidade'], 3);
        $f->valor_unitario = Numero::paraCampo($arla['valor_unitario'], 2);
        $f->valor_total = Numero::paraCampo($arla['valor_total']);
        $f->litros_por_unidade = $arla['unidade'] === 'UN' && $arla['quantidade'] !== null && $arla['litros'] !== null && (float) $arla['quantidade'] > 0
            ? Numero::paraCampo((string) round((float) $arla['litros'] / (float) $arla['quantidade'], 3), 0)
            : '';

        if ($dados['placa'] !== null && ($veiculo = Veiculo::query()->where('placa', $dados['placa'])->where('ativo', true)->first()) !== null) {
            $f->veiculo_id = (string) $veiculo->id;
            $this->updatedFormVeiculoId();
        }

        if ($dados['combustivel'] !== null) {
            $this->addError('fotoNota', 'A nota também tem combustível: lance o diesel em Abastecimentos (lá o ARLA da nota pode ir junto).');
        }
    }

    /** @return array<string, mixed> */
    protected function opcoes(): array
    {
        $atual = $this->form->compra;
        $veiculo = $this->form->veiculo_id !== '' ? Veiculo::query()->find((int) $this->form->veiculo_id) : null;

        return [
            'veiculos' => Veiculo::query()->with('filial:id,codigo')
                ->where(fn ($q) => $q->where('ativo', true)->when($atual, fn ($c) => $c->orWhere('id', $atual->veiculo_id)))
                ->orderBy('placa')->get(['id', 'placa', 'filial_id']),
            'motoristas' => $veiculo === null ? collect() : Motorista::query()
                ->where('filial_id', $veiculo->filial_id)
                ->where(fn ($q) => $q->where('ativo', true)->when($atual, fn ($c) => $c->orWhere('id', $atual->motorista_id)))
                ->orderBy('nome')->get(['id', 'nome']),
            'postos' => Posto::query()
                ->where(fn ($q) => $q->where('ativo', true)->when($atual?->posto_id, fn ($c) => $c->orWhere('id', $atual->posto_id)))
                ->orderBy('nome')->get(['id', 'nome']),
            'leituraDisponivel' => $this->leituraDeNotaDisponivel(),
        ];
    }

    public function render(): View
    {
        return view('livewire.arla.create', $this->opcoes());
    }
}
