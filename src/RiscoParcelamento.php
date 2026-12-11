<?php

declare(strict_types=1);

namespace App;

/**
 * Situação do parcelamento pelo número de parcelas vencidas.
 * O limite vem do cadastro, porque cada tipo de parcelamento tem a sua regra.
 */
enum RiscoParcelamento: string
{
    case EmDia = 'em-dia';
    case Atencao = 'atencao';
    case Risco = 'risco';
    case Perdido = 'perdido';

    public static function de(int $vencidas, int $limite): self
    {
        return match (true) {
            $vencidas >= $limite => self::Perdido,
            $vencidas === 0 => self::EmDia,
            $vencidas === $limite - 1 => self::Risco,
            default => self::Atencao,
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::EmDia => 'Em dia',
            self::Atencao => 'Com atraso',
            self::Risco => 'Risco de perda',
            self::Perdido => 'Perdidos',
        };
    }
}
