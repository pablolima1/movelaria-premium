{{-- Pagamento no cartão: bandeira, modalidade, quem paga a taxa e simulação. Usa `form` do escopo. --}}
@php
    // id da bandeira => { parcelas: percentual } (objeto JS, chaves preservadas)
    $bandeirasMap = [];
    foreach ($maquininhasCartao as $m) {
        foreach ($m['bandeiras'] as $b) {
            $bandeirasMap[$b['id']] = (object) $b['taxas'];
        }
    }
    $agrupar = count($maquininhasCartao) > 1;
@endphp

<div class="sm:col-span-2 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
    x-data="{
        taxasPorBandeira: @js((object) $bandeirasMap),
        comparar: false,
        num(v) { return parseFloat(String(v ?? '').replace(/\./g, '').replace(',', '.')) || 0 },
        r2(v) { return Math.round((v + Number.EPSILON) * 100) / 100 },
        brl(v) { return v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) },
        pctFmt(v) { return v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%' },
        label(p) { return p === 0 ? 'Débito' : p + 'x' },
        get taxas() { return this.taxasPorBandeira[this.form.maquininha_bandeira_id] || {} },
        get modalidades() { return Object.keys(this.taxas).map(Number).sort((a, b) => a - b) },
        taxa(p) {
            const s = this.form.cartao_snapshot;
            if (s && String(s.bandeira_id) === String(this.form.maquininha_bandeira_id) && Number(s.parcelas) === p) return s.percentual;
            return this.taxas[p] ?? null;
        },
        get base() {
            const bruto = this.num(this.form.valor_final);
            const pct = Math.min(100, parseFloat(String(this.form.desconto_percentual ?? '').replace('%', '').replace(',', '.')) || 0);
            return this.r2(bruto - Math.round(bruto * pct) / 100);
        },
        get fora() {
            if (this.form.cartao_fora !== null && this.form.cartao_fora !== undefined) return Number(this.form.cartao_fora);
            return this.form.tem_entrada ? this.num(this.form.entrada_valor) : 0;
        },
        get noCartao() { return Math.max(0, this.r2(this.base - this.fora)) },
        simular(p) {
            const pct = this.taxa(p);
            if (pct === null) return null;
            const t = pct / 100;
            const v = this.noCartao;
            const cobrado = this.form.cartao_repasse === 'comprador' && t < 1 ? this.r2(v / (1 - t)) : v;
            const taxa = this.r2(cobrado * t);
            return { pct, cobrado, taxa, liquido: this.r2(cobrado - taxa), parcela: p > 0 ? cobrado / p : cobrado, acrescimo: this.r2(cobrado - v) };
        },
        get escolhida() { return this.form.cartao_parcelas === '' ? null : Number(this.form.cartao_parcelas) },
        get sim() { return this.escolhida === null ? null : this.simular(this.escolhida) },
        trocarBandeira() {
            if (this.escolhida !== null && this.taxa(this.escolhida) === null) this.form.cartao_parcelas = '';
        },
    }"
