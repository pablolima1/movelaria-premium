<?php

namespace App\Enums;

enum FormaPagamento: string
{
    case Pix = 'pix';
    case Dinheiro = 'dinheiro';
    case CartaoCredito = 'cartao_credito';
    case CartaoDebito = 'cartao_debito';
    case Boleto = 'boleto';
    case Transferencia = 'transferencia';
    case Cheque = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::Dinheiro => 'Dinheiro',
            self::CartaoCredito => 'Cartão de crédito',
            self::CartaoDebito => 'Cartão de débito',
            self::Boleto => 'Boleto',
            self::Transferencia => 'Transferência',
            self::Cheque => 'Cheque',
        };
    }

    /** Dinheiro e cheque não entram no cálculo do imposto pela alíquota. */
    public function isentaImposto(): bool
    {
        return in_array($this, [self::Dinheiro, self::Cheque], true);
    }

    public static function isentaImpostoValue(?string $value): bool
    {
        return (bool) self::tryFrom((string) $value)?->isentaImposto();
    }

    /** @return list<string> */
    public static function isentasImposto(): array
    {
        return array_values(array_map(
            fn (self $c) => $c->value,
            array_filter(self::cases(), fn (self $c) => $c->isentaImposto()),
        ));
    }

    public static function labelFor(?string $value): string
    {
        return $value === null ? '—' : (self::tryFrom($value)?->label() ?? ucfirst(str_replace('_', ' ', $value)));
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
