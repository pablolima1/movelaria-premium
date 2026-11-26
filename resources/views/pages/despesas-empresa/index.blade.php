@extends('layouts.app')

@use('App\Helpers\Formatter')

@php
    $mesLabel = ucfirst($mes->locale('pt_BR')->translatedFormat('F'));
    $mesParam = $mes->format('Y-m');
    $modalAberto = $errors->any() ? old('_modal') : null;
    $btnIcon = 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-600 transition hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200';
    $btnIconDanger = 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition hover:bg-red-50 dark:border-red-500/30 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-500/10';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600';
    $iconEdit = '<svg class="fill-current" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z" fill="" /></svg>';
    $iconTrash = '<svg class="stroke-current" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M19 7L18.1327 19.1425C18.0579 20.1891 17.187 21 16.1378 21H7.86224C6.81296 21 5.94208 20.1891 5.86732 19.1425L5 7M10 11V17M14 11V17M15 7V4C15 3.44772 14.5523 3 14 3H10C9.44772 3 9 3.44772 9 4V7M4 7H20" stroke="" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>';
    $iconStop = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="8.25" stroke="currentColor" stroke-width="1.6"/><path d="M9.5 9.5h5v5h-5z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>';
    $iconPlus = '<svg class="fill-current" width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10 4.1665C10.4603 4.1665 10.8334 4.5396 10.8334 4.99984V9.1665H15C15.4603 9.1665 15.8334 9.5396 15.8334 9.99984C15.8334 10.4601 15.4603 10.8332 15 10.8332H10.8334V14.9998C10.8334 15.4601 10.4603 15.8332 10 15.8332C9.53978 15.8332 9.16669 15.4601 9.16669 14.9998V10.8332H5.00002C4.53978 10.8332 4.16669 10.4601 4.16669 9.99984C4.16669 9.5396 4.53978 9.1665 5.00002 9.1665H9.16669V4.99984C9.16669 4.5396 9.53978 4.1665 10 4.1665Z" fill="" /></svg>';
@endphp