>
    @if (empty($maquininhasCartao))
        <p class="text-sm text-warning-600 dark:text-orange-400">
            Nenhuma maquininha ativa com taxas cadastradas.
            <a href="{{ route('maquininhas.index') }}" class="font-medium underline">Cadastre as taxas</a> para usar o cartão.
        </p>
    @else
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="{{ $labelClass }}">Bandeira <span class="text-error-500">*</span></label>
                <select name="maquininha_bandeira_id" x-model="form.maquininha_bandeira_id" @change="trocarBandeira()" class="{{ $inputClass }}" required>
                    <option value="">Selecione</option>
                    @foreach ($maquininhasCartao as $maquininha)
                        @if ($agrupar) <optgroup label="{{ $maquininha['nome'] }}"> @endif
                        @foreach ($maquininha['bandeiras'] as $bandeira)
                            <option value="{{ $bandeira['id'] }}">{{ $bandeira['nome'] }}</option>
                        @endforeach
                        @if ($agrupar) </optgroup> @endif
                    @endforeach
                </select>
                @include('pages.projetos.partials.field-error', ['field' => 'maquininha_bandeira_id'])
            </div>

            <div>
                <label class="{{ $labelClass }}">Modalidade <span class="text-error-500">*</span></label>
                <select name="cartao_parcelas" x-model="form.cartao_parcelas" class="{{ $inputClass }}" required>
                    <option value="">Selecione</option>
                    <template x-for="p in modalidades" :key="p">
                        <option :value="String(p)" :selected="String(p) === String(form.cartao_parcelas)" x-text="label(p) + ' · ' + pctFmt(taxa(p))"></option>
                    </template>
                </select>
                @include('pages.projetos.partials.field-error', ['field' => 'cartao_parcelas'])
            </div>
        </div>

        <div class="mt-4">
            <span class="{{ $labelClass }}">Quem paga a taxa?</span>
            <input type="hidden" name="cartao_repasse" :value="form.cartao_repasse">
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1 dark:bg-white/[0.04]">
                @foreach (['comprador' => 'Cliente paga', 'empresa' => 'Empresa absorve'] as $value => $rotulo)
                    <button type="button" @click="form.cartao_repasse = '{{ $value }}'"
                        class="rounded-lg py-2.5 text-sm font-medium transition"
                        :class="form.cartao_repasse === '{{ $value }}' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-500 dark:text-gray-400'">
                        {{ $rotulo }}
                    </button>
                @endforeach
            </div>
            @include('pages.projetos.partials.field-error', ['field' => 'cartao_repasse'])
        </div>

        {{-- Simulação da modalidade escolhida --}}
        <template x-if="sim && base > 0">
            <div class="mt-4 space-y-1.5 rounded-xl bg-brand-50 px-4 py-3 text-sm dark:bg-brand-500/10">
                <div class="flex justify-between gap-2 text-gray-600 dark:text-gray-300">
                    <span>Valor do projeto</span><span class="tabular-nums" x-text="brl(base)"></span>
                </div>
                <div class="flex justify-between gap-2 text-gray-600 dark:text-gray-300" x-show="fora > 0">
                    <span>Já pago fora do cartão</span><span class="tabular-nums" x-text="'− ' + brl(Math.min(fora, base))"></span>
                </div>
                <div class="flex justify-between gap-2 text-gray-600 dark:text-gray-300">
                    <span x-text="'Taxa da maquininha (' + pctFmt(sim.pct) + ')'"></span><span class="tabular-nums" x-text="brl(sim.taxa)"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2 border-t border-brand-100 pt-2 dark:border-brand-500/20">
                    <span class="font-medium text-gray-800 dark:text-white/90">Cliente paga no cartão</span>
                    <span class="text-right">
                        <span class="block text-lg font-bold tabular-nums text-brand-600 dark:text-brand-400" x-text="brl(sim.cobrado)"></span>
                        <span class="block text-theme-xs text-gray-500 dark:text-gray-400" x-show="escolhida > 0" x-text="escolhida + 'x de ' + brl(sim.parcela)"></span>
                    </span>
                </div>
                <div class="flex justify-between gap-2 font-medium text-gray-800 dark:text-white/90">
                    <span>Empresa recebe</span><span class="tabular-nums" x-text="brl(sim.liquido)"></span>
                </div>
                <p class="pt-1 text-theme-xs text-gray-500 dark:text-gray-400"
                    x-text="form.cartao_repasse === 'comprador'
                        ? 'O valor do projeto passa a ser ' + brl(r2(base + sim.acrescimo)) + ' (o imposto é calculado sobre ele) e a taxa entra como despesa.'
                        : 'O valor do projeto não muda; a taxa entra como despesa do projeto.'"></p>
            </div>
        </template>
        <p x-show="base <= 0" class="mt-3 text-theme-xs text-gray-500 dark:text-gray-400">Informe o valor total para ver a simulação.</p>

        {{-- Comparar todas as modalidades (bom para mostrar ao cliente) --}}
        <div class="mt-3" x-show="base > 0 && modalidades.length">
            <button type="button" @click="comparar = !comparar" class="inline-flex items-center gap-1 text-sm font-medium text-brand-500 hover:text-brand-600">
                <span x-text="comparar ? 'Ocultar comparação' : 'Comparar todas as parcelas'"></span>
                <svg :class="comparar && 'rotate-180'" class="transition" width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="comparar" class="mt-2 overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-theme-xs text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                            <th class="px-3 py-2 text-left font-medium">Modalidade</th>
                            <th class="px-3 py-2 text-right font-medium">Cliente paga</th>
                            <th class="px-3 py-2 text-right font-medium">Empresa recebe</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="p in modalidades" :key="p">
                            <tr @click="form.cartao_parcelas = String(p)" class="cursor-pointer border-t border-gray-100 dark:border-gray-800"
                                :class="escolhida === p ? 'bg-brand-50 dark:bg-brand-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/[0.03]'">
                                <td class="px-3 py-2">
                                    <span class="font-medium text-gray-800 dark:text-white/90" x-text="label(p)"></span>
                                    <span class="block text-theme-xs text-gray-500 dark:text-gray-400" x-text="pctFmt(taxa(p))"></span>
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    <span class="text-gray-800 dark:text-white/90" x-text="p > 0 ? p + 'x ' + brl(simular(p).parcela) : brl(simular(p).cobrado)"></span>
                                    <span class="block text-theme-xs text-gray-500 dark:text-gray-400" x-show="p > 1" x-text="brl(simular(p).cobrado)"></span>
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums text-gray-700 dark:text-gray-300" x-text="brl(simular(p).liquido)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
