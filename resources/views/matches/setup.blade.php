@extends('layouts.app')

@section('title', 'Setup Pertandingan — Langkah 1 — Badminton Score')

@section('content')
@include('matches.partials.mode-menu')

<div class="grid gap-8 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8"
             x-data="{
                 system: '{{ old('system', $system) }}',
                 matchType: '{{ old('match_type', $matchType) }}'
             }">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-white">Mulai Pertandingan Baru</h1>
                    <p class="mt-1 text-sm text-slate-400">Pilih sistem penilaian dan tipe pertandingan terlebih dahulu.</p>
                </div>
                <span class="rounded-full border border-emerald-500/40 bg-emerald-500/15 px-3 py-1 text-xs font-bold text-emerald-300">
                    Langkah 1 dari 2
                </span>
            </div>

            <form method="GET" action="{{ route('matches.setup.players') }}" class="space-y-6">
                <!-- 1. Sistem Skor -->
                <div>
                    <label class="mb-2.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                        1. Sistem Penilaian
                    </label>
                    <input type="hidden" name="system" :value="system">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button type="button"
                                @click="system = 'rally_point'"
                                :class="system === 'rally_point'
                                    ? 'border-emerald-500 bg-emerald-500/15 ring-2 ring-emerald-500/30'
                                    : 'border-slate-700/80 bg-slate-800/50 hover:border-slate-600'"
                                class="rounded-xl border p-4 text-left transition">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white">Rally Point (BWF)</span>
                                <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-xs font-semibold text-emerald-300">21 Poin</span>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-400">
                                Poin untuk pemenang rally. Deuce di 20-20 (selisih 2, maks 30). Interval game 3 di poin 11.
                            </p>
                        </button>

                        <button type="button"
                                @click="system = 'classic'"
                                :class="system === 'classic'
                                    ? 'border-amber-500 bg-amber-500/15 ring-2 ring-amber-500/30'
                                    : 'border-slate-700/80 bg-slate-800/50 hover:border-slate-600'"
                                class="rounded-xl border p-4 text-left transition">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white">Sistem Lama (Classic)</span>
                                <span class="rounded-full bg-amber-500/20 px-2.5 py-0.5 text-xs font-semibold text-amber-300">15 Poin</span>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-400">
                                Hanya server yang mencetak poin. Receiver menang = pindah servis tanpa poin. Interval game 3 di poin 8.
                            </p>
                        </button>
                    </div>
                </div>

                <!-- 2. Tipe Pertandingan -->
                <div>
                    <label class="mb-2.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                        2. Tipe Pertandingan
                    </label>
                    <input type="hidden" name="match_type" :value="matchType">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button type="button"
                                @click="matchType = 'single'"
                                :class="matchType === 'single'
                                    ? 'border-emerald-500 bg-emerald-500/15 ring-2 ring-emerald-500/30'
                                    : 'border-slate-700/80 bg-slate-800/50 hover:border-slate-600'"
                                class="rounded-xl border p-4 text-left transition">
                            <div class="font-bold text-white">Single (1 vs 1)</div>
                            <p class="mt-1 text-xs text-slate-400">1 pemain per tim</p>
                        </button>

                        <button type="button"
                                @click="matchType = 'double'"
                                :class="matchType === 'double'
                                    ? 'border-emerald-500 bg-emerald-500/15 ring-2 ring-emerald-500/30'
                                    : 'border-slate-700/80 bg-slate-800/50 hover:border-slate-600'"
                                class="rounded-xl border p-4 text-left transition">
                            <div class="font-bold text-white">Ganda (2 vs 2)</div>
                            <p class="mt-1 text-xs text-slate-400">2 pemain per tim dengan rotasi kanan/kiri</p>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 py-3.5 text-base font-bold text-slate-950 shadow-lg shadow-emerald-500/25 hover:bg-emerald-400 active:scale-[0.99] transition">
                        <span>Next</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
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
