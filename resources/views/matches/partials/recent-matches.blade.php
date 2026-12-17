<!-- Riwayat Pertandingan -->
<div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
    <h2 class="text-base font-bold text-white">Riwayat Pertandingan</h2>
    <p class="mt-0.5 text-xs text-slate-400">Klik untuk melanjutkan atau melihat skor.</p>

    @if ($recentMatches->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-800 p-6 text-center text-xs text-slate-500">
            Belum ada pertandingan tersimpan.
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($recentMatches as $m)
                @php
                    $tA = $m->teamA();
                    $tB = $m->teamB();
                @endphp
                <a href="{{ route('scoreboard.show', $m) }}"
                   class="block rounded-xl border border-slate-800 bg-slate-950/60 p-3.5 hover:border-emerald-500/50 transition">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-semibold uppercase tracking-wide {{ $m->system === 'classic' ? 'text-amber-400' : 'text-emerald-400' }}">
                            {{ $m->system === 'classic' ? 'Classic 15' : 'Rally Point 21' }} • {{ $m->match_type === 'double' ? 'Ganda' : 'Single' }}
                        </span>
                        <span class="rounded-full px-2 py-0.5 font-medium {{ $m->status === 'finished' ? 'bg-slate-800 text-slate-300' : 'bg-emerald-500/20 text-emerald-300' }}">
                            {{ $m->status === 'finished' ? 'Selesai' : 'Game '.$m->current_game }}
                        </span>
                    </div>
                    <div class="mt-2 text-sm font-semibold text-white">
                        {{ $tA?->displayName() }} <span class="text-slate-500">vs</span> {{ $tB?->displayName() }}
                    </div>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($m->games as $g)
                            <span class="rounded bg-slate-800 px-2 py-0.5 text-xs font-mono text-slate-300">
                                G{{ $g->game_number }}: {{ $g->score_a }}-{{ $g->score_b }}
                            </span>
                        @endforeach
                    </div>
                    @if ($m->winnerTeam)
                        <div class="mt-1.5 text-xs text-emerald-400">
                            Pemenang: {{ $m->winnerTeam->displayName() }}
                        </div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</div>
