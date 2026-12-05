<?php

namespace App\Services;

use App\Models\DespesaFixa;
use App\Models\DespesaMensal;
use App\Repositories\DespesaEmpresaRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Despesas da empresa (não ligadas a um projeto), descontadas do lucro do mês:
 * - fixas: valem todo mês até serem alteradas ou encerradas (ex.: aluguel);
 * - mensais: lançadas mês a mês (ex.: gasolina, funcionários).
 */
class DespesaEmpresaService
{
    public function __construct(private readonly DespesaEmpresaRepository $repository)
    {
    }

    public function doMes(CarbonImmutable $mes): array
    {
        $mes = $mes->startOfMonth();
        $fixas = $this->repository->fixasVigentesEntre($mes, $mes);
        $mensais = $this->repository->mensaisEntre($mes, $mes);

        $totalFixas = $fixas->sum(fn (DespesaFixa $f) => ProjetoFinanceiro::cents($f->valor));
        $totalMensais = $mensais->sum(fn (DespesaMensal $m) => ProjetoFinanceiro::cents($m->valor));

        return [
            'fixas' => $fixas,
            'mensais' => $mensais,
            'totais' => [
                'fixas' => $totalFixas / 100,
                'mensais' => $totalMensais / 100,
                'total' => ($totalFixas + $totalMensais) / 100,
            ],
        ];
    }

    /**
     * Totais em centavos por mês do ano: [mes => ['fixas' => int, 'mensais' => int]].
     * Despesas fixas contam até o mês atual ou até o mês visualizado, o que vier depois:
     * assim um mês futuro consultado mostra a fixa dele, sem somar meses além dele no ano.
     */
    public function totaisDoAno(CarbonImmutable $mesVisualizado): array
    {
        $inicio = $mesVisualizado->startOfYear()->startOfDay();
        $fim = $inicio->endOfYear();
        $limite = CarbonImmutable::now()->startOfMonth()->max($mesVisualizado->startOfMonth());

        $totais = [];
        for ($m = 1; $m <= 12; $m++) {
            $totais[$m] = ['fixas' => 0, 'mensais' => 0];
        }

        $fixas = $this->repository->fixasVigentesEntre($inicio, $fim);
        for ($m = 1; $m <= 12; $m++) {
            $mes = $inicio->setMonth($m);
            if ($mes->greaterThan($limite)) {
                break;
            }

            foreach ($fixas as $fixa) {
                if ($fixa->vigenteNoMes($mes)) {
                    $totais[$m]['fixas'] += ProjetoFinanceiro::cents($fixa->valor);
                }
            }
        }

        foreach ($this->repository->mensaisEntre($inicio, $fim) as $mensal) {
            $totais[$mensal->competencia->month]['mensais'] += ProjetoFinanceiro::cents($mensal->valor);
        }

        return $totais;
    }

    public function criarFixa(array $data): DespesaFixa
    {
        return $this->repository->createFixa($data + ['vigente_ate' => null]);
    }

    /**
     * Altera a despesa a partir de um mês. Se o mês for posterior ao início,
     * encerra o registro atual no mês anterior e cria um novo com o valor novo,
     * mantendo os meses passados com o valor antigo.
     */
    public function alterarFixa(DespesaFixa $fixa, array $data): DespesaFixa
    {
        $aPartirDe = Carbon::parse($data['vigente_desde'])->startOfMonth();

        if ($aPartirDe->lessThanOrEqualTo($fixa->vigente_desde)) {
            return $this->repository->updateFixa($fixa, $data);
        }

        return DB::transaction(function () use ($fixa, $data, $aPartirDe) {
            $nova = $this->repository->createFixa([
                'descricao' => $data['descricao'],
                'valor' => $data['valor'],
                'vigente_desde' => $aPartirDe->toDateString(),
                'vigente_ate' => $fixa->vigente_ate?->toDateString(),
            ]);

            $this->repository->updateFixa($fixa, ['vigente_ate' => $aPartirDe->copy()->subMonth()->toDateString()]);

            return $nova;
        });
    }

    public function encerrarFixa(DespesaFixa $fixa, string $ultimoMes): DespesaFixa
    {
        return $this->repository->updateFixa($fixa, ['vigente_ate' => $ultimoMes]);
    }

    public function excluirFixa(DespesaFixa $fixa): void
    {
        $this->repository->deleteFixa($fixa);
    }

    public function criarMensal(array $data): DespesaMensal
    {
        return $this->repository->createMensal($data);
    }

    public function atualizarMensal(DespesaMensal $mensal, array $data): DespesaMensal
    {
        return $this->repository->updateMensal($mensal, $data);
    }

    public function excluirMensal(DespesaMensal $mensal): void
    {
        $this->repository->deleteMensal($mensal);
    }
}
