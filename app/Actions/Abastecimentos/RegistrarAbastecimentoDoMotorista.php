<?php

namespace App\Actions\Abastecimentos;

use App\Actions\Arla\CriarCompraArla;
use App\Models\Abastecimento;
use App\Models\CompraArla;
use App\Models\Motorista;
use App\Models\User;
use App\Services\PerfilDoMotorista;
use App\Services\TravaDeSemana;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * O motorista lança o próprio abastecimento pelo portal, com a foto da nota. Entra direto (sem conferência),
 * como se o escritório tivesse lançado; o escritório confere pela foto ("Ver NF") e corrige se precisar.
 * O motorista é o do usuário logado e o veículo é o dele: nada disso vem da tela.
 */
class RegistrarAbastecimentoDoMotorista
{
    public function __construct(
        private readonly PerfilDoMotorista $perfil,
        private readonly CriarAbastecimento $abastecimentos,
        private readonly CriarCompraArla $arla,
        private readonly TravaDeSemana $trava,
    ) {}

    /**
     * @param  array<string, mixed>|null  $combustivel  dados do abastecimento (formato de `CriarAbastecimento`, sem motorista e veículo); nulo = nota só de ARLA
     * @param  array<string, mixed>|null  $arla  quantidade, unidade, litros_por_unidade, valor_unitario, valor_total; nulo = sem ARLA
     * @param  array{data: string, posto_id: ?int, nota_fiscal: ?string, foto_nota: string}  $comum
     * @return array{0: ?Abastecimento, 1: ?CompraArla}
     */
    public function handle(User $usuario, array $comum, ?array $combustivel, ?array $arla): array
    {
        $motorista = $this->motoristaAtivo($usuario);
        $veiculo = $this->perfil->veiculoDoMotorista($motorista)
            ?? throw ValidationException::withMessages(['veiculo' => 'Você ainda não tem um veículo ligado ao seu cadastro. Peça ao escritório para vincular o seu caminhão.']);

        if ($combustivel === null && $arla === null) {
            throw ValidationException::withMessages(['fotoNota' => 'Informe o combustível ou o ARLA da nota.']);
        }

        if (blank($comum['foto_nota'] ?? null)) {
            throw ValidationException::withMessages(['fotoNota' => 'Envie a foto da nota fiscal.']);
        }

        $this->validarData($motorista, $comum['data']);

        return DB::transaction(function () use ($usuario, $motorista, $veiculo, $comum, $combustivel, $arla) {
            $abastecimento = $combustivel === null ? null : $this->comPrefixo('abastecimento', fn () => $this->abastecimentos->gravar($motorista, $veiculo, [
                ...$combustivel,
                'data_abastecimento' => $comum['data'],
                'posto_id' => $comum['posto_id'],
                'nota_fiscal' => $comum['nota_fiscal'],
                'foto_nota' => $comum['foto_nota'],
            ], $usuario));

            $compra = $arla === null ? null : $this->comPrefixo('arla', fn () => $this->arla->gravar($motorista, $veiculo, [
                ...$arla,
                'data_compra' => $comum['data'],
                'posto_id' => $comum['posto_id'],
                'nota_fiscal' => $comum['nota_fiscal'],
                'foto_nota' => $comum['foto_nota'],
            ], $usuario));

            return [$abastecimento, $compra];
        });
    }

    /**
     * Erros de cada parte voltam como "abastecimento.campo" ou "arla.campo", para a tela saber onde mostrar.
     *
     * @template T
     *
     * @param  callable(): T  $acao
     * @return T
     */
    private function comPrefixo(string $parte, callable $acao): mixed
    {
        try {
            return $acao();
        } catch (ValidationException $erro) {
            $mensagens = [];

            foreach ($erro->errors() as $campo => $lista) {
                $mensagens[$parte.'.'.$campo] = $lista;
            }

            throw ValidationException::withMessages($mensagens);
        }
    }

    private function motoristaAtivo(User $usuario): Motorista
    {
        $motorista = $this->perfil->motoristaDoUsuario($usuario)
            ?? throw new AuthorizationException('Seu usuário não está vinculado a um motorista.');

        if (! $motorista->ativo) {
            throw new AuthorizationException('Motorista inativo não lança abastecimentos.');
        }

        return $motorista;
    }

    /** Semana anterior ou atual, nunca no futuro; a semana fechada é recusada ao gravar. */
    private function validarData(Motorista $motorista, string $data): void
    {
        $dia = CarbonImmutable::parse($data)->startOfDay();

        if ($dia->greaterThan(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['form.data_abastecimento' => 'A data do abastecimento não pode ser no futuro.']);
        }

        if (! $this->trava->dentroDaJanelaDoMotorista($dia)) {
            throw ValidationException::withMessages(['form.data_abastecimento' => 'Pelo portal só é possível lançar abastecimentos da semana anterior ou da atual. Fale com o escritório.']);
        }

        $this->trava->garantirAberta($motorista->id, $dia, 'form.data_abastecimento');
    }
}
