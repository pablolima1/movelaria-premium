<?php

namespace App\Services;

use App\Enums\CategoriaDespesa;
use App\Enums\FormaPagamento;
use App\Enums\StatusParcela;
use App\Models\Parcela;
use App\Models\Projeto;
use App\Repositories\DashboardRepository;
use Carbon\CarbonImmutable;

class DashboardService
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly AliquotaResolver $aliquotas,
        private readonly ProjetoFinanceiro $financeiro,
        private readonly DespesaEmpresaService $despesasEmpresa,
    ) {
    }

    /**
     * Monta todos os dados da Home para o mês informado.
     * Valores somados em centavos (inteiros) para evitar erro de arredondamento.
     */
    public function montar(CarbonImmutable $mes): array
    {
        $inicioAno = $mes->startOfYear();
        $fimAno = $mes->endOfYear();

        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $meses[$m] = ['entrou' => 0, 'material' => 0, 'imposto' => 0, 'base_imposto' => 0, 'fixas' => 0, 'mensais' => 0];
        }

        // Lançamentos do mês visualizado, para o detalhe de cada valor do resumo.
        $detalhes = ['entrou' => [], 'material' => [], 'imposto' => []];

        foreach ($this->repository->recebimentosEntre($inicioAno, $fimAno) as $recebimento) {
            $m = $recebimento->data_recebimento->month;
            $centavos = $this->toCents($recebimento->valor);
            // Dinheiro e cheque não pagam imposto pela alíquota.
            $isento = FormaPagamento::isentaImpostoValue($recebimento->forma_pagamento);
            $aliquota = $isento ? 0.0 : ($this->aliquotas->paraProjeto($recebimento->projeto) ?? 0.0);
            $imposto = (int) round($centavos * $aliquota / 100);

            $meses[$m]['entrou'] += $centavos;
            $meses[$m]['imposto'] += $imposto;
            if ($aliquota > 0) {
                $meses[$m]['base_imposto'] += $centavos; // valor sobre o qual o imposto incidiu
            }

            if ($m === $mes->month) {
                $item = [
                    'data' => $recebimento->data_recebimento,
                    'projeto_id' => $recebimento->projeto_id,
                    'projeto' => $recebimento->projeto?->nome,
                    'cliente' => $recebimento->projeto?->cliente?->nome,
                    'forma' => FormaPagamento::labelFor($recebimento->forma_pagamento),
                    'valor' => $centavos / 100,
                ];
                $detalhes['entrou'][] = $item;
                $detalhes['imposto'][] = $item + [
                    'isento' => $isento,
                    'aliquota' => $aliquota,
                    'imposto' => $imposto / 100,
                ];
            }
        }

        foreach ($this->repository->despesasEntre($inicioAno, $fimAno) as $despesa) {
            $m = $despesa->data_despesa->month;
            $meses[$m]['material'] += $this->toCents($despesa->valor);

            if ($m === $mes->month) {
                $detalhes['material'][] = [
                    'data' => $despesa->data_despesa,
                    'projeto_id' => $despesa->projeto_id,
                    'projeto' => $despesa->projeto?->nome,
                    'categoria' => CategoriaDespesa::labelFor($despesa->categoria),
                    'descricao' => $despesa->descricao,
                    'valor' => $this->toCents($despesa->valor) / 100,
                ];
            }
        }

        // Despesas da empresa (aluguel, gasolina, funcionários...) saem do lucro do mês.
        foreach ($this->despesasEmpresa->totaisDoAno($mes) as $m => $valores) {
            $meses[$m]['fixas'] = $valores['fixas'];
            $meses[$m]['mensais'] = $valores['mensais'];
        }

        $serie = [];
        $totalAno = ['entrou' => 0, 'material' => 0, 'imposto' => 0, 'base_imposto' => 0, 'fixas' => 0, 'mensais' => 0];
        foreach ($meses as $m => $valores) {
            $serie[$m] = $this->resumo($valores);
            foreach ($totalAno as $k => $_) {
                $totalAno[$k] += $valores[$k];
            }
        }

        return [
            'mes' => $mes,
            'resumoAno' => $this->resumo($totalAno),
            'resumoMes' => $serie[$mes->month],
            'serieMensal' => $serie,
            'projetosDoMes' => $this->projetosDoMes($mes),
            'previsao' => $this->previsaoDoMes($mes),
            'detalhesMes' => $detalhes + ['empresa' => $this->despesasEmpresaDoMes($mes)],
        ];
    }

    /** Despesas da empresa que compõem o total do mês (fixas vigentes + lançamentos mensais). */
    private function despesasEmpresaDoMes(CarbonImmutable $mes): array
    {
        $doMes = $this->despesasEmpresa->doMes($mes);
        $itens = [];

        foreach ($doMes['fixas'] as $fixa) {
            $itens[] = ['tipo' => 'Fixa', 'descricao' => $fixa->descricao, 'valor' => $this->toCents($fixa->valor) / 100];
        }
        foreach ($doMes['mensais'] as $mensal) {
            $itens[] = [
                'tipo' => $mensal->categoria?->label() ?? 'Mensal',
                'descricao' => $mensal->descricao,
                'valor' => $this->toCents($mensal->valor) / 100,
            ];
        }

        return $itens;
    }

    /**
     * Previsão de entradas: parcelas que vencem no mês, agrupadas por projeto,
     * com o total previsto, o que já foi recebido e o que falta receber.
     */
    private function previsaoDoMes(CarbonImmutable $mes): array
    {
        $totais = ['previsto' => 0, 'recebido' => 0, 'a_receber' => 0, 'atrasado' => 0];
        $projetos = [];

        foreach ($this->repository->parcelasComVencimentoEntre($mes->startOfMonth(), $mes->endOfMonth()) as $parcela) {
            /** @var Parcela $parcela */
            $centavos = $this->toCents($parcela->valor);
            $status = $parcela->status();
            $id = $parcela->projeto_id;

            $projetos[$id] ??= [
                'id' => $id,
                'nome' => $parcela->projeto->nome,
                'cliente' => $parcela->projeto->cliente?->nome,
                'numero_parcelas' => $parcela->projeto->numero_parcelas,
                'parcelas' => [],
                'previsto' => 0,
                'a_receber' => 0,
            ];
            $projetos[$id]['parcelas'][] = [
                'numero' => $parcela->numero,
                'valor' => $centavos / 100,
                'vencimento' => $parcela->vencimento,
                'status' => $status,
            ];
            $projetos[$id]['previsto'] += $centavos;
            $totais['previsto'] += $centavos;

            if ($status === StatusParcela::Paga) {
                $totais['recebido'] += $centavos;
            } else {
                $projetos[$id]['a_receber'] += $centavos;
                $totais['a_receber'] += $centavos;
                if ($status === StatusParcela::Atrasada) {
                    $totais['atrasado'] += $centavos;
                }
            }
        }

        $projetos = array_map(fn (array $p) => [
            'previsto' => $p['previsto'] / 100,
            'a_receber' => $p['a_receber'] / 100,
        ] + $p, array_values($projetos));

        return [
            'projetos' => $projetos,
            'qtd_parcelas' => array_sum(array_map(fn ($p) => count($p['parcelas']), $projetos)),
        ] + array_map(fn (int $c) => $c / 100, $totais);
    }

    private function projetosDoMes(CarbonImmutable $mes): array
    {
        return $this->repository
            ->projetosComRecebimentoEntre($mes->startOfMonth(), $mes->endOfMonth())
            ->map(function (Projeto $projeto) {
                $resumo = $this->financeiro->resumo($projeto);
                // Imposto do mês: só sobre o que entrou no mês, fora dinheiro/cheque.
                $baseMes = max(0, $this->toCents($projeto->recebido_periodo) - $this->toCents($projeto->recebido_isento_periodo));

                return [
                    'id' => $projeto->id,
                    'nome' => $projeto->nome,
                    'cliente' => $projeto->cliente?->nome,
                    'tipo' => $projeto->tipoProjeto?->nome,
                    'status' => $projeto->status,
                    'recebido_mes' => $this->toCents($projeto->recebido_periodo) / 100,
                    'base_imposto_mes' => $baseMes / 100,
                    'imposto_mes' => (int) round($baseMes * ($resumo['aliquota'] ?? 0) / 100) / 100,
                    'despesas_qtd' => (int) $projeto->despesas_qtd,
                ] + $resumo;
            })
            ->all();
    }

    private function resumo(array $centavos): array
    {
        $bruto = $centavos['entrou'] - $centavos['material'];
        $despesasEmpresa = $centavos['fixas'] + $centavos['mensais'];

        return [
            'entrou' => $centavos['entrou'] / 100,
            'material' => $centavos['material'] / 100,
            'imposto' => $centavos['imposto'] / 100,
            'base_imposto' => $centavos['base_imposto'] / 100,
            'despesas_fixas' => $centavos['fixas'] / 100,
            'despesas_mensais' => $centavos['mensais'] / 100,
            'despesas_empresa' => $despesasEmpresa / 100,
            'lucro_bruto' => $bruto / 100,
            'lucro_liquido' => ($bruto - $centavos['imposto'] - $despesasEmpresa) / 100,
        ];
    }

    private function toCents(mixed $valor): int
    {
        return ProjetoFinanceiro::cents($valor);
    }
}
