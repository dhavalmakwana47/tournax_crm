<template>
  <div class="tx-lan-side w-full max-w-[412px] select-none text-zinc-100">
    <!-- Trapezoid Championship Wing Header -->
    <div class="tx-lan-header relative overflow-hidden">
      <div class="tx-lan-rim"></div>
      <div class="tx-lan-diag pointer-events-none absolute inset-0 opacity-45"></div>
      <div class="pointer-events-none absolute left-1/2 -top-1 h-2.5 w-2.5 -translate-x-1/2 rotate-45 bg-amber-300 shadow-[0_0_10px_#fbbf24]"></div>

      <!-- Flanking Crosshair Accents -->
      <svg class="pointer-events-none absolute left-2 top-2 h-11 w-11 text-sky-400/35" viewBox="0 0 48 48" fill="none">
        <circle cx="24" cy="24" r="14" stroke="currentColor" stroke-width="1.2" />
        <path d="M24 3v9M24 36v9M3 24h9M36 24h9" stroke="currentColor" stroke-width="1.2" />
      </svg>
      <svg class="pointer-events-none absolute right-2 top-2 h-11 w-11 text-orange-400/35" viewBox="0 0 48 48" fill="none">
        <circle cx="24" cy="24" r="14" stroke="currentColor" stroke-width="1.2" />
        <path d="M24 3v9M24 36v9M3 24h9M36 24h9" stroke="currentColor" stroke-width="1.2" />
      </svg>

      <div class="relative z-10 px-4 pt-3 pb-2.5 text-center">
        <div class="flex items-center justify-center gap-2">
          <span class="tx-lan-slashes tx-lan-cyan" aria-hidden="true"><i></i><i></i><i></i></span>
          <span class="text-[9px] font-black uppercase tracking-[0.26em] text-amber-300 truncate max-w-[230px]">
            {{ data.organizer_name || data.tournament_name || 'TOURNAX PRO SERIES' }}
          </span>
          <span class="tx-lan-slashes tx-lan-orange" aria-hidden="true"><i></i><i></i><i></i></span>
        </div>

        <h2 class="tx-teko mt-0.5 text-[32px] leading-[0.86] font-bold uppercase tracking-[0.06em] text-white drop-shadow-[0_2px_12px_rgba(0,0,0,0.8)] truncate">
          {{ data.scope_label || 'LIVE RANKINGS' }}
        </h2>

        <div class="mt-1.5 flex items-center justify-center gap-2">
          <span
            v-if="data.is_live"
            class="tx-skew bg-rose-600 px-2 py-[2px] text-[9px] font-black uppercase tracking-[0.16em] text-white shadow-[0_0_12px_rgba(225,29,72,0.75)]"
          >
            <span class="tx-unskew inline-flex items-center gap-1">
              <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
              LIVE
            </span>
          </span>
          <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-zinc-200/85 truncate max-w-[180px]">
            {{ data.subtitle || data.game_name || 'BGMI' }}
          </span>
          <span class="px-2 py-[2px] bg-black/55 border border-sky-400/45 text-[9px] font-mono font-black text-sky-300 tx-cut-xs">
            {{ data.alive_squads ?? 0 }}/{{ data.total_squads ?? 0 }} UP
          </span>
        </div>
      </div>
    </div>

    <!-- #1 LEADER SPOTLIGHT HERO CARD -->
    <div
      v-if="leaderRow"
      :class="[
        'tx-leader-card relative mt-1.5 overflow-hidden px-3 py-2.5 transition-all duration-300',
        leaderRow.is_eliminated ? 'opacity-55 grayscale' : '',
        flashes?.[leaderRow.team_id] === 'score' ? 'tx-flash-score' : '',
      ]"
    >
      <div class="tx-hazard-bg pointer-events-none absolute inset-0 opacity-45"></div>
      <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-amber-300 via-yellow-200 to-orange-500"></div>

      <div class="relative z-10 flex items-center gap-2.5">
        <!-- Giant Gold Hex Crest -->
        <div class="tx-hex-lg shrink-0 flex flex-col items-center justify-center bg-gradient-to-br from-amber-200 via-amber-400 to-orange-600 text-zinc-950 shadow-[0_0_20px_rgba(251,191,36,0.55)]">
          <span class="tx-teko text-[28px] leading-none font-bold tabular-nums">{{ padRank(leaderRow.rank) }}</span>
        </div>

        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-1.5">
            <span class="text-[8px] font-black uppercase tracking-[0.22em] text-amber-300">
              SQUAD SPOTLIGHT
            </span>
            <span v-if="!leaderRow.is_eliminated" class="flex items-center gap-[2px]">
              <span
                v-for="pip in (leaderRow.max_players || 4)"
                :key="pip"
                :class="[
                  'h-[9px] w-[3px] tx-skew transition-colors',
                  resolvePlayerPipClass(leaderRow, pip, { standingClass: 'bg-amber-300' })
                ]"
              ></span>
            </span>
          </div>

          <div class="flex items-center gap-1.5 mt-0.5 min-w-0">
            <img
              v-if="leaderRow.team_logo"
              :src="leaderRow.team_logo"
              :alt="leaderRow.team_short_name"
              class="h-5 w-5 rounded-[3px] object-cover shrink-0 bg-black/50 ring-1 ring-amber-300/50"
            />
            <span class="tx-teko text-[24px] leading-[0.9] font-bold uppercase tracking-wide text-white truncate">
              {{ leaderRow.team_name }}
            </span>
          </div>

          <div class="mt-1 flex items-center gap-3 text-[9px] font-mono font-bold text-zinc-300">
            <span>WWCD <strong class="text-amber-200">{{ padRank(leaderRow.wins ?? 0) }}</strong></span>
            <span>PLC <strong class="text-white">{{ leaderRow.placement_points ?? 0 }}</strong></span>
            <span>FIN <strong class="text-white">{{ data.has_match_kills ? (leaderRow.match_kills ?? 0) : (leaderRow.kills ?? 0) }}</strong></span>
          </div>
        </div>

        <!-- Giant Total Points Diamond Tile -->
        <div class="tx-total-box shrink-0 px-3 py-1.5 text-center">
          <div class="text-[8px] font-black uppercase tracking-[0.18em] text-zinc-950/80 leading-none">TOTAL</div>
          <div class="tx-teko text-[32px] leading-[0.88] font-bold tabular-nums text-zinc-950">
            {{ leaderRow.points }}
          </div>
        </div>
      </div>
    </div>

    <!-- Column Ribbon -->
    <div v-if="restRows.length > 0" class="tx-lan-ribbon mt-1.5 grid grid-cols-12 items-center px-3 py-1 text-[9px] font-black uppercase tracking-[0.16em]">
      <div class="col-span-2 text-center text-sky-300">POS</div>
      <div class="col-span-5 text-sky-100/90">SQUAD</div>
      <div class="col-span-2 text-center text-zinc-300">HP</div>
      <div class="col-span-1 text-right text-orange-300">FIN</div>
      <div class="col-span-2 text-right text-amber-300">PTS</div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="mt-1.5 tx-lan-empty px-4 py-8 text-center text-[11px] font-bold uppercase tracking-[0.2em] text-zinc-400">
      Waiting for squads…
    </div>

    <!-- #2+ Ranked Chevron Plates -->
    <TransitionGroup v-else-if="restRows.length > 0" name="tx-lan-rank" tag="div" class="flex flex-col gap-[3px] mt-[3px]">
      <div
        v-for="row in restRows"
        :key="row.team_id"
        :class="[
          'tx-lan-row relative grid grid-cols-12 items-center px-2.5 py-[5px] overflow-hidden transition-all duration-300',
          row.is_eliminated
            ? 'tx-lan-elim'
            : row.rank === 2
              ? 'tx-lan-r2'
              : row.rank === 3
                ? 'tx-lan-r3'
                : 'tx-lan-rn',
          flashes?.[row.team_id] === 'score' ? 'tx-flash-score' : '',
          flashes?.[row.team_id] === 'elim' ? 'tx-flash-elim' : '',
        ]"
      >
        <div class="col-span-2 flex items-center justify-center">
          <div
            :class="[
              'tx-hex-sm flex items-center justify-center tx-teko text-[16px] leading-none font-bold tabular-nums',
              row.is_eliminated
                ? 'bg-zinc-900 text-zinc-500'
                : row.rank === 2
                  ? 'bg-gradient-to-br from-sky-200 to-sky-500 text-zinc-950 shadow-[0_0_10px_rgba(56,189,248,0.45)]'
                  : row.rank === 3
                    ? 'bg-gradient-to-br from-rose-400 to-orange-600 text-white shadow-[0_0_10px_rgba(249,115,22,0.4)]'
                    : 'bg-slate-800/95 text-sky-200 border border-sky-400/35'
            ]"
          >
            {{ padRank(row.rank) }}
          </div>
        </div>

        <div class="col-span-5 flex items-center gap-1.5 min-w-0 pr-1">
          <img
            v-if="row.team_logo"
            :src="row.team_logo"
            :alt="row.team_short_name"
            class="h-5 w-5 rounded-[3px] object-cover shrink-0 bg-black/50 ring-1 ring-white/15"
          />
          <span
            v-else
            class="inline-flex h-[18px] min-w-[28px] items-center justify-center px-1 text-[8px] font-mono font-black shrink-0 tx-cut-xs bg-white/[0.08] text-zinc-200"
          >
            {{ row.team_short_name }}
          </span>
          <span
            :class="[
              'tx-teko truncate text-[19px] leading-none font-bold uppercase tracking-wide pt-[2px]',
              row.is_eliminated ? 'text-zinc-500 line-through' : 'text-white'
            ]"
          >
            {{ row.team_name }}
          </span>
        </div>

        <div class="col-span-2 flex items-center justify-center">
          <span
            v-if="row.is_eliminated"
            class="px-1.5 py-[1px] bg-rose-950/70 border border-rose-500/25 text-[8px] font-mono font-black uppercase tracking-widest text-rose-300/70"
          >
            ELIM
          </span>
          <div v-else class="flex items-center gap-[3px]">
            <span
              v-for="pip in (row.max_players || 4)"
              :key="pip"
              :class="[
                'h-[12px] w-[4px] tx-skew transition-colors duration-300',
                resolvePlayerPipClass(row, pip, { standingClass: 'bg-emerald-400' })
              ]"
            ></span>
          </div>
        </div>

        <div class="col-span-1 text-right tx-teko text-[19px] leading-none font-semibold tabular-nums text-zinc-200 pt-[2px]">
          {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
        </div>

        <div class="col-span-2 flex justify-end">
          <span
            :class="[
              'tx-teko min-w-[38px] px-1.5 pt-[2px] pb-[1px] text-right text-[20px] leading-none font-bold tabular-nums tx-cut-xs',
              row.is_eliminated ? 'text-zinc-500' : 'bg-black/55 border border-amber-400/30 text-amber-200'
            ]"
          >
            {{ row.points }}
          </span>
        </div>
      </div>
    </TransitionGroup>

    <!-- Bottom Wing Bar -->
    <div class="tx-lan-footer mt-1.5 px-3.5 py-1.5 flex items-center justify-between text-[9px] font-black uppercase tracking-[0.18em]">
      <span class="text-sky-300">{{ data.alive_players ?? 0 }} {{ (data.alive_players ?? 0) === 1 ? 'PLAYER' : 'PLAYERS' }} UP</span>
      <span class="text-zinc-300">TOURNA<span class="text-amber-400">X</span> PRO</span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { resolvePlayerPipClass } from './pipHelpers';
