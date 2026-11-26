@php
    $inputClass = 'dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';
    $reabrir = $modalAberto === 'fixa-encerrar';
    $modal = 'fixa-encerrar';
@endphp

<x-ui.modal :isOpen="false" class="max-w-[480px]">
    <div
        x-data="{
            form: @js($reabrir ? [
                'id' => old('_id'),
                'descricao' => old('_descricao', ''),
                'ultimo_mes' => substr((string) old('ultimo_mes', $mesParam), 0, 7),
                'inicio' => old('_inicio', ''),
            ] : ['id' => null, 'descricao' => '', 'ultimo_mes' => $mesParam, 'inicio' => '']),
            init() {
                @if ($reabrir) this.$nextTick(() => open = true); @endif
            }
        }"
        @open-encerrar.window="form = $event.detail; open = true"
        class="relative w-full max-w-[480px] overflow-y-auto rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11"
    >
        <div class="px-2 pr-14">
            <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90">Encerrar despesa fixa</h4>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium text-gray-700 dark:text-gray-300" x-text="form.descricao"></span>
                deixa de ser descontada depois do mês escolhido. O histórico é mantido.
            </p>
        </div>

        <form method="POST" :action="'{{ url('despesas-empresa/fixas') }}/' + form.id + '/encerrar'" class="flex flex-col">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_modal" value="fixa-encerrar">
            <input type="hidden" name="_id" :value="form.id">
            <input type="hidden" name="_descricao" :value="form.descricao">
            <input type="hidden" name="_inicio" :value="form.inicio">
            <input type="hidden" name="_mes" value="{{ $mesParam }}">

            <div class="px-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Último mês descontado <span class="text-error-500">*</span></label>
                <input type="month" name="ultimo_mes" x-model="form.ultimo_mes" :min="form.inicio || null" class="{{ $inputClass }}" required />
                @include('pages.projetos.partials.field-error', ['field' => 'ultimo_mes'])
            </div>

            @include('pages.despesas-empresa.partials.modal-actions', ['label' => 'Encerrar'])
        </form>
    </div>
</x-ui.modal>
