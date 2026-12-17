<!-- Menu Mode Pertandingan di Dashboard -->
<div class="mb-6 grid gap-3 sm:grid-cols-3">
    <a href="{{ route('matches.setup') }}"
       class="rounded-2xl border border-emerald-500 bg-emerald-500/15 p-4 ring-2 ring-emerald-500/25 transition">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Pertandingan Cepat</span>
            <span class="rounded-full bg-emerald-500/25 px-2 py-0.5 text-[11px] font-semibold text-emerald-300">Aktif</span>
        </div>
        <p class="mt-1 text-xs text-slate-300">1 pertandingan langsung (Single / Ganda) dengan live scoreboard.</p>
    </a>

    <a href="{{ route('tournaments.index', ['format' => 'competition']) }}"
       class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 hover:border-indigo-500/60 hover:bg-indigo-500/10 transition">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Sistem Kompetisi</span>
            <span class="rounded-full bg-indigo-500/20 px-2 py-0.5 text-[11px] font-semibold text-indigo-300">Round Robin</span>
        </div>
        <p class="mt-1 text-xs text-slate-400">Semua peserta saling bertemu dengan klasemen &amp; poin otomatis.</p>
    </a>

    <a href="{{ route('tournaments.index', ['format' => 'knockout']) }}"
       class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 hover:border-amber-500/60 hover:bg-amber-500/10 transition">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Sistem Gugur</span>
            <span class="rounded-full bg-amber-500/20 px-2 py-0.5 text-[11px] font-semibold text-amber-300">Knockout</span>
        </div>
        <p class="mt-1 text-xs text-slate-400">Bagan eliminasi otomatis (termasuk BYE) hingga babak Final.</p>
    </a>
</div>