@section('content')
    <x-common.page-breadcrumb pageTitle="Despesas da empresa" />

    <div class="space-y-6">
        @include('pages.projetos.partials.flash')

        @include('pages.dashboard.partials.month-nav', ['rota' => 'despesas-empresa.index'])

        {{-- Totais do mês --}}
        <div class="grid grid-cols-3 gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] sm:p-5">
            @foreach ([
                ['Fixas', $totais['fixas'], 'text-gray-800 dark:text-white/90'],
                ['Do mês', $totais['mensais'], 'text-gray-800 dark:text-white/90'],
                ['Sai do lucro', $totais['total'], 'text-error-600 dark:text-error-500'],
            ] as [$rotulo, $valor, $cor])
                <div>
                    <p class="text-theme-xs text-gray-500 dark:text-gray-400">{{ $rotulo }}</p>
                    <p class="mt-0.5 text-base font-semibold {{ $cor }}" title="{{ Formatter::money($valor) }}">{{ Formatter::moneyShort($valor) }}</p>
                </div>
            @endforeach
        </div>

        {{-- Despesas fixas --}}
        <section class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Despesas fixas</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Descontadas todo mês com o mesmo valor até serem alteradas ou encerradas. Ex.: aluguel.
                    </p>
                </div>
                <button type="button" class="{{ $btnPrimary }}"
                    @click="$dispatch('open-fixa', { modo: 'create', descricao: '', valor: '', vigente_desde: @js($mesParam) })">
                    {!! $iconPlus !!} Nova despesa fixa
                </button>
            </div>

            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($fixas as $fixa)
                    <li class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ $fixa->descricao }}</p>
                            <p class="mt-0.5 text-theme-xs text-gray-500 dark:text-gray-400">
                                Desde {{ $fixa->vigente_desde->format('m/Y') }}
                                · {{ $fixa->vigente_ate ? 'até ' . $fixa->vigente_ate->format('m/Y') : 'sem data para terminar' }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <p class="mr-2 font-semibold text-gray-800 text-theme-sm dark:text-white/90">{{ Formatter::money($fixa->valor) }}</p>
                            <button type="button" class="{{ $btnIcon }}" title="Alterar valor"
                                @click="$dispatch('open-fixa', @js([
                                    'modo' => 'edit',
                                    'id' => $fixa->id,
                                    'descricao' => $fixa->descricao,
                                    'valor' => Formatter::moneyInput($fixa->valor),
                                    'vigente_desde' => max($mesParam, $fixa->vigente_desde->format('Y-m')),
                                    'inicio' => $fixa->vigente_desde->format('Y-m'),
                                ]))">{!! $iconEdit !!}</button>
                            <button type="button" class="{{ $btnIcon }}" title="Encerrar"
                                @click="$dispatch('open-encerrar', @js([
                                    'id' => $fixa->id,
                                    'descricao' => $fixa->descricao,
                                    'ultimo_mes' => $fixa->vigente_ate?->format('Y-m') ?? $mesParam,
                                    'inicio' => $fixa->vigente_desde->format('Y-m'),
                                ]))">{!! $iconStop !!}</button>
                            <form method="POST" action="{{ route('despesas-empresa.fixas.destroy', $fixa) }}"
                                onsubmit="return confirm('Excluir esta despesa fixa? Ela deixará de ser descontada em TODOS os meses, inclusive os passados. Para parar de descontar daqui pra frente, use Encerrar.');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_mes" value="{{ $mesParam }}">
                                <button type="submit" class="{{ $btnIconDanger }}" title="Excluir">{!! $iconTrash !!}</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center sm:px-6">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Nenhuma despesa fixa em {{ $mesLabel }}.</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Cadastre o aluguel e outras contas de valor fixo.</p>
                    </li>
                @endforelse
            </ul>
        </section>

        {{-- Despesas do mês --}}
        <section class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Despesas de {{ $mesLabel }}</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Valores que mudam todo mês. Ex.: gasolina, funcionários.
                    </p>
                </div>
                <button type="button" class="{{ $btnPrimary }}"
                    @click="$dispatch('open-mensal', { modo: 'create', categoria: 'combustivel', descricao: '', valor: '', competencia: @js($mesParam) })">
                    {!! $iconPlus !!} Lançar despesa
                </button>
            </div>

            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($mensais as $mensal)
                    <li class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ $mensal->categoria->label() }}</p>
                            @if ($mensal->descricao)
                                <p class="mt-0.5 truncate text-theme-xs text-gray-500 dark:text-gray-400">{{ $mensal->descricao }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <p class="mr-2 font-semibold text-gray-800 text-theme-sm dark:text-white/90">{{ Formatter::money($mensal->valor) }}</p>
                            <button type="button" class="{{ $btnIcon }}" title="Editar"
                                @click="$dispatch('open-mensal', @js([
                                    'modo' => 'edit',
                                    'id' => $mensal->id,
                                    'categoria' => $mensal->categoria->value,
                                    'descricao' => $mensal->descricao ?? '',
                                    'valor' => Formatter::moneyInput($mensal->valor),
                                    'competencia' => $mensal->competencia->format('Y-m'),
                                ]))">{!! $iconEdit !!}</button>
                            <form method="POST" action="{{ route('despesas-empresa.mensais.destroy', $mensal) }}" onsubmit="return confirm('Excluir esta despesa?');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_mes" value="{{ $mesParam }}">
                                <button type="submit" class="{{ $btnIconDanger }}" title="Excluir">{!! $iconTrash !!}</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center sm:px-6">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Nada lançado em {{ $mesLabel }}.</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Lance a gasolina, o pagamento dos funcionários e outros gastos do mês.</p>
                    </li>
                @endforelse
            </ul>
        </section>
    </div>

    @include('pages.despesas-empresa.partials.fixa-modal')
    @include('pages.despesas-empresa.partials.encerrar-modal')
    @include('pages.despesas-empresa.partials.mensal-modal')
@endsection
