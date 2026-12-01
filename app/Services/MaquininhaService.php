<?php

namespace App\Services;

use App\Enums\RepasseJuros;
use App\Models\Maquininha;
use App\Repositories\MaquininhaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MaquininhaService
{
    public function __construct(private readonly MaquininhaRepository $repository)
    {
    }

    public function list(): Collection
    {
        return $this->repository->all();
    }

    public function ativas(): Collection
    {
        return $this->repository->ativas();
    }

    public function create(array $data): Maquininha
    {
        return DB::transaction(function () use ($data) {
            $maquininha = $this->repository->create($this->attributes($data));
            $this->syncBandeiras($maquininha, $data['bandeiras'] ?? []);

            return $maquininha;
        });
    }

    public function update(Maquininha $maquininha, array $data): Maquininha
    {
        return DB::transaction(function () use ($maquininha, $data) {
            $this->repository->update($maquininha, $this->attributes($data));
            $this->syncBandeiras($maquininha, $data['bandeiras'] ?? []);

            return $maquininha;
        });
    }

    public function delete(Maquininha $maquininha): void
    {
        $this->repository->delete($maquininha);
    }

    /**
     * Aplica a taxa sobre um valor.
     *
     * - Comprador: o valor cobrado é aumentado para que, descontada a taxa,
     *   a empresa receba exatamente o valor original (valor / (1 - taxa)).
     * - Empresa: o comprador paga o valor original e a empresa recebe o
     *   valor menos a taxa.
     *
     * @return array{valor_cobrado: float, taxa_valor: float, valor_liquido: float}
     */
    public static function simular(float $valor, float $percentual, RepasseJuros $repasse): array
    {
        $taxa = $percentual / 100;

        $cobrado = $repasse === RepasseJuros::Comprador && $taxa < 1
            ? round($valor / (1 - $taxa), 2)
            : round($valor, 2);

        $taxaValor = round($cobrado * $taxa, 2);

        return [
            'valor_cobrado' => $cobrado,
            'taxa_valor' => $taxaValor,
            'valor_liquido' => round($cobrado - $taxaValor, 2),
        ];
    }

    private function attributes(array $data): array
    {
        return [
            'nome' => $data['nome'],
            'ativa' => (bool) $data['ativa'],
        ];
    }

    /**
     * Sincroniza grupos de bandeiras pelo id: atualiza os existentes, cria os
     * novos e remove os que saíram do formulário (taxas vão em cascata).
     */
    private function syncBandeiras(Maquininha $maquininha, array $bandeiras): void
    {
        $mantidas = [];

        foreach (array_values($bandeiras) as $ordem => $item) {
            $bandeira = ! empty($item['id'])
                ? $maquininha->bandeiras()->whereKey($item['id'])->first()
                : null;

            $attrs = ['nome' => $item['nome'], 'ordem' => $ordem];

            $bandeira
                ? $bandeira->update($attrs)
                : $bandeira = $maquininha->bandeiras()->create($attrs);

            $mantidas[] = $bandeira->id;

            $taxas = collect($item['taxas'] ?? [])
                ->filter(fn ($percentual) => $percentual !== null && $percentual !== '')
                ->map(fn ($percentual) => round((float) $percentual, 2));

            $bandeira->taxas()->whereNotIn('parcelas', $taxas->keys()->all())->delete();

            foreach ($taxas as $parcelas => $percentual) {
                $bandeira->taxas()->updateOrCreate(
                    ['parcelas' => (int) $parcelas],
                    ['percentual' => $percentual],
                );
            }
        }

        $maquininha->bandeiras()->whereNotIn('id', $mantidas)->delete();
        $maquininha->unsetRelation('bandeiras');
    }
}
