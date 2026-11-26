<?php

namespace App\Models;

use App\Enums\CategoriaDespesaMensal;
use Illuminate\Database\Eloquent\Model;

class DespesaMensal extends Model
{
    protected $table = 'despesas_mensais';

    protected $fillable = [
        'categoria',
        'descricao',
        'valor',
        'competencia',
    ];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaDespesaMensal::class,
            'valor' => 'decimal:2',
            'competencia' => 'date',
        ];
    }
}
