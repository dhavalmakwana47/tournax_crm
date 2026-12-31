<template>
  <div class="tx-obs-side w-full max-w-[392px] select-none text-zinc-100">
    <!-- Beveled Tactical Wing Header -->
    <div class="tx-side-header relative overflow-hidden">
      <div class="tx-side-top-rim"></div>
      <div class="tx-carbon-sheen pointer-events-none absolute inset-0 opacity-40"></div>

      <!-- Decorative Crosshair Reticle -->
      <svg class="pointer-events-none absolute -right-4 -top-4 h-20 w-20 text-sky-400/20" viewBox="0 0 64 64" fill="none">
        <circle cx="32" cy="32" r="18" stroke="currentColor" stroke-width="1.2" />
        <circle cx="32" cy="32" r="9" stroke="currentColor" stroke-width="1" />
        <path d="M32 6v12M32 46v12M6 32h12M46 32h12" stroke="currentColor" stroke-width="1.2" />
      </svg>

      <div class="relative z-10 px-3.5 pt-2.5 pb-2.5 flex items-center justify-between gap-2.5">
        <div class="min-w-0">
          <!-- Organizer Eyebrow + Slashes -->
          <div class="flex items-center gap-1.5 mb-0.5">
            <span class="tx-slash-bars tx-slash-cyan" aria-hidden="true">
              <i></i><i></i><i></i>
            </span>
            <span class="text-[9px] font-extrabold uppercase tracking-[0.2em] text-amber-300/95 truncate">
              {{ data.organizer_name || data.tournament_name || 'TOURNAX ESPORTS' }}
            </span>
          </div>

          <div class="flex items-center gap-2 min-w-0">
            <span
              v-if="data.is_live"
              class="tx-skew-badge bg-rose-600 px-1.5 py-[2px] text-[9px] font-black uppercase tracking-[0.14em] text-white shadow-[0_0_12px_rgba(225,29,72,0.7)] shrink-0"
            >
              <span class="tx-unskew inline-flex items-center gap-1">
                <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                LIVE
              </span>
            </span>
            <span
              v-else
              class="tx-skew-badge bg-amber-400/20 border border-amber-400/50 px-1.5 py-[2px] text-[9px] font-black uppercase tracking-[0.14em] text-amber-300 shrink-0"
            >
              <span class="tx-unskew">HUD</span>
            </span>
            <h2 class="tx-teko text-[25px] leading-[0.88] font-bold uppercase tracking-wider text-white truncate drop-shadow">
              {{ data.scope_label || 'LIVE STANDINGS' }}
            </h2>
          </div>

          <p class="mt-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-sky-200/75 truncate">
            {{ data.subtitle || data.game_name || 'BGMI' }}
          </p>
        </div>

        <!-- Chamfered Alive Counter Hex-Tile -->
        <div class="tx-alive-box shrink-0 px-2.5 py-1.5 text-center">
          <div class="tx-teko text-[23px] leading-[0.86] font-bold tabular-nums text-white">
            {{ data.alive_squads ?? 0 }}<span class="text-sky-400 text-[16px]">/{{ data.total_squads ?? 0 }}</span>
          </div>
          <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-amber-300/90 mt-0.5">
            SQUADS
          </div>
        </div>
      </div>

      <!-- Column Header Ribbon -->
      <div class="tx-col-ribbon relative z-10 grid grid-cols-12 items-center px-3 py-1 text-[9px] font-black uppercase tracking-[0.16em]">
        <div class="col-span-2 text-center text-sky-300">POS</div>
        <div class="col-span-5 text-sky-200/90">SQUAD</div>
        <div class="col-span-2 text-center text-zinc-300">ALIVE</div>
        <div class="col-span-1 text-right text-amber-300">K</div>
        <div class="col-span-2 text-right text-amber-300">PTS</div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="tx-side-empty px-4 py-8 text-center text-[11px] font-bold uppercase tracking-[0.18em] text-zinc-400">
      Waiting for squads…
    </div>

    <!-- Tactical Chevron Rows with Hex Rank Shields -->
    <TransitionGroup v-else name="tx-side-rank" tag="div" class="flex flex-col gap-[3px] py-[4px]">
      <div
        v-for="row in rows"
        :key="row.team_id"
        :class="[
          'tx-side-row relative grid grid-cols-12 items-center px-2.5 py-[5px] overflow-hidden transition-all duration-300',
          row.is_eliminated
            ? 'tx-side-elim'
            : row.rank === 1
              ? 'tx-side-r1'
              : row.rank === 2
                ? 'tx-side-r2'
                : row.rank === 3
                  ? 'tx-side-r3'
                  : 'tx-side-rn',
          flashes?.[row.team_id] === 'score' ? 'tx-flash-score' : '',
          flashes?.[row.team_id] === 'elim' ? 'tx-flash-elim' : '',
        ]"
      >
        <div
          v-if="!row.is_eliminated && row.rank === 1"
          class="tx-hazard-sheen pointer-events-none absolute inset-0 opacity-30"
        ></div>

        <!-- Hexagonal Rank Shield -->
        <div class="col-span-2 flex items-center justify-center relative z-10">
          <div
            :class="[
              'tx-hex-sm flex items-center justify-center tx-teko text-[16px] leading-none font-bold tabular-nums',
              row.is_eliminated
                ? 'bg-zinc-800/90 text-zinc-500'
                : row.rank === 1
                  ? 'bg-gradient-to-br from-amber-300 via-amber-400 to-orange-500 text-zinc-950 shadow-[0_0_12px_rgba(251,191,36,0.65)]'
                  : row.rank === 2
                    ? 'bg-gradient-to-br from-sky-300 to-sky-500 text-zinc-950'
                    : row.rank === 3
                      ? 'bg-gradient-to-br from-rose-400 to-orange-600 text-white'
                      : 'bg-slate-800 text-sky-200 border border-sky-400/35'
            ]"
          >
            {{ padRank(row.rank) }}
          </div>
        </div>

        <!-- Emblem + Name -->
        <div class="col-span-5 flex items-center gap-1.5 min-w-0 pr-1 relative z-10">
          <img
            v-if="row.team_logo"
            :src="row.team_logo"
            :alt="row.team_short_name"
            class="h-[20px] w-[20px] rounded-[3px] object-cover shrink-0 bg-black/60 ring-1 ring-white/15"
          />
          <span
            v-else
            :class="[
              'inline-flex h-[18px] min-w-[28px] items-center justify-center px-1 text-[8px] font-mono font-black tracking-tight shrink-0 tx-cut-xs',
              row.is_eliminated
                ? 'bg-zinc-900/90 text-zinc-500'
                : row.rank === 1
                  ? 'bg-amber-400/20 text-amber-200 border border-amber-400/50'
                  : 'bg-sky-500/15 text-sky-200 border border-sky-400/25'
            ]"
          >
            {{ row.team_short_name }}
          </span>
          <span
            :class="[
              'tx-teko truncate text-[19px] leading-none font-bold uppercase tracking-wide pt-[2px]',
              row.is_eliminated ? 'text-zinc-500 line-through decoration-zinc-600' : 'text-white'
            ]"
          >
            {{ row.team_name }}
          </span>
        </div>

        <!-- Segmented Alive/Knocked/Out Bars -->
        <div class="col-span-2 flex items-center justify-center relative z-10">
          <span
            v-if="row.is_eliminated"
            class="px-1.5 py-[1px] bg-rose-950/70 border border-rose-500/25 text-[8px] font-mono font-black uppercase tracking-widest text-rose-300/70"
          >
            OUT
          </span>
          <div v-else class="flex items-center gap-[3px]">
            <span
              v-for="pip in (row.max_players || 4)"
              :key="pip"
              :class="[
                'h-[12px] w-[4px] tx-pip-skew transition-colors duration-300',
                resolvePlayerPipClass(row, pip, {
                  standingClass: row.rank === 1 ? 'bg-amber-300 shadow-[0_0_6px_rgba(251,191,36,0.8)]' : 'bg-sky-300'
                })
              ]"
            ></span>
          </div>
        </div>

        <!-- Kills -->
        <div
          :class="[
            'col-span-1 text-right tx-teko text-[19px] leading-none font-semibold tabular-nums pt-[2px] relative z-10',
            row.is_eliminated ? 'text-zinc-500' : 'text-zinc-200'
          ]"
        >
          {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
        </div>

        <!-- Chamfered Total Points End-Cap -->
        <div class="col-span-2 flex justify-end relative z-10">
          <span
            :class="[
              'tx-teko min-w-[38px] px-1.5 pt-[2px] pb-[1px] text-right text-[20px] leading-none font-bold tabular-nums tx-cut-xs',
              row.is_eliminated
                ? 'text-zinc-500'
                : row.rank === 1
                  ? 'bg-gradient-to-br from-amber-300 to-orange-500 text-zinc-950 shadow-[0_0_12px_rgba(245,158,11,0.45)]'
                  : 'bg-black/55 border border-amber-400/25 text-amber-200'
            ]"
          >
            {{ row.points }}
          </span>
        </div>
      </div>
    </TransitionGroup>

    <!-- Winged Broadcast Footer Strip -->
    <div class="tx-side-footer px-3 py-1.5 flex items-center justify-between text-[9px] font-extrabold uppercase tracking-[0.18em]">
      <div class="flex items-center gap-1.5 min-w-0 text-sky-200/85">
        <span class="tx-slash-bars tx-slash-cyan" aria-hidden="true"><i></i><i></i></span>
        <span class="truncate">{{ data.game_name || 'BGMI' }} &middot; {{ data.alive_players ?? 0 }} UP</span>
      </div>
      <div class="flex items-center gap-1.5 shrink-0 text-zinc-300">
        <span>TOURNA<span class="text-amber-400">X</span></span>
        <span class="tx-slash-bars tx-slash-orange" aria-hidden="true"><i></i><i></i></span>
      </div>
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
</script>

