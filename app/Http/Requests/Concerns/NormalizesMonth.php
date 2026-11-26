<?php

namespace App\Http\Requests\Concerns;

trait NormalizesMonth
{
    /** "2026-03" (input type=month) ou "2026-03-15" -> "2026-03-01". Inválido passa adiante para a validação recusar. */
    protected function normalizeMonth(mixed $value): mixed
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])(-\d{2})?$/', trim($value), $m)) {
            return "{$m[1]}-{$m[2]}-01";
        }

        return $value;
    }
}
