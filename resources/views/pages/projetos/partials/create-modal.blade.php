@php
    $primeiraBandeira = (string) ($maquininhasCartao[0]['bandeiras'][0]['id'] ?? '');
    $reopen = old('_modal') === 'projeto-create';
    $initial = $reopen ? [
        'nome' => old('nome', ''),
        'cliente_id' => (string) old('cliente_id', ''),
        'tipo_projeto_id' => (string) old('tipo_projeto_id', ''),
        'status' => old('status', 'agendado'),
        'valor_final' => \App\Helpers\Formatter::moneyInput(old('valor_bruto', old('valor_final'))),
        'desconto_percentual' => (string) old('desconto_percentual', ''),
        'condicao_pagamento' => old('condicao_pagamento', 'a_vista'),
        'numero_parcelas' => (string) old('numero_parcelas', ''),
        'primeiro_vencimento' => old('primeiro_vencimento') ?? '',
        'data_inicio' => old('data_inicio') ?? '',
        'data_conclusao' => old('data_conclusao') ?? '',
        'observacoes' => old('observacoes') ?? '',
        'tem_entrada' => filled(old('entrada_valor')),
        'entrada_valor' => \App\Helpers\Formatter::moneyInput(old('entrada_valor')),
        'entrada_forma_pagamento' => old('entrada_forma_pagamento', 'pix'),
        'entrada_data' => old('entrada_data') ?? now()->toDateString(),
        'maquininha_bandeira_id' => (string) old('maquininha_bandeira_id', $primeiraBandeira),
        'cartao_parcelas' => (string) old('cartao_parcelas', ''),
        'cartao_repasse' => old('cartao_repasse') ?? 'comprador',
        'cartao_fora' => null,
        'cartao_snapshot' => null,
    ] : [
        'nome' => '', 'cliente_id' => '', 'tipo_projeto_id' => '', 'status' => 'agendado', 'valor_final' => '', 'desconto_percentual' => '',
        'condicao_pagamento' => 'a_vista', 'numero_parcelas' => '', 'primeiro_vencimento' => now()->toDateString(),
        'data_inicio' => now()->toDateString(), 'data_conclusao' => '', 'observacoes' => '',
        'tem_entrada' => false, 'entrada_valor' => '', 'entrada_forma_pagamento' => 'pix', 'entrada_data' => now()->toDateString(),
        'maquininha_bandeira_id' => $primeiraBandeira, 'cartao_parcelas' => '', 'cartao_repasse' => 'comprador',
        'cartao_fora' => null, 'cartao_snapshot' => null,
    ];
@endphp

<x-ui.modal :isOpen="false" class="max-w-[700px]">
    <div
        x-data="{ form: @js($initial) }"
        @if ($reopen) x-init="$nextTick(() => open = true)" @endif
        @open-create-projeto.window="open = true"
        class="relative flex max-h-[calc(100dvh-2.5rem)] w-full max-w-[700px] flex-col overflow-hidden rounded-3xl bg-white p-4 dark:bg-gray-900 lg:p-11"
    >
        <div class="px-2 pr-14">
            <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90">Novo projeto</h4>
            <p class="mb-6 text-sm text-gray-500 dark:text-gray-400 lg:mb-7">
                Cadastre o projeto. Depois você lança os recebimentos e as despesas dele.
            </p>
        </div>

        <form method="POST" action="{{ route('projetos.store') }}" class="flex min-h-0 flex-1 flex-col">
            @csrf
            <input type="hidden" name="_modal" value="projeto-create">

            <div class="custom-scrollbar min-h-0 flex-1 overflow-y-auto px-2 pb-1">
                @include('pages.projetos.partials.form-fields', ['modal' => 'projeto-create'])
            </div>

            @include('pages.projetos.partials.modal-actions', ['label' => 'Salvar projeto'])
        </form>
    </div>
</x-ui.modal>
