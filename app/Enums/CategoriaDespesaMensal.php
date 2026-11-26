<?php

namespace App\Enums;

enum CategoriaDespesaMensal: string
{
    case Combustivel = 'combustivel';
    case Funcionarios = 'funcionarios';
    case Manutencao = 'manutencao';
    case Contas = 'contas';
    case Outros = 'outros';

    public function label(): string
    {
        return match ($this) {
            self::Combustivel => 'Combustível',
            self::Funcionarios => 'Funcionários',
            self::Manutencao => 'Manutenção',
            self::Contas => 'Contas (luz, água, internet)',
            self::Outros => 'Outros',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
