<?php

namespace App\Livewire\Concerns;

use App\Actions\Arla\CriarCompraArla;
use App\Models\CompraArla;
use App\Models\Motorista;
use App\Models\User;
use App\Models\Veiculo;
use App\Support\Numero;
use Illuminate\Validation\ValidationException;

/**
 * ARLA 32 que veio na mesma nota do diesel: lançado à parte (compra de ARLA), com o mesmo veículo, motorista,
 * posto, data e foto da nota. Fica fora da média km/l e do acerto da semana.
 */
trait ComArlaDaNota
{
    public bool $lancarArla = false;

    public string $arlaQuantidade = '';

    public string $arlaUnidade = 'UN';

    public string $arlaLitrosPorUnidade = '';

    public string $arlaValorUnitario = '';

    public string $arlaValorTotal = '';

    /** @param  array<string, mixed>|null  $arla  parte `arla` da leitura da nota */
    protected function preencherArla(?array $arla): void
    {
        if ($arla === null) {
            $this->lancarArla = false;

            return;
        }

        $this->lancarArla = true;
        $this->arlaUnidade = $arla['unidade'] === 'L' ? 'L' : 'UN';
        $this->arlaQuantidade = Numero::paraCampo($arla['quantidade'], 3);
        $this->arlaValorUnitario = Numero::paraCampo($arla['valor_unitario'], 2);
        $this->arlaValorTotal = Numero::paraCampo($arla['valor_total'], 2);
        $this->arlaLitrosPorUnidade = $this->arlaUnidade === 'UN' && $arla['quantidade'] !== null && $arla['litros'] !== null && (float) $arla['quantidade'] > 0
            ? Numero::paraCampo((string) round((float) $arla['litros'] / (float) $arla['quantidade'], 3), 0)
            : '';
    }

    /**
     * Lança o ARLA junto do abastecimento. Erros voltam apontando para os campos de ARLA da tela.
     *
     * @param  array{data_compra: string, posto_id: ?int, nota_fiscal: ?string, foto_nota: ?string}  $comum
     */
    protected function gravarArla(Motorista $motorista, Veiculo $veiculo, array $comum, User $usuario): ?CompraArla
    {
        if (! $this->lancarArla) {
            return null;
        }

        $this->validate([
            'arlaQuantidade' => ['required', 'string', 'max:20'],
            'arlaUnidade' => ['required', 'in:UN,L'],
        ], [], ['arlaQuantidade' => 'quantidade de ARLA']);

        try {
            return app(CriarCompraArla::class)->gravar($motorista, $veiculo, $comum + [
                'quantidade' => Numero::paraDecimal($this->arlaQuantidade, 3),
                'unidade' => $this->arlaUnidade,
                'litros_por_unidade' => Numero::paraDecimal($this->arlaLitrosPorUnidade, 3),
                'valor_unitario' => Numero::paraDecimal($this->arlaValorUnitario, 3),
                'valor_total' => Numero::paraDecimal($this->arlaValorTotal, 2),
            ], $usuario);
        } catch (ValidationException $erro) {
            $campos = ['quantidade' => 'arlaQuantidade', 'valor_total' => 'arlaValorTotal', 'valor_unitario' => 'arlaValorUnitario'];
            $mensagens = [];

            foreach ($erro->errors() as $campo => $lista) {
                $mensagens[$campos[$campo] ?? 'arlaValorTotal'] = $lista;
            }

            throw ValidationException::withMessages($mensagens);
        }
    }
}
