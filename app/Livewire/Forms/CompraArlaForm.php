<?php

namespace App\Livewire\Forms;

use App\Actions\Arla\AtualizarCompraArla;
use App\Actions\Arla\CriarCompraArla;
use App\Models\CompraArla;
use App\Support\Numero;
use App\Support\Texto;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompraArlaForm extends FormularioBase
{
    public ?CompraArla $compra = null;

    public string $veiculo_id = '';

    public string $motorista_id = '';

    public string $posto_id = '';

    public string $data_compra = '';

    public string $quantidade = '';

    public string $unidade = 'UN';

    public string $litros_por_unidade = '';

    public string $valor_unitario = '';

    public string $valor_total = '';

    public string $nota_fiscal = '';

    public string $observacoes = '';

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'veiculo_id' => ['required', Rule::exists('veiculos', 'id')],
            'motorista_id' => ['required', Rule::exists('motoristas', 'id')],
            'posto_id' => ['nullable', Rule::exists('postos', 'id')],
            'data_compra' => ['required', 'date', 'before_or_equal:today'],
            'quantidade' => ['required', 'string', 'max:20'],
            'unidade' => ['required', Rule::in(['UN', 'L'])],
            'litros_por_unidade' => ['nullable', 'string', 'max:10'],
            'valor_unitario' => ['nullable', 'string', 'max:20'],
            'valor_total' => ['nullable', 'string', 'max:20'],
            'nota_fiscal' => ['nullable', 'string', 'max:60', fn (string $a, mixed $v, Closure $falha) => mb_strlen((string) Texto::notaFiscal((string) $v)) > 50 ? $falha('A nota fiscal pode ter até 50 caracteres.') : null],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'veiculo_id' => 'veículo',
            'motorista_id' => 'motorista',
            'posto_id' => 'posto',
            'data_compra' => 'data da compra',
            'valor_unitario' => 'valor unitário',
            'valor_total' => 'valor total',
            'litros_por_unidade' => 'litros por galão',
            'nota_fiscal' => 'nota fiscal',
            'observacoes' => 'observações',
        ];
    }

    public function preencher(CompraArla $compra): void
    {
        $this->compra = $compra;
        $this->veiculo_id = (string) $compra->veiculo_id;
        $this->motorista_id = (string) $compra->motorista_id;
        $this->posto_id = (string) $compra->posto_id;
        $this->data_compra = $compra->data_compra->toDateString();
        $this->quantidade = Numero::paraCampo($compra->quantidade, 3);
        $this->unidade = $compra->unidade;
        $this->litros_por_unidade = $compra->unidade === 'UN' && (float) $compra->quantidade > 0
            ? Numero::paraCampo((string) round((float) $compra->litros / (float) $compra->quantidade, 3), 0)
            : '';
        $this->valor_unitario = Numero::paraCampo($compra->valor_unitario, 2);
        $this->valor_total = Numero::paraCampo($compra->valor_total);
        $this->nota_fiscal = (string) $compra->nota_fiscal;
        $this->observacoes = (string) $compra->observacoes;
    }

    public function criar(?string $fotoNota = null): CompraArla
    {
        $this->validate();

        return $this->executar(fn () => app(CriarCompraArla::class)->handle($this->dados() + ['foto_nota' => $fotoNota], Auth::user()));
    }

    public function atualizar(?string $fotoNota = null): CompraArla
    {
        $this->validate();

        return $this->executar(fn () => app(AtualizarCompraArla::class)->handle($this->compra, $this->dados() + ['foto_nota' => $fotoNota], Auth::user()));
    }

    /** @return array<string, mixed> */
    private function dados(): array
    {
        return [
            'veiculo_id' => (int) $this->veiculo_id,
            'motorista_id' => (int) $this->motorista_id,
            'posto_id' => $this->posto_id !== '' ? (int) $this->posto_id : null,
            'data_compra' => $this->data_compra,
            'quantidade' => Numero::paraDecimal($this->quantidade, 3),
            'unidade' => $this->unidade,
            'litros_por_unidade' => Numero::paraDecimal($this->litros_por_unidade, 3),
            'valor_unitario' => Numero::paraDecimal($this->valor_unitario, 3),
            'valor_total' => Numero::paraDecimal($this->valor_total, 2),
            'nota_fiscal' => Texto::notaFiscal($this->nota_fiscal),
            'observacoes' => $this->observacoes !== '' ? trim($this->observacoes) : null,
        ];
    }
}
