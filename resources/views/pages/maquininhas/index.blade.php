@extends('layouts.app')

@section('content')
    @php
        $fmt = fn ($value) => $value === null ? '—' : number_format((float) $value, 2, ',', '.') . '%';
    @endphp

    <x-common.page-breadcrumb pageTitle="Taxas da maquininha" />

    <div class="space-y-6">
        @include('pages.projetos.partials.flash')

        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 px-5 py-5 sm:px-6 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Maquininhas de cartão</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Taxas cobradas por modalidade. Elas poderão ser repassadas ao comprador ou absorvidas pela empresa.
                    </p>
                </div>

                <a
                    href="{{ route('maquininhas.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Nova maquininha
                </a>
            </div>
        </div>

        @forelse ($maquininhas as $maquininha)
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                    <div class="min-w-0">
                        <h4 class="truncate text-lg font-semibold text-gray-800 dark:text-white/90">{{ $maquininha->nome }}</h4>
                        @if ($maquininha->ativa)
                            <span class="mt-1 inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-theme-xs font-medium text-success-700 dark:bg-success-500/15 dark:text-success-500">Ativa</span>
                        @else
                            <span class="mt-1 inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-theme-xs font-medium text-gray-700 dark:bg-white/5 dark:text-white/80">Inativa</span>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <a
                            href="{{ route('maquininhas.edit', $maquininha) }}"
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]"
                            title="Editar taxas"
                        >
                            <svg class="fill-current" width="16" height="16" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z" fill="" />
                            </svg>
                            Editar
                        </a>

                        <form method="POST" action="{{ route('maquininhas.destroy', $maquininha) }}" onsubmit="return confirm('Tem certeza que deseja excluir esta maquininha e todas as suas taxas?');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition hover:bg-red-50 dark:border-red-500/30 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-500/10"
                                title="Excluir maquininha"
                            >
                                <svg class="stroke-current" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M19 7L18.1327 19.1425C18.0579 20.1891 17.187 21 16.1378 21H7.86224C6.81296 21 5.94208 20.1891 5.86732 19.1425L5 7M10 11V17M14 11V17M15 7V4C15 3.44772 14.5523 3 14 3H10C9.44772 3 9 3.44772 9 4V7M4 7H20" stroke="" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="p-4 sm:p-6">
                    @if ($maquininha->bandeiras->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">Nenhuma taxa cadastrada.</p>
                    @else
                        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
                            <div class="max-w-full overflow-x-auto custom-scrollbar">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900/40">
                                            <th class="sticky left-0 bg-gray-50 px-4 py-3 text-left dark:bg-gray-900">
                                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Modalidade</p>
                                            </th>
                                            @foreach ($maquininha->bandeiras as $bandeira)
                                                <th class="px-4 py-3 text-right">
                                                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">{{ $bandeira->nome }}</p>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach (\App\Models\Maquininha::modalidades() as $parcelas)
                                            <tr @class([
                                                'border-b border-gray-100 last:border-b-0 dark:border-gray-800',
                                                'bg-gray-50/60 dark:bg-white/[0.02]' => $parcelas === 0,
                                            ])>
                                                <td class="sticky left-0 bg-white px-4 py-2.5 dark:bg-gray-900">
                                                    <p class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ \App\Models\Maquininha::modalidadeLabel($parcelas) }}</p>
                                                </td>
                                                @foreach ($maquininha->bandeiras as $bandeira)
                                                    <td class="px-4 py-2.5 text-right">
                                                        <p class="tabular-nums text-gray-700 text-theme-sm dark:text-gray-300">{{ $fmt($bandeira->percentualPara($parcelas)) }}</p>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center dark:border-gray-700 dark:bg-white/[0.03]">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Nenhuma maquininha cadastrada.</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Cadastre a maquininha e as taxas de cada bandeira.</p>
            </div>
        @endforelse
    </div>
@endsection
