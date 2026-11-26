<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DespesaFixa extends Model
{
    protected $table = 'despesas_fixas';

    protected $fillable = [
        'descricao',
        'valor',
        'vigente_desde',
        'vigente_ate',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'vigente_desde' => 'date',
            'vigente_ate' => 'date',
        ];
    }

    /** Fixas que valem em algum ponto entre $inicio e $fim (meses). */
    public function scopeVigenteEntre(Builder $query, CarbonInterface $inicio, CarbonInterface $fim): Builder
    {
        return $query
            ->whereDate('vigente_desde', '<=', $fim->copy()->startOfMonth()->toDateString())
            ->where(fn (Builder $q) => $q
                ->whereNull('vigente_ate')
                ->orWhereDate('vigente_ate', '>=', $inicio->copy()->startOfMonth()->toDateString()));
    }

    public function vigenteNoMes(CarbonInterface $mes): bool
    {
        $mes = $mes->copy()->startOfMonth()->toDateString();

        return $this->vigente_desde->toDateString() <= $mes
            && ($this->vigente_ate === null || $this->vigente_ate->toDateString() >= $mes);
    }
}
