@php
    $inputClass = 'dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';
    $reabrir = in_array($modalAberto, ['mensal-create', 'mensal-edit'], true);
    $modal = $reabrir ? $modalAberto : 'mensal';
@endphp

<x-ui.modal :isOpen="false" class="max-w-[560px]">
    <div
        x-data="{
            form: @js($reabrir ? [
                'modo' => $modalAberto === 'mensal-edit' ? 'edit' : 'create',
                'id' => old('_id'),
                'categoria' => old('categoria', 'combustivel'),
                'descricao' => old('descricao', '') ?? '',
                'valor' => \App\Helpers\Formatter::moneyInput(old('valor', '')),
                'competencia' => substr((string) old('competencia', $mesParam), 0, 7),
            ] : ['modo' => 'create', 'id' => null, 'categoria' => 'combustivel', 'descricao' => '', 'valor' => '', 'competencia' => $mesParam]),
            get action() {
                return this.form.modo === 'edit'
                    ? '{{ url('despesas-empresa/mensais') }}/' + this.form.id
                    : '{{ route('despesas-empresa.mensais.store') }}';
            },
            init() {
                @if ($reabrir) this.$nextTick(() => open = true); @endif
            }
        }"
        @open-mensal.window="form = $event.detail; open = true"
        class="relative w-full max-w-[560px] overflow-y-auto rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11"
    >
        <div class="px-2 pr-14">
            <h4 class="mb-6 text-2xl font-semibold text-gray-800 dark:text-white/90"
                x-text="form.modo === 'edit' ? 'Editar despesa do mês' : 'Lançar despesa do mês'"></h4>
        </div>

        <form method="POST" :action="action" class="flex flex-col">
            @csrf
            <template x-if="form.modo === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="_modal" :value="form.modo === 'edit' ? 'mensal-edit' : 'mensal-create'">
            <input type="hidden" name="_id" :value="form.id">
            <input type="hidden" name="_mes" value="{{ $mesParam }}">

            <div class="grid grid-cols-1 gap-x-6 gap-y-5 px-2 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="{{ $labelClass }}">Valor <span class="text-error-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">R$</span>
                        <input type="text" name="valor" inputmode="numeric" x-model="form.valor" x-money placeholder="0,00" class="{{ $inputClass }} pl-11 text-base font-semibold" required />
                    </div>
                    @include('pages.projetos.partials.field-error', ['field' => 'valor'])
                </div>

                <div>
                    <label class="{{ $labelClass }}">Categoria <span class="text-error-500">*</span></label>
                    <select name="categoria" x-model="form.categoria" class="{{ $inputClass }}" required>
                        @foreach (\App\Enums\CategoriaDespesaMensal::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @include('pages.projetos.partials.field-error', ['field' => 'categoria'])
                </div>

                <div>
                    <label class="{{ $labelClass }}">Mês <span class="text-error-500">*</span></label>
                    <input type="month" name="competencia" x-model="form.competencia" class="{{ $inputClass }}" required />
                    @include('pages.projetos.partials.field-error', ['field' => 'competencia'])
                </div>

                <div class="sm:col-span-2">
                    <label class="{{ $labelClass }}">Descrição</label>
                    <input type="text" name="descricao" x-model="form.descricao" maxlength="255" placeholder="Ex.: salário do João, gasolina da Strada..." class="{{ $inputClass }}" />
                    @include('pages.projetos.partials.field-error', ['field' => 'descricao'])
                </div>
            </div>

            @include('pages.despesas-empresa.partials.modal-actions', ['label' => 'Salvar'])
        </form>
    </div>
</x-ui.modal>
