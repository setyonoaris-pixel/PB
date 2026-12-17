@php
    $pA = $fixture->participantA;
    $pB = $fixture->participantB;
    $match = $fixture->badmintonMatch;
    $winnerId = $fixture->winner_participant_id;
@endphp

<div class="rounded-xl border p-3.5 transition {{ $winnerId ? 'border-slate-800 bg-slate-950/70' : ($fixture->isReadyToPlay() ? 'border-emerald-500/40 bg-slate-950/80' : 'border-slate-800/80 bg-slate-950/40') }}">
    <div class="flex items-center justify-between text-[11px] text-slate-400">
        <span>Match #{{ $fixture->match_order }}</span>
        @if ($fixture->is_bye)
            <span class="rounded bg-amber-500/20 px-2 py-0.5 font-bold text-amber-300">BYE</span>
        @elseif ($winnerId)
            <span class="rounded bg-emerald-500/20 px-2 py-0.5 font-bold text-emerald-300">Selesai</span>
        @elseif ($match)
            <span class="rounded bg-sky-500/20 px-2 py-0.5 font-bold text-sky-300">Berlangsung</span>
        @elseif ($fixture->isReadyToPlay())
            <span class="rounded bg-slate-800 px-2 py-0.5 font-semibold text-slate-300">Siap Main</span>
        @else
            <span class="rounded bg-slate-800/70 px-2 py-0.5 text-slate-500">Menunggu Pemenang</span>
        @endif
    </div>

    <div class="mt-2.5 space-y-1.5">
        <div class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs {{ $winnerId && $winnerId === $pA?->id ? 'bg-emerald-500/15 text-emerald-200 font-bold' : 'bg-slate-900/80 text-slate-200' }}">
            <span class="truncate">{{ $pA?->displayName() ?? 'Menunggu...' }}</span>
            @if ($match)
                <span class="ml-2 font-mono text-[11px] text-slate-300">
                    {{ $match->games->pluck('score_a')->implode(' ') }}
                </span>
            @endif
        </div>

        <div class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs {{ $winnerId && $winnerId === $pB?->id ? 'bg-emerald-500/15 text-emerald-200 font-bold' : 'bg-slate-900/80 text-slate-200' }}">
            <span class="truncate">{{ $fixture->is_bye ? '— BYE —' : ($pB?->displayName() ?? 'Menunggu...') }}</span>
            @if ($match)
                <span class="ml-2 font-mono text-[11px] text-slate-300">
                    {{ $match->games->pluck('score_b')->implode(' ') }}
                </span>
            @endif
        </div>
    </div>

    @if (! $fixture->is_bye && $pA && $pB)
        <div class="mt-3">
            @if ($match)
                <a href="{{ route('scoreboard.show', $match) }}"
                   class="block w-full rounded-lg border border-slate-700 bg-slate-800 py-1.5 text-center text-xs font-semibold text-white hover:border-emerald-500/60 transition">
                    {{ $winnerId ? 'Lihat Scoreboard' : 'Lanjutkan Scoreboard' }}
                </a>
            @else
                <form method="POST" action="{{ route('tournaments.fixtures.start', [$tournament, $fixture]) }}">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-lg bg-emerald-500 py-1.5 text-center text-xs font-bold text-slate-950 hover:bg-emerald-400 transition">
                        Mulai Pertandingan
                    </button>
                </form>
            @endif
        </div>
    @endif
</div>
