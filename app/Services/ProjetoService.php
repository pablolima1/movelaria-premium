<?php

namespace App\Services;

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

    public function formOptions(): array
    {
        return [
            'clientes' => $this->repository->clientesOptions(),
            'tipos' => $this->repository->tiposOptions(),
        ];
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
            $projeto = $this->repository->create($this->normalize($data));

            // A entrada é lançada antes das parcelas para que elas dividam só o saldo.
            if ($entrada) {
                $projeto->recebimentos()->create($entrada);
            }

            $this->parcelas->sincronizar($projeto, forcar: true);

            return $projeto;
        });
    }

    public function update(Projeto $projeto, array $data): Projeto
    {
        return DB::transaction(function () use ($projeto, $data) {
            $this->extrairEntrada($data);
            $this->repository->update($projeto, $this->normalize($data));
            $this->parcelas->sincronizar($projeto, forcar: $projeto->wasChanged(ParcelaService::CAMPOS_PLANO));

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
