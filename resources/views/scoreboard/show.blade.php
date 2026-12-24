@extends('layouts.app')

@section('title', 'Live Scoreboard — Badminton Score')

@section('content')
<div x-data="scoreboardApp({{ Js::from($initialState) }}, {
        rallyUrl: '{{ route('rallies.store', $match) }}',
        undoUrl: '{{ route('rallies.undo', $match) }}',
        nextGameUrl: '{{ route('scoreboard.next-game', $match) }}',
        resetUrl: '{{ route('scoreboard.reset', $match) }}',
        swapSidesUrl: '{{ route('scoreboard.swap-sides', $match) }}',
        settingUrl: '{{ route('scoreboard.setting', $match) }}',
        setServerUrl: '{{ route('scoreboard.set-server', $match) }}',
        csrfToken: '{{ csrf_token() }}'
     })"
     class="space-y-5">

    <!-- Error Toast -->
    <div x-show="errorMessage" x-cloak
         class="flex items-center justify-between rounded-xl border border-rose-500/40 bg-rose-500/15 px-4 py-3 text-sm text-rose-200">
        <span x-text="errorMessage"></span>
        <button @click="errorMessage = null" class="text-xs font-bold uppercase hover:text-white">Tutup</button>
    </div>

    <!-- Header Match Info -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900/80 px-5 py-4">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="rounded-lg px-2.5 py-1 text-xs font-bold uppercase tracking-wide"
                  :class="state.match.system === 'classic' ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300'"
                  x-text="state.match.system_label"></span>
            <span class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-300"
                  x-text="state.match.match_type_label"></span>
            <span class="rounded-lg bg-indigo-500/20 px-2.5 py-1 text-xs font-bold text-indigo-300"
                  x-text="'Game ke-' + state.match.current_game + ' / 3'"></span>
            <template x-if="state.match.tournament">
                <a :href="state.match.tournament.url"
                   class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/20 transition">
                    ← <span x-text="state.match.tournament.name"></span>
                </a>
            </template>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Game Point / Match Point Badge -->
            <template x-if="state.indicators.is_match_point">
                <span class="animate-pulse rounded-full bg-rose-500 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-white">
                    Match Point — Tim <span x-text="state.indicators.game_point_side"></span>
                </span>
            </template>
            <template x-if="!state.indicators.is_match_point && state.indicators.game_point_side">
                <span class="animate-pulse rounded-full bg-amber-400 px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-slate-950">
                    Game Point — Tim <span x-text="state.indicators.game_point_side"></span>
                </span>
            </template>

            <!-- Sound Toggle -->
            <button type="button"
                    @click="toggleSound()"
                    :class="soundEnabled ? 'border-emerald-500/50 text-emerald-300' : 'border-slate-700 text-slate-400'"
                    class="rounded-lg border bg-slate-800/80 px-2.5 py-1 text-xs font-semibold transition">
                <span x-text="soundEnabled ? 'Suara: ON' : 'Suara: OFF'"></span>
            </button>

            <!-- Visual Side Flip -->
            <button type="button"
                    @click="manualFlip = !manualFlip"
                    class="rounded-lg border border-slate-700 bg-slate-800/80 px-2.5 py-1 text-xs font-semibold text-slate-300 hover:border-slate-500 transition">
                Tukar Sisi Tampilan
            </button>
        </div>
    </div>

    <!-- Prompt Setting 13-13 / 14-14 (Sistem Lama) -->
    <div x-show="state.indicators.should_prompt_setting" x-cloak
         class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-fuchsia-400/50 bg-fuchsia-500/15 px-5 py-4">
        <div>
            <div class="text-sm font-bold text-fuchsia-300">
                Setting <span x-text="state.active_game.setting_pending_at"></span>-<span x-text="state.active_game.setting_pending_at"></span>
                â€” Tim <span x-text="state.active_game.setting_pending_side"></span> memilih
            </div>
            <p class="text-xs text-fuchsia-100/80">
                <template x-if="state.active_game.setting_pending_at === 13">
                    <span>Jika setting: game berlanjut hingga 18 poin. Jika tidak: 15 poin.</span>
                </template>
                <template x-if="state.active_game.setting_pending_at === 14">
                    <span>Jika setting: game berlanjut hingga 17 poin. Jika tidak: 15 poin.</span>
                </template>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button"
                    @click="decideSetting(true)"
                    :disabled="loading"
                    class="rounded-xl bg-fuchsia-400 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-fuchsia-300 transition">
                Setting (Lanjut)
            </button>
            <button type="button"
                    @click="decideSetting(false)"
                    :disabled="loading"
                    class="rounded-xl border border-slate-600 bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-400 transition">
                Tidak Setting
            </button>
        </div>
    </div>

    <!-- Prompt Tukar Sisi Game 3 (Interval) -->
    <div x-show="state.indicators.should_prompt_side_swap" x-cloak
         class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-400/50 bg-amber-500/15 px-5 py-4">
        <div>
            <div class="text-sm font-bold text-amber-300">
                Interval Game Ke-3 (Skor mencapai <span x-text="state.match.interval_threshold"></span>)
            </div>
            <p class="text-xs text-amber-100/80">
                Sesuai aturan bulu tangkis, kedua pemain/tim bertukar sisi lapangan sekarang.
            </p>
        </div>
        <button type="button"
                @click="acknowledgeSideSwap()"
                :disabled="loading"
                class="rounded-xl bg-amber-400 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-amber-300 transition">
            Konfirmasi Tukar Sisi
        </button>
    </div>

    <!-- Konten Scoreboard (Kiri: Skor & Kontrol, Kanan: Server Aktif, Posisi & Riwayat Rally) -->
    <div class="grid gap-5 lg:grid-cols-12 lg:items-start">
        <div class="space-y-5 lg:col-span-7">
            <!-- Scoreboard Utama -->
            <div class="grid gap-4 sm:grid-cols-2">
        <!-- Left Display Card -->
        <div class="rounded-2xl border p-6 transition"
             :class="leftTeam().side === state.server.team_side
                 ? 'border-emerald-500/60 bg-slate-900 shadow-lg shadow-emerald-500/10'
                 : 'border-slate-800 bg-slate-900/70'">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded px-2 py-0.5 text-xs font-extrabold"
                              :class="leftTeam().side === 'A' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300'"
                              x-text="'TIM ' + leftTeam().side"></span>
                        <span x-show="leftTeam().side === state.server.team_side"
                              class="rounded-full bg-emerald-500 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-950">
                            SERVIS • <span x-text="state.server.service_side_label"></span>
                        </span>
                    </div>
                    <h2 class="mt-2 text-xl font-bold text-white sm:text-2xl" x-text="leftTeam().name"></h2>
                </div>

                <!-- Games Won Dots -->
                <div class="text-right">
                    <div class="text-[11px] uppercase tracking-wider text-slate-400">Set</div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="text-2xl font-black text-white" x-text="leftTeam().games_won"></span>
                    </div>
                </div>
            </div>

            <div class="my-4 flex items-center justify-center rounded-xl bg-slate-950/70 py-6">
                <span class="font-mono text-6xl font-black tracking-tight tabular-nums text-white sm:text-7xl xl:text-8xl"
                      x-text="teamScore(leftTeam().side)"></span>
            </div>
            <!-- Pemain 1 & Pemain 2 bersebelahan di bawah skor kiri (Tim A) -->
            <div class="mt-2 flex gap-2">
                <button type="button"
                        @click="setServer(state.teams.A.players[0]?.id)"
                        :disabled="!state.teams.A.players[0]?.id || loading"
                        :class="isServer('A', state.teams.A.players[0]?.id)
                            ? 'flex-1 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold py-1.5 shadow-sm shadow-emerald-500/20'
                            : 'flex-1 rounded-lg border border-slate-700 bg-slate-800/80 text-slate-400 text-xs font-semibold py-1.5 hover:border-slate-500 transition disabled:opacity-50'">
                    <span x-text="state.teams.A.players[0]?.name ?? 'Pemain 1'"></span>
                </button>
                <button type="button"
                        x-show="state.match.match_type === 'double'"
                        @click="setServer(state.teams.A.players[1]?.id)"
                        :disabled="!state.teams.A.players[1]?.id || loading"
                        :class="isServer('A', state.teams.A.players[1]?.id)
                            ? 'flex-1 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold py-1.5 shadow-sm shadow-emerald-500/20'
                            : 'flex-1 rounded-lg border border-slate-700 bg-slate-800/80 text-slate-400 text-xs font-semibold py-1.5 hover:border-slate-500 transition disabled:opacity-50'">
                    <span x-text="state.teams.A.players[1]?.name ?? 'Pemain 2'"></span>
                </button>
            </div>
        </div>

        <!-- Right Display Card -->
        <div class="rounded-2xl border p-6 transition"
             :class="rightTeam().side === state.server.team_side
                 ? 'border-emerald-500/60 bg-slate-900 shadow-lg shadow-emerald-500/10'
                 : 'border-slate-800 bg-slate-900/70'">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded px-2 py-0.5 text-xs font-extrabold"
                              :class="rightTeam().side === 'A' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300'"
                              x-text="'TIM ' + rightTeam().side"></span>
                        <span x-show="rightTeam().side === state.server.team_side"
                              class="rounded-full bg-emerald-500 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-950">
                            SERVIS • <span x-text="state.server.service_side_label"></span>
                        </span>
                    </div>
                    <h2 class="mt-2 text-xl font-bold text-white sm:text-2xl" x-text="rightTeam().name"></h2>
                </div>

                <div class="text-right">
                    <div class="text-[11px] uppercase tracking-wider text-slate-400">Set</div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="text-2xl font-black text-white" x-text="rightTeam().games_won"></span>
                    </div>
                </div>
            </div>

            <div class="my-4 flex items-center justify-center rounded-xl bg-slate-950/70 py-6">
                <span class="font-mono text-6xl font-black tracking-tight tabular-nums text-white sm:text-7xl xl:text-8xl"
                      x-text="teamScore(rightTeam().side)"></span>
            </div>
            <!-- Pemain 1 & Pemain 2 bersebelahan di bawah skor kanan (Tim B) -->
            <div class="mt-2 flex gap-2">
                <button type="button"
                        @click="setServer(state.teams.B.players[0]?.id)"
                        :disabled="!state.teams.B.players[0]?.id || loading"
                        :class="isServer('B', state.teams.B.players[0]?.id)
                            ? 'flex-1 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold py-1.5 shadow-sm shadow-emerald-500/20'
                            : 'flex-1 rounded-lg border border-slate-700 bg-slate-800/80 text-slate-400 text-xs font-semibold py-1.5 hover:border-slate-500 transition disabled:opacity-50'">
                    <span x-text="state.teams.B.players[0]?.name ?? 'Pemain 1'"></span>
                </button>
                <button type="button"
                        x-show="state.match.match_type === 'double'"
                        @click="setServer(state.teams.B.players[1]?.id)"
                        :disabled="!state.teams.B.players[1]?.id || loading"
                        :class="isServer('B', state.teams.B.players[1]?.id)
                            ? 'flex-1 rounded-lg bg-emerald-500 text-slate-950 text-xs font-bold py-1.5 shadow-sm shadow-emerald-500/20'
                            : 'flex-1 rounded-lg border border-slate-700 bg-slate-800/80 text-slate-400 text-xs font-semibold py-1.5 hover:border-slate-500 transition disabled:opacity-50'">
                    <span x-text="state.teams.B.players[1]?.name ?? 'Pemain 2'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan Skor Per Game -->
    <div class="flex flex-wrap items-center justify-center gap-2">
        <template x-for="g in state.games_summary" :key="g.game_number">
            <div class="flex items-center gap-2 rounded-xl border px-3.5 py-1.5 text-xs font-semibold"
                 :class="g.game_number === state.match.current_game
                     ? 'border-emerald-500/50 bg-emerald-500/10 text-white'
                     : 'border-slate-800 bg-slate-900 text-slate-400'">
                <span x-text="'Game ' + g.game_number"></span>
                <span class="font-mono text-sm font-bold text-white" x-text="g.score_a + ' - ' + g.score_b"></span>
                <span x-show="g.is_finished" class="text-[10px] text-emerald-400" x-text="'(Tim ' + g.winner_side + ')'"></span>
            </div>
        </template>
    </div>

    <!-- Panel Kontrol Poin -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
        <template x-if="state.match.system === 'rally_point'">
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button"
                        @click="submitRally(leftTeam().side)"
                        :disabled="loading || state.active_game.is_finished || state.match.status === 'finished'"
                        class="flex flex-col items-center justify-center rounded-xl bg-emerald-500 px-6 py-5 text-slate-950 shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-40 active:scale-[0.99] transition">
                    <span class="text-lg font-black">+ POIN TIM <span x-text="leftTeam().side"></span></span>
                    <span class="mt-0.5 text-xs font-semibold opacity-80" x-text="leftTeam().name"></span>
                </button>

                <button type="button"
                        @click="submitRally(rightTeam().side)"
                        :disabled="loading || state.active_game.is_finished || state.match.status === 'finished'"
                        class="flex flex-col items-center justify-center rounded-xl bg-sky-500 px-6 py-5 text-slate-950 shadow-lg shadow-sky-500/20 hover:bg-sky-400 disabled:cursor-not-allowed disabled:opacity-40 active:scale-[0.99] transition">
                    <span class="text-lg font-black">+ POIN TIM <span x-text="rightTeam().side"></span></span>
                    <span class="mt-0.5 text-xs font-semibold opacity-80" x-text="rightTeam().name"></span>
                </button>
            </div>
        </template>

        <template x-if="state.match.system === 'classic'">
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button"
                        @click="submitRally(state.server.team_side)"
                        :disabled="loading || state.active_game.is_finished || state.match.status === 'finished' || state.indicators.should_prompt_setting"
                        class="flex flex-col items-center justify-center rounded-xl bg-emerald-500 px-6 py-5 text-slate-950 shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-40 active:scale-[0.99] transition">
                    <span class="text-lg font-black">SERVER MENANG (+1 POIN)</span>
                    <span class="mt-0.5 text-xs font-semibold opacity-80">
                        Tim <span x-text="state.server.team_side"></span> (<span x-text="state.server.player_name"></span>)
                    </span>
                </button>

                <button type="button"
                        @click="submitRally(state.receiver.team_side)"
                        :disabled="loading || state.active_game.is_finished || state.match.status === 'finished' || state.indicators.should_prompt_setting"
                        class="flex flex-col items-center justify-center rounded-xl bg-amber-400 px-6 py-5 text-slate-950 shadow-lg shadow-amber-400/20 hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-40 active:scale-[0.99] transition">
                    <span class="text-lg font-black"
                          x-text="(state.match.match_type === 'double' && state.active_game.service_chances_remaining > 1)
                              ? 'RECEIVER MENANG (KESEMPATAN SERVIS KE-2)'
                              : 'RECEIVER MENANG (PINDAH SERVIS)'"></span>
                    <span class="mt-0.5 text-xs font-semibold opacity-80">
                        <template x-if="state.match.match_type === 'double' && state.active_game.service_chances_remaining > 1">
                            <span>Pasangan Tim <span x-text="state.server.team_side"></span> lanjut servis (tanpa poin)</span>
                        </template>
                        <template x-if="!(state.match.match_type === 'double' && state.active_game.service_chances_remaining > 1)">
                            <span>Servis pindah ke Tim <span x-text="state.receiver.team_side"></span> (tanpa poin)</span>
                        </template>
                    </span>
                </button>
            </div>
        </template>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-4">
            <div class="flex items-center gap-2.5">
                <button type="button"
                        @click="undoRally()"
                        :disabled="loading || !state.indicators.can_undo"
                        class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:border-amber-400 hover:text-amber-300 disabled:cursor-not-allowed disabled:opacity-40 transition">
                    Undo Rally Terakhir
                </button>

                <button type="button"
                        @click="confirmReset()"
                        :disabled="loading"
                        class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-300 hover:border-rose-500 hover:text-rose-300 transition">
                    Reset Match
                </button>
            </div>

            <a href="{{ route('matches.setup') }}"
               class="text-xs font-semibold text-slate-400 hover:text-white transition">
                + Buat Pertandingan Baru
            </a>
        </div>
    </div>
        </div>

        <!-- Kolom Kanan: Panel Server Aktif sampai ke bawah -->
        <div class="space-y-5 lg:col-span-5">
            <!-- Panel Server & Posisi -->
            @include('scoreboard.partials.server-panel')

            <!-- Riwayat Rally -->
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-white">
                        Riwayat Rally (Game <span x-text="state.match.current_game"></span>)
                    </h3>
                    <span class="text-xs text-slate-400" x-text="state.rallies.length + ' rally'"></span>
                </div>

                <div class="mt-3 max-h-72 overflow-y-auto pr-1">
                    <template x-if="state.rallies.length === 0">
                        <div class="rounded-xl border border-dashed border-slate-800 py-6 text-center text-xs text-slate-500">
                            Belum ada rally tercatat di game ini.
                        </div>
                    </template>

                    <div class="space-y-1.5">
                        <template x-for="r in state.rallies" :key="r.id">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-800/80 bg-slate-950/60 px-3 py-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-500" x-text="'#' + r.rally_number"></span>
                                    <span class="rounded px-1.5 py-0.5 text-[11px] font-bold"
                                          :class="r.winner_side === 'A' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300'"
                                          x-text="'Tim ' + r.winner_side"></span>
                                    <span class="text-slate-300">
                                        Server: <strong class="text-white" x-text="r.server_name"></strong> (<span x-text="r.server_side_label"></span>)
                                    </span>
                                    <span x-show="!r.point_awarded"
                                          class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-amber-300">
                                        Pindah Servis
                                    </span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <span class="font-mono text-sm font-bold text-white"
                                          x-text="r.score_a_after + ' - ' + r.score_b_after"></span>
                                    <span class="text-[11px] text-slate-500" x-text="r.time"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Game / Match Selesai -->
    <div x-show="state.active_game.is_finished || state.match.status === 'finished'"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-6 shadow-2xl">
            <template x-if="state.match.status === 'finished'">
                <div class="text-center">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-400">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-extrabold text-white">Pertandingan Selesai!</h3>
                    <p class="mt-1 text-sm text-emerald-400 font-semibold">
                        Pemenang: <span x-text="state.match.winner_name"></span>
                    </p>
                    <div class="mt-4 flex justify-center gap-2">
                        <template x-for="g in state.games_summary" :key="g.game_number">
                            <span class="rounded-lg bg-slate-800 px-3 py-1.5 font-mono text-sm font-bold text-white"
                                  x-text="g.score_a + '-' + g.score_b"></span>
                        </template>
                    </div>
                    <div class="mt-6 grid gap-2.5">
                        <template x-if="state.match.tournament">
                            <a :href="state.match.tournament.url"
                               class="w-full rounded-xl bg-indigo-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-400 transition">
                                Kembali ke <span x-text="state.match.tournament.format === 'knockout' ? 'Bagan Sistem Gugur' : 'Klasemen Kompetisi'"></span>
                            </a>
                        </template>
                        <button type="button" @click="undoRally()" :disabled="loading"
                                class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-200 hover:border-amber-400 transition">
                            Undo Poin Terakhir
                        </button>
                        <button type="button" @click="resetMatch()" :disabled="loading"
                                class="w-full rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">
                            Main Ulang (Reset)
                        </button>
                        <a href="{{ route('matches.setup') }}"
                           class="w-full rounded-xl border border-slate-700 px-4 py-2.5 text-sm font-semibold text-slate-300 hover:text-white transition">
                            Setup Pertandingan Baru
                        </a>
                    </div>
                </div>
            </template>

            <template x-if="state.active_game.is_finished && state.match.status !== 'finished'">
                <div class="text-center">
                    <h3 class="text-xl font-extrabold text-white">
                        Game <span x-text="state.active_game.game_number"></span> Selesai!
                    </h3>
                    <p class="mt-1 text-sm text-emerald-400 font-semibold">
                        Dimenangkan oleh <span x-text="state.active_game.winner_name"></span>
                        (<span x-text="state.active_game.score_a + ' - ' + state.active_game.score_b"></span>)
                    </p>
                    <p class="mt-2 text-xs text-slate-400">
                        Kedudukan Set: Tim A <strong class="text-white" x-text="state.teams.A.games_won"></strong> - <strong class="text-white" x-text="state.teams.B.games_won"></strong> Tim B
                    </p>

                    <div class="mt-6 grid gap-2.5">
                        <button type="button" @click="startNextGame()" :disabled="loading"
                                class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition">
                            Lanjut ke Game <span x-text="state.active_game.game_number + 1"></span>
                        </button>
                        <button type="button" @click="undoRally()" :disabled="loading"
                                class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-200 hover:border-amber-400 transition">
                            Undo Poin Terakhir
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function scoreboardApp(initialState, config) {
    return {
        state: initialState,
        loading: false,
        errorMessage: null,
        soundEnabled: true,
        manualFlip: false,
        indonesianVoice: null,

        init() {
            if ('speechSynthesis' in window) {
                const loadVoices = () => {
                    const voices = window.speechSynthesis.getVoices();
                    this.indonesianVoice = voices.find(v => v.lang.toLowerCase().startsWith('id')) || null;
                };
                loadVoices();
                window.speechSynthesis.onvoiceschanged = loadVoices;
            }
        },

        toggleSound() {
            this.soundEnabled = !this.soundEnabled;
            if (!this.soundEnabled && 'speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        },

        get isFlipped() {
            const autoFlip = Boolean(this.state.indicators.court_sides_swapped);
            return this.manualFlip ? !autoFlip : autoFlip;
        },

        leftTeam() {
            return this.isFlipped ? this.state.teams.B : this.state.teams.A;
        },

        rightTeam() {
            return this.isFlipped ? this.state.teams.A : this.state.teams.B;
        },

        teamScore(side) {
            return side === 'A' ? this.state.active_game.score_a : this.state.active_game.score_b;
        },

        courtPlayerLabel(teamSide, courtSide) {
            if (this.state.match.match_type === 'single') {
                const playerName = this.state.teams[teamSide].players[0]?.name ?? '-';
                const serverSide = this.state.server.team_side;
                const activeSide = this.state.server.service_side;
                if (teamSide === serverSide) {
                    return courtSide === activeSide ? playerName : '—';
                }
                return courtSide === activeSide ? playerName : '—';
            }

            const key = teamSide + '_' + courtSide;
            return this.state.active_game.court_positions[key] ?? '-';
        },

        courtCellClass(teamSide, courtSide) {
            const isServer = this.state.server.team_side === teamSide && this.state.server.service_side === courtSide;
            const isReceiver = this.state.receiver.team_side === teamSide && this.state.receiver.service_side === courtSide;

            if (isServer) {
                return 'bg-emerald-500/30 text-emerald-100 ring-1 ring-emerald-400';
            }
            if (isReceiver) {
                return 'bg-sky-500/25 text-sky-100 ring-1 ring-sky-400/70';
            }
            return 'bg-slate-900/60 text-slate-400';
        },

        async postAction(url, body = {}, mode = 'beep') {
            if (this.loading) return;
            this.loading = true;
            this.errorMessage = null;

            const prevScoreA = this.state.active_game?.score_a ?? 0;
            const prevScoreB = this.state.active_game?.score_b ?? 0;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify(body),
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Terjadi kesalahan.';
                    return;
                }

                this.state = data;
                if (mode === 'rally') {
                    this.announceScoreChange(prevScoreA, prevScoreB, data);
                } else if (mode === 'next_game') {
                    this.speakText(`Game ${data.match?.current_game ?? ''}. ${this.formatServeSpeech(data)}`);
                } else {
                    this.playBeepIfEnabled();
                }
            } catch (e) {
                this.errorMessage = 'Koneksi gagal. Silakan coba lagi.';
            } finally {
                this.loading = false;
            }
        },

        submitRally(winnerSide) {
            this.postAction(config.rallyUrl, { winner_side: winnerSide }, 'rally');
        },

        undoRally() {
            this.postAction(config.undoUrl);
        },

        startNextGame() {
            this.postAction(config.nextGameUrl, {}, 'next_game');
        },

        acknowledgeSideSwap() {
            this.postAction(config.swapSidesUrl);
        },
        decideSetting(enable) {
            this.postAction(config.settingUrl, { enable: enable });
        },
        setServer(playerId) {
            this.postAction(config.setServerUrl, { player_id: playerId });
        },

        isServer(teamSide, playerId) {
            return this.state.server?.team_side === teamSide
                && this.state.server?.player_id === playerId;
        },

        confirmReset() {
            if (confirm('Reset seluruh skor pertandingan kembali ke Game 1 (0-0)?')) {
                this.resetMatch();
            }
        },

        resetMatch() {
            this.postAction(config.resetUrl);
        },

        angkaKeKata(n) {
            const angka = Number(n);
            const satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
            if (angka === 0) return 'nol';
            if (angka < 12) return satuan[angka];
            if (angka < 20) return satuan[angka - 10] + ' belas';
            if (angka < 100) {
                const puluh = Math.floor(angka / 10);
                const sisa = angka % 10;
                return satuan[puluh] + ' puluh' + (sisa > 0 ? ' ' + satuan[sisa] : '');
            }
            return String(angka);
        },

        speakText(text) {
            if (!this.soundEnabled) return;
            if (!('speechSynthesis' in window)) {
                this.playBeepIfEnabled();
                return;
            }

            try {
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                if (this.indonesianVoice) {
                    utterance.voice = this.indonesianVoice;
                }
                utterance.rate = 1.0;
                utterance.pitch = 1.0;
                window.speechSynthesis.speak(utterance);
            } catch (_) {
                this.playBeepIfEnabled();
            }
        },

        formatServeSpeech(nextState) {
            const serverName = nextState.server?.player_name || '-';
            const receiverName = nextState.receiver?.player_name || '-';
            const serverPos = nextState.server?.service_side === 'right' ? 'kanan' : 'kiri';
            const receiverPos = nextState.receiver?.service_side === 'right' ? 'kanan' : 'kiri';

            return `servis ${serverName} posisi ${serverPos}, penerima ${receiverName} posisi ${receiverPos}`;
        },

        announceScoreChange(prevScoreA, prevScoreB, nextState) {
            if (!this.soundEnabled) return;

            const nextScoreA = nextState.active_game?.score_a ?? prevScoreA;
            const nextScoreB = nextState.active_game?.score_b ?? prevScoreB;

            let scoringSide = null;
            let newScore = null;

            if (nextScoreA > prevScoreA) {
                scoringSide = 'A';
                newScore = nextScoreA;
            } else if (nextScoreB > prevScoreB) {
                scoringSide = 'B';
                newScore = nextScoreB;
            }

            if (scoringSide !== null) {
                let message = `tim ${scoringSide} poin ${this.angkaKeKata(newScore)}`;
                if (nextState.match?.status === 'finished') {
                    message += `, pertandingan dimenangkan tim ${scoringSide}`;
                } else if (nextState.active_game?.is_finished) {
                    message += `, game ${nextState.active_game.game_number} dimenangkan tim ${scoringSide}`;
                } else {
                    message += `. ${this.formatServeSpeech(nextState)}`;
                }
                this.speakText(message);
                return;
            }

            // Classic system: receiver won rally without point (service change)
            this.speakText(`pindah servis ke tim ${nextState.server?.team_side ?? ''}. ${this.formatServeSpeech(nextState)}`);
        },

        playBeepIfEnabled() {
            if (!this.soundEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = this.state.active_game.is_finished ? 880 : 587;
                gain.gain.setValueAtTime(0.08, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.14);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.14);
            } catch (_) {}
        }
    };
}
</script>
@endsection
