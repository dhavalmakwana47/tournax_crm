<template>
  <div class="tx-arena @container w-full max-w-[1380px] mx-auto select-none text-zinc-100">
    <!-- TOP WINGED TRAPEZOID BROADCAST CREST -->
    <div class="relative flex flex-col items-center">
      <div class="flex w-full items-center justify-center gap-3">
        <!-- Left Cyan Wing -->
        <div class="hidden @[720px]:flex flex-1 items-center gap-3">
          <span class="tx-wing-slashes tx-cyan-slashes" aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i><i></i>
          </span>
          <div class="h-[2px] flex-1 bg-gradient-to-r from-sky-400 via-sky-400/60 to-transparent"></div>
          <svg class="h-10 w-10 text-sky-400/80 shrink-0" viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="14" stroke="currentColor" stroke-width="1.4" />
            <circle cx="24" cy="24" r="6" stroke="currentColor" stroke-width="1.2" />
            <path d="M24 2v10M24 36v10M2 24h10M36 24h10" stroke="currentColor" stroke-width="1.4" />
          </svg>
        </div>

        <!-- Center Trapezoid Crest -->
        <div class="tx-crest relative w-full @[720px]:w-[680px] px-6 @[600px]:px-12 pt-3 pb-3.5 text-center overflow-hidden">
          <div class="tx-crest-rim"></div>
          <div class="tx-carbon pointer-events-none absolute inset-0 opacity-35"></div>
          <div class="pointer-events-none absolute left-1/2 -top-1 h-2.5 w-2.5 -translate-x-1/2 rotate-45 bg-amber-300 shadow-[0_0_12px_#fbbf24]"></div>

          <div class="relative z-10">
            <p class="text-[10px] @[600px]:text-[11px] font-black uppercase tracking-[0.34em] text-amber-300 truncate">
              {{ data.organizer_name || 'TOURNAX ESPORTS' }}
            </p>
            <h1 class="tx-teko mt-0.5 text-4xl @[600px]:text-[56px] leading-[0.86] font-bold uppercase tracking-[0.06em] text-white drop-shadow-[0_3px_14px_rgba(0,0,0,0.9)] truncate">
              {{ data.scope_label || 'OVERALL STANDINGS' }}
            </h1>
            <p class="mt-0.5 text-[11px] @[600px]:text-xs font-extrabold uppercase tracking-[0.26em] text-sky-200/90 truncate">
              {{ data.tournament_name }}
            </p>
          </div>
        </div>

        <!-- Right Orange Wing -->
        <div class="hidden @[720px]:flex flex-1 items-center gap-3">
          <svg class="h-10 w-10 text-orange-400/80 shrink-0" viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="14" stroke="currentColor" stroke-width="1.4" />
            <circle cx="24" cy="24" r="6" stroke="currentColor" stroke-width="1.2" />
            <path d="M24 2v10M24 36v10M2 24h10M36 24h10" stroke="currentColor" stroke-width="1.4" />
          </svg>
          <div class="h-[2px] flex-1 bg-gradient-to-l from-orange-500 via-orange-400/60 to-transparent"></div>
          <span class="tx-wing-slashes tx-orange-slashes" aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i><i></i>
          </span>
        </div>
      </div>

      <!-- Subtitle Diamond Pill + Live KPI Ribbon -->
      <div class="mt-2 flex flex-wrap items-center justify-center gap-2.5">
        <div class="tx-sub-pill px-5 py-1 flex items-center gap-2.5">
          <span
            v-if="data.is_live"
            class="inline-flex items-center gap-1 rounded-sm bg-rose-600 px-2 py-[2px] text-[9px] font-black uppercase tracking-[0.16em] text-white shadow-[0_0_12px_rgba(225,29,72,0.7)]"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
            LIVE
          </span>
          <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-zinc-100">
            {{ data.subtitle || data.game_name || 'BGMI' }}
          </span>
        </div>

        <div class="tx-kpi-chip px-3.5 py-1 flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-[0.16em]">
          <span class="text-sky-300">SQUADS</span>
          <span class="tx-teko text-lg leading-none text-white tabular-nums">
            {{ data.is_live ? `${data.alive_squads}/${data.total_squads}` : rows.length }}
          </span>
        </div>

        <div v-if="topKiller" class="tx-kpi-chip px-3.5 py-1 flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-[0.16em]" style="border-color: rgba(251, 191, 36, 0.5);">
          <span class="text-amber-300">TOP FRAGS</span>
          <span class="tx-teko text-lg leading-none text-white truncate max-w-[140px]">
            {{ topKiller.team_short_name || shortFallback(topKiller.team_name) }} · {{ topKiller.kills }}K
          </span>
        </div>
      </div>
    </div>

    <!-- HERO DUEL STAGE (#1 vs #2 Cards) -->
    <div
      v-if="heroRows.length > 0"
      :class="[
        'relative mt-4 grid gap-4 items-stretch',
        heroRows.length === 1
          ? 'grid-cols-1 max-w-[720px] mx-auto'
          : 'grid-cols-1 @[820px]:grid-cols-2 @[820px]:gap-7'
      ]"
    >
      <!-- Floating VS Emblem between #1 and #2 -->
      <div
        v-if="heroRows.length >= 2"
        class="hidden @[820px]:flex pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-20 tx-vs-emblem items-center justify-center"
      >
        <span class="tx-teko text-[30px] leading-none font-bold text-amber-300 tracking-wider">VS</span>
      </div>

      <div
        v-for="(team, idx) in heroRows"
        :key="`hero-${team.team_id}`"
        :class="[
          'tx-hero-card relative overflow-hidden p-4 @[600px]:p-5 flex items-center justify-between gap-3 transition-all duration-300',
          idx === 0 ? 'tx-hero-gold' : 'tx-hero-crimson',
          showLiveStatus && team.is_eliminated ? 'opacity-55' : '',
          flashes?.[team.team_id] === 'score' ? 'tx-flash-score' : '',
        ]"
      >
        <div :class="['pointer-events-none absolute inset-0 opacity-35', idx === 0 ? 'tx-hazard-gold' : 'tx-hazard-crimson']"></div>

        <div class="relative z-10 flex items-center gap-3.5 min-w-0 flex-1">
          <!-- Giant Hex Rank Shield -->
          <div
            :class="[
              'tx-hex-xl shrink-0 flex items-center justify-center tx-teko text-[40px] leading-none font-bold tabular-nums',
              idx === 0
                ? 'bg-gradient-to-br from-amber-200 via-amber-400 to-orange-500 text-zinc-950 shadow-[0_0_24px_rgba(251,191,36,0.55)]'
                : 'bg-gradient-to-br from-rose-400 via-red-500 to-orange-600 text-white shadow-[0_0_24px_rgba(244,63,94,0.5)]'
            ]"
          >
            {{ padRank(team.rank) }}
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <span :class="['text-[10px] font-black uppercase tracking-[0.24em]', idx === 0 ? 'text-amber-300' : 'text-rose-300']">
                {{ idx === 0 ? 'SQUAD SPOTLIGHT' : 'CHALLENGER SQUAD' }}
              </span>
              <div v-if="showLiveStatus && !team.is_eliminated" class="flex items-center gap-[3px]">
                <span
                  v-for="pip in (team.max_players || 4)"
                  :key="pip"
                  :class="[
                    'h-2.5 w-1 tx-skew',
                    resolvePlayerPipClass(team, pip, { standingClass: idx === 0 ? 'bg-amber-300' : 'bg-rose-300' })
                  ]"
                ></span>
              </div>
            </div>

            <div class="mt-0.5 flex items-center gap-2.5 min-w-0">
              <img
                v-if="team.team_logo"
                :src="team.team_logo"
                :alt="team.team_short_name"
                class="h-8 w-8 rounded object-cover shrink-0 bg-black/50 ring-1 ring-white/20"
              />
              <h3 class="tx-teko text-3xl @[600px]:text-[38px] leading-[0.88] font-bold uppercase tracking-wide text-white truncate">
                {{ team.team_name }}
              </h3>
            </div>

            <!-- WWCD / PLC / FIN Stat Row -->
            <div class="mt-2.5 flex items-center gap-5 border-t border-white/15 pt-2">
              <div>
                <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">WWCD</div>
                <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ padRank(team.wins ?? 0) }}</div>
              </div>
              <div>
                <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">PLC PTS</div>
                <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ team.placement_points ?? 0 }}</div>
              </div>
              <div>
                <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">FINISHES</div>
                <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ team.kills ?? 0 }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Giant TOTAL Stat Block -->
        <div
          :class="[
            'relative z-10 shrink-0 w-[92px] @[600px]:w-[108px] py-2.5 px-2 text-center tx-cut-md',
            idx === 0
              ? 'bg-gradient-to-br from-amber-300 via-amber-400 to-orange-500 text-zinc-950 shadow-[0_0_24px_rgba(245,158,11,0.5)]'
              : 'bg-gradient-to-br from-rose-500 via-red-500 to-orange-500 text-white shadow-[0_0_24px_rgba(244,63,94,0.45)]'
          ]"
        >
          <div class="text-[9px] font-black uppercase tracking-[0.2em] opacity-85">TOTAL</div>
          <div class="tx-teko text-[46px] @[600px]:text-[54px] leading-[0.82] font-bold tabular-nums mt-0.5">
            {{ team.points }}
          </div>
        </div>
      </div>
    </div>

    <!-- #3 FULL-WIDTH FEATURED BAR -->
    <div
      v-if="thirdRow"
      :class="[
        'tx-rank3-bar relative mt-3 overflow-hidden px-4 py-2 flex flex-wrap items-center justify-between gap-3',
        showLiveStatus && thirdRow.is_eliminated ? 'opacity-50' : '',
        flashes?.[thirdRow.team_id] === 'score' ? 'tx-flash-score' : '',
      ]"
    >
      <div class="flex items-center gap-3 min-w-0 flex-1">
        <div class="tx-hex-md shrink-0 flex items-center justify-center bg-gradient-to-br from-rose-400 to-orange-600 text-white tx-teko text-2xl leading-none font-bold tabular-nums">
          {{ padRank(thirdRow.rank) }}
        </div>
        <div class="flex items-center gap-2.5 min-w-0">
          <span class="hidden @[540px]:inline text-[9px] font-black uppercase tracking-[0.22em] text-orange-300 shrink-0">FEATURED ·</span>
          <img
            v-if="thirdRow.team_logo"
            :src="thirdRow.team_logo"
            :alt="thirdRow.team_short_name"
            class="h-6 w-6 rounded-[3px] object-cover shrink-0 bg-black/50 ring-1 ring-white/15"
          />
          <span class="tx-teko text-2xl @[600px]:text-[28px] leading-none font-bold uppercase tracking-wide text-white truncate">
            {{ thirdRow.team_name }}
          </span>
        </div>
      </div>

      <div class="flex items-center gap-5 @[600px]:gap-7 shrink-0">
        <div class="text-center">
          <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">WWCD</div>
          <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ padRank(thirdRow.wins ?? 0) }}</div>
        </div>
        <div class="text-center">
          <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">PLC PTS</div>
          <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ thirdRow.placement_points ?? 0 }}</div>
        </div>
        <div class="text-center">
          <div class="text-[8px] font-extrabold uppercase tracking-[0.18em] text-zinc-400">FINISHES</div>
          <div class="tx-teko text-xl leading-none font-bold text-white tabular-nums">{{ thirdRow.kills ?? 0 }}</div>
        </div>
        <div class="px-4 py-1 bg-gradient-to-br from-orange-500 to-rose-600 tx-cut-sm text-center min-w-[74px]">
          <div class="text-[8px] font-black uppercase tracking-[0.18em] text-white/85 leading-none">TOTAL</div>
          <div class="tx-teko text-3xl leading-[0.86] font-bold text-white tabular-nums">{{ thirdRow.points }}</div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="mt-4 tx-empty-stage px-6 py-14 text-center text-sm font-bold uppercase tracking-[0.22em] text-zinc-400">
      No teams or standings recorded for this selection yet.
    </div>

    <!-- DUAL-COLUMN ANGLED STANDINGS GRID (#4+) -->
    <div v-if="tableColumns.length > 0" class="mt-3.5 grid grid-cols-1 @[880px]:grid-cols-2 gap-3.5">
      <div
        v-for="(column, colIdx) in tableColumns"
        :key="`col-${colIdx}`"
        class="space-y-1.5"
      >
        <!-- Angled Column Header Bar -->
        <div
          :class="[
            'tx-col-bar flex items-center justify-between gap-2 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.16em]',
            colIdx === 0 ? 'tx-col-bar-cyan' : 'tx-col-bar-orange'
          ]"
        >
          <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <span class="w-8 text-center shrink-0">POS</span>
            <span class="truncate">SQUAD</span>
          </div>
          <div class="flex items-center gap-2.5 shrink-0">
            <span class="hidden @[440px]:inline-block w-12 text-center">{{ showLiveStatus ? 'ALIVE' : 'WWCD' }}</span>
            <span class="hidden @[500px]:inline-block w-9 text-right">PLC</span>
            <span class="w-9 text-right">FIN</span>
            <span class="w-14 text-right text-amber-300">TOTAL</span>
          </div>
        </div>

        <!-- Angled Team Row Plates -->
        <TransitionGroup name="tx-board-rank" tag="div" class="flex flex-col gap-1.5">
          <div
            v-for="row in column"
            :key="row.team_id"
            :class="[
              'tx-table-row flex items-center justify-between gap-2 pl-2 pr-1.5 py-[5px] transition-all duration-300',
              colIdx === 0 ? 'tx-row-cyan' : 'tx-row-orange',
              showLiveStatus && row.is_eliminated ? 'opacity-40 grayscale' : '',
              flashes?.[row.team_id] === 'score' ? 'tx-flash-score' : '',
              flashes?.[row.team_id] === 'elim' ? 'tx-flash-elim' : '',
            ]"
          >
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
              <div
                :class="[
                  'tx-hex-sm shrink-0 flex items-center justify-center tx-teko text-[17px] leading-none font-bold tabular-nums',
                  colIdx === 0
                    ? 'bg-slate-900 border border-sky-400/55 text-sky-300'
                    : 'bg-slate-900 border border-orange-400/55 text-orange-300'
                ]"
              >
                {{ padRank(row.rank) }}
              </div>

              <img
                v-if="row.team_logo"
                :src="row.team_logo"
                :alt="row.team_short_name"
                class="h-6 w-6 rounded-[3px] object-cover shrink-0 bg-black/50 ring-1 ring-white/15"
              />
              <span v-else class="bg-white/[0.08] px-1.5 py-0.5 text-[9px] font-mono font-black text-zinc-200 shrink-0 tx-cut-xs">
                {{ row.team_short_name || shortFallback(row.team_name) }}
              </span>

              <span
                :class="[
                  'tx-teko truncate text-[22px] leading-none font-bold uppercase tracking-wide pt-[2px] min-w-0',
                  showLiveStatus && row.is_eliminated ? 'text-zinc-500 line-through' : 'text-white'
                ]"
              >
                {{ row.team_name }}
              </span>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 tabular-nums">
              <div class="hidden @[440px]:flex w-12 items-center justify-center">
                <template v-if="showLiveStatus">
                  <span v-if="row.is_eliminated" class="text-[9px] font-mono font-black text-zinc-500">OUT</span>
                  <div v-else class="flex items-center gap-[3px]">
                    <span
                      v-for="pip in (row.max_players || 4)"
                      :key="pip"
                      :class="[
                        'h-3 w-1 tx-skew',
                        resolvePlayerPipClass(row, pip, { standingClass: 'bg-emerald-400' })
                      ]"
                    ></span>
                  </div>
                </template>
                <span v-else class="tx-teko text-lg leading-none font-bold text-amber-200">
                  {{ padRank(row.wins ?? 0) }}
                </span>
              </div>

              <span class="hidden @[500px]:inline-block w-9 text-right tx-teko text-xl leading-none font-semibold text-zinc-300">
                {{ row.placement_points }}
              </span>
              <span class="w-9 text-right tx-teko text-xl leading-none font-semibold text-zinc-100">
                {{ row.kills }}
              </span>
              <span
                :class="[
                  'tx-teko w-14 py-[3px] px-2 text-right text-[23px] leading-none font-bold tx-cut-xs',
                  colIdx === 0
                    ? 'bg-black/60 border border-sky-400/35 text-amber-200'
                    : 'bg-black/60 border border-orange-400/35 text-amber-200'
                ]"
              >
                {{ row.points }}
              </span>
            </div>
          </div>
        </TransitionGroup>
      </div>
    </div>

    <!-- BOTTOM TACTICAL WING BAR -->
    <div class="tx-bottom-bar mt-4 px-5 py-2 flex items-center justify-between gap-4">
      <span class="tx-wing-slashes tx-cyan-slashes" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span class="text-[10px] font-black uppercase tracking-[0.28em] text-zinc-200 truncate">
        {{ data.game_name || 'BGMI' }} &middot; {{ data.is_live ? 'LIVE BROADCAST STANDINGS' : 'OFFICIAL CHAMPIONSHIP STANDINGS' }} &middot; TOURNA<span class="text-amber-400">X</span>
      </span>
      <span class="tx-wing-slashes tx-orange-slashes" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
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
const heroRows = computed(() => rows.value.slice(0, 2));
const thirdRow = computed(() => rows.value[2] || null);
const restRows = computed(() => rows.value.slice(3));
const showLiveStatus = computed(() => Boolean(props.data?.is_live));

