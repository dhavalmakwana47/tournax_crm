<template>
  <div class="tx-wb @container w-full max-w-3xl mx-auto select-none text-slate-100">
    <!-- Compact Glacial Frost Header Strip -->
    <div class="tx-wb-header relative overflow-hidden px-4 @[600px]:px-6 py-2.5 @[600px]:py-3">
      <div class="tx-wb-ice-rim"></div>
      <div class="tx-wb-frost pointer-events-none absolute inset-0"></div>

      <!-- Subtle Falling Snowflakes -->
      <div class="tx-wb-snow pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <span style="left:8%; animation-delay:0s; animation-duration:5.2s;"></span>
        <span style="left:28%; animation-delay:1.5s; animation-duration:6.1s;"></span>
        <span style="left:55%; animation-delay:0.7s; animation-duration:4.8s;"></span>
        <span style="left:78%; animation-delay:2.1s; animation-duration:5.6s;"></span>
      </div>

      <!-- Snowflake Watermark -->
      <svg class="pointer-events-none absolute -right-4 -top-4 h-20 w-20 text-sky-200/15" viewBox="0 0 64 64" fill="none">
        <path d="M32 4v56M4 32h56M12 12l40 40M52 12L12 52" stroke="currentColor" stroke-width="1.5" />
        <polygon points="32,20 42,26 42,38 32,44 22,38 22,26" stroke="currentColor" stroke-width="1.3" />
      </svg>

      <div class="relative z-10 flex flex-wrap items-center justify-between gap-2.5">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-1.5">
            <span
              v-if="data.is_live"
              class="inline-flex items-center gap-1 bg-sky-300 px-1.5 py-[1px] text-[9px] font-black uppercase tracking-[0.14em] text-slate-950 tx-w-skew shrink-0"
            >
              <span class="tx-w-unskew inline-flex items-center gap-1">
                <span class="h-1.5 w-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                LIVE
              </span>
            </span>
            <span class="text-[9px] font-black uppercase tracking-[0.22em] text-sky-200/90 truncate">
              {{ data.organizer_name || 'GLACIAL SERIES' }}
            </span>
            <span class="text-sky-300/40">&middot;</span>
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-sky-100/75 truncate">
              {{ data.tournament_name }}
            </span>
          </div>

          <div class="mt-0.5 flex flex-wrap items-baseline gap-x-2.5">
            <h1 class="tx-teko text-2xl @[600px]:text-[32px] leading-[0.9] font-bold uppercase tracking-wider text-white truncate">
              {{ data.scope_label || 'WINTER STANDINGS' }}
            </h1>
            <span v-if="data.subtitle" class="text-[10px] font-bold uppercase tracking-[0.14em] text-sky-200/75 truncate">
              {{ data.subtitle }}
            </span>
          </div>
        </div>

        <!-- Inline Compact Metrics -->
        <div class="flex items-center gap-2 shrink-0">
          <div class="tx-wb-kpi px-2.5 py-1 text-center">
            <div class="text-[8px] font-black uppercase tracking-[0.16em] text-sky-200/80 leading-none">SQUADS</div>
            <div class="tx-teko text-lg leading-none font-bold text-white tabular-nums mt-0.5">
              {{ data.is_live ? `${data.alive_squads}/${data.total_squads}` : rows.length }}
            </div>
          </div>
          <div v-if="topKiller" class="tx-wb-kpi px-2.5 py-1 text-right hidden @[420px]:block">
            <div class="text-[8px] font-black uppercase tracking-[0.16em] text-white/90 leading-none">TOP FRAGS</div>
            <div class="tx-teko text-lg leading-none font-bold text-sky-200 mt-0.5 truncate max-w-[110px]">
              {{ topKiller.team_short_name || shortFallback(topKiller.team_name) }} · {{ topKiller.kills }}K
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="tx-wb-empty px-4 py-8 text-center text-xs font-bold uppercase tracking-[0.18em] text-sky-200/75">
      No teams or standings recorded for this selection yet.
    </div>

    <!-- High-Density Single-Column Frosted Standings Table -->
    <div v-else class="mt-1.5 tx-wb-col overflow-hidden">
      <!-- Compact Column Header -->
      <div class="tx-wb-colbar flex items-center justify-between gap-2 px-2.5 py-1 text-[9px] font-black uppercase tracking-[0.14em] text-sky-100">
        <div class="flex items-center gap-2 min-w-0 flex-1">
          <span class="w-7 text-center shrink-0">POS</span>
          <span class="truncate">SQUAD</span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <span class="hidden @[400px]:inline-block w-10 text-center">{{ showLiveStatus ? 'HP' : 'W' }}</span>
          <span class="hidden @[460px]:inline-block w-8 text-right">PLC</span>
          <span class="w-7 text-right">K</span>
          <span class="w-10 text-right text-white">PTS</span>
        </div>
      </div>

      <!-- Tight Broadcast Rows (#1–#3 Highlighted Inline) -->
      <TransitionGroup name="tx-w-rank" tag="div" class="divide-y divide-sky-200/[0.08]">
        <div
          v-for="row in rows"
          :key="row.team_id"
          :class="[
            'tx-wb-row flex items-center justify-between gap-2 px-2.5 py-[5px] transition-all duration-300 relative overflow-hidden',
            showLiveStatus && row.is_eliminated
              ? 'tx-wb-elim'
              : row.rank === 1
                ? 'tx-wb-r1'
                : row.rank === 2
                  ? 'tx-wb-r2'
                  : row.rank === 3
                    ? 'tx-wb-r3'
                    : 'tx-wb-rn',
            flashes?.[row.team_id] === 'score' ? 'tx-w-flash-score' : '',
          ]"
        >
          <div v-if="!row.is_eliminated && row.rank === 1" class="tx-wb-diag pointer-events-none absolute inset-0 opacity-35"></div>

          <!-- Left: Hex Rank + Emblem + Full Name -->
          <div class="relative z-10 flex items-center gap-2 min-w-0 flex-1">
            <div
              :class="[
                'tx-wb-hex-sm shrink-0 flex items-center justify-center tx-teko text-[15px] leading-none font-bold tabular-nums',
                showLiveStatus && row.is_eliminated
                  ? 'bg-slate-900 text-slate-500'
                  : row.rank === 1
                    ? 'bg-gradient-to-br from-white via-sky-200 to-cyan-400 text-slate-950 shadow-[0_0_10px_rgba(125,211,252,0.75)]'
                    : row.rank === 2
                      ? 'bg-gradient-to-br from-slate-100 to-slate-400 text-slate-950'
                      : row.rank === 3
                        ? 'bg-gradient-to-br from-sky-300 to-blue-600 text-white'
                        : 'bg-sky-950/90 border border-sky-300/35 text-sky-100'
              ]"
            >
              {{ padRank(row.rank) }}
            </div>

            <img
              v-if="row.team_logo"
              :src="row.team_logo"
              :alt="row.team_short_name"
              class="h-5 w-5 rounded-[3px] object-cover shrink-0 bg-slate-950/60 ring-1 ring-sky-200/25"
            />
            <span
              v-else
              class="hidden @[360px]:inline-flex h-[18px] min-w-[28px] items-center justify-center px-1 bg-sky-300/15 border border-sky-300/25 text-[8px] font-mono font-black text-sky-100 shrink-0 tx-w-cut-xs"
            >
              {{ row.team_short_name || shortFallback(row.team_name) }}
            </span>

            <span
              :class="[
                'tx-teko truncate text-[19px] leading-none font-bold uppercase tracking-wide pt-[2px] min-w-0',
                showLiveStatus && row.is_eliminated ? 'text-slate-500 line-through' : 'text-white'
              ]"
            >
              {{ row.team_name }}
            </span>
          </div>

          <!-- Right: Compact Stats Cluster -->
          <div class="relative z-10 flex items-center gap-2 shrink-0 tabular-nums">
            <div class="hidden @[400px]:flex w-10 items-center justify-center">
              <template v-if="showLiveStatus">
                <span v-if="row.is_eliminated" class="text-[8px] font-mono font-black text-slate-500">OUT</span>
                <div v-else class="flex items-center gap-[2px]">
                  <span
                    v-for="pip in (row.max_players || 4)"
                    :key="pip"
                    :class="[
                      'h-2.5 w-[3.5px] tx-w-skew transition-colors',
                      resolvePlayerPipClass(row, pip, {
                        standingClass: row.rank === 1 ? 'bg-white' : 'bg-sky-300'
                      })
                    ]"
                  ></span>
                </div>
              </template>
              <span v-else class="tx-teko text-[17px] leading-none font-bold text-sky-200">{{ padRank(row.wins ?? 0) }}</span>
            </div>

            <span class="hidden @[460px]:inline-block w-8 text-right tx-teko text-[17px] leading-none font-semibold text-sky-100/80 pt-[1px]">
              {{ row.placement_points }}
            </span>
            <span class="w-7 text-right tx-teko text-[18px] leading-none font-semibold text-white pt-[1px]">
              {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
            </span>
            <span
              :class="[
                'tx-teko w-10 py-[2px] px-1.5 text-right text-[19px] leading-none font-bold tx-w-cut-xs',
                showLiveStatus && row.is_eliminated
                  ? 'text-slate-500'
                  : row.rank === 1
                    ? 'bg-gradient-to-br from-white via-sky-200 to-cyan-400 text-slate-950'
                    : 'bg-slate-950/70 border border-sky-300/35 text-sky-100'
              ]"
            >
              {{ row.points }}
            </span>
          </div>
        </div>
      </TransitionGroup>
    </div>

    <!-- Compact Footer Strip -->
    <div class="tx-wb-footer mt-1.5 px-3.5 py-1 flex items-center justify-between text-[9px] font-black uppercase tracking-[0.2em]">
      <span class="text-sky-200/85 truncate">{{ data.game_name || 'BGMI' }} &middot; {{ data.alive_players ?? 0 }} UP</span>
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
  flashes: { type: Object, default: () => ({}) },
});

