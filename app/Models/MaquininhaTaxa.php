<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaquininhaTaxa extends Model
{
    protected $table = 'maquininha_taxas';

    protected $fillable = [
        'maquininha_bandeira_id',
        'parcelas',
        'percentual',
    ];

    protected function casts(): array
    {
        return [
            'parcelas' => 'integer',
            'percentual' => 'decimal:2',
        ];
    }

    public function bandeira(): BelongsTo
    {
        return $this->belongsTo(MaquininhaBandeira::class, 'maquininha_bandeira_id');
    }
}
