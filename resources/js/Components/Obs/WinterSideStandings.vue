<template>
  <div class="tx-w-side w-full max-w-[398px] select-none text-slate-100">
    <!-- Frosted Glacial Crest Header -->
    <div class="tx-w-header relative overflow-hidden">
      <div class="tx-w-ice-rim"></div>
      <div class="tx-w-frost-sheen pointer-events-none absolute inset-0"></div>

      <!-- Subtle Falling Snowflakes (pure CSS) -->
      <div class="tx-w-snow pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <span style="left:8%; animation-delay:0s; animation-duration:5.2s;"></span>
        <span style="left:24%; animation-delay:1.4s; animation-duration:6.4s;"></span>
        <span style="left:46%; animation-delay:0.6s; animation-duration:4.8s;"></span>
        <span style="left:68%; animation-delay:2.1s; animation-duration:5.9s;"></span>
        <span style="left:85%; animation-delay:0.9s; animation-duration:5.1s;"></span>
      </div>

      <!-- Crystalline Snowflake Emblem -->
      <svg class="pointer-events-none absolute -right-5 -top-5 h-24 w-24 text-sky-200/20" viewBox="0 0 64 64" fill="none">
        <path d="M32 4v56M4 32h56M12 12l40 40M52 12L12 52" stroke="currentColor" stroke-width="1.4" />
        <path d="M32 14l-6-6M32 14l6-6M32 50l-6 6M32 50l6 6M14 32l-6-6M14 32l-6 6M50 32l6-6M50 32l6 6" stroke="currentColor" stroke-width="1.2" />
        <polygon points="32,22 40,27 40,37 32,42 24,37 24,27" stroke="currentColor" stroke-width="1.3" />
      </svg>

      <div class="relative z-10 px-3.5 pt-3 pb-2.5 flex items-center justify-between gap-2.5">
        <div class="min-w-0">
          <!-- Ice Eyebrow -->
          <div class="flex items-center gap-1.5 mb-0.5">
            <svg class="h-3 w-3 text-sky-300 shrink-0" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 2l2.1 5.2L19 5l-2.2 4.9L22 12l-5.2 2.1L19 19l-4.9-2.2L12 22l-2.1-5.2L5 19l2.2-4.9L2 12l5.2-2.1L5 5l4.9 2.2z" />
            </svg>
            <span class="text-[9px] font-black uppercase tracking-[0.22em] text-sky-200/95 truncate">
              {{ data.organizer_name || data.tournament_name || 'GLACIAL SERIES' }}
            </span>
          </div>

          <div class="flex items-center gap-2 min-w-0">
            <span
              v-if="data.is_live"
              class="tx-w-skew bg-gradient-to-r from-sky-400 to-cyan-300 px-1.5 py-[2px] text-[9px] font-black uppercase tracking-[0.14em] text-slate-950 shadow-[0_0_12px_rgba(56,189,248,0.65)] shrink-0"
            >
              <span class="tx-w-unskew inline-flex items-center gap-1">
                <span class="h-1.5 w-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                LIVE
              </span>
            </span>
            <h2 class="tx-teko text-[27px] leading-[0.86] font-bold uppercase tracking-wider text-white truncate drop-shadow-[0_2px_10px_rgba(56,189,248,0.35)]">
              {{ data.scope_label || 'WINTER STANDINGS' }}
            </h2>
          </div>

          <p class="mt-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-sky-100/75 truncate">
            {{ data.subtitle || data.game_name || 'BGMI' }}
          </p>
        </div>

        <!-- Crystal Alive Counter -->
        <div class="tx-w-crystal-box shrink-0 px-2.5 py-1.5 text-center">
          <div class="tx-teko text-[23px] leading-[0.86] font-bold tabular-nums text-white">
            {{ data.alive_squads ?? 0 }}<span class="text-sky-300 text-[16px]">/{{ data.total_squads ?? 0 }}</span>
          </div>
          <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-sky-200/90 mt-0.5">
            ALIVE
          </div>
        </div>
      </div>

      <!-- Ice Ribbon Header -->
      <div class="tx-w-col-ribbon relative z-10 grid grid-cols-12 items-center px-3 py-1 text-[9px] font-black uppercase tracking-[0.16em]">
        <div class="col-span-2 text-center text-sky-200">POS</div>
        <div class="col-span-5 text-white/90">SQUAD</div>
        <div class="col-span-2 text-center text-sky-200/80">HP</div>
        <div class="col-span-1 text-right text-sky-200">K</div>
        <div class="col-span-2 text-right text-white">PTS</div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="tx-w-empty px-4 py-8 text-center text-[11px] font-bold uppercase tracking-[0.18em] text-sky-200/70">
      Awaiting squads in the frost…
    </div>

    <!-- Crystalline Ranked Rows -->
    <TransitionGroup v-else name="tx-w-rank" tag="div" class="flex flex-col gap-[3px] py-[4px]">
      <div
        v-for="row in rows"
        :key="row.team_id"
        :class="[
          'tx-w-row relative grid grid-cols-12 items-center px-2.5 py-[5px] overflow-hidden transition-all duration-300',
          row.is_eliminated
            ? 'tx-w-elim'
            : row.rank === 1
              ? 'tx-w-r1'
              : row.rank === 2
                ? 'tx-w-r2'
                : row.rank === 3
                  ? 'tx-w-r3'
                  : 'tx-w-rn',
          flashes?.[row.team_id] === 'score' ? 'tx-w-flash-score' : '',
          flashes?.[row.team_id] === 'elim' ? 'tx-w-flash-elim' : '',
        ]"
      >
        <div
          v-if="!row.is_eliminated && row.rank === 1"
          class="tx-w-ice-diag pointer-events-none absolute inset-0 opacity-45"
        ></div>

        <!-- Diamond Ice Rank Badge -->
        <div class="col-span-2 flex items-center justify-center relative z-10">
          <div
            :class="[
              'tx-w-hex flex items-center justify-center tx-teko text-[16px] leading-none font-bold tabular-nums',
              row.is_eliminated
                ? 'bg-slate-900/90 text-slate-500'
                : row.rank === 1
                  ? 'bg-gradient-to-br from-white via-sky-200 to-cyan-400 text-slate-950 shadow-[0_0_14px_rgba(125,211,252,0.75)]'
                  : row.rank === 2
                    ? 'bg-gradient-to-br from-slate-100 to-slate-400 text-slate-950'
                    : row.rank === 3
                      ? 'bg-gradient-to-br from-sky-300 to-blue-600 text-white'
                      : 'bg-sky-950/90 text-sky-200 border border-sky-300/35'
            ]"
          >
            {{ padRank(row.rank) }}
          </div>
        </div>

        <!-- Team Logo / Tag / Name -->
        <div class="col-span-5 flex items-center gap-1.5 min-w-0 pr-1 relative z-10">
          <img
            v-if="row.team_logo"
            :src="row.team_logo"
            :alt="row.team_short_name"
            class="h-[20px] w-[20px] rounded-[3px] object-cover shrink-0 bg-slate-950/60 ring-1 ring-sky-200/30"
          />
          <span
            v-else
            :class="[
              'inline-flex h-[18px] min-w-[28px] items-center justify-center px-1 text-[8px] font-mono font-black tracking-tight shrink-0 tx-w-cut-xs',
              row.is_eliminated
                ? 'bg-slate-900 text-slate-500'
                : row.rank === 1
                  ? 'bg-sky-300/25 text-white border border-sky-200/60'
                  : 'bg-sky-400/15 text-sky-100 border border-sky-300/25'
            ]"
          >
            {{ row.team_short_name }}
          </span>
          <span
            :class="[
              'tx-teko truncate text-[19px] leading-none font-bold uppercase tracking-wide pt-[2px]',
              row.is_eliminated ? 'text-slate-500 line-through decoration-slate-600' : 'text-white'
            ]"
          >
            {{ row.team_name }}
          </span>
        </div>

        <!-- Frosted 4-Bar Alive Pips -->
        <div class="col-span-2 flex items-center justify-center relative z-10">
          <span
            v-if="row.is_eliminated"
            class="px-1.5 py-[1px] bg-slate-950/80 border border-sky-300/15 text-[8px] font-mono font-black uppercase tracking-widest text-slate-400"
          >
            FROZEN
          </span>
          <div v-else class="flex items-center gap-[3px]">
            <span
              v-for="pip in (row.max_players || 4)"
              :key="pip"
              :class="[
                'h-[12px] w-[4px] tx-w-pip transition-colors duration-300',
                resolvePlayerPipClass(row, pip, {
                  standingClass: row.rank === 1 ? 'bg-white shadow-[0_0_7px_rgba(186,230,253,0.95)]' : 'bg-sky-300'
                })
              ]"
            ></span>
          </div>
        </div>

        <!-- Kills -->
        <div
          :class="[
            'col-span-1 text-right tx-teko text-[19px] leading-none font-semibold tabular-nums pt-[2px] relative z-10',
            row.is_eliminated ? 'text-slate-500' : 'text-sky-100'
          ]"
        >
          {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
        </div>

        <!-- Icy Points End-Cap -->
        <div class="col-span-2 flex justify-end relative z-10">
          <span
            :class="[
              'tx-teko min-w-[38px] px-1.5 pt-[2px] pb-[1px] text-right text-[20px] leading-none font-bold tabular-nums tx-w-cut-xs',
              row.is_eliminated
                ? 'text-slate-500'
                : row.rank === 1
                  ? 'bg-gradient-to-br from-white via-sky-200 to-cyan-400 text-slate-950 shadow-[0_0_12px_rgba(125,211,252,0.55)]'
                  : 'bg-slate-950/65 border border-sky-300/35 text-sky-100'
            ]"
          >
            {{ row.points }}
          </span>
        </div>
      </div>
    </TransitionGroup>

    <!-- Frosted Footer Strip -->
    <div class="tx-w-footer px-3 py-1.5 flex items-center justify-between text-[9px] font-black uppercase tracking-[0.18em]">
      <span class="text-sky-200/90 truncate">{{ data.game_name || 'BGMI' }} &middot; {{ data.alive_players ?? 0 }} UP</span>
      <span class="text-white/90 shrink-0">TOURNA<span class="text-sky-300">X</span> FROST</span>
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
.tx-w-header {
  background: linear-gradient(155deg, rgba(10, 32, 62, 0.96) 0%, rgba(5, 14, 28, 0.97) 100%);
  border: 1px solid rgba(186, 230, 253, 0.5);
  border-bottom: 1px solid rgba(125, 211, 252, 0.65);
  clip-path: polygon(14px 0, calc(100% - 14px) 0, 100% 14px, 100% 100%, 0 100%, 0 14px);
  box-shadow: 0 20px 44px -14px rgba(0, 0, 0, 0.85), 0 0 28px -12px rgba(56, 189, 248, 0.55);
  backdrop-filter: blur(12px);
}
.tx-w-ice-rim {
  height: 3px;
  background: linear-gradient(90deg, #0284c7 0%, #7dd3fc 35%, #f8fafc 50%, #7dd3fc 65%, #0284c7 100%);
}
.tx-w-frost-sheen {
  background: radial-gradient(ellipse at 20% 0%, rgba(186, 230, 253, 0.22), transparent 55%),
              radial-gradient(ellipse at 90% 100%, rgba(56, 189, 248, 0.16), transparent 55%);
}
.tx-w-crystal-box {
  background: linear-gradient(160deg, rgba(8, 28, 56, 0.9), rgba(14, 48, 86, 0.88));
  border: 1px solid rgba(186, 230, 253, 0.55);
  clip-path: polygon(8px 0, calc(100% - 8px) 0, 100% 8px, 100% calc(100% - 8px), calc(100% - 8px) 100%, 8px 100%, 0 calc(100% - 8px), 0 8px);
}
.tx-w-col-ribbon {
  background: linear-gradient(90deg, rgba(12, 42, 76, 0.96) 0%, rgba(7, 22, 44, 0.97) 50%, rgba(14, 44, 80, 0.96) 100%);
  border-top: 1px solid rgba(186, 230, 253, 0.25);
}
.tx-w-row {
  clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 0 100%);
  backdrop-filter: blur(10px);
}
.tx-w-r1 {
  background: linear-gradient(90deg, rgba(125, 211, 252, 0.34) 0%, rgba(12, 38, 70, 0.95) 55%, rgba(6, 16, 32, 0.95) 100%);
  border-left: 4px solid #f0f9ff;
  box-shadow: 0 0 20px -6px rgba(125, 211, 252, 0.65);
}
.tx-w-r2 {
  background: linear-gradient(90deg, rgba(203, 213, 225, 0.24) 0%, rgba(11, 28, 52, 0.94) 55%, rgba(6, 15, 30, 0.94) 100%);
  border-left: 4px solid #cbd5e1;
}
.tx-w-r3 {
  background: linear-gradient(90deg, rgba(56, 189, 248, 0.22) 0%, rgba(9, 24, 48, 0.94) 55%, rgba(6, 15, 30, 0.94) 100%);
  border-left: 4px solid #38bdf8;
}
.tx-w-rn {
  background: linear-gradient(90deg, rgba(9, 26, 50, 0.92) 0%, rgba(5, 14, 28, 0.92) 100%);
  border-left: 3px solid rgba(125, 211, 252, 0.4);
}
.tx-w-elim {
  background: rgba(4, 10, 20, 0.78);
  border-left: 3px solid rgba(148, 163, 184, 0.3);
  opacity: 0.45;
}
.tx-w-ice-diag {
  background-image: repeating-linear-gradient(-50deg, rgba(224, 242, 254, 0.16) 0px, rgba(224, 242, 254, 0.16) 8px, transparent 8px, transparent 18px);
}
.tx-w-empty,
.tx-w-footer {
  background: linear-gradient(90deg, rgba(7, 22, 44, 0.95) 0%, rgba(12, 34, 64, 0.95) 50%, rgba(7, 22, 44, 0.95) 100%);
  border: 1px solid rgba(186, 230, 253, 0.4);
  clip-path: polygon(10px 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 10px 100%, 0 50%);
}
.tx-w-hex {
  width: 28px;
  height: 24px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-w-cut-xs {
  clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px);
}
.tx-w-skew {
  transform: skewX(-12deg);
}
.tx-w-unskew {
  transform: skewX(12deg);
  display: inline-flex;
  align-items: center;
}
.tx-w-pip {
  transform: skewX(-12deg);
}
.tx-w-snow span {
  position: absolute;
  top: -8px;
  width: 4px;
  height: 4px;
  border-radius: 9999px;
  background: rgba(240, 249, 255, 0.72);
  box-shadow: 0 0 6px rgba(186, 230, 253, 0.9);
  animation-name: txSnowFall;
  animation-timing-function: linear;
  animation-iteration-count: infinite;
}
@keyframes txSnowFall {
  0% { transform: translateY(-6px) translateX(0); opacity: 0; }
  15% { opacity: 0.9; }
  85% { opacity: 0.7; }
  100% { transform: translateY(120px) translateX(12px); opacity: 0; }
}
.tx-w-rank-move {
  transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}
.tx-w-flash-score {
  animation: txWScoreFlash 1.1s ease-out;
}
.tx-w-flash-elim {
  animation: txWElimFlash 1.1s ease-out;
}
@keyframes txWScoreFlash {
  0% { filter: brightness(1.75); box-shadow: inset 0 0 24px rgba(186, 230, 253, 0.9); }
  100% { filter: brightness(1); }
}
@keyframes txWElimFlash {
  0% { background: rgba(56, 189, 248, 0.48); opacity: 1; }
  100% { opacity: 0.45; }
}
</style>

