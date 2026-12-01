@extends('layouts.app')

@section('content')
    @php
        $isEdit = $maquininha !== null;
        $fmt = fn ($value) => is_numeric($value) ? number_format((float) $value, 2, ',', '.') : (string) ($value ?? '');
        $modalidades = collect(\App\Models\Maquininha::modalidades())
            ->map(fn ($p) => ['parcelas' => $p, 'label' => \App\Models\Maquininha::modalidadeLabel($p)])
            ->all();
        $taxasVazias = array_fill_keys(\App\Models\Maquininha::modalidades(), '');

        if (old('_form') === 'maquininha') {
            $state = [
                'nome' => old('nome', ''),
                'ativa' => (bool) old('ativa', true),
                'bandeiras' => collect(old('bandeiras', []))->map(fn ($b) => [
                    'id' => $b['id'] ?? null,
                    'nome' => $b['nome'] ?? '',
                    'taxas' => collect($taxasVazias)->map(fn ($_, $p) => $fmt($b['taxas'][$p] ?? ''))->all(),
                ])->values()->all(),
            ];
        } elseif ($isEdit) {
            $state = [
                'nome' => $maquininha->nome,
                'ativa' => $maquininha->ativa,
                'bandeiras' => $maquininha->bandeiras->map(fn ($b) => [
                    'id' => $b->id,
                    'nome' => $b->nome,
                    'taxas' => collect($taxasVazias)->map(fn ($_, $p) => $fmt($b->percentualPara($p)))->all(),
                ])->values()->all(),
            ];
        } else {
            $state = [
                'nome' => '',
                'ativa' => true,
                'bandeiras' => [
                    ['id' => null, 'nome' => 'Visa / Mastercard', 'taxas' => $taxasVazias],
                    ['id' => null, 'nome' => 'Elo e outras', 'taxas' => $taxasVazias],
                ],
            ];
        }

        $inputClass = 'dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
    @endphp

    <x-common.page-breadcrumb :pageTitle="$isEdit ? 'Editar maquininha' : 'Nova maquininha'" />

    <form
        method="POST"
        action="{{ $isEdit ? route('maquininhas.update', $maquininha) : route('maquininhas.store') }}"
        x-data="{
            form: @js($state),
            errors: @js($errors->getMessages()),
            modalidades: @js($modalidades),
            nextKey: 0,
            init() {
                this.form.bandeiras.forEach(b => b._key = this.nextKey++);
            },
            erro(campo) {
                return (this.errors[campo] || [])[0] || '';
            },
            erroTaxas(i) {
                const prefixo = 'bandeiras.' + i + '.taxas';
                const chave = Object.keys(this.errors).find(k => k === prefixo || k.startsWith(prefixo + '.'));
                return chave ? this.errors[chave][0] : '';
            },
            adicionarBandeira() {
                const taxas = {};
                this.modalidades.forEach(m => taxas[m.parcelas] = '');
                this.form.bandeiras.push({ _key: this.nextKey++, id: null, nome: '', taxas });
                this.errors = {};
            },
            removerBandeira(i) {
                if (this.form.bandeiras.length <= 1) return;
                if (!confirm('Remover este grupo de bandeiras e suas taxas?')) return;
                this.form.bandeiras.splice(i, 1);
                this.errors = {};
            },
        }"
        class="space-y-6 pb-4"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="_form" value="maquininha">

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
                Revise os campos destacados antes de salvar.
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 sm:items-start">
                <div>
                    <label for="nome" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        Nome da maquininha <span class="text-error-500">*</span>
                    </label>
                    <input id="nome" type="text" name="nome" x-model="form.nome" maxlength="255"
                        placeholder="Ex.: InfinitePay" class="{{ $inputClass }}" required />
                    <p x-show="erro('nome')" x-text="erro('nome')" class="mt-1 text-theme-xs text-error-500"></p>
                </div>

                <div>
                    <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Situação</span>
                    <input type="hidden" name="ativa" :value="form.ativa ? 1 : 0">
                    <label class="flex h-11 w-fit cursor-pointer items-center gap-3 text-sm font-medium text-gray-700 select-none dark:text-gray-400">
                        <div class="relative">
                            <input type="checkbox" class="sr-only" x-model="form.ativa" />
                            <div class="block h-6 w-11 rounded-full"
                                :class="form.ativa ? 'bg-brand-500 dark:bg-brand-500' : 'bg-gray-200 dark:bg-white/10'"></div>
                            <div :class="form.ativa ? 'translate-x-full' : 'translate-x-0'"
                                class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-300 ease-linear"></div>
                        </div>
                        <span x-text="form.ativa ? 'Ativa' : 'Inativa'"></span>
                    </label>
                    <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Maquininhas inativas não aparecem nos novos projetos.</p>
                </div>
            </div>
        </div>

        <p x-show="erro('bandeiras')" x-text="erro('bandeiras')" class="text-sm text-error-500"></p>

        <template x-for="(bandeira, i) in form.bandeiras" :key="bandeira._key">
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <input type="hidden" :name="`bandeiras[${i}][id]`" :value="bandeira.id ?? ''">

                <div class="flex items-end gap-3 border-b border-gray-100 p-5 dark:border-gray-800 sm:px-6">
                    <div class="min-w-0 flex-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Bandeiras <span class="text-error-500">*</span>
                        </label>
                        <input type="text" :name="`bandeiras[${i}][nome]`" x-model="bandeira.nome" maxlength="255"
                            placeholder="Ex.: Visa / Mastercard" class="{{ $inputClass }}" required />
                    </div>
                    <button type="button" @click="removerBandeira(i)" x-show="form.bandeiras.length > 1"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition hover:bg-red-50 dark:border-red-500/30 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-500/10"
                        title="Remover grupo de bandeiras">
                        <svg class="stroke-current" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M19 7L18.1327 19.1425C18.0579 20.1891 17.187 21 16.1378 21H7.86224C6.81296 21 5.94208 20.1891 5.86732 19.1425L5 7M10 11V17M14 11V17M15 7V4C15 3.44772 14.5523 3 14 3H10C9.44772 3 9 3.44772 9 4V7M4 7H20" stroke="" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
                <p x-show="erro(`bandeiras.${i}.nome`)" x-text="erro(`bandeiras.${i}.nome`)" class="px-5 pt-2 text-theme-xs text-error-500 sm:px-6"></p>

                <div class="p-5 sm:px-6">
                    <p class="mb-3 text-theme-xs text-gray-500 dark:text-gray-400">
                        Taxa em % por modalidade. Deixe em branco o que a maquininha não oferece.
                    </p>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                        <template x-for="m in modalidades" :key="m.parcelas">
                            <label class="block" :class="m.parcelas === 0 ? 'col-span-2 sm:col-span-1' : ''">
                                <span class="mb-1 block text-theme-xs font-medium text-gray-600 dark:text-gray-400" x-text="m.parcelas === 0 ? 'Débito' : 'Crédito ' + m.label"></span>
                                <div class="relative">
                                    <input type="text" inputmode="numeric" placeholder="0,00"
                                        :name="`bandeiras[${i}][taxas][${m.parcelas}]`"
                                        x-model="bandeira.taxas[m.parcelas]" x-money
                                        class="{{ $inputClass }} pr-9 text-right tabular-nums" />
                                    <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400">%</span>
                                </div>
                            </label>
                        </template>
                    </div>
                    <p x-show="erroTaxas(i)" x-text="erroTaxas(i)" class="mt-2 text-theme-xs text-error-500"></p>
                </div>
            </div>
        </template>

        <button type="button" @click="adicionarBandeira()"
            class="flex w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition hover:border-brand-300 hover:text-brand-500 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-300">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            Adicionar grupo de bandeiras
        </button>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('maquininhas.index') }}"
                class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] sm:w-auto sm:py-2.5">
                Cancelar
            </a>
            <button type="submit"
                class="flex w-full justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white hover:bg-brand-600 sm:w-auto sm:py-2.5">
                {{ $isEdit ? 'Salvar alterações' : 'Salvar maquininha' }}
            </button>
        </div>
    </form>
@endsection
