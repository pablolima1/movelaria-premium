{{-- Campos do projeto. Requer um objeto Alpine `form` no escopo e $modal (chave do modal). --}}
@php
    $inputClass = 'dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';
@endphp

<div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="{{ $labelClass }}">Nome do projeto <span class="text-error-500">*</span></label>
        <input type="text" name="nome" x-model="form.nome" maxlength="255" placeholder="Ex.: Cozinha planejada apto 302" class="{{ $inputClass }}" required />
        @include('pages.projetos.partials.field-error', ['field' => 'nome'])
    </div>

    <div class="sm:col-span-2">
        <label class="{{ $labelClass }}">Cliente <span class="text-error-500">*</span></label>
        <select name="cliente_id" x-model="form.cliente_id" class="{{ $inputClass }}" required>
            <option value="">Selecione o cliente</option>
            @foreach ($clientes as $id => $nome)
                <option value="{{ $id }}">{{ $nome }}</option>
            @endforeach
        </select>
        @if ($clientes->isEmpty())
            <p class="mt-1 text-theme-xs text-warning-600 dark:text-orange-400">
                Nenhum cliente cadastrado. <a href="{{ route('clientes.index') }}" class="font-medium underline">Cadastre um cliente</a> primeiro.
            </p>
        @endif
        @include('pages.projetos.partials.field-error', ['field' => 'cliente_id'])
    </div>

    <div>
        <label class="{{ $labelClass }}">Tipo de projeto <span class="text-error-500">*</span></label>
        <select name="tipo_projeto_id" x-model="form.tipo_projeto_id" class="{{ $inputClass }}" required>
            <option value="">Selecione</option>
            @foreach ($tipos as $tipo)
                @continue(! $tipo->ativo && $tipo->id !== ($tipoAtualId ?? null))
                <option value="{{ $tipo->id }}">{{ $tipo->nome }}{{ $tipo->ativo ? '' : ' (inativo)' }}</option>
            @endforeach
        </select>
        @include('pages.projetos.partials.field-error', ['field' => 'tipo_projeto_id'])
    </div>

    <div>
        <label class="{{ $labelClass }}">Situação <span class="text-error-500">*</span></label>
        <select name="status" x-model="form.status" class="{{ $inputClass }}" required>
            @foreach (\App\Enums\StatusProjeto::options() as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        @include('pages.projetos.partials.field-error', ['field' => 'status'])
    </div>

    <div
        class="sm:col-span-2 grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2"
        x-data="{
            num(v) { return parseFloat(String(v ?? '').replace(/\./g, '').replace(',', '.')) || 0 },
            brl(v) { return v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) },
            get bruto() { return this.num(this.form.valor_final) },
            get pct() { return parseFloat(String(this.form.desconto_percentual ?? '').replace('%', '').replace(',', '.')) || 0 },
            get desc() { return Math.round(this.bruto * this.pct) / 100 },
            get liquido() { return Math.max(0, this.bruto - this.desc) },
        }"
    >
        <div>
            <label class="{{ $labelClass }}">Valor total do projeto</label>
            <div class="relative">
                <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">R$</span>
                <input type="text" name="valor_final" inputmode="numeric" x-model="form.valor_final"
                    x-money placeholder="0,00" class="{{ $inputClass }} pl-11" />
            </div>
            @include('pages.projetos.partials.field-error', ['field' => 'valor_final'])
        </div>

        <div>
            <label class="{{ $labelClass }}">Desconto <span class="font-normal text-gray-400">(opcional)</span></label>
            <div class="relative">
                <input type="text" name="desconto_percentual" inputmode="decimal" x-model="form.desconto_percentual"
                    maxlength="6" placeholder="Ex.: 5" class="{{ $inputClass }} pr-10" />
                <span class="pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">%</span>
            </div>
            @include('pages.projetos.partials.field-error', ['field' => 'desconto_percentual'])
        </div>

        <div x-show="pct > 0 && bruto > 0" style="display: none;" class="sm:col-span-2 flex flex-wrap items-baseline justify-between gap-2 rounded-xl bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
            <span class="text-sm text-gray-700 dark:text-gray-300">
                Valor com desconto
                <span class="text-theme-xs text-gray-500 dark:text-gray-400" x-show="pct <= 100" x-text="'(− ' + brl(desc) + ')'"></span>
            </span>
            <span class="text-lg font-bold" :class="pct > 100 ? 'text-error-600 dark:text-error-500' : 'text-brand-600 dark:text-brand-400'"
                x-text="pct > 100 ? 'Desconto acima de 100%' : brl(liquido)"></span>
        </div>

        <p class="sm:col-span-2 -mt-3 text-theme-xs text-gray-500 dark:text-gray-400">O imposto é calculado sobre o valor com desconto, exceto o que for pago em dinheiro ou cheque.</p>
    </div>

    {{-- Entrada (só no cadastro): já lança o recebimento com a descrição "Entrada" --}}
    @if ($modal === 'projeto-create')
        <div class="sm:col-span-2 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-gray-700 dark:text-gray-400">
                <input type="checkbox" x-model="form.tem_entrada"
                    class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700" />
                Cliente já pagou uma entrada
            </label>

            <template x-if="form.tem_entrada">
                <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $labelClass }}">Valor da entrada <span class="text-error-500">*</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">R$</span>
                            <input type="text" name="entrada_valor" inputmode="numeric" x-model="form.entrada_valor"
                                x-money placeholder="0,00" class="{{ $inputClass }} pl-11" required />
                        </div>
                        <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Será lançada nos recebimentos do projeto com a descrição "Entrada".</p>
                        @include('pages.projetos.partials.field-error', ['field' => 'entrada_valor'])
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">Data da entrada <span class="text-error-500">*</span></label>
                        <x-form.data name="entrada_data" model="form.entrada_data" :required="true" />
                        @include('pages.projetos.partials.field-error', ['field' => 'entrada_data'])
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">Forma de pagamento <span class="text-error-500">*</span></label>
                        <select name="entrada_forma_pagamento" x-model="form.entrada_forma_pagamento" class="{{ $inputClass }}" required>
                            @foreach (\App\Enums\FormaPagamento::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p x-show="@js(\App\Enums\FormaPagamento::isentasImposto()).includes(form.entrada_forma_pagamento)" style="display: none;" class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Dinheiro e cheque não entram no cálculo do imposto.</p>
                        @include('pages.projetos.partials.field-error', ['field' => 'entrada_forma_pagamento'])
                    </div>
                </div>
            </template>
        </div>
    @endif

    {{-- Forma de pagamento do cliente --}}
    <div class="sm:col-span-2">
        <label class="{{ $labelClass }}">Pagamento do cliente <span class="text-error-500">*</span></label>
        <input type="hidden" name="condicao_pagamento" :value="form.condicao_pagamento">
        <div class="grid grid-cols-3 gap-1 rounded-xl bg-gray-100 p-1 dark:bg-white/[0.04]">
            @foreach (\App\Enums\CondicaoPagamento::options() as $value => $label)
                <button type="button" @click="form.condicao_pagamento = '{{ $value }}'"
                    class="rounded-lg py-2.5 text-sm font-medium transition"
                    :class="form.condicao_pagamento === '{{ $value }}' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-500 dark:text-gray-400'">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @include('pages.projetos.partials.field-error', ['field' => 'condicao_pagamento'])
    </div>

    <template x-if="form.condicao_pagamento === 'cartao'">
        @include('pages.projetos.partials.cartao-fields')
    </template>

    <template x-if="form.condicao_pagamento === 'parcelado'">
        <div class="sm:col-span-2">
            <label class="{{ $labelClass }}">Número de parcelas <span class="text-error-500">*</span></label>
            <select name="numero_parcelas" x-model="form.numero_parcelas" class="{{ $inputClass }}" required>
                <option value="">Selecione</option>
                @for ($n = 2; $n <= \App\Enums\CondicaoPagamento::MAX_PARCELAS; $n++)
                    <option value="{{ $n }}">{{ $n }}x</option>
                @endfor
            </select>
            <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400"
                x-show="form.numero_parcelas && form.valor_final"
                x-text="(() => {
                    const num = (v) => parseFloat(String(v ?? '').replace(/\./g, '').replace(',', '.')) || 0;
                    const entrada = form.tem_entrada ? num(form.entrada_valor) : 0;
                    // Parcelas dividem o valor já com desconto.
                    const bruto = num(form.valor_final);
                    const pct = Math.min(100, parseFloat(String(form.desconto_percentual ?? '').replace('%', '').replace(',', '.')) || 0);
                    const total = bruto - Math.round(bruto * pct) / 100;
                    const parcela = Math.max(0, total - entrada) / Number(form.numero_parcelas);
                    return (entrada > 0 ? 'Entrada + ' : '') + form.numero_parcelas + 'x de ' + parcela.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                })()"></p>
            @include('pages.projetos.partials.field-error', ['field' => 'numero_parcelas'])
        </div>
    </template>

    <template x-if="form.condicao_pagamento === 'parcelado'">
        <div class="sm:col-span-2">
            <label class="{{ $labelClass }}">Vencimento da 1ª parcela <span class="text-error-500">*</span></label>
            <x-form.data name="primeiro_vencimento" model="form.primeiro_vencimento" :required="true" />
            <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">As demais vencem no mesmo dia dos meses seguintes. Dá para remarcar cada uma depois.</p>
            @include('pages.projetos.partials.field-error', ['field' => 'primeiro_vencimento'])
        </div>
    </template>

    <div>
        <label class="{{ $labelClass }}">Data de início</label>
        <x-form.data name="data_inicio" model="form.data_inicio" />
        <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Define a alíquota de imposto aplicada.</p>
        @include('pages.projetos.partials.field-error', ['field' => 'data_inicio'])
    </div>

    <div>
        <label class="{{ $labelClass }}">Data de conclusão</label>
        <x-form.data name="data_conclusao" model="form.data_conclusao" min="form.data_inicio" />
        @include('pages.projetos.partials.field-error', ['field' => 'data_conclusao'])
    </div>

    <div class="sm:col-span-2">
        <label class="{{ $labelClass }}">Observações</label>
        <textarea name="observacoes" rows="3" x-model="form.observacoes" placeholder="Detalhes do projeto, medidas, acabamentos..."
            class="{{ str_replace('h-11 ', '', $inputClass) }}"></textarea>
        @include('pages.projetos.partials.field-error', ['field' => 'observacoes'])
    </div>
</div>