const topKiller = computed(() => {
  if (rows.value.length === 0) return null;
  return [...rows.value].sort((a, b) => Number(b.kills) - Number(a.kills))[0];
});

const tableColumns = computed(() => {
  const list = restRows.value;
  if (list.length === 0) return [];
  if (list.length <= 6) return [list];
  const mid = Math.ceil(list.length / 2);
  return [list.slice(0, mid), list.slice(mid)];
});

const shortFallback = (name) =>
  String(name || 'TEAM')
    .replace(/[^A-Za-z0-9]/g, '')
    .slice(0, 4)
    .toUpperCase() || 'TEAM';
</script>

<style scoped>
.tx-teko {
  font-family: 'Teko', 'Rajdhani', sans-serif;
}
.tx-crest {
  background: linear-gradient(180deg, rgba(16, 26, 44, 0.96) 0%, rgba(8, 12, 22, 0.97) 100%);
  border: 1px solid rgba(56, 189, 248, 0.5);
  border-bottom: 2px solid rgba(251, 191, 36, 0.7);
  clip-path: polygon(0 0, 100% 0, calc(100% - 28px) 100%, 28px 100%);
  box-shadow: 0 24px 54px -14px rgba(0, 0, 0, 0.9);
}
.tx-crest-rim {
  position: absolute;
  inset: 0 0 auto 0;
  height: 3px;
  background: linear-gradient(90deg, #38bdf8 0%, #fbbf24 50%, #f97316 100%);
}
.tx-carbon {
  background-image: repeating-linear-gradient(-45deg, rgba(255, 255, 255, 0.04) 0px, rgba(255, 255, 255, 0.04) 2px, transparent 2px, transparent 10px);
}
.tx-sub-pill {
  background: linear-gradient(90deg, rgba(10, 20, 38, 0.95) 0%, rgba(16, 22, 34, 0.95) 50%, rgba(36, 18, 10, 0.95) 100%);
  border: 1px solid rgba(251, 191, 36, 0.45);
  clip-path: polygon(14px 0, calc(100% - 14px) 0, 100% 50%, calc(100% - 14px) 100%, 14px 100%, 0 50%);
}
.tx-kpi-chip {
  background: rgba(8, 13, 24, 0.92);
  border: 1px solid rgba(56, 189, 248, 0.4);
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
}
.tx-hero-card {
  clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
  backdrop-filter: blur(12px);
  box-shadow: 0 24px 52px -16px rgba(0, 0, 0, 0.9);
}
.tx-hero-gold {
  background: linear-gradient(118deg, rgba(44, 30, 6, 0.96) 0%, rgba(14, 18, 28, 0.96) 55%, rgba(28, 18, 8, 0.96) 100%);
  border: 1px solid rgba(251, 191, 36, 0.8);
  border-left: 6px solid #fbbf24;
}
.tx-hero-crimson {
  background: linear-gradient(118deg, rgba(44, 12, 20, 0.96) 0%, rgba(14, 16, 26, 0.96) 55%, rgba(36, 14, 14, 0.96) 100%);
  border: 1px solid rgba(244, 63, 94, 0.75);
  border-left: 6px solid #f43f5e;
}
.tx-hazard-gold {
  background-image: repeating-linear-gradient(-55deg, rgba(251, 191, 36, 0.14) 0px, rgba(251, 191, 36, 0.14) 14px, transparent 14px, transparent 30px);
}
.tx-hazard-crimson {
  background-image: repeating-linear-gradient(-55deg, rgba(244, 63, 94, 0.14) 0px, rgba(244, 63, 94, 0.14) 14px, transparent 14px, transparent 30px);
}
.tx-vs-emblem {
  width: 62px;
  height: 62px;
  border-radius: 9999px;
  background: radial-gradient(circle, #111827 52%, rgba(245, 158, 11, 0.35) 100%);
  border: 2px solid #fbbf24;
  box-shadow: 0 0 26px rgba(251, 191, 36, 0.65), 0 0 0 4px rgba(56, 189, 248, 0.25);
}
.tx-rank3-bar {
  background: linear-gradient(90deg, rgba(44, 14, 16, 0.96) 0%, rgba(12, 16, 28, 0.96) 50%, rgba(38, 16, 10, 0.96) 100%);
  border: 1px solid rgba(249, 115, 22, 0.65);
  border-left: 5px solid #f43f5e;
  clip-path: polygon(0 0, calc(100% - 16px) 0, 100% 100%, 16px 100%);
  box-shadow: 0 18px 36px -16px rgba(0, 0, 0, 0.85);
}
.tx-col-bar {
  clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 100%, 0 100%);
}
.tx-col-bar-cyan {
  background: linear-gradient(90deg, rgba(14, 42, 72, 0.96) 0%, rgba(10, 18, 32, 0.96) 75%, rgba(12, 24, 44, 0.96) 100%);
  border-top: 2px solid #38bdf8;
  color: #bae6fd;
}
.tx-col-bar-orange {
  background: linear-gradient(90deg, rgba(64, 28, 12, 0.96) 0%, rgba(16, 18, 28, 0.96) 75%, rgba(40, 20, 10, 0.96) 100%);
  border-top: 2px solid #f97316;
  color: #fed7aa;
}
.tx-table-row {
  clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 50%, calc(100% - 12px) 100%, 0 100%);
  backdrop-filter: blur(10px);
}
.tx-row-cyan {
  background: linear-gradient(90deg, rgba(14, 30, 52, 0.94) 0%, rgba(8, 14, 26, 0.94) 100%);
  border-left: 4px solid #38bdf8;
}
.tx-row-orange {
  background: linear-gradient(90deg, rgba(42, 20, 12, 0.94) 0%, rgba(10, 14, 24, 0.94) 100%);
  border-left: 4px solid #f97316;
}
.tx-empty-stage,
.tx-bottom-bar {
  background: linear-gradient(90deg, rgba(10, 22, 42, 0.96) 0%, rgba(8, 12, 22, 0.97) 50%, rgba(36, 16, 10, 0.96) 100%);
  border-top: 1px solid rgba(56, 189, 248, 0.5);
  border-bottom: 1px solid rgba(249, 115, 22, 0.5);
  clip-path: polygon(16px 0, calc(100% - 16px) 0, 100% 50%, calc(100% - 16px) 100%, 16px 100%, 0 50%);
}
.tx-hex-xl {
  width: 68px;
  height: 60px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-hex-md {
  width: 38px;
  height: 34px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-hex-sm {
  width: 32px;
  height: 28px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-cut-md {
  clip-path: polygon(12px 0, 100% 0, 100% calc(100% - 12px), calc(100% - 12px) 100%, 0 100%, 0 12px);
}
.tx-cut-sm {
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
}
.tx-cut-xs {
  clip-path: polygon(5px 0, 100% 0, 100% calc(100% - 5px), calc(100% - 5px) 100%, 0 100%, 0 5px);
}
.tx-skew {
  transform: skewX(-12deg);
}
.tx-wing-slashes {
  display: inline-flex;
  gap: 5px;
  flex-shrink: 0;
}
.tx-wing-slashes i {
  display: block;
  width: 8px;
  height: 16px;
  transform: skewX(-24deg);
}
.tx-cyan-slashes i {
  background: linear-gradient(180deg, #7dd3fc, #0284c7);
}
.tx-orange-slashes i {
  background: linear-gradient(180deg, #fdba74, #ea580c);
}
.tx-board-rank-move {
  transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}
.tx-flash-score {
  animation: txArenaScoreFlash 1.15s ease-out;
}
.tx-flash-elim {
  animation: txArenaElimFlash 1.15s ease-out;
}
@keyframes txArenaScoreFlash {
  0% { filter: brightness(1.65); box-shadow: inset 0 0 28px rgba(251, 191, 36, 0.85); }
  100% { filter: brightness(1); }
}
@keyframes txArenaElimFlash {
  0% { background: rgba(225, 29, 72, 0.5); opacity: 1; }
  100% { opacity: 0.4; }
}
</style>
