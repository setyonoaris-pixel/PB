@extends('layouts.app')

@section('title', $tournament->name . ' — Badminton Score')

@section('content')
<div class="space-y-6">
    <!-- Header Turnamen -->
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg px-2.5 py-1 text-xs font-bold uppercase tracking-wide {{ $tournament->isKnockout() ? 'bg-amber-500/20 text-amber-300' : 'bg-indigo-500/20 text-indigo-300' }}">
                    {{ $tournament->isKnockout() ? 'Sistem Gugur (Knockout)' : 'Sistem Kompetisi (Round Robin)' }}
                </span>
                <span class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-300">
                    {{ $tournament->scoring_system === 'classic' ? 'Classic 15' : 'Rally Point 21' }}
                </span>
                <span class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-300">
                    {{ $tournament->match_type === 'double' ? 'Ganda (2v2)' : 'Single (1v1)' }}
                </span>
                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $tournament->status === 'finished' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300' }}">
                    {{ $tournament->status === 'finished' ? 'Selesai' : 'Berlangsung' }}
                </span>
            </div>
            <h1 class="mt-2.5 text-2xl font-extrabold text-white">{{ $tournament->name }}</h1>
            <p class="mt-1 text-xs text-slate-400">
                {{ $tournament->participants->count() }} peserta terdaftar • Skor pertandingan diperbarui otomatis dari Live Scoreboard.
            </p>
        </div>

        <div class="flex items-center gap-3">
            @if ($tournament->winnerParticipant)
                <div class="rounded-xl border border-emerald-500/40 bg-emerald-500/15 px-4 py-2.5 text-right">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-300">Juara Turnamen</div>
                    <div class="text-base font-extrabold text-white">{{ $tournament->winnerParticipant->displayName() }}</div>
                </div>
            @endif
            <a href="{{ route('tournaments.index', ['format' => $tournament->format]) }}"
               class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500 transition">
                + Buat Turnamen Baru
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 p-4 text-sm text-rose-200">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($tournament->isCompetition())
        <!-- Klasemen Sistem Kompetisi -->
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 sm:p-6">
            <h2 class="text-lg font-bold text-white">Klasemen Sementara</h2>
            <p class="mt-0.5 text-xs text-slate-400">Menang = 3 poin. Urutan tie-break: Poin → Selisih Set → Selisih Skor.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-xs uppercase tracking-wider text-slate-400">
                            <th class="py-2.5 pr-3">#</th>
                            <th class="py-2.5 pr-4">Peserta / Tim</th>
                            <th class="px-2 py-2.5 text-center">Main</th>
                            <th class="px-2 py-2.5 text-center">M</th>
                            <th class="px-2 py-2.5 text-center">K</th>
                            <th class="px-2 py-2.5 text-center">Set</th>
                            <th class="px-2 py-2.5 text-center">Skor</th>
                            <th class="pl-2 py-2.5 text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @foreach ($standings as $idx => $row)
                            <tr class="{{ $idx === 0 && $row['played'] > 0 ? 'bg-emerald-500/5' : '' }}">
                                <td class="py-3 pr-3 font-mono font-bold {{ $idx === 0 ? 'text-emerald-400' : 'text-slate-400' }}">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3 pr-4 font-semibold text-white">
                                    {{ $row['participant']->displayName() }}
                                </td>
                                <td class="px-2 py-3 text-center font-mono text-slate-300">{{ $row['played'] }}</td>
                                <td class="px-2 py-3 text-center font-mono text-emerald-400">{{ $row['won'] }}</td>
                                <td class="px-2 py-3 text-center font-mono text-rose-400">{{ $row['lost'] }}</td>
                                <td class="px-2 py-3 text-center font-mono text-xs text-slate-300">
                                    {{ $row['sets_won'] }}-{{ $row['sets_lost'] }}
                                </td>
                                <td class="px-2 py-3 text-center font-mono text-xs text-slate-400">
                                    {{ $row['score_for'] }}-{{ $row['score_against'] }}
                                </td>
                                <td class="pl-2 py-3 text-right font-mono text-base font-extrabold text-white">
                                    {{ $row['points'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Jadwal Pertandingan Kompetisi -->
        <div class="space-y-4">
            <h2 class="text-lg font-bold text-white">Jadwal &amp; Hasil Pertandingan</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($fixturesByRound as $round => $fixtures)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-indigo-300">
                            {{ $roundLabels[$round] }}
                        </div>
                        @foreach ($fixtures as $fixture)
                            @include('tournaments.partials.fixture-card', ['tournament' => $tournament, 'fixture' => $fixture])
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <!-- Bagan Sistem Gugur (Knockout Bracket) -->
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 sm:p-6">
            <h2 class="text-lg font-bold text-white">Bagan Pertandingan (Sistem Gugur)</h2>
            <p class="mt-0.5 text-xs text-slate-400">Pemenang setiap pertandingan otomatis melaju ke babak berikutnya.</p>

            <div class="mt-5 overflow-x-auto pb-2">
                <div class="flex min-w-max gap-6">
                    @foreach ($fixturesByRound as $round => $fixtures)
                        <div class="w-72 shrink-0 space-y-4">
                            <div class="rounded-lg bg-slate-800/80 px-3 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-amber-300">
                                {{ $roundLabels[$round] }}
                            </div>
                            <div class="space-y-4">
                                @foreach ($fixtures as $fixture)
                                    @include('tournaments.partials.fixture-card', ['tournament' => $tournament, 'fixture' => $fixture])
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
