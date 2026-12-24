<!-- Panel Server & Posisi Servis (Lapangan Mini) -->
<div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-4 sm:p-5">
    <div class="grid gap-3 sm:grid-cols-2">
        <!-- Info Server -->
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-300">Server Aktif</span>
                <span class="rounded-full bg-emerald-500 px-2 py-0.5 text-[11px] font-extrabold text-slate-950"
                      x-text="state.server.service_side_label"></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-white truncate" x-text="state.server.player_name ?? '-'"></div>
            <div class="mt-0.5 text-[11px] text-slate-300">
                Tim <span x-text="state.server.team_side"></span> • Kotak <span class="font-semibold lowercase" x-text="state.server.service_side_label"></span>
                <span x-text="(state.server.team_side === 'A' ? state.active_game.score_a : state.active_game.score_b) % 2 === 0 ? '(genap)' : '(ganjil)'"></span>
            </div>
        </div>

        <!-- Info Receiver -->
        <div class="rounded-xl border border-sky-500/30 bg-sky-500/10 p-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-300">Receiver</span>
                <span class="rounded-full bg-sky-400/20 px-2 py-0.5 text-[11px] font-extrabold text-sky-200 ring-1 ring-sky-400/40"
                      x-text="state.receiver.service_side_label"></span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-white truncate" x-text="state.receiver.player_name ?? '-'"></div>
            <div class="mt-0.5 text-[11px] text-slate-300">
                Tim <span x-text="state.receiver.team_side"></span> • Diagonal (<span class="font-semibold lowercase" x-text="state.receiver.service_side_label"></span>)
            </div>
        </div>
    </div>

    <!-- Diagram Posisi Lapangan -->
    <div class="mt-4 rounded-xl border border-emerald-900/60 bg-emerald-950/40 p-3">
        <div class="mb-2 flex items-center justify-between text-[11px] font-medium text-emerald-300/80">
            <span x-text="isFlipped ? 'SISI TIM B' : 'SISI TIM A'"></span>
            <span>NET</span>
            <span x-text="isFlipped ? 'SISI TIM A' : 'SISI TIM B'"></span>
        </div>

        <div class="grid grid-cols-2 gap-1 rounded-lg border border-emerald-500/30 p-1">
            <!-- Left Half of Screen -->
            <div class="grid grid-rows-2 gap-1 border-r-2 border-dashed border-white/40 pr-1">
                <template x-if="!isFlipped">
                    <div class="contents">
                        <!-- Top-left = Team A Left (from Team A facing net, left is top on horizontal court) -->
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('A', 'left')">
                            <span class="font-semibold truncate" x-text="courtPlayerLabel('A', 'left')"></span>
                            <span class="ml-1 text-[10px] uppercase opacity-75">Kiri</span>
                        </div>
                        <!-- Bottom-left = Team A Right -->
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('A', 'right')">
                            <span class="font-semibold truncate" x-text="courtPlayerLabel('A', 'right')"></span>
                            <span class="ml-1 text-[10px] uppercase opacity-75">Kanan</span>
                        </div>
                    </div>
                </template>
                <template x-if="isFlipped">
                    <div class="contents">
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('B', 'left')">
                            <span class="font-semibold truncate" x-text="courtPlayerLabel('B', 'left')"></span>
                            <span class="ml-1 text-[10px] uppercase opacity-75">Kiri</span>
                        </div>
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('B', 'right')">
                            <span class="font-semibold truncate" x-text="courtPlayerLabel('B', 'right')"></span>
                            <span class="ml-1 text-[10px] uppercase opacity-75">Kanan</span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Right Half of Screen (opposite facing net: Right is top, Left is bottom -> diagonal!) -->
            <div class="grid grid-rows-2 gap-1 pl-1">
                <template x-if="!isFlipped">
                    <div class="contents">
                        <!-- Top-right = Team B Right (diagonal to Team A Right at bottom-left!) -->
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('B', 'right')">
                            <span class="text-[10px] uppercase opacity-75">Kanan</span>
                            <span class="ml-1 font-semibold truncate" x-text="courtPlayerLabel('B', 'right')"></span>
                        </div>
                        <!-- Bottom-right = Team B Left (diagonal to Team A Left at top-left!) -->
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('B', 'left')">
                            <span class="text-[10px] uppercase opacity-75">Kiri</span>
                            <span class="ml-1 font-semibold truncate" x-text="courtPlayerLabel('B', 'left')"></span>
                        </div>
                    </div>
                </template>
                <template x-if="isFlipped">
                    <div class="contents">
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('A', 'right')">
                            <span class="text-[10px] uppercase opacity-75">Kanan</span>
                            <span class="ml-1 font-semibold truncate" x-text="courtPlayerLabel('A', 'right')"></span>
                        </div>
                        <div class="flex items-center justify-between rounded px-2.5 py-2 text-xs transition"
                             :class="courtCellClass('A', 'left')">
                            <span class="text-[10px] uppercase opacity-75">Kiri</span>
                            <span class="ml-1 font-semibold truncate" x-text="courtPlayerLabel('A', 'left')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
