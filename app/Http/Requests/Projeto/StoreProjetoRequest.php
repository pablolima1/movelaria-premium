<?php

namespace App\Http\Requests\Projeto;

use App\Enums\CondicaoPagamento;
use App\Enums\FormaPagamento;
use App\Enums\RepasseJuros;
use App\Enums\StatusProjeto;
use App\Http\Requests\Concerns\NormalizesMoney;
use App\Models\Maquininha;
use App\Models\MaquininhaTaxa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProjetoRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $condicao = $this->input('condicao_pagamento') ?: CondicaoPagamento::AVista->value;

        // O campo "Valor total" chega cheio; o desconto vem em % e o que fica
        // salvo em valor_final é o valor já com desconto.
        $bruto = $this->normalizeMoney($this->input('valor_final'));
        $percentual = $this->normalizePercent($this->input('desconto_percentual'));
        $desconto = null;
        $valorFinal = $bruto;
        if (is_numeric($bruto) && is_numeric($percentual) && (float) $percentual > 0 && (float) $percentual <= 100) {
            $desconto = round((float) $bruto * (float) $percentual / 100, 2);
            $valorFinal = number_format(max(0, (float) $bruto - $desconto), 2, '.', '');
            $desconto = number_format($desconto, 2, '.', '');
        }

        $cartao = $condicao === CondicaoPagamento::Cartao->value;

        $this->merge([
            'condicao_pagamento' => $condicao,
            'maquininha_bandeira_id' => $cartao ? ($this->input('maquininha_bandeira_id') ?: null) : null,
            'cartao_parcelas' => $cartao && $this->filled('cartao_parcelas') ? $this->input('cartao_parcelas') : null,
            'cartao_repasse' => $cartao ? ($this->input('cartao_repasse') ?: null) : null,
            'numero_parcelas' => $condicao === CondicaoPagamento::Parcelado->value && $this->filled('numero_parcelas')
                ? $this->input('numero_parcelas')
                : null,
            'primeiro_vencimento' => $condicao === CondicaoPagamento::Parcelado->value && $this->filled('primeiro_vencimento')
                ? $this->input('primeiro_vencimento')
                : null,
            'nome' => trim((string) $this->input('nome')),
            'valor_bruto' => $bruto,
            'desconto_percentual' => $percentual,
            'desconto' => $desconto,
            'valor_final' => $valorFinal,
            'entrada_valor' => $this->normalizeMoney($this->input('entrada_valor')),
            ...$this->emptyToNull(['data_inicio', 'data_conclusao', 'observacoes', 'entrada_forma_pagamento', 'entrada_data']),
        ]);
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')],
            'tipo_projeto_id' => ['required', 'integer', $this->tipoProjetoRule()],
            'nome' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(StatusProjeto::class)],
            'valor_final' => ['nullable', 'required_if:condicao_pagamento,cartao', 'numeric', 'min:0', 'max:9999999999.99'],
            'desconto_percentual' => ['bail', 'nullable', 'prohibited_if:valor_bruto,null', 'numeric', 'gt:0', 'max:100'],
            'desconto' => ['nullable', 'numeric'],
            'condicao_pagamento' => ['required', Rule::enum(CondicaoPagamento::class)],
            'numero_parcelas' => ['nullable', 'required_if:condicao_pagamento,parcelado', 'integer', 'min:2', 'max:' . CondicaoPagamento::MAX_PARCELAS],
            'primeiro_vencimento' => ['nullable', 'required_if:condicao_pagamento,parcelado', 'date'],
            // Cartão: bandeira + modalidade (0 = débito) + quem paga a taxa.
            'maquininha_bandeira_id' => ['nullable', 'required_if:condicao_pagamento,cartao', 'integer', $this->bandeiraRule()],
            'cartao_parcelas' => ['nullable', 'required_if:condicao_pagamento,cartao', 'integer', 'min:0', 'max:' . Maquininha::MAX_PARCELAS],
            'cartao_repasse' => ['nullable', 'required_if:condicao_pagamento,cartao', Rule::enum(RepasseJuros::class)],
            'data_inicio' => ['nullable', 'date'],
            'data_conclusao' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'observacoes' => ['nullable', 'string'],
            // Entrada (opcional): já lança um recebimento junto com o projeto.
            'entrada_valor' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.99'],
            'entrada_forma_pagamento' => ['nullable', 'required_with:entrada_valor', Rule::enum(FormaPagamento::class)],
            'entrada_data' => ['nullable', 'required_with:entrada_valor', 'date'],
        ];
    }

    /** A entrada não pode passar do valor total do projeto. */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validarTaxaCartao($validator),
            function (Validator $validator) {
                $total = $this->input('valor_final');
                $entrada = $this->input('entrada_valor');

                if ($entrada === null || $total === null || $validator->errors()->hasAny(['entrada_valor', 'valor_final'])) {
                    return;
                }

                if ((float) $entrada > (float) $total + 0.005) {
                    $validator->errors()->add('entrada_valor', 'A entrada não pode ser maior que o valor do projeto (já com desconto).');
                } elseif (in_array($this->input('condicao_pagamento'), [CondicaoPagamento::Parcelado->value, CondicaoPagamento::Cartao->value], true) && (float) $entrada >= (float) $total - 0.005) {
                    $validator->errors()->add('entrada_valor', 'A entrada quita o projeto inteiro. Escolha "À vista" ou reduza a entrada.');
                }
            },
        ];
    }

    /** A modalidade escolhida precisa ter taxa cadastrada na bandeira. */
    protected function validarTaxaCartao(Validator $validator): void
    {
        if ($this->input('condicao_pagamento') !== CondicaoPagamento::Cartao->value
            || $validator->errors()->hasAny(['maquininha_bandeira_id', 'cartao_parcelas'])
            || $this->mantemCartaoAtual()) {
            return;
        }

        $existe = MaquininhaTaxa::query()
            ->where('maquininha_bandeira_id', $this->input('maquininha_bandeira_id'))
            ->where('parcelas', $this->input('cartao_parcelas'))
            ->exists();

        if (! $existe) {
            $validator->errors()->add('cartao_parcelas', 'Essa bandeira não tem taxa cadastrada para a modalidade escolhida.');
        }
    }

    /** Na edição, manter a mesma bandeira e modalidade preserva a taxa gravada. */
    protected function mantemCartaoAtual(): bool
    {
        return false;
    }

    /** Só bandeiras de maquininhas ativas. */
    protected function bandeiraRule(): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('maquininha_bandeiras', 'id')
            ->where(fn ($q) => $q->whereIn('maquininha_id', Maquininha::query()->ativas()->select('id')));
    }

    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'tipo_projeto_id' => 'tipo de projeto',
            'nome' => 'nome',
            'status' => 'situação',
            'valor_final' => 'valor total',
            'desconto_percentual' => 'desconto',
            'condicao_pagamento' => 'forma de pagamento',
            'numero_parcelas' => 'número de parcelas',
            'primeiro_vencimento' => '1º vencimento',
            'data_inicio' => 'data de início',
            'data_conclusao' => 'data de conclusão',
            'observacoes' => 'observações',
            'maquininha_bandeira_id' => 'bandeira do cartão',
            'cartao_parcelas' => 'modalidade do cartão',
            'cartao_repasse' => 'quem paga a taxa',
            'entrada_valor' => 'valor da entrada',
            'entrada_forma_pagamento' => 'forma de pagamento da entrada',
            'entrada_data' => 'data da entrada',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_projeto_id.exists' => 'Selecione um tipo de projeto ativo.',
            'desconto_percentual.max' => 'O desconto não pode passar de 100%.',
            'desconto_percentual.gt' => 'Informe um desconto maior que 0%.',
            'desconto_percentual.numeric' => 'Informe o desconto em %, ex.: 5 ou 2,5.',
            'desconto_percentual.prohibited_if' => 'Informe o valor total para aplicar um desconto.',
            'numero_parcelas.required_if' => 'Informe em quantas parcelas o cliente vai pagar.',
            'primeiro_vencimento.required_if' => 'Informe a data de vencimento da 1ª parcela.',
            'valor_final.required_if' => 'Informe o valor total para calcular a taxa da maquininha.',
            'maquininha_bandeira_id.required_if' => 'Escolha a bandeira do cartão.',
            'maquininha_bandeira_id.exists' => 'Escolha uma bandeira de uma maquininha ativa.',
            'cartao_parcelas.required_if' => 'Escolha débito ou em quantas vezes no crédito.',
            'cartao_repasse.required_if' => 'Informe quem paga a taxa da maquininha.',
            'entrada_valor.gt' => 'Informe um valor de entrada maior que zero.',
            'entrada_forma_pagamento.required_with' => 'Informe como a entrada foi paga.',
            'entrada_data.required_with' => 'Informe a data em que a entrada foi paga.',
            'data_conclusao.after_or_equal' => 'A data de conclusão deve ser igual ou posterior à data de início.',
        ];
    }

    /** "5", "2,5", "10%" -> "5", "2.5", "10". Zero ou vazio = sem desconto. */
    private function normalizePercent(mixed $value): ?string
    {
        $value = str_replace(['%', ' '], '', trim((string) $value));
        $value = str_replace(',', '.', $value);

        if ($value === '' || (is_numeric($value) && (float) $value == 0)) {
            return null;
        }

        return $value;
    }

    protected function tipoProjetoRule(): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('tipos_projeto', 'id')->where('ativo', true);
    }
}
