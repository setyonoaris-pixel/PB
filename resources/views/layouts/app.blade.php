<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aplikasi Skor Bulu Tangkis')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased selection:bg-emerald-500 selection:text-white">
    <header class="border-b border-slate-800/80 bg-slate-900/70 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
            <a href="{{ route('matches.setup') }}" class="flex items-center gap-3 group">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/15 ring-1 ring-emerald-500/40 group-hover:bg-emerald-500/25 transition">
                    <svg class="h-5 w-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l4 7-4 11-4-11 4-7z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9l7 2 7-2" />
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-semibold tracking-wider text-emerald-400 uppercase">Karang Taruna Unggul Jaya Abadi</div>
                    <div class="text-base font-bold tracking-tight text-white">Badminton Score</div>
                    <div class="text-xs text-slate-400">Live Match &amp; Service Tracker</div>
                </div>
            </a>

            <nav class="flex flex-wrap items-center gap-2">
                @yield('nav-actions')
                <a href="{{ route('matches.setup') }}"
                   class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ request()->routeIs('matches.setup') ? 'border-emerald-500 bg-emerald-500/15 text-emerald-300' : 'border-slate-700 bg-slate-800/80 text-slate-300 hover:border-emerald-500/50 hover:text-white' }}">
                    Pertandingan Cepat
                </a>
                <a href="{{ route('tournaments.index', ['format' => 'competition']) }}"
                   class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ request()->routeIs('tournaments.*') && request()->query('format') === 'competition' ? 'border-indigo-500 bg-indigo-500/15 text-indigo-300' : 'border-slate-700 bg-slate-800/80 text-slate-300 hover:border-indigo-500/50 hover:text-white' }}">
                    Sistem Kompetisi
                </a>
                <a href="{{ route('tournaments.index', ['format' => 'knockout']) }}"
                   class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ request()->routeIs('tournaments.*') && request()->query('format') === 'knockout' ? 'border-amber-500 bg-amber-500/15 text-amber-300' : 'border-slate-700 bg-slate-800/80 text-slate-300 hover:border-amber-500/50 hover:text-white' }}">
                    Sistem Gugur
                </a>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
        @yield('content')
    </main>
</body>
</html>
