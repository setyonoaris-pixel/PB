@extends('layouts.app')

@section('title', ($activeFormat === 'knockout' ? 'Sistem Gugur' : 'Sistem Kompetisi') . ' — Badminton Score')

@section('content')
<!-- Menu Mode Pertandingan di Dashboard -->
<div class="mb-6 grid gap-3 sm:grid-cols-3"
     x-data="{}" >
    <a href="{{ route('matches.setup') }}"
       class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 hover:border-emerald-500/60 hover:bg-emerald-500/10 transition">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Pertandingan Cepat</span>
            <span class="rounded-full bg-emerald-500/20 px-2 py-0.5 text-[11px] font-semibold text-emerald-300">1 Match</span>
        </div>
        <p class="mt-1 text-xs text-slate-400">1 pertandingan langsung (Single / Ganda) dengan live scoreboard.</p>
    </a>

    <a href="{{ route('tournaments.index', ['format' => 'competition']) }}"
       class="rounded-2xl border p-4 transition {{ $activeFormat === 'competition' ? 'border-indigo-500 bg-indigo-500/15 ring-2 ring-indigo-500/25' : 'border-slate-800 bg-slate-900/70 hover:border-indigo-500/60 hover:bg-indigo-500/10' }}">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Sistem Kompetisi</span>
            <span class="rounded-full bg-indigo-500/20 px-2 py-0.5 text-[11px] font-semibold text-indigo-300">Round Robin</span>
        </div>
        <p class="mt-1 text-xs {{ $activeFormat === 'competition' ? 'text-slate-300' : 'text-slate-400' }}">Semua peserta saling bertemu dengan klasemen &amp; poin otomatis.</p>
    </a>

    <a href="{{ route('tournaments.index', ['format' => 'knockout']) }}"
       class="rounded-2xl border p-4 transition {{ $activeFormat === 'knockout' ? 'border-amber-500 bg-amber-500/15 ring-2 ring-amber-500/25' : 'border-slate-800 bg-slate-900/70 hover:border-amber-500/60 hover:bg-amber-500/10' }}">
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-white">Sistem Gugur</span>
            <span class="rounded-full bg-amber-500/20 px-2 py-0.5 text-[11px] font-semibold text-amber-300">Knockout</span>
        </div>
        <p class="mt-1 text-xs {{ $activeFormat === 'knockout' ? 'text-slate-300' : 'text-slate-400' }}">Bagan eliminasi otomatis (termasuk BYE) hingga babak Final.</p>
    </a>
</div>

