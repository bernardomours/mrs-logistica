<?php

namespace Database\Seeders;

use App\Support\PapeisDoSistema;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissões `recurso.acao` e papéis padrão (ver CLAUDE.md §7). Idempotente.
 */
class PapeisEPermissoesSeeder extends Seeder
{
    /** @return array<int, string> */
    public static function permissoes(): array
    {
        $crud = fn (string $recurso, array $acoes = ['ver', 'criar', 'editar', 'excluir']) => array_map(
            fn ($acao) => "{$recurso}.{$acao}",
            $acoes
        );

        return array_merge(
            $crud('filiais', ['ver', 'criar', 'editar', 'desativar']),
            ['filiais.ver_todas'],
            $crud('motoristas'),
            $crud('veiculos'),
            $crud('locais'),
            $crud('postos'),
            $crud('tarifas'),
            ['tarifas.importar'],
            $crud('viagens', ['ver', 'criar', 'editar', 'excluir', 'cancelar']),
            ['viagens.ver_valores', 'viagens.importar'],
            $crud('abastecimentos'),
            $crud('manutencoes'),
            ['manutencoes.ver_valores'],
            ['comissoes.ver', 'comissoes.editar'],
            $crud('fechamentos', ['ver', 'fechar', 'reabrir', 'pagar']),
            ['relatorios.ver', 'relatorios.exportar', 'dashboard.ver'],
            ['portal.acessar'],
            $crud('usuarios', ['ver', 'criar', 'editar', 'desativar', 'excluir']),
            ['papeis.gerenciar', 'auditoria.ver', 'importacao.executar', 'configuracoes.editar'],
        );
    }

    /**
     * Perfis fixos (CLAUDE.md §7). `filial_edicao` é o complemento interno do perfil Filial quando a
     * filial do responsável está como "Visualizar e editar".
     *
     * @return array<string, array<int, string>>
     */
    public static function papeis(): array
    {
        return [
            PapeisDoSistema::ADMIN => self::permissoes(),
            PapeisDoSistema::FILIAL => [
                'dashboard.ver', 'motoristas.ver', 'veiculos.ver',
                'viagens.ver', 'viagens.ver_valores', 'abastecimentos.ver',
                'manutencoes.ver', 'manutencoes.ver_valores',
                'comissoes.ver', 'fechamentos.ver', 'relatorios.ver', 'relatorios.exportar',
            ],
            PapeisDoSistema::FILIAL_EDICAO => [
                'motoristas.criar', 'motoristas.editar', 'veiculos.criar', 'veiculos.editar',
                'viagens.criar', 'viagens.editar', 'viagens.cancelar', 'comissoes.editar',
                'abastecimentos.criar', 'abastecimentos.editar',
                'manutencoes.criar', 'manutencoes.editar',
            ],
            PapeisDoSistema::MOTORISTA => ['portal.acessar'],
        ];
    }

    /** Papéis de antes dos 3 perfis. Os usuários deles passam para o perfil Filial. @return array<int, string> */
    public static function papeisAntigos(): array
    {
        return ['gestor', 'gerente_filial', 'financeiro', 'operacional', 'consulta'];
    }

    /**
     * Permissões que deixaram de existir (removidas do produto). Apagadas ao rodar o seeder.
     *
     * @return array<int, string>
     */
    public static function obsoletas(): array
    {
        return ['clientes.ver', 'clientes.criar', 'clientes.editar', 'clientes.excluir', 'portal.registrar_viagens'];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()->whereIn('name', self::obsoletas())->delete();

        foreach (self::permissoes() as $nome) {
            Permission::findOrCreate($nome, 'web');
        }

        foreach (self::papeis() as $papel => $permissoes) {
            // Os perfis são fixos: sempre ficam como o sistema define.
            Role::findOrCreate($papel, 'web')->syncPermissions(array_values(array_unique($permissoes)));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
