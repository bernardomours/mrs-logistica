<?php

namespace Tests\Support;

use Database\Seeders\PapeisEPermissoesSeeder;

/**
 * Conjuntos de permissões dos papéis antigos (antes dos 3 perfis fixos). Só para testes:
 * eles continuam úteis para conferir regras que dependem de permissões isoladas
 * (ex.: quem não vê valores não vê frete). O sistema não cria mais esses papéis.
 */
final class PapeisDeTeste
{
    /** @return array<string, array<int, string>> */
    public static function todos(): array
    {
        $todas = PapeisEPermissoesSeeder::permissoes();
        $somenteVer = array_values(array_filter($todas, fn ($p) => str_ends_with($p, '.ver') || str_ends_with($p, '.ver_valores')));
        $semTodas = fn (array $lista) => array_values(array_diff($lista, ['filiais.ver_todas']));

        $gestor = array_merge($somenteVer, [
            'filiais.ver_todas', 'comissoes.ver', 'fechamentos.fechar',
            'relatorios.ver', 'relatorios.exportar', 'dashboard.ver',
        ]);

        $gerenteFilial = array_merge($semTodas($somenteVer), [
            'motoristas.criar', 'motoristas.editar', 'veiculos.criar', 'veiculos.editar',
            'viagens.criar', 'viagens.editar', 'viagens.cancelar',
            'abastecimentos.criar', 'abastecimentos.editar',
            'manutencoes.criar', 'manutencoes.editar',
            'comissoes.ver', 'fechamentos.fechar',
            'relatorios.ver', 'relatorios.exportar', 'dashboard.ver',
        ]);

        return [
            'gestor' => array_values(array_unique($gestor)),
            'gerente_filial' => array_values(array_unique($gerenteFilial)),
            'financeiro' => [
                'filiais.ver', 'viagens.ver', 'viagens.ver_valores', 'abastecimentos.ver', 'manutencoes.ver', 'manutencoes.ver_valores',
                'motoristas.ver', 'veiculos.ver',
                'tarifas.ver', 'tarifas.criar', 'tarifas.editar', 'tarifas.excluir', 'tarifas.importar',
                'locais.ver', 'locais.criar',
                'comissoes.ver', 'comissoes.editar',
                'fechamentos.ver', 'fechamentos.fechar', 'fechamentos.pagar',
                'relatorios.ver', 'relatorios.exportar', 'dashboard.ver',
            ],
            'operacional' => [
                'filiais.ver', 'motoristas.ver', 'veiculos.ver',
                'locais.ver', 'locais.criar', 'locais.editar', 'postos.ver', 'postos.criar', 'postos.editar',
                'viagens.ver', 'viagens.ver_valores', 'viagens.criar', 'viagens.editar', 'viagens.cancelar',
                'abastecimentos.ver', 'abastecimentos.criar', 'abastecimentos.editar',
                'manutencoes.ver', 'manutencoes.ver_valores', 'manutencoes.criar', 'manutencoes.editar',
                'dashboard.ver',
            ],
            // Somente leitura, sem valores financeiros (frete, comissão, líquido) e sem usuários/auditoria.
            'consulta' => array_values(array_filter(
                $somenteVer,
                fn ($p) => ! str_ends_with($p, '.ver_valores') && ! in_array($p, ['usuarios.ver', 'auditoria.ver', 'comissoes.ver'], true)
            )),
        ];
    }
}
