<?php

namespace App\Repositories;

use App\Models\Maquininha;
use Illuminate\Database\Eloquent\Collection;

class MaquininhaRepository
{
    public function all(): Collection
    {
        return Maquininha::query()
            ->with('bandeiras.taxas')
            ->orderByDesc('ativa')
            ->orderBy('nome')
            ->get();
    }

    public function ativas(): Collection
    {
        return Maquininha::query()
            ->ativas()
            ->with('bandeiras.taxas')
            ->orderBy('nome')
            ->get();
    }

    public function create(array $data): Maquininha
    {
        return Maquininha::create($data);
    }

    public function update(Maquininha $maquininha, array $data): Maquininha
    {
        $maquininha->update($data);

        return $maquininha;
    }

    public function delete(Maquininha $maquininha): void
    {
        $maquininha->delete();
    }
}
