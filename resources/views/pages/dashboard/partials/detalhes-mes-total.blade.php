@use('App\Helpers\Formatter')

<div class="mt-2 flex items-center justify-between gap-2 rounded-xl bg-gray-50 px-4 py-3 dark:bg-white/[0.03]">
    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $rotulo ?? 'Total' }}</span>
    <span class="text-base font-bold {{ $valor < 0 ? 'text-error-600 dark:text-error-500' : 'text-gray-800 dark:text-white/90' }}">{{ Formatter::money($valor) }}</span>
</div>
