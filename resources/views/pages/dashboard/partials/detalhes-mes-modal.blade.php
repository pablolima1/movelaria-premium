@use('App\Helpers\Formatter')

{{-- Detalhe dos valores do resumo do mês: abre ao clicar em Entrou, Material, Imposto... --}}
@php
    $linhaClass = 'flex items-start justify-between gap-3 py-2.5';
    $tituloClass = 'truncate text-sm font-medium text-gray-800 dark:text-white/90';
    $subClass = 'truncate text-theme-xs text-gray-500 dark:text-gray-400';
    $valorClass = 'shrink-0 text-sm font-semibold text-gray-800 dark:text-white/90';
    $vazioClass = 'py-6 text-center text-sm text-gray-500 dark:text-gray-400';
@endphp

<x-ui.modal :isOpen="false" class="max-w-[560px]">
    <div
        x-data="{ aba: null }"
        @open-detalhe-mes.window="aba = $event.detail; open = true"
        class="relative w-full p-5 sm:p-8"
    >
        {{-- Entrou --}}
        <div x-show="aba === 'entrou'">
            <h4 class="pr-14 text-xl font-semibold text-gray-800 dark:text-white/90">Entrou em {{ $mesLabel }}</h4>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pagamentos recebidos dos clientes no mês.</p>
            <ul class="mt-4 max-h-[60vh] divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                @forelse ($detalhesMes['entrou'] as $r)
                    <li class="{{ $linhaClass }}">
                        <div class="min-w-0">
                            <a href="{{ route('projetos.show', $r['projeto_id']) }}" class="block {{ $tituloClass }} hover:text-brand-600 dark:hover:text-brand-400">{{ $r['projeto'] }}</a>
                            <p class="{{ $subClass }}">{{ $r['data']->format('d/m') }} · {{ $r['forma'] }}@if ($r['cliente']) · {{ $r['cliente'] }}@endif</p>
                        </div>
                        <span class="{{ $valorClass }}">{{ Formatter::money($r['valor']) }}</span>
                    </li>
                @empty
                    <li class="{{ $vazioClass }}">Nenhum pagamento recebido no mês.</li>
                @endforelse
            </ul>
            @include('pages.dashboard.partials.detalhes-mes-total', ['valor' => $resumoMes['entrou']])
        </div>

        {{-- Material / despesas dos projetos --}}
        <div x-show="aba === 'material'">
            <h4 class="pr-14 text-xl font-semibold text-gray-800 dark:text-white/90">Material em {{ $mesLabel }}</h4>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Despesas lançadas nos projetos no mês.</p>
            <ul class="mt-4 max-h-[60vh] divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                @forelse ($detalhesMes['material'] as $d)
                    <li class="{{ $linhaClass }}">
                        <div class="min-w-0">
                            <p class="{{ $tituloClass }}">{{ $d['descricao'] ?: $d['categoria'] }}</p>
                            <p class="{{ $subClass }}">
                                {{ $d['data']->format('d/m') }} · {{ $d['categoria'] }} ·
                                <a href="{{ route('projetos.show', $d['projeto_id']) }}" class="hover:text-brand-600 dark:hover:text-brand-400">{{ $d['projeto'] }}</a>
                            </p>
                        </div>
                        <span class="{{ $valorClass }}">{{ Formatter::money($d['valor']) }}</span>
                    </li>
                @empty
                    <li class="{{ $vazioClass }}">Nenhuma despesa de projeto no mês.</li>
                @endforelse
            </ul>
            @include('pages.dashboard.partials.detalhes-mes-total', ['valor' => $resumoMes['material']])
        </div>

        {{-- Imposto --}}
        <div x-show="aba === 'imposto'">
            <h4 class="pr-14 text-xl font-semibold text-gray-800 dark:text-white/90">Imposto de {{ $mesLabel }}</h4>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Alíquota do projeto sobre cada pagamento recebido. Dinheiro e cheque não pagam imposto.</p>
            <ul class="mt-4 max-h-[60vh] divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                @forelse ($detalhesMes['imposto'] as $r)
                    <li class="{{ $linhaClass }}">
                        <div class="min-w-0">
                            <a href="{{ route('projetos.show', $r['projeto_id']) }}" class="block {{ $tituloClass }} hover:text-brand-600 dark:hover:text-brand-400">{{ $r['projeto'] }}</a>
                            <p class="{{ $subClass }}">
                                {{ $r['data']->format('d/m') }} · {{ $r['forma'] }} ·
                                @if ($r['isento'])
                                    {{ Formatter::money($r['valor']) }} isento
                                @else
                                    {{ number_format($r['aliquota'], 2, ',', '.') }}% de {{ Formatter::money($r['valor']) }}
                                @endif
                            </p>
                        </div>
                        <span class="{{ $valorClass }} {{ $r['isento'] ? 'text-gray-400 dark:text-gray-500' : '' }}">{{ Formatter::money($r['imposto']) }}</span>
                    </li>
                @empty
                    <li class="{{ $vazioClass }}">Nenhum pagamento recebido no mês.</li>
                @endforelse
            </ul>
            @include('pages.dashboard.partials.detalhes-mes-total', ['valor' => $resumoMes['imposto']])
        </div>

        {{-- Despesas da empresa --}}
        <div x-show="aba === 'empresa'">
            <h4 class="pr-14 text-xl font-semibold text-gray-800 dark:text-white/90">Despesas da empresa em {{ $mesLabel }}</h4>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Despesas fixas e lançamentos do mês.
                <a href="{{ route('despesas-empresa.index', ['mes' => $mes->format('Y-m')]) }}" class="font-medium text-brand-500 hover:text-brand-600 dark:text-brand-400">Gerenciar</a>
            </p>
            <ul class="mt-4 max-h-[60vh] divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                @forelse ($detalhesMes['empresa'] as $e)
                    <li class="{{ $linhaClass }}">
                        <div class="min-w-0">
                            <p class="{{ $tituloClass }}">{{ $e['descricao'] ?: $e['tipo'] }}</p>
                            <p class="{{ $subClass }}">{{ $e['tipo'] }}</p>
                        </div>
                        <span class="{{ $valorClass }}">{{ Formatter::money($e['valor']) }}</span>
                    </li>
                @empty
                    <li class="{{ $vazioClass }}">Nenhuma despesa da empresa no mês.</li>
                @endforelse
            </ul>
            @include('pages.dashboard.partials.detalhes-mes-total', ['valor' => $resumoMes['despesas_empresa']])
        </div>

        {{-- Lucro líquido --}}
        <div x-show="aba === 'lucro'">
            <h4 class="pr-14 text-xl font-semibold text-gray-800 dark:text-white/90">Lucro líquido de {{ $mesLabel }}</h4>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">O que sobrou do que entrou, depois de todos os descontos.</p>
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ([
                    ['Entrou', $resumoMes['entrou'], '+'],
                    ['Material', $resumoMes['material'], '−'],
                    ['Imposto', $resumoMes['imposto'], '−'],
                    ['Despesas da empresa', $resumoMes['despesas_empresa'], '−'],
                ] as [$rotulo, $valor, $sinal])
                    <li class="{{ $linhaClass }}">
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $sinal }} {{ $rotulo }}</span>
                        <span class="{{ $valorClass }}">{{ Formatter::money($valor) }}</span>
                    </li>
                @endforeach
            </ul>
            @include('pages.dashboard.partials.detalhes-mes-total', ['valor' => $resumoMes['lucro_liquido'], 'rotulo' => '= Lucro líquido'])
        </div>
    </div>
</x-ui.modal>
