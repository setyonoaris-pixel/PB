@extends('layouts.app')

@section('title', 'Setup Pertandingan — Langkah 2 — Badminton Score')

@section('content')
@include('matches.partials.mode-menu')

<div class="grid gap-8 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8"
             x-data="{
                 system: '{{ old('system', $system) }}',
                 matchType: '{{ old('match_type', $matchType) }}',
                 firstServer: '{{ old('first_server_side', 'A') }}'
             }">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-white">Data Pemain &amp; Server Pertama</h1>
                    <p class="mt-1 text-sm text-slate-400">Masukkan nama pemain dan tentukan server pertama untuk Game 1.</p>
                </div>
                <span class="rounded-full border border-emerald-500/40 bg-emerald-500/15 px-3 py-1 text-xs font-bold text-emerald-300">
                    Langkah 2 dari 2
                </span>
            </div>

            <!-- Ringkasan Pilihan Langkah 1 -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-400">Pengaturan:</span>
                    <span class="rounded-lg px-2.5 py-1 font-bold {{ $system === 'classic' ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300' }}">
                        {{ $system === 'classic' ? 'Sistem Lama (15 Poin)' : 'Rally Point (21 Poin)' }}
                    </span>
                    <span class="rounded-lg bg-slate-800 px-2.5 py-1 font-semibold text-slate-200">
                        {{ $matchType === 'double' ? 'Ganda (2 vs 2)' : 'Single (1 vs 1)' }}
                    </span>
                </div>
                <a href="{{ route('matches.setup', ['system' => $system, 'match_type' => $matchType]) }}"
                   class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 transition">
                    ← Ubah Sistem / Tipe
                </a>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-rose-500/40 bg-rose-500/10 p-4 text-sm text-rose-200">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('matches.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="system" :value="system">
                <input type="hidden" name="match_type" :value="matchType">

                <!-- 3. Input Pemain -->
                <div>
                    <label class="mb-2.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                        {{ $matchType === 'double' ? '3. Data Tim & Pemain' : '3. Data Pemain' }}
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <!-- Tim A -->
                        <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-emerald-400">TIM A</span>
                                <span class="text-xs text-slate-500">Sisi A</span>
                            </div>
                            @if ($matchType === 'double')
                                <div>
                                    <label class="mb-1 block text-xs text-slate-400">Nama Tim (opsional)</label>
                                    <input type="text" name="team_a_name" value="{{ old('team_a_name') }}"
                                           placeholder="Contoh: Garuda A"
                                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                            @endif
                            <div>
                                <label class="mb-1 block text-xs text-slate-400">
                                    @if ($matchType === 'double')
                                        Pemain 1 <span class="text-emerald-400">(Mulai di Kanan)</span>
                                    @else
                                        Nama Pemain
                                    @endif
                                </label>
                                <input type="text" name="team_a_players[0]" value="{{ old('team_a_players.0') }}" required
                                       placeholder="{{ $matchType === 'double' ? 'Nama pemain 1' : 'Nama pemain' }}"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                            </div>
                            @if ($matchType === 'double')
                                <div>
                                    <label class="mb-1 block text-xs text-slate-400">
                                        Pemain 2 <span class="text-slate-400">(Mulai di Kiri)</span>
                                    </label>
                                    <input type="text" name="team_a_players[1]" value="{{ old('team_a_players.1') }}" required
                                           placeholder="Nama pemain 2"
                                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                            @endif
                        </div>

                        <!-- Tim B -->
                        <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-sky-400">TIM B</span>
                                <span class="text-xs text-slate-500">Sisi B</span>
                            </div>
                            @if ($matchType === 'double')
                                <div>
                                    <label class="mb-1 block text-xs text-slate-400">Nama Tim (opsional)</label>
                                    <input type="text" name="team_b_name" value="{{ old('team_b_name') }}"
                                           placeholder="Contoh: Rajawali B"
                                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none">
                                </div>
                            @endif
                            <div>
                                <label class="mb-1 block text-xs text-slate-400">
                                    @if ($matchType === 'double')
                                        Pemain 1 <span class="text-sky-400">(Mulai di Kanan)</span>
                                    @else
                                        Nama Pemain
                                    @endif
                                </label>
                                <input type="text" name="team_b_players[0]" value="{{ old('team_b_players.0') }}" required
                                       placeholder="{{ $matchType === 'double' ? 'Nama pemain 1' : 'Nama pemain' }}"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none">
                            </div>
                            @if ($matchType === 'double')
                                <div>
                                    <label class="mb-1 block text-xs text-slate-400">
                                        Pemain 2 <span class="text-slate-400">(Mulai di Kiri)</span>
                                    </label>
                                    <input type="text" name="team_b_players[1]" value="{{ old('team_b_players.1') }}" required
                                           placeholder="Nama pemain 2"
                                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-sky-500 focus:outline-none">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 4. Server Pertama -->
                <div>
                    <label class="mb-2.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                        4. Server Pertama (Game 1)
                    </label>
                    <input type="hidden" name="first_server_side" :value="firstServer">
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button"
                                @click="firstServer = 'A'"
                                :class="firstServer === 'A'
                                    ? 'border-emerald-500 bg-emerald-500/15 text-white'
                                    : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                class="rounded-xl border px-4 py-3 text-sm font-semibold transition">
                            Tim A (Pemain 1)
                        </button>
                        <button type="button"
                                @click="firstServer = 'B'"
                                :class="firstServer === 'B'
                                    ? 'border-sky-500 bg-sky-500/15 text-white'
                                    : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                class="rounded-xl border px-4 py-3 text-sm font-semibold transition">
                            Tim B (Pemain 1)
                        </button>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    <a href="{{ route('matches.setup', ['system' => $system, 'match_type' => $matchType]) }}"
                       class="flex items-center justify-center rounded-xl border border-slate-700 bg-slate-800 px-6 py-3.5 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white transition sm:w-40">
                        ← Kembali
                    </a>
                    <button type="submit"
                            class="flex-1 rounded-xl bg-emerald-500 px-6 py-3.5 text-base font-bold text-slate-950 shadow-lg shadow-emerald-500/25 hover:bg-emerald-400 active:scale-[0.99] transition">
                        Mulai Pertandingan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="lg:col-span-4">
        @include('matches.partials.recent-matches')
    </div>
</div>
@endsection
