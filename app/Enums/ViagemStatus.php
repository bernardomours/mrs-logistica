<?php

namespace App\Enums;

enum ViagemStatus: string
{
    /** Registrada pelo motorista no portal; só soma nos totais depois que o escritório confirmar. */
    case Pendente = 'pendente';
    case Planejada = 'planejada';
    case EmTransito = 'em_transito';
    case Concluida = 'concluida';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Aguardando conferência',
            self::Planejada => 'Planejada',
            self::EmTransito => 'Em trânsito',
            self::Concluida => 'Concluída',
            self::Cancelada => 'Cancelada',
        };
    }

    /** Cor do selo na interface (ver `x-ui.badge`). */
    public function tipoDeBadge(): string
    {
        return match ($this) {
            self::Concluida => 'sucesso',
            self::EmTransito => 'destaque',
            self::Planejada, self::Pendente => 'aviso',
            self::Cancelada => 'neutro',
        };
    }

    /** Só viagens concluídas entram nos totais financeiros (RN-03). */
    public function contaNosTotais(): bool
    {
        return $this === self::Concluida;
    }

    /** Status que o usuário pode escolher no formulário (cancelar é uma ação própria). */
    public static function editaveis(): array
    {
        return [self::Pendente, self::Planejada, self::EmTransito, self::Concluida];
    }

    /**
     * Status que ainda não foram resolvidos (nem concluída, nem cancelada): impedem o fechamento da semana (RN-11.5).
     *
     * @return array<int, self>
     */
    public static function emAberto(): array
    {
        return [self::Pendente, self::Planejada, self::EmTransito];
    }
}