<div class="grid gap-8 lg:grid-cols-12">
    <!-- Form Buat Turnamen -->
    <div class="lg:col-span-8">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6 shadow-xl sm:p-8"
             x-data="tournamentSetupForm({
                 format: '{{ old('format', $activeFormat) }}',
                 scoringSystem: '{{ old('scoring_system', 'rally_point') }}',
                 matchType: '{{ old('match_type', 'single') }}',
                 initialParticipants: {{ Js::from(old('participants', [
                     ['name' => '', 'player_one' => '', 'player_two' => ''],
                     ['name' => '', 'player_one' => '', 'player_two' => ''],
                     ['name' => '', 'player_one' => '', 'player_two' => ''],
                     ['name' => '', 'player_one' => '', 'player_two' => ''],
                 ])) }}
             })">
            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-white"
                    x-text="format === 'knockout' ? 'Buat Turnamen Sistem Gugur' : 'Buat Turnamen Sistem Kompetisi'"></h1>
                <p class="mt-1 text-sm text-slate-400"
                   x-text="format === 'knockout'
                       ? 'Peserta bertanding dengan bagan eliminasi. Pemenang otomatis melaju ke babak berikutnya.'
                       : 'Semua peserta saling bertanding (Round Robin) dengan klasemen otomatis.'"></p>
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

            <form method="POST" action="{{ route('tournaments.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="format" :value="format">
                <input type="hidden" name="scoring_system" :value="scoringSystem">
                <input type="hidden" name="match_type" :value="matchType">

                <!-- Nama & Format -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Nama Turnamen / Kompetisi
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               placeholder="Contoh: Kejuaraan Bulu Tangkis Internal 2026"
                               class="w-full rounded-xl border border-slate-700 bg-slate-950/70 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-400">Format Turnamen</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="format = 'competition'"
                                    :class="format === 'competition' ? 'border-indigo-500 bg-indigo-500/20 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                    class="rounded-xl border px-3 py-2.5 text-xs font-bold transition">
                                Sistem Kompetisi
                            </button>
                            <button type="button" @click="format = 'knockout'"
                                    :class="format === 'knockout' ? 'border-amber-500 bg-amber-500/20 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                    class="rounded-xl border px-3 py-2.5 text-xs font-bold transition">
                                Sistem Gugur
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-400">Tipe Pertandingan</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="matchType = 'single'"
                                    :class="matchType === 'single' ? 'border-emerald-500 bg-emerald-500/20 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                    class="rounded-xl border px-3 py-2.5 text-xs font-bold transition">
                                Single (1v1)
                            </button>
                            <button type="button" @click="matchType = 'double'"
                                    :class="matchType === 'double' ? 'border-emerald-500 bg-emerald-500/20 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                    class="rounded-xl border px-3 py-2.5 text-xs font-bold transition">
                                Ganda (2v2)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sistem Skor -->
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-400">Sistem Penilaian</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" @click="scoringSystem = 'rally_point'"
                                :class="scoringSystem === 'rally_point' ? 'border-emerald-500 bg-emerald-500/15 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                class="rounded-xl border px-4 py-3 text-left transition">
                            <div class="text-sm font-bold">Rally Point (21)</div>
                            <div class="text-[11px] text-slate-400">BWF standar, best of 3</div>
                        </button>
                        <button type="button" @click="scoringSystem = 'classic'"
                                :class="scoringSystem === 'classic' ? 'border-amber-500 bg-amber-500/15 text-white' : 'border-slate-700 bg-slate-800/50 text-slate-300'"
                                class="rounded-xl border px-4 py-3 text-left transition">
                            <div class="text-sm font-bold">Sistem Lama (15)</div>
                            <div class="text-[11px] text-slate-400">Side-out klasik, best of 3</div>
                        </button>
                    </div>
                </div>

                <!-- Daftar Peserta -->
                <div>
                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Daftar Peserta / Tim (<span x-text="participants.length"></span> peserta, min 2 maks 16)
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="addParticipant()"
                                    :disabled="participants.length >= 16"
                                    class="rounded-lg border border-emerald-500/50 bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/25 disabled:opacity-40 transition">
                                + Tambah Peserta
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(p, idx) in participants" :key="idx">
                            <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-bold text-slate-400" x-text="'Peserta #' + (idx + 1)"></span>
                                    <button type="button"
                                            x-show="participants.length > 2"
                                            @click="removeParticipant(idx)"
                                            class="text-[11px] font-semibold text-rose-400 hover:text-rose-300">
                                        Hapus
                                    </button>
                                </div>
                                <div class="grid gap-2" :class="matchType === 'double' ? 'sm:grid-cols-3' : 'sm:grid-cols-1'">
                                    <input type="text"
                                           x-show="matchType === 'double'"
                                           :disabled="matchType !== 'double'"
                                           :name="`participants[${idx}][name]`"
                                           x-model="p.name"
                                           placeholder="Nama Tim (opsional)"
                                           class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                    <input type="text"
                                           :name="`participants[${idx}][player_one]`"
                                           x-model="p.player_one"
                                           required
                                           :placeholder="matchType === 'double' ? 'Nama Pemain 1 *' : 'Nama Pemain *'"
                                           class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                    <input type="text"
                                           x-show="matchType === 'double'"
                                           :name="`participants[${idx}][player_two]`"
                                           x-model="p.player_two"
                                           :required="matchType === 'double'"
                                           :disabled="matchType !== 'double'"
                                           placeholder="Nama Pemain 2 *"
                                           class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                            </div>
                        </template>
                    </div>

                    <label class="mt-3 inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                        <input type="checkbox" name="shuffle" value="1" {{ old('shuffle') ? 'checked' : '' }}
                               class="rounded border-slate-600 bg-slate-900 text-emerald-500 focus:ring-emerald-500">
                        <span>Acak urutan undian peserta (shuffle) sebelum membuat jadwal / bagan</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-emerald-500 px-6 py-3.5 text-base font-bold text-slate-950 shadow-lg shadow-emerald-500/25 hover:bg-emerald-400 transition">
                    Buat Jadwal &amp; Mulai Turnamen
                </button>
            </form>
        </div>
    </div>

    <!-- Daftar Turnamen -->
    <div class="lg:col-span-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-white">
                    Daftar {{ $activeFormat === 'knockout' ? 'Sistem Gugur' : 'Sistem Kompetisi' }}
                </h2>
                <a href="{{ route('tournaments.index') }}" class="text-xs text-slate-400 hover:text-white">Lihat Semua</a>
            </div>
            <p class="mt-0.5 text-xs text-slate-400">Klik untuk melihat klasemen, bagan, dan jadwal.</p>

            @if ($tournaments->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-800 p-6 text-center text-xs text-slate-500">
                    Belum ada turnamen untuk format ini.
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($tournaments as $t)
                        <a href="{{ route('tournaments.show', $t) }}"
                           class="block rounded-xl border border-slate-800 bg-slate-950/60 p-3.5 hover:border-emerald-500/50 transition">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-semibold uppercase tracking-wide {{ $t->isKnockout() ? 'text-amber-400' : 'text-indigo-400' }}">
                                    {{ $t->isKnockout() ? 'Sistem Gugur' : 'Sistem Kompetisi' }} • {{ $t->match_type === 'double' ? 'Ganda' : 'Single' }}
                                </span>
                                <span class="rounded-full px-2 py-0.5 font-medium {{ $t->status === 'finished' ? 'bg-slate-800 text-slate-300' : 'bg-emerald-500/20 text-emerald-300' }}">
                                    {{ $t->status === 'finished' ? 'Selesai' : 'Berlangsung' }}
                                </span>
                            </div>
                            <div class="mt-1.5 text-sm font-bold text-white">{{ $t->name }}</div>
                            <div class="mt-1 text-xs text-slate-400">
                                {{ $t->participants->count() }} peserta • {{ $t->fixtures_count }} pertandingan
                            </div>
                            @if ($t->winnerParticipant)
                                <div class="mt-1.5 text-xs font-semibold text-emerald-400">
                                    Juara: {{ $t->winnerParticipant->displayName() }}
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function tournamentSetupForm(config) {
    return {
        format: config.format,
        scoringSystem: config.scoringSystem,
        matchType: config.matchType,
        participants: config.initialParticipants,

        addParticipant() {
            if (this.participants.length >= 16) return;
            this.participants.push({ name: '', player_one: '', player_two: '' });
        },

        removeParticipant(index) {
            if (this.participants.length <= 2) return;
            this.participants.splice(index, 1);
        }
    };
}
</script>
@endsection
