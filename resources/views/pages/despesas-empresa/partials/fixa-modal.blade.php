{{-- Cadastro (modo create) e alteração a partir de um mês (modo edit) de despesa fixa. --}}
@php
    $inputClass = 'dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';
    $reabrir = in_array($modalAberto, ['fixa-create', 'fixa-edit'], true);
    $modal = $reabrir ? $modalAberto : 'fixa';
@endphp

<x-ui.modal :isOpen="false" class="max-w-[560px]">
    <div
        x-data="{
            form: @js($reabrir ? [
                'modo' => $modalAberto === 'fixa-edit' ? 'edit' : 'create',
                'id' => old('_id'),
                'descricao' => old('descricao', ''),
                'valor' => \App\Helpers\Formatter::moneyInput(old('valor', '')),
                'vigente_desde' => substr((string) old('vigente_desde', $mesParam), 0, 7),
                'inicio' => old('_inicio', ''),
            ] : ['modo' => 'create', 'id' => null, 'descricao' => '', 'valor' => '', 'vigente_desde' => $mesParam, 'inicio' => '']),
            get action() {
                return this.form.modo === 'edit'
                    ? '{{ url('despesas-empresa/fixas') }}/' + this.form.id
                    : '{{ route('despesas-empresa.fixas.store') }}';
            },
            init() {
                @if ($reabrir) this.$nextTick(() => open = true); @endif
            }
        }"
        @open-fixa.window="form = { inicio: '', ...$event.detail }; open = true"
        class="relative w-full max-w-[560px] overflow-y-auto rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11"
    >
        <div class="px-2 pr-14">
            <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                x-text="form.modo === 'edit' ? 'Alterar despesa fixa' : 'Nova despesa fixa'"></h4>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400 lg:mb-7" x-show="form.modo === 'create'">
                O valor será descontado do lucro todo mês, a partir do mês de início, até você alterar ou encerrar.
            </p>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400 lg:mb-7" x-show="form.modo === 'edit'">
                O novo valor vale a partir do mês escolhido. Os meses anteriores continuam com o valor antigo.
            </p>
        </div>

        <form method="POST" :action="action" class="flex flex-col">
            @csrf
            <template x-if="form.modo === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="_modal" :value="form.modo === 'edit' ? 'fixa-edit' : 'fixa-create'">
            <input type="hidden" name="_id" :value="form.id">
            <input type="hidden" name="_inicio" :value="form.inicio">
            <input type="hidden" name="_mes" value="{{ $mesParam }}">

            <div class="grid grid-cols-1 gap-x-6 gap-y-5 px-2 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="{{ $labelClass }}">Descrição <span class="text-error-500">*</span></label>
                    <input type="text" name="descricao" x-model="form.descricao" maxlength="255" placeholder="Ex.: Aluguel do galpão" class="{{ $inputClass }}" required />
                    @include('pages.projetos.partials.field-error', ['field' => 'descricao'])
                </div>

                <div>
                    <label class="{{ $labelClass }}">Valor por mês <span class="text-error-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">R$</span>
                        <input type="text" name="valor" inputmode="numeric" x-model="form.valor" x-money placeholder="0,00" class="{{ $inputClass }} pl-11 text-base font-semibold" required />
                    </div>
                    @include('pages.projetos.partials.field-error', ['field' => 'valor'])
                </div>

                <div>
                    <label class="{{ $labelClass }}" x-text="form.modo === 'edit' ? 'Vale a partir de' : 'Mês de início'"></label>
                    <input type="month" name="vigente_desde" x-model="form.vigente_desde" :min="form.inicio || null" class="{{ $inputClass }}" required />
                    @include('pages.projetos.partials.field-error', ['field' => 'vigente_desde'])
                </div>
            </div>

            @include('pages.despesas-empresa.partials.modal-actions', ['label' => 'Salvar'])
        </form>
    </div>
</x-ui.modal>
