<?php

namespace App\Actions\Postos;

use App\Models\Posto;
use App\Support\Texto;

/**
 * Posto lido de uma nota fiscal: usa o cadastrado (pelo CNPJ e, sem ele, pelo nome) ou cadastra.
 * Um posto inativo encontrado volta a ficar ativo, porque acabou de ser usado.
 */
class EncontrarOuCriarPosto
{
    /**
     * @param  array{nome: string, cnpj?: ?string, cidade?: ?string, uf?: ?string}  $dados
     */
    public function handle(array $dados): ?Posto
    {
        $nome = trim($dados['nome']);
        $cnpj = Texto::digitos($dados['cnpj'] ?? null);

        if ($nome === '') {
            return null;
        }

        $posto = (strlen($cnpj) === 14 ? Posto::query()->where('cnpj', $cnpj)->first() : null)
            ?? Posto::query()->where('nome_chave', Texto::chave($nome))->first();

        if ($posto !== null) {
            if (! $posto->ativo) {
                $posto->update(['ativo' => true]);
            }

            return $posto;
        }

        return Posto::create([
            'nome' => $nome,
            'cnpj' => strlen($cnpj) === 14 ? $cnpj : null,
            'cidade' => $dados['cidade'] ?? null,
            'uf' => $dados['uf'] ?? null,
            'ativo' => true,
        ]);
    }
}