const rows = computed(() => props.data?.standings || []);
const showLiveStatus = computed(() => Boolean(props.data?.is_live));

const topKiller = computed(() => {
  if (rows.value.length === 0) return null;
  return [...rows.value].sort((a, b) => Number(b.kills) - Number(a.kills))[0];
});

const shortFallback = (name) =>
  String(name || 'TEAM').replace(/[^A-Za-z0-9]/g, '').slice(0, 4).toUpperCase() || 'TEAM';
</script>

<style scoped>
.tx-teko { font-family: 'Teko', 'Rajdhani', sans-serif; }
.tx-wb-header {
  background: linear-gradient(155deg, rgba(10, 34, 66, 0.96) 0%, rgba(5, 14, 28, 0.97) 100%);
  border: 1px solid rgba(186, 230, 253, 0.5);
  border-bottom: 2px solid rgba(125, 211, 252, 0.65);
  clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 14px, 100% 100%, 14px 100%, 0 calc(100% - 14px));
  box-shadow: 0 18px 40px -14px rgba(0, 0, 0, 0.85), 0 0 28px -12px rgba(56, 189, 248, 0.5);
  backdrop-filter: blur(12px);
}
.tx-wb-ice-rim {
  position: absolute;
  inset: 0 0 auto 0;
  height: 3px;
  background: linear-gradient(90deg, #0284c7 0%, #7dd3fc 32%, #ffffff 50%, #7dd3fc 68%, #0284c7 100%);
}
.tx-wb-frost {
  background: radial-gradient(ellipse at 20% 0%, rgba(186, 230, 253, 0.2), transparent 58%);
}
.tx-wb-kpi {
  background: rgba(5, 18, 38, 0.9);
  border: 1px solid rgba(186, 230, 253, 0.4);
  clip-path: polygon(6px 0, 100% 0, 100% calc(100% - 6px), calc(100% - 6px) 100%, 0 100%, 0 6px);
}
.tx-wb-col {
  border: 1px solid rgba(125, 211, 252, 0.35);
  background: rgba(5, 14, 28, 0.92);
  clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 10px, 100% 100%, 10px 100%, 0 calc(100% - 10px));
  backdrop-filter: blur(10px);
}
.tx-wb-colbar {
  background: linear-gradient(90deg, rgba(14, 48, 86, 0.96), rgba(7, 22, 44, 0.97));
  border-bottom: 1px solid rgba(186, 230, 253, 0.28);
}
.tx-wb-r1 {
  background: linear-gradient(90deg, rgba(125, 211, 252, 0.32) 0%, rgba(12, 38, 70, 0.95) 55%, rgba(6, 16, 32, 0.95) 100%);
  border-left: 4px solid #f0f9ff;
}
.tx-wb-r2 {
  background: linear-gradient(90deg, rgba(203, 213, 225, 0.22) 0%, rgba(11, 28, 52, 0.94) 55%, rgba(6, 15, 30, 0.94) 100%);
  border-left: 4px solid #cbd5e1;
}
.tx-wb-r3 {
  background: linear-gradient(90deg, rgba(56, 189, 248, 0.22) 0%, rgba(9, 24, 48, 0.94) 55%, rgba(6, 15, 30, 0.94) 100%);
  border-left: 4px solid #38bdf8;
}
.tx-wb-rn {
  background: linear-gradient(90deg, rgba(9, 26, 50, 0.92) 0%, rgba(5, 14, 28, 0.92) 100%);
  border-left: 3px solid rgba(125, 211, 252, 0.35);
}
.tx-wb-elim {
  background: rgba(4, 10, 20, 0.78);
  border-left: 3px solid rgba(148, 163, 184, 0.28);
  opacity: 0.45;
}
.tx-wb-diag {
  background-image: repeating-linear-gradient(-52deg, rgba(224, 242, 254, 0.14) 0px, rgba(224, 242, 254, 0.14) 8px, transparent 8px, transparent 18px);
}
.tx-wb-empty,
.tx-wb-footer {
  background: linear-gradient(90deg, rgba(7, 22, 44, 0.95), rgba(12, 34, 64, 0.95), rgba(7, 22, 44, 0.95));
  border: 1px solid rgba(186, 230, 253, 0.35);
  clip-path: polygon(8px 0, calc(100% - 8px) 0, 100% 50%, calc(100% - 8px) 100%, 8px 100%, 0 50%);
}
.tx-wb-hex-sm {
  width: 26px;
  height: 22px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-w-cut-xs { clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px); }
.tx-w-skew { transform: skewX(-12deg); }
.tx-w-unskew { transform: skewX(12deg); display: inline-flex; align-items: center; }
.tx-wb-snow span {
  position: absolute;
  top: -8px;
  width: 3px;
  height: 3px;
  border-radius: 9999px;
  background: rgba(240, 249, 255, 0.72);
  box-shadow: 0 0 6px rgba(186, 230, 253, 0.9);
  animation-name: txWbSnow;
  animation-timing-function: linear;
  animation-iteration-count: infinite;
}
@keyframes txWbSnow {
  0% { transform: translateY(-6px) translateX(0); opacity: 0; }
  20% { opacity: 0.9; }
  100% { transform: translateY(80px) translateX(14px); opacity: 0; }
}
.tx-w-rank-move { transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1); }
.tx-w-flash-score { animation: txWbFlash 1.1s ease-out; }
@keyframes txWbFlash {
  0% { filter: brightness(1.7); box-shadow: inset 0 0 22px rgba(186, 230, 253, 0.85); }
  100% { filter: brightness(1); }
}
</style>
