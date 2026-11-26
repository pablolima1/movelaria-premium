<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;

trait ResolvesMes
{
    /** "2026-03" -> 1º de março de 2026; inválido ou vazio -> mês atual. */
    protected function resolveMes(?string $mes): CarbonImmutable
    {
        if ($mes && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mes, $m) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], 1);
        }

        return CarbonImmutable::now()->startOfMonth();
    }
}
