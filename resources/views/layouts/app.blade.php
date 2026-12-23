<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ isset($title) ? $title.' - '.config('app.name') : config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-slate-100 text-slate-900 antialiased">
        @php
            $rawCode = request()->routeIs('quiz.session')
                ? (request()->route('code') ?? request()->query('code'))
                : null;
            $sessionCode = is_string($rawCode) && strlen(trim($rawCode)) === 6
                ? strtoupper(trim($rawCode))
                : null;
        @endphp

        <header class="border-b border-amber-100 bg-white">
            <nav aria-label="Navigation principale" class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-6">
                <a
                    href="{{ route('home') }}"
                    aria-label="{{ config('app.name') }} - accueil"
                    class="inline-flex items-center gap-2 text-xl font-bold tracking-tight text-slate-900"
                >
                    <x-brand-logo />
                    <span>{{ config('app.name') }}</span>
                </a>

                <flux:spacer />

                @if ($sessionCode)
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            Session en cours
                        </span>
                        <span class="font-mono text-sm font-bold tracking-widest text-teal-800">{{ $sessionCode }}</span>
                    </div>
                @else
                    <flux:button href="{{ route('login') }}" variant="primary">Se connecter</flux:button>
                @endif
            </nav>
        </header>

        <main class="flex flex-1 flex-col">
            {{ $slot }}
        </main>

        @livewireScripts
        @fluxScripts
    </body>
</html>
