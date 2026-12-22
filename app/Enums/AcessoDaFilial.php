<?php

namespace App\Enums;

/** O que o responsável (perfil Filial) pode fazer nos dados da própria filial. */
enum AcessoDaFilial: string
{
    case Visualizar = 'visualizar';
    case Editar = 'editar';

    public function rotulo(): string
    {
        return match ($this) {
            self::Visualizar => 'Visualizar',
            self::Editar => 'Visualizar e editar',
        };
    }

    public function podeEditar(): bool
    {
        return $this === self::Editar;
    }
}