<style scoped>
.tx-teko {
  font-family: 'Teko', 'Rajdhani', sans-serif;
}
.tx-side-header {
  background: linear-gradient(155deg, rgba(14, 24, 42, 0.96) 0%, rgba(9, 13, 24, 0.96) 100%);
  border: 1px solid rgba(56, 189, 248, 0.45);
  border-bottom: 1px solid rgba(251, 191, 36, 0.45);
  clip-path: polygon(0 0, calc(100% - 16px) 0, 100% 16px, 100% 100%, 0 100%);
  box-shadow: 0 18px 36px -12px rgba(0, 0, 0, 0.85);
}
.tx-side-top-rim {
  height: 3px;
  background: linear-gradient(90deg, #38bdf8 0%, #fbbf24 52%, #f97316 100%);
}
.tx-col-ribbon {
  background: linear-gradient(90deg, rgba(12, 26, 46, 0.98) 0%, rgba(9, 15, 26, 0.98) 60%, rgba(36, 22, 10, 0.95) 100%);
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}
.tx-carbon-sheen {
  background-image: repeating-linear-gradient(-45deg, rgba(255, 255, 255, 0.04) 0px, rgba(255, 255, 255, 0.04) 2px, transparent 2px, transparent 8px);
}
.tx-hazard-sheen {
  background-image: repeating-linear-gradient(-52deg, rgba(251, 191, 36, 0.16) 0px, rgba(251, 191, 36, 0.16) 8px, transparent 8px, transparent 18px);
}
.tx-alive-box {
  background: linear-gradient(160deg, rgba(7, 15, 28, 0.92), rgba(14, 26, 46, 0.92));
  border: 1px solid rgba(56, 189, 248, 0.55);
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
}
.tx-side-row {
  clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 0 100%);
  backdrop-filter: blur(10px);
}
.tx-side-r1 {
  background: linear-gradient(90deg, rgba(245, 158, 11, 0.34) 0%, rgba(28, 22, 12, 0.95) 55%, rgba(11, 16, 28, 0.95) 100%);
  border-left: 4px solid #fbbf24;
  box-shadow: 0 0 18px -6px rgba(251, 191, 36, 0.55);
}
.tx-side-r2 {
  background: linear-gradient(90deg, rgba(56, 189, 248, 0.24) 0%, rgba(12, 24, 42, 0.94) 55%, rgba(10, 15, 26, 0.94) 100%);
  border-left: 4px solid #38bdf8;
}
.tx-side-r3 {
  background: linear-gradient(90deg, rgba(249, 115, 22, 0.24) 0%, rgba(30, 16, 14, 0.94) 55%, rgba(10, 15, 26, 0.94) 100%);
  border-left: 4px solid #f97316;
}
.tx-side-rn {
  background: linear-gradient(90deg, rgba(16, 28, 48, 0.93) 0%, rgba(9, 14, 24, 0.93) 100%);
  border-left: 3px solid rgba(56, 189, 248, 0.45);
}
.tx-side-elim {
  background: rgba(7, 10, 16, 0.82);
  border-left: 3px solid rgba(113, 113, 122, 0.4);
  opacity: 0.42;
}
.tx-side-empty,
.tx-side-footer {
  background: linear-gradient(90deg, rgba(9, 15, 27, 0.96) 0%, rgba(16, 22, 36, 0.96) 50%, rgba(28, 16, 12, 0.95) 100%);
  border: 1px solid rgba(56, 189, 248, 0.35);
  clip-path: polygon(0 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 10px 100%, 0 calc(100% - 10px));
}
.tx-hex-sm {
  width: 28px;
  height: 24px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-cut-xs {
  clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px);
}
.tx-skew-badge {
  transform: skewX(-14deg);
}
.tx-unskew {
  transform: skewX(14deg);
  display: inline-flex;
  align-items: center;
}
.tx-pip-skew {
  transform: skewX(-12deg);
}
.tx-slash-bars {
  display: inline-flex;
  gap: 2px;
}
.tx-slash-bars i {
  display: block;
  width: 4px;
  height: 9px;
  transform: skewX(-24deg);
}
.tx-slash-cyan i {
  background: #38bdf8;
}
.tx-slash-orange i {
  background: #f97316;
}
.tx-side-rank-move {
  transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}
.tx-flash-score {
  animation: txSideScoreFlash 1.1s ease-out;
}
.tx-flash-elim {
  animation: txSideElimFlash 1.1s ease-out;
}
@keyframes txSideScoreFlash {
  0% { filter: brightness(1.65); box-shadow: inset 0 0 22px rgba(251, 191, 36, 0.85); }
  100% { filter: brightness(1); }
}
@keyframes txSideElimFlash {
  0% { background: rgba(225, 29, 72, 0.52); opacity: 1; }
  100% { opacity: 0.42; }
}
</style>
