<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaquininhaBandeira extends Model
{
    protected $table = 'maquininha_bandeiras';

    protected $fillable = [
        'maquininha_id',
        'nome',
        'ordem',
    ];

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
        ];
    }

    public function maquininha(): BelongsTo
    {
        return $this->belongsTo(Maquininha::class);
    }

    public function taxas(): HasMany
    {
        return $this->hasMany(MaquininhaTaxa::class)->orderBy('parcelas');
    }

    /** Percentual da modalidade (0 = débito) ou null se a modalidade não for oferecida. */
    public function percentualPara(int $parcelas): ?float
    {
        $taxa = $this->taxas->firstWhere('parcelas', $parcelas);

        return $taxa ? (float) $taxa->percentual : null;
    }
}
