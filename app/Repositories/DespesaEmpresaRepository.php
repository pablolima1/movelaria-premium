<?php

namespace App\Repositories;

use App\Models\DespesaFixa;
use App\Models\DespesaMensal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class DespesaEmpresaRepository
{
    public function fixasVigentesEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        return DespesaFixa::query()
            ->vigenteEntre($inicio, $fim)
            ->orderBy('descricao')
            ->get();
    }

    public function mensaisEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        return DespesaMensal::query()
            ->whereDate('competencia', '>=', $inicio->copy()->startOfMonth()->toDateString())
            ->whereDate('competencia', '<=', $fim->copy()->startOfMonth()->toDateString())
            ->orderBy('categoria')
            ->orderByDesc('valor')
            ->get();
    }

    public function createFixa(array $data): DespesaFixa
    {
        return DespesaFixa::create($data);
    }

    public function updateFixa(DespesaFixa $fixa, array $data): DespesaFixa
    {
        $fixa->update($data);

        return $fixa;
    }

    public function deleteFixa(DespesaFixa $fixa): void
    {
        $fixa->delete();
    }

    public function createMensal(array $data): DespesaMensal
    {
        return DespesaMensal::create($data);
    }

    public function updateMensal(DespesaMensal $mensal, array $data): DespesaMensal
    {
        $mensal->update($data);

        return $mensal;
    }

    public function deleteMensal(DespesaMensal $mensal): void
    {
        $mensal->delete();
    }
}