import { padRank } from './obsTheme';

const props = defineProps({
  data: { type: Object, required: true },
  limit: { type: Number, default: 20 },
  flashes: { type: Object, default: () => ({}) },
});

const rows = computed(() => (props.data?.standings || []).slice(0, props.limit));
const leaderRow = computed(() => rows.value[0] || null);
const restRows = computed(() => rows.value.slice(1));
</script>

<style scoped>
.tx-teko {
  font-family: 'Teko', 'Rajdhani', sans-serif;
}
.tx-lan-header {
  background: linear-gradient(180deg, rgba(16, 26, 44, 0.97) 0%, rgba(8, 12, 22, 0.97) 100%);
  border: 1px solid rgba(56, 189, 248, 0.45);
  border-bottom: 2px solid rgba(251, 191, 36, 0.65);
  clip-path: polygon(0 0, 100% 0, calc(100% - 14px) 100%, 14px 100%);
  box-shadow: 0 20px 44px -14px rgba(0, 0, 0, 0.88);
}
.tx-lan-rim {
  height: 3px;
  background: linear-gradient(90deg, #38bdf8 0%, #fbbf24 50%, #f97316 100%);
}
.tx-lan-diag {
  background-image: repeating-linear-gradient(-45deg, rgba(255, 255, 255, 0.04) 0px, rgba(255, 255, 255, 0.04) 2px, transparent 2px, transparent 9px);
}
.tx-leader-card {
  background: linear-gradient(115deg, rgba(36, 26, 8, 0.96) 0%, rgba(16, 20, 30, 0.96) 58%, rgba(28, 18, 8, 0.96) 100%);
  border: 1px solid rgba(251, 191, 36, 0.75);
  clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 14px, 100% 100%, 14px 100%, 0 calc(100% - 14px));
  box-shadow: 0 18px 36px -14px rgba(0, 0, 0, 0.88), 0 0 28px -12px rgba(251, 191, 36, 0.6);
}
.tx-hazard-bg {
  background-image: repeating-linear-gradient(-55deg, rgba(251, 191, 36, 0.14) 0px, rgba(251, 191, 36, 0.14) 10px, transparent 10px, transparent 22px);
}
.tx-total-box {
  background: linear-gradient(150deg, #fde047 0%, #f59e0b 55%, #ea580c 100%);
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
  box-shadow: 0 0 16px rgba(245, 158, 11, 0.5);
}
.tx-lan-ribbon {
  background: linear-gradient(90deg, rgba(12, 26, 46, 0.96) 0%, rgba(10, 14, 24, 0.96) 55%, rgba(40, 20, 10, 0.96) 100%);
  border-top: 1px solid rgba(56, 189, 248, 0.45);
  border-bottom: 1px solid rgba(251, 191, 36, 0.35);
}
.tx-lan-row {
  clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 50%, calc(100% - 12px) 100%, 0 100%);
  backdrop-filter: blur(10px);
}
.tx-lan-r2 {
  background: linear-gradient(90deg, rgba(56, 189, 248, 0.25) 0%, rgba(12, 22, 38, 0.95) 55%, rgba(9, 14, 24, 0.95) 100%);
  border-left: 4px solid #38bdf8;
}
.tx-lan-r3 {
  background: linear-gradient(90deg, rgba(244, 63, 94, 0.24) 0%, rgba(30, 14, 20, 0.95) 55%, rgba(10, 14, 24, 0.95) 100%);
  border-left: 4px solid #f43f5e;
}
.tx-lan-rn {
  background: linear-gradient(90deg, rgba(14, 24, 42, 0.94) 0%, rgba(9, 13, 22, 0.94) 100%);
  border-left: 3px solid rgba(56, 189, 248, 0.45);
}
.tx-lan-elim {
  background: rgba(7, 10, 16, 0.82);
  border-left: 3px solid rgba(113, 113, 122, 0.4);
  opacity: 0.42;
}
.tx-lan-empty,
.tx-lan-footer {
  background: linear-gradient(90deg, rgba(10, 20, 36, 0.96) 0%, rgba(10, 14, 24, 0.96) 50%, rgba(32, 16, 10, 0.96) 100%);
  border: 1px solid rgba(251, 191, 36, 0.35);
  clip-path: polygon(10px 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 10px 100%, 0 50%);
}
.tx-hex-lg {
  width: 48px;
  height: 44px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-hex-sm {
  width: 28px;
  height: 24px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-cut-xs {
  clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px);
}
.tx-skew {
  transform: skewX(-12deg);
}
.tx-unskew {
  transform: skewX(12deg);
  display: inline-flex;
  align-items: center;
}
.tx-lan-slashes {
  display: inline-flex;
  gap: 2px;
}
.tx-lan-slashes i {
  display: block;
  width: 4px;
  height: 8px;
  transform: skewX(-24deg);
}
.tx-lan-cyan i {
  background: #38bdf8;
}
.tx-lan-orange i {
  background: #f97316;
}
.tx-lan-rank-move {
  transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}
.tx-flash-score {
  animation: txLanScoreFlash 1.15s ease-out;
}
.tx-flash-elim {
  animation: txLanElimFlash 1.15s ease-out;
}
@keyframes txLanScoreFlash {
  0% { filter: brightness(1.7); box-shadow: inset 0 0 24px rgba(251, 191, 36, 0.85); }
  100% { filter: brightness(1); }
}
@keyframes txLanElimFlash {
  0% { background: rgba(225, 29, 72, 0.52); opacity: 1; }
  100% { opacity: 0.42; }
}
</style>
