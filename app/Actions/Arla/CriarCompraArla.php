<?php

namespace App\Actions\Arla;

use App\Actions\Lancamentos\ResolverMotoristaEVeiculo;
use App\Models\CompraArla;
use App\Models\Motorista;
use App\Models\Scopes\FilialScope;
use App\Models\User;
use App\Models\Veiculo;
use App\Support\Dinheiro;
use Illuminate\Validation\ValidationException;

/**
 * Lança uma compra de ARLA 32. Não mexe na cadeia de hodômetro nem no acerto da semana (fica fora do acerto).
 */
class CriarCompraArla
{
    public function __construct(private readonly ResolverMotoristaEVeiculo $vinculos) {}

    /**
     * @param  array<string, mixed>  $dados  veiculo_id, motorista_id, data_compra, quantidade, unidade (UN|L),
     *                                       litros_por_unidade (UN), valor_unitario e/ou valor_total; opcionais:
     *                                       posto_id, nota_fiscal, foto_nota, observacoes
     */
    public function handle(array $dados, User $usuario): CompraArla
    {
        [$motorista, $veiculo] = $this->vinculos->handle((int) $dados['motorista_id'], (int) $dados['veiculo_id'], usuario: $usuario);

        return $this->gravar($motorista, $veiculo, $dados, $usuario);
    }

    /**
     * Grava com motorista e veículo já conferidos (usado também pelo portal do motorista).
     *
     * @param  array<string, mixed>  $dados
     */
    public function gravar(Motorista $motorista, Veiculo $veiculo, array $dados, User $usuario): CompraArla
    {
        $this->garantirNotaNova($dados['nota_fiscal'] ?? null);

        $compra = new CompraArla(self::valores($dados) + [
            'filial_id' => $motorista->filial_id,
            'veiculo_id' => $veiculo->id,
            'motorista_id' => $motorista->id,
            'posto_id' => $dados['posto_id'] ?? null,
            'data_compra' => $dados['data_compra'],
            'nota_fiscal' => $dados['nota_fiscal'] ?? null,
            'foto_nota' => $dados['foto_nota'] ?? null,
            'observacoes' => $dados['observacoes'] ?? null,
        ]);
        $compra->created_by = $usuario->id;
        $compra->save();

        return $compra;
    }

    /**
     * Quantidade, litros, valor unitário e total. Informe a quantidade e um dos valores; com os dois, a conta
     * precisa fechar (tolerância de 1 centavo).
     *
     * @param  array<string, mixed>  $dados
     * @return array{quantidade: string, unidade: string, litros: string, valor_unitario: string, valor_total: string}
     */
    public static function valores(array $dados): array
    {
        $quantidade = $dados['quantidade'] ?? null;
        $unitario = $dados['valor_unitario'] ?? null;
        $total = $dados['valor_total'] ?? null;
        $unidade = ($dados['unidade'] ?? 'UN') === 'L' ? 'L' : 'UN';

        if ($quantidade === null || Dinheiro::comparar($quantidade, '0', 3) <= 0) {
            throw ValidationException::withMessages(['quantidade' => 'Informe a quantidade.']);
        }

        if ($unitario === null && $total === null) {
            throw ValidationException::withMessages(['valor_total' => 'Informe o valor unitário ou o valor total.']);
        }

        if ($total === null) {
            $total = Dinheiro::multiplicar($quantidade, $unitario, 2);
        } elseif ($unitario === null) {
            $unitario = Dinheiro::dividir($total, $quantidade, 3);
        } elseif (Dinheiro::comparar(Dinheiro::abs(Dinheiro::subtrair(Dinheiro::multiplicar($quantidade, $unitario, 2), $total)), (string) config('frota.tolerancia_valor_abastecimento')) > 0) {
            throw ValidationException::withMessages(['valor_total' => 'Quantidade × valor unitário = R$ '.number_format((float) Dinheiro::multiplicar($quantidade, $unitario, 2), 2, ',', '.').', diferente do total.']);
        }

        if (Dinheiro::comparar($total, '0', 2) <= 0) {
            throw ValidationException::withMessages(['valor_total' => 'O valor precisa ser maior que zero.']);
        }

        $porUnidade = $dados['litros_por_unidade'] ?? null;
        $porUnidade = $porUnidade !== null && Dinheiro::comparar($porUnidade, '0', 3) > 0 ? $porUnidade : (string) config('frota.arla_litros_por_unidade', 20);

        return [
            'quantidade' => Dinheiro::arredondar($quantidade, 3),
            'unidade' => $unidade,
            'litros' => $unidade === 'L' ? Dinheiro::arredondar($quantidade, 3) : Dinheiro::multiplicar($quantidade, $porUnidade, 3),
            'valor_unitario' => Dinheiro::arredondar($unitario, 3),
            'valor_total' => Dinheiro::arredondar($total, 2),
        ];
    }

    /** A mesma nota (chave de 44 dígitos) não entra duas vezes. */
    public function garantirNotaNova(?string $nota, ?int $ignorarId = null): void
    {
        if ($nota === null || strlen($nota) !== 44 || ! ctype_digit($nota)) {
            return;
        }

        $repetida = CompraArla::withoutGlobalScope(FilialScope::class)->where('nota_fiscal', $nota)
            ->when($ignorarId !== null, fn ($q) => $q->whereKeyNot($ignorarId))->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['nota_fiscal' => 'O ARLA desta nota fiscal já foi lançado.']);
        }
    }
}
