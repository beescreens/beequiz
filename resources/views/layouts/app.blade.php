<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css'])

        @livewireStyles
        @fluxAppearance
    </head>
    <body>
        @php
            $sessionCode = request()->routeIs('quiz.session') && request()->query('code')
                ? strtoupper((string) request()->query('code'))
                : null;
        @endphp

        <header class="border-b border-amber-100 bg-white">

            <nav aria-label="Navigation principale" class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-6">
                <a href="{{ route('home') }}" aria-label="BeeQuizz - accueil" class="inline-flex items-center gap-2 text-xl font-bold tracking-tight text-slate-900 no-underline hover:no-underline">
                    <svg class="h-9 w-9 shrink-0" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <g transform="translate(40 0) scale(-1 1)">
                            <path d="M14.4 17.7C9.1 16.2 7.3 12.5 9.2 10.6c1.9-1.9 5.5-.3 8.1 4.2M25.6 17.7c5.3-1.5 7.1-5.2 5.2-7.1-1.9-1.9-5.5-.3-8.1 4.2" fill="#FEF3C7" stroke="#92400E" stroke-width="1.5" />
                            <path d="M10.8 18.9c-1.2-3.5-.5-6.1 1.3-7.6M11.4 19c.1-3.8 1.5-6.1 3.7-7.1" stroke="#78350F" stroke-width="1.5" stroke-linecap="round" />
                            <circle cx="10.8" cy="21.8" r="4.3" fill="#78350F" />
                            <ellipse cx="22" cy="23" rx="10" ry="7.5" fill="#FBBF24" />
                            <path d="M19 16.3c-1.4 2-2 4.1-1.8 6.3.2 2.3 1 4.5 2.4 6.5M25.4 16.1c-1.3 2.2-1.8 4.3-1.6 6.5.2 2.3 1 4.5 2.3 6.4" stroke="#78350F" stroke-width="2.5" />
                        </g>
                    </svg>
                    <span>BeeQuizz</span>
                </a>
                <flux:spacer />

                @if ($sessionCode)
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500">
                            <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            Session en cours
                        </span>
                        <span class="font-mono text-sm font-bold tracking-widest text-teal-800">{{ $sessionCode }}</span>
                    </div>
                @else
                    <flux:button href="{{ route('login') }}" variant="primary" class="!bg-slate-900 font-bold !text-white hover:!bg-black">Se connecter</flux:button>
                @endif
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>

        @livewireScripts
        @fluxScripts
    </body>
</html>
