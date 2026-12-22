<?php

namespace App\Support;

/**
 * Perfis de acesso do sistema (CLAUDE.md §7): Administrador, Filial e Motorista. São fixos.
 *
 * `filial_edicao` é interno: complementa o perfil Filial com as permissões de escrita quando a filial
 * do responsável está como "Visualizar e editar" (ver `AcessoDoResponsavel`). Nunca aparece na tela.
 */
final class PapeisDoSistema
{
    public const ADMIN = 'admin';

    public const FILIAL = 'filial';

    public const FILIAL_EDICAO = 'filial_edicao';

    public const MOTORISTA = 'motorista';

    /** @var array<string, array{rotulo: string, descricao: string}> */
    private const PERFIS = [
        'admin' => ['rotulo' => 'Administrador', 'descricao' => 'Todas as filiais, usuários e configurações.'],
        'filial' => ['rotulo' => 'Filial', 'descricao' => 'Dados da própria filial. Edição conforme o acesso definido na filial.'],
        'motorista' => ['rotulo' => 'Motorista', 'descricao' => 'Portal do motorista: próprios dados e viagens.'],
    ];

    /** Perfis visíveis, na ordem de exibição. @return array<int, string> */
    public static function padrao(): array
    {
        return array_keys(self::PERFIS);
    }

    /** Perfis que a tela de Usuários atribui (o de motorista nasce no cadastro de motoristas). @return array<int, string> */
    public static function atribuiveis(): array
    {
        return [self::ADMIN, self::FILIAL];
    }

    public static function ehDoSistema(string $nome): bool
    {
        return isset(self::PERFIS[$nome]) || $nome === self::FILIAL_EDICAO;
    }

    public static function interno(string $nome): bool
    {
        return $nome === self::FILIAL_EDICAO;
    }

    /** Todos os perfis são fixos. */
    public static function travado(string $nome): bool
    {
        return self::ehDoSistema($nome);
    }

    public static function rotulo(?string $nome): string
    {
        if ($nome === null) {
            return 'Sem perfil';
        }

        return self::PERFIS[$nome]['rotulo'] ?? $nome;
    }

    public static function descricao(string $nome): ?string
    {
        return self::PERFIS[$nome]['descricao'] ?? null;
    }
}
