@use('App\Helpers\Formatter')

{{-- Previsão de entradas: parcelas dos pedidos que vencem no mês, por projeto --}}
<section aria-labelledby="previsao-mes" class="space-y-3">
    <div class="flex items-end justify-between gap-3">
        <h2 id="previsao-mes" class="text-xs font-semibold tracking-wider text-gray-500 uppercase dark:text-gray-400">
            Previsão de entradas de {{ $mesLabel }}
        </h2>
        <a href="{{ route('cobrancas.index') }}" class="text-theme-xs font-medium text-brand-500 hover:text-brand-600 dark:text-brand-400">
            Ver cobranças
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
        <div>
            <p class="text-theme-xs text-gray-500 dark:text-gray-400">Previsto</p>
            <p class="mt-0.5 text-base font-semibold text-gray-800 dark:text-white/90" title="{{ Formatter::money($previsao['previsto']) }}">
                {{ Formatter::moneyShort($previsao['previsto']) }}
            </p>
            <p class="text-theme-xs text-gray-500 dark:text-gray-400">
                {{ $previsao['qtd_parcelas'] }} {{ $previsao['qtd_parcelas'] === 1 ? 'parcela' : 'parcelas' }}
            </p>
        </div>
        <div>
            <p class="text-theme-xs text-gray-500 dark:text-gray-400">Já recebido</p>
            <p class="mt-0.5 text-base font-semibold text-success-600 dark:text-success-500" title="{{ Formatter::money($previsao['recebido']) }}">
                {{ Formatter::moneyShort($previsao['recebido']) }}
            </p>
        </div>
        <div>
            <p class="text-theme-xs text-gray-500 dark:text-gray-400">A receber</p>
            <p class="mt-0.5 text-base font-semibold text-gray-800 dark:text-white/90" title="{{ Formatter::money($previsao['a_receber']) }}">
                {{ Formatter::moneyShort($previsao['a_receber']) }}
            </p>
            @if ($previsao['atrasado'] > 0)
                <p class="text-theme-xs text-error-600 dark:text-error-500">{{ Formatter::moneyShort($previsao['atrasado']) }} em atraso</p>
            @endif
        </div>
    </div>

    @if (count($previsao['projetos']))
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($previsao['projetos'] as $projeto)
                    <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="min-w-0">
                            <a href="{{ route('projetos.show', $projeto['id']) }}" class="block truncate text-sm font-semibold text-gray-800 hover:text-brand-600 dark:text-white/90 dark:hover:text-brand-400">
                                {{ $projeto['nome'] }}
                            </a>
                            <p class="truncate text-theme-xs text-gray-500 dark:text-gray-400">{{ $projeto['cliente'] ?? '—' }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                            @foreach ($projeto['parcelas'] as $parcela)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-50 px-2.5 py-1 text-theme-xs text-gray-600 dark:bg-white/[0.04] dark:text-gray-300">
                                    <span class="font-medium">{{ $parcela['numero'] }}/{{ $projeto['numero_parcelas'] }}</span>
                                    <span>vence {{ $parcela['vencimento']->format('d/m') }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-white/90">{{ Formatter::money($parcela['valor']) }}</span>
                                    <span class="rounded-full px-2 py-0.5 font-medium {{ $parcela['status']->badgeClass() }}">{{ $parcela['status']->label() }}</span>
                                </span>
                            @endforeach
                            @if (count($projeto['parcelas']) > 1)
                                <span class="text-sm font-bold text-gray-800 dark:text-white/90">= {{ Formatter::money($projeto['previsto']) }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="flex items-center justify-between gap-2 rounded-b-2xl border-t border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-white/[0.03] sm:px-5">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total previsto em {{ $mesLabel }}</span>
                <span class="text-base font-bold text-gray-800 dark:text-white/90">{{ Formatter::money($previsao['previsto']) }}</span>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-8 text-center dark:border-gray-700 dark:bg-white/[0.03]">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Nenhuma parcela prevista para {{ $mesLabel }}.</p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Aparecem aqui as parcelas dos projetos parcelados com vencimento no mês.</p>
        </div>
    @endif
</section>
