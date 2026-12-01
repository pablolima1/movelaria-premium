<?php

namespace App\Enums;

/** Quem arca com a taxa da maquininha. */
enum RepasseJuros: string
{
    case Comprador = 'comprador';
    case Empresa = 'empresa';

    public function label(): string
    {
        return match ($this) {
            self::Comprador => 'Repassar ao comprador',
            self::Empresa => 'Empresa absorve',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
