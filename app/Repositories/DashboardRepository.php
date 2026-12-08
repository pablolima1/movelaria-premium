<?php

namespace App\Repositories;

use App\Enums\FormaPagamento;
use App\Enums\StatusProjeto;
use App\Models\AliquotaImposto;
use App\Models\Despesa;
use App\Models\Parcela;
use App\Models\Projeto;
use App\Models\Recebimento;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class DashboardRepository
{
    public const CATEGORIA_IMPOSTO = 'imposto';

    public function aliquotas(): Collection
    {
        return AliquotaImposto::query()
            ->orderByDesc('vigente_desde')
            ->get(['id', 'percentual', 'vigente_desde', 'vigente_ate']);
    }

    public function recebimentosEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        return Recebimento::query()
            ->whereBetween('data_recebimento', [$inicio->toDateString(), $fim->toDateString()])
            ->with(['projeto:id,nome,cliente_id,valor_final,data_inicio,created_at', 'projeto.cliente:id,nome'])
            ->orderBy('data_recebimento')
            ->orderBy('id')
            ->get(['id', 'projeto_id', 'valor', 'forma_pagamento', 'data_recebimento']);
    }

    public function despesasEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        return Despesa::query()
            ->where('categoria', '!=', self::CATEGORIA_IMPOSTO)
            ->whereBetween('data_despesa', [$inicio->toDateString(), $fim->toDateString()])
            ->with('projeto:id,nome')
            ->orderBy('data_despesa')
            ->orderBy('id')
            ->get(['id', 'projeto_id', 'categoria', 'descricao', 'valor', 'data_despesa']);
    }

    public function projetosComRecebimentoEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        $periodo = [$inicio->toDateString(), $fim->toDateString()];

        return Projeto::query()
            ->whereHas('recebimentos', fn ($q) => $q->whereBetween('data_recebimento', $periodo))
            ->with(['cliente:id,nome', 'tipoProjeto:id,nome'])
            ->withSum('recebimentos as recebido_total', 'valor')
            ->withSum(['recebimentos as recebido_isento' => fn ($q) => $q->whereIn('forma_pagamento', FormaPagamento::isentasImposto())], 'valor')
            ->withSum(['recebimentos as recebido_periodo' => fn ($q) => $q->whereBetween('data_recebimento', $periodo)], 'valor')
            ->withSum(['recebimentos as recebido_isento_periodo' => fn ($q) => $q->whereBetween('data_recebimento', $periodo)
                ->whereIn('forma_pagamento', FormaPagamento::isentasImposto())], 'valor')
            ->withSum(['despesas as material_total' => fn ($q) => $q->where('categoria', '!=', self::CATEGORIA_IMPOSTO)], 'valor')
            ->withCount(['despesas as despesas_qtd' => fn ($q) => $q->where('categoria', '!=', self::CATEGORIA_IMPOSTO)])
            ->orderByDesc('recebido_periodo')
            ->orderBy('nome')
            ->get();
    }

    /** Parcelas que vencem no período, de pedidos (ignora orçamentos e cancelados). */
    public function parcelasComVencimentoEntre(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        return Parcela::query()
            ->whereDate('vencimento', '>=', $inicio->toDateString())
            ->whereDate('vencimento', '<=', $fim->toDateString())
            ->whereHas('projeto', fn ($q) => $q->whereNotIn('status', [
                StatusProjeto::Orcamento->value,
                StatusProjeto::Cancelado->value,
            ]))
            ->with(['projeto:id,nome,cliente_id,numero_parcelas', 'projeto.cliente:id,nome'])
            ->orderBy('vencimento')
            ->orderBy('id')
            ->get();
    }
}
