<?php

namespace App\Services;

use App\Enums\CategoriaDespesa;
use App\Enums\CondicaoPagamento;
use App\Enums\RepasseJuros;
use App\Enums\StatusDespesa;
use App\Models\Maquininha;
use App\Models\MaquininhaBandeira;
use App\Models\Projeto;
use App\Repositories\ProjetoRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProjetoService
{
    public function __construct(
        private readonly ProjetoRepository $repository,
        private readonly ProjetoFinanceiro $financeiro,
        private readonly ParcelaService $parcelas,
    ) {
    }

    public function list(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $projetos = $this->repository->paginate($filters, $perPage);

        $projetos->getCollection()->each(
            fn (Projeto $projeto) => $projeto->setAttribute('financeiro', $this->financeiro->resumo($projeto))
        );

        return $projetos;
    }

    public function detalhe(Projeto $projeto): Projeto
    {
        $this->repository->loadDetalhe($projeto);
        $projeto->setAttribute('financeiro', $this->financeiro->resumo($projeto));

        return $projeto;
    }

    public function formOptions(?Projeto $projeto = null): array
    {
        return [
            'clientes' => $this->repository->clientesOptions(),
            'tipos' => $this->repository->tiposOptions(),
            'maquininhasCartao' => $this->maquininhasCartao($projeto?->maquininha_bandeira_id),
        ];
    }

    /**
     * Bandeiras e taxas das maquininhas ativas (mais a bandeira atual do
     * projeto, se a maquininha dela foi desativada), para o formulário.
     *
     * @return list<array{nome: string, bandeiras: list<array{id: int, nome: string, taxas: array<int, float>}>}>
     */
    private function maquininhasCartao(?int $bandeiraAtual): array
    {
        return Maquininha::query()
            ->where(fn ($q) => $q->where('ativa', true)
                ->when($bandeiraAtual, fn ($q) => $q->orWhereHas('bandeiras', fn ($b) => $b->whereKey($bandeiraAtual))))
            ->with('bandeiras.taxas')
            ->orderBy('nome')
            ->get()
            ->map(fn (Maquininha $m) => [
                'nome' => $m->nome,
                'bandeiras' => $m->bandeiras
                    ->filter(fn ($b) => $m->ativa || $b->id === $bandeiraAtual)
                    ->map(fn ($b) => [
                        'id' => $b->id,
                        'nome' => $b->nome,
                        'taxas' => $b->taxas->mapWithKeys(fn ($t) => [$t->parcelas => (float) $t->percentual])->all(),
                    ])->values()->all(),
            ])
            ->filter(fn ($m) => $m['bandeiras'] !== [])
            ->values()
            ->all();
    }

    public function anosOptions(): array
    {
        return $this->repository->anosOptions();
    }

    public const DESCRICAO_ENTRADA = 'Entrada';

    public function create(array $data): Projeto
    {
        return DB::transaction(function () use ($data) {
            $entrada = $this->extrairEntrada($data);
            $data = $this->aplicarCartao($this->normalize($data), (float) ($entrada['valor'] ?? 0));
            $projeto = $this->repository->create($data);

            // A entrada é lançada antes das parcelas para que elas dividam só o saldo.
            if ($entrada) {
                $projeto->recebimentos()->create($entrada);
            }

            $this->parcelas->sincronizar($projeto, forcar: true);
            $this->sincronizarTaxaCartao($projeto);

            return $projeto;
        });
    }

    public function update(Projeto $projeto, array $data): Projeto
    {
        return DB::transaction(function () use ($projeto, $data) {
            $this->extrairEntrada($data);

            // O que não passa no cartão: se já era cartão, mantém a mesma parte;
            // senão, o que o cliente já pagou.
            $foraDoCartao = $projeto->isCartao()
                ? (float) $projeto->valor_final - (float) $projeto->cartao_valor
                : (float) $projeto->recebimentos()->sum('valor');

            $this->repository->update($projeto, $this->aplicarCartao($this->normalize($data), $foraDoCartao, $projeto));
            $this->parcelas->sincronizar($projeto, forcar: $projeto->wasChanged(ParcelaService::CAMPOS_PLANO));
            $this->sincronizarTaxaCartao($projeto);

            return $projeto;
        });
    }

    public function delete(Projeto $projeto): void
    {
        $this->repository->delete($projeto);
    }

    /** Remove os campos de entrada de $data e devolve os dados do recebimento (ou null). */
    private function extrairEntrada(array &$data): ?array
    {
        $valor = $data['entrada_valor'] ?? null;
        $forma = $data['entrada_forma_pagamento'] ?? null;
        $dataRecebimento = $data['entrada_data'] ?? null;

        unset($data['entrada_valor'], $data['entrada_forma_pagamento'], $data['entrada_data']);

        if ($valor === null || $valor === '' || (float) $valor <= 0) {
            return null;
        }

        return [
            'valor' => $valor,
            'forma_pagamento' => $forma,
            'data_recebimento' => $dataRecebimento ?? now()->toDateString(),
            'observacoes' => self::DESCRICAO_ENTRADA,
        ];
    }

    /**
     * Calcula a taxa da maquininha sobre a parte paga no cartão (valor com
     * desconto − $foraDoCartao). Repassada ao comprador, ela é somada ao
     * valor do projeto; absorvida pela empresa, o valor não muda. Em ambos
     * os casos a taxa vira despesa do projeto (ver sincronizarTaxaCartao).
     */
    private function aplicarCartao(array $data, float $foraDoCartao, ?Projeto $atual = null): array
    {
        $campos = ['maquininha_bandeira_id', 'cartao_descricao', 'cartao_parcelas', 'cartao_taxa_percentual',
            'cartao_repasse', 'cartao_valor', 'cartao_taxa', 'cartao_acrescimo'];

        if (($data['condicao_pagamento'] ?? null) !== CondicaoPagamento::Cartao->value || ($data['valor_final'] ?? null) === null) {
            return array_merge($data, array_fill_keys($campos, null));
        }

        $bandeira = MaquininhaBandeira::with(['maquininha', 'taxas'])->findOrFail($data['maquininha_bandeira_id']);
        $parcelas = (int) $data['cartao_parcelas'];
        $mantem = $atual?->isCartao()
            && (int) $atual->maquininha_bandeira_id === $bandeira->id
            && $atual->cartao_parcelas === $parcelas;
        $percentual = $mantem ? (float) $atual->cartao_taxa_percentual : $bandeira->percentualPara($parcelas);

        $base = (float) $data['valor_final'];
        $noCartao = round(max(0, $base - max(0, $foraDoCartao)), 2);
        $simulacao = MaquininhaService::simular($noCartao, $percentual, RepasseJuros::from($data['cartao_repasse']));
        $acrescimo = round($simulacao['valor_cobrado'] - $noCartao, 2);

        return array_merge($data, [
            'maquininha_bandeira_id' => $bandeira->id,
            'cartao_descricao' => $bandeira->maquininha->nome . ' · ' . $bandeira->nome,
            'cartao_parcelas' => $parcelas,
            'cartao_taxa_percentual' => $percentual,
            'cartao_valor' => $simulacao['valor_cobrado'],
            'cartao_taxa' => $simulacao['taxa_valor'],
            'cartao_acrescimo' => $acrescimo,
            'valor_final' => round($base + $acrescimo, 2),
        ]);
    }

    /** Mantém uma despesa "Taxa da maquininha" igual à taxa gravada no projeto. */
    private function sincronizarTaxaCartao(Projeto $projeto): void
    {
        $despesa = $projeto->despesas()->where('categoria', CategoriaDespesa::TAXA_MAQUININHA)->first();

        if (! $projeto->isCartao() || (float) $projeto->cartao_taxa <= 0) {
            $despesa?->delete();

            return;
        }

        $data = $despesa?->data_despesa ?? $projeto->data_inicio ?? now();
        $modalidade = Maquininha::modalidadeLabel($projeto->cartao_parcelas);

        $attrs = [
            'descricao' => sprintf('%s · %s (%s%%)', $projeto->cartao_descricao, $modalidade, number_format((float) $projeto->cartao_taxa_percentual, 2, ',', '.')),
            'valor' => $projeto->cartao_taxa,
            'data_despesa' => $data,
            'status' => StatusDespesa::Pago->value,
            'data_pagamento' => $data,
        ];

        $despesa
            ? $despesa->update($attrs)
            : $projeto->despesas()->create(['categoria' => CategoriaDespesa::TAXA_MAQUININHA] + $attrs);
    }

    private function normalize(array $data): array
    {
        if (isset($data['nome'])) {
            $data['nome'] = trim((string) $data['nome']);
        }

        // Sem valor não há desconto.
        if (array_key_exists('valor_final', $data) && ($data['valor_final'] === null || $data['valor_final'] === '')) {
            $data['desconto'] = $data['desconto_percentual'] = null;
        }

        foreach (['valor_final', 'desconto_percentual', 'desconto', 'numero_parcelas', 'primeiro_vencimento', 'data_inicio', 'data_conclusao', 'observacoes'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
