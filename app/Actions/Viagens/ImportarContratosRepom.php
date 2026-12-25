<?php

namespace App\Actions\Viagens;

use App\Enums\ViagemStatus;
use App\Models\Local;
use App\Models\Scopes\FilialScope;
use App\Models\User;
use App\Models\Viagem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Grava as viagens dos contratos Repom conferidos na pré-visualização. Reanalisa os contratos no servidor e só aceita
 * escolhas válidas (viagem existente entre as candidatas, rota com locais ativos). Cada contrato é gravado à parte:
 * o erro de um não impede os outros. Viagem nova ou atualizada entra **concluída**, com o **valor líquido** como frete.
 */
class ImportarContratosRepom
{
    public function __construct(
        private readonly AnalisarContratosRepom $analisar,
        private readonly CriarViagem $criar,
        private readonly AtualizarViagem $atualizar,
    ) {}

    /**
     * @param  array<int, array{arquivo: string, dados: ?array<string, mixed>, erro: ?string}>  $contratos
     * @param  array<string, array{incluir?: bool, viagem?: string|int|null, origem?: string|int|null, destino?: string|int|null}>  $escolhas
     * @return array{criadas: int, atualizadas: int, ignoradas: int, erros: array<int, string>}
     */
    public function handle(array $contratos, array $escolhas, User $usuario): array
    {
        $analise = $this->analisar->handle($contratos, $usuario);
        $resultado = ['criadas' => 0, 'atualizadas' => 0, 'ignoradas' => 0, 'erros' => []];
        $locaisAtivos = Local::query()->where('ativo', true)->pluck('id')->all();
        $viagensUsadas = [];

        foreach ($analise['linhas'] as $linha) {
            $escolha = $escolhas[$linha['chave']] ?? [];

            if ($linha['situacao'] !== 'importar' || ! ($escolha['incluir'] ?? true)) {
                $resultado['ignoradas']++;

                continue;
            }

            $rotulo = trim(($linha['motorista'] ?? '').' '.date('d/m', strtotime((string) $linha['data'])).' (contrato '.$linha['codigo'].')');

            try {
                [$viagemId, $origem, $destino] = $this->validarEscolha($linha, $escolha, $locaisAtivos, $viagensUsadas);

                DB::transaction(function () use ($linha, $viagemId, $origem, $destino, $usuario) {
                    $dados = [
                        'origem_local_id' => $origem,
                        'destino_local_id' => $destino,
                        'data_viagem' => $linha['data'],
                        'valor_frete' => $linha['valor_liquido'],
                        'status' => ViagemStatus::Concluida->value,
                        'codigo_viagem_repom' => $linha['codigo'],
                    ];

                    if ($viagemId === null) {
                        $this->criar->handle($dados + [
                            'motorista_id' => $linha['motorista_id'],
                            'veiculo_id' => $linha['veiculo_id'],
                        ], $usuario);

                        return;
                    }

                    $viagem = Viagem::withoutGlobalScope(FilialScope::class)->lockForUpdate()->findOrFail($viagemId);

                    $this->atualizar->handle($viagem, $dados + [
                        'motorista_id' => $viagem->motorista_id,
                        'veiculo_id' => $viagem->veiculo_id,
                        'observacoes' => $viagem->observacoes,
                    ], $usuario);
                });

                $viagemId === null ? $resultado['criadas']++ : $resultado['atualizadas']++;
            } catch (ValidationException $erro) {
                $resultado['erros'][] = $rotulo.': '.collect($erro->errors())->flatten()->first();
            }
        }

        if ($resultado['criadas'] + $resultado['atualizadas'] > 0) {
            activity('viagens')->causedBy($usuario)
                ->withProperties(collect($resultado)->except('erros')->all() + ['erros' => count($resultado['erros'])])
                ->log('Importação de contratos Repom (PDF)');
        }

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $linha
     * @param  array<string, mixed>  $escolha
     * @param  array<int, int>  $locaisAtivos
     * @param  array<int, true>  $viagensUsadas
     * @return array{0: ?int, 1: int, 2: int}
     */
    private function validarEscolha(array $linha, array $escolha, array $locaisAtivos, array &$viagensUsadas): array
    {
        $viagem = $escolha['viagem'] ?? ($linha['sugestao']['viagem_id'] ?? 'nova');
        $viagemId = in_array($viagem, [null, '', 'nova'], true) ? null : (int) $viagem;

        if ($viagemId !== null) {
            if (! in_array($viagemId, array_column($linha['candidatas'], 'id'), true)) {
                throw ValidationException::withMessages(['viagem' => 'A viagem escolhida para atualizar não pode ser usada.']);
            }

            if (isset($viagensUsadas[$viagemId])) {
                throw ValidationException::withMessages(['viagem' => 'A mesma viagem foi escolhida para mais de um contrato.']);
            }

            $viagensUsadas[$viagemId] = true;
        }

        $origem = (int) ($escolha['origem'] ?? $linha['sugestao']['origem_local_id'] ?? 0);
        $destino = (int) ($escolha['destino'] ?? $linha['sugestao']['destino_local_id'] ?? 0);

        if (! in_array($origem, $locaisAtivos, true) || ! in_array($destino, $locaisAtivos, true)) {
            throw ValidationException::withMessages(['rota' => 'Escolha a origem e o destino.']);
        }

        return [$viagemId, $origem, $destino];
    }
}
