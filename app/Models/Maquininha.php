<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maquininha extends Model
{
    /** Maior número de parcelas no crédito. */
    public const MAX_PARCELAS = 12;

    protected $fillable = [
        'nome',
        'ativa',
    ];

    protected function casts(): array
    {
        return [
            'ativa' => 'boolean',
        ];
    }

    public function bandeiras(): HasMany
    {
        return $this->hasMany(MaquininhaBandeira::class)->orderBy('ordem')->orderBy('id');
    }

    public function scopeAtivas(Builder $query): Builder
    {
        return $query->where('ativa', true);
    }

    /** "Débito" para 0 parcelas, "Nx" para o crédito. */
    public static function modalidadeLabel(int $parcelas): string
    {
        return $parcelas === 0 ? 'Débito' : $parcelas . 'x';
    }

    /** @return list<int> 0 (débito), 1..MAX_PARCELAS */
    public static function modalidades(): array
    {
        return range(0, self::MAX_PARCELAS);
    }
}
