@extends('layouts.app')

@php
    $inputClass = 'shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';
@endphp

@section('content')
    <x-common.page-breadcrumb pageTitle="Novo usuário" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-100 px-6 py-5 dark:border-gray-800">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Criar conta de acesso</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Somente administradores podem criar novas contas.</p>
            </div>

            <form method="POST" action="{{ route('usuarios.store') }}" class="space-y-5 p-6">
                @csrf

                @if (session('success'))
                    <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-400">
                        {{ session('success') }}
                    </div>
                @endif

                <div>
                    <label for="name" class="{{ $labelClass }}">Nome completo<span class="text-error-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required class="{{ $inputClass }}" />
                    @error('name') <p class="mt-1.5 text-theme-xs text-error-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="{{ $labelClass }}">E-mail<span class="text-error-500">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required class="{{ $inputClass }}" />
                    @error('email') <p class="mt-1.5 text-theme-xs text-error-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="{{ $labelClass }}">Senha<span class="text-error-500">*</span></label>
                        <input type="password" id="password" name="password" required autocomplete="new-password" class="{{ $inputClass }}" />
                        @error('password') <p class="mt-1.5 text-theme-xs text-error-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="{{ $labelClass }}">Confirmar senha<span class="text-error-500">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}" />
                    </div>
                </div>

                <label class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
                    <input type="hidden" name="is_admin" value="0" />
                    <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin')) class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700" />
                    Administrador (pode criar outras contas)
                </label>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">
                        Criar usuário
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="border-b border-gray-100 px-6 py-5 dark:border-gray-800">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Usuários cadastrados</h3>
            </div>
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($usuarios as $usuario)
                    <li class="flex items-center justify-between gap-3 px-6 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-800 dark:text-white/90">{{ $usuario->name }}</p>
                            <p class="truncate text-theme-xs text-gray-500 dark:text-gray-400">{{ $usuario->email }}</p>
                        </div>
                        @if ($usuario->is_admin)
                            <span class="shrink-0 rounded-full bg-brand-50 px-2.5 py-0.5 text-theme-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">Administrador</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
