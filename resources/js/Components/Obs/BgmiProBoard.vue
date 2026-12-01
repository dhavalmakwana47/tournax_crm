<template>
  <div class="@container w-full max-w-6xl mx-auto rounded-2xl border border-amber-400/25 bg-[#0b0f17]/95 shadow-2xl overflow-hidden text-zinc-100 font-sans">
    <!-- Championship Banner Header -->
    <div class="bg-gradient-to-r from-[#141a28] via-[#101521] to-[#141a28] border-b border-amber-400/20 px-4 @[600px]:px-7 py-4 flex flex-col @[600px]:flex-row @[600px]:items-center justify-between gap-3">
      <div class="flex items-start @[600px]:items-center gap-3 min-w-0">
        <div class="h-9 @[600px]:h-10 w-1.5 rounded-full bg-amber-400 shrink-0 mt-0.5 @[600px]:mt-0"></div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            <span
              v-if="data.is_live"
              class="inline-flex items-center gap-1 rounded bg-rose-600 px-2 py-0.5 text-[9px] @[600px]:text-[10px] font-black uppercase tracking-wider text-white"
            >
              <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
              LIVE MATCH
            </span>
            <span
              v-else
              class="inline-flex items-center rounded bg-amber-500/20 border border-amber-400/40 px-2 py-0.5 text-[9px] @[600px]:text-[10px] font-black uppercase tracking-wider text-amber-300"
            >
              OFFICIAL STANDINGS
            </span>
            <span class="text-[10px] @[600px]:text-xs font-semibold uppercase tracking-wider text-zinc-400 truncate">
              {{ data.game_name || 'BGMI' }} &middot; {{ data.tournament_name }}
            </span>
          </div>
          <h2 class="mt-1 text-base @[600px]:text-2xl font-black uppercase tracking-wide text-white truncate">
            {{ data.scope_label || 'Overall Standings' }}
          </h2>
          <p v-if="data.subtitle" class="text-[11px] @[600px]:text-xs uppercase tracking-wider text-zinc-400 truncate">
            {{ data.subtitle }}
          </p>
        </div>
      </div>

      <!-- Broadcast Metrics -->
      <div class="flex items-center gap-2 shrink-0 self-start @[600px]:self-auto">
        <div class="rounded-xl border border-white/10 bg-[#080b11] px-3 py-1.5 text-center">
          <div class="text-[9px] font-bold uppercase tracking-widest text-zinc-500">Squads</div>
          <div class="text-xs @[600px]:text-sm font-mono font-black text-white">
            {{ data.is_live ? `${data.alive_squads}/${data.total_squads}` : rows.length }}
          </div>
        </div>
        <div v-if="topKiller" class="rounded-xl border border-amber-400/25 bg-[#080b11] px-3 py-1.5 text-right">
          <div class="text-[9px] font-bold uppercase tracking-widest text-amber-300">Most Kills</div>
          <div class="text-xs font-bold text-white truncate max-w-[120px]">
            {{ topKiller.team_short_name || shortFallback(topKiller.team_name) }} &middot; {{ topKiller.kills }}K
          </div>
        </div>
      </div>
    </div>

    <!-- Top 3 Podium Cards (1 col in tight panels / mobile, 3 cols on wide screens) -->
    <div v-if="podiumRows.length > 0" class="grid grid-cols-1 @[640px]:grid-cols-3 gap-2.5 p-3.5 @[600px]:p-5 border-b border-white/10 bg-[#090c13]">
      <div
        v-for="team in podiumRows"
        :key="`podium-${team.team_id}`"
        :class="[
          'rounded-xl border p-3 flex items-center justify-between gap-2.5 min-w-0 transition-opacity',
          showLiveStatus && team.is_eliminated ? 'opacity-55' : '',
          team.rank === 1
            ? 'border-amber-400/60 bg-gradient-to-br from-amber-500/15 to-[#121722]'
            : team.rank === 2
              ? 'border-slate-400/40 bg-gradient-to-br from-slate-400/10 to-[#121722]'
              : 'border-amber-700/40 bg-gradient-to-br from-amber-700/10 to-[#121722]'
        ]"
      >
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <span
            :class="[
              'h-8 w-8 rounded-lg flex items-center justify-center font-mono text-xs font-black shrink-0',
              team.rank === 1
                ? 'bg-amber-400 text-slate-950'
                : team.rank === 2
                  ? 'bg-slate-200 text-slate-950'
                  : 'bg-amber-600 text-white'
            ]"
          >
            #{{ team.rank }}
          </span>
          <div class="min-w-0 flex-1">
            <div class="text-xs @[640px]:text-sm font-black uppercase text-white truncate">
              {{ team.team_name }}
            </div>
            <div class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[10px] font-mono text-zinc-400">
              <span>W:{{ team.wins }}</span>
              <span class="text-zinc-600">&middot;</span>
              <span>P:{{ team.placement_points }}</span>
              <span class="text-zinc-600">&middot;</span>
              <span>K:{{ team.kills }}</span>
            </div>
          </div>
        </div>

        <div class="text-right shrink-0 pl-2">
          <div
            :class="[
              'text-lg font-mono font-black tabular-nums leading-none',
              team.rank === 1 ? 'text-amber-300' : 'text-white'
            ]"
          >
            {{ team.points }}
          </div>
          <div class="mt-0.5 text-[8px] font-bold uppercase tracking-wider text-zinc-500">PTS</div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="px-6 py-12 text-center text-sm text-zinc-400">
      No teams or standings recorded for this selection yet.
    </div>

    <!-- Dual Column Broadcast Grid (Stacks cleanly below 860px container, 2 cols above 860px) -->
    <div v-else class="p-3.5 @[600px]:p-5 grid grid-cols-1 @[860px]:grid-cols-2 gap-3.5">
      <div
        v-for="(column, colIdx) in splitColumns"
        :key="`col-${colIdx}`"
        class="rounded-xl border border-white/10 bg-[#080b11] overflow-hidden"
      >
        <!-- Column Table Header (matches flex row widths cleanly) -->
        <div class="flex items-center justify-between gap-2 bg-[#121723] border-b border-white/10 px-3 py-2 text-[9px] font-extrabold uppercase tracking-wider text-zinc-400">
          <div class="flex items-center gap-2 min-w-0 flex-1">
            <span class="w-5 text-center shrink-0">#</span>
            <span class="truncate">SQUAD</span>
          </div>
          <div class="flex items-center gap-2 shrink-0 font-mono">
            <span class="hidden @[400px]:inline-block w-11 text-center">
              {{ showLiveStatus ? 'ALIVE' : 'M/W' }}
            </span>
            <span class="hidden @[480px]:inline-block w-8 text-right">PLC</span>
            <span class="w-7 text-right">FIN</span>
            <span class="w-9 text-right">PTS</span>
          </div>
        </div>

        <div class="divide-y divide-white/[0.06]">
          <div
            v-for="row in column"
            :key="row.team_id"
            :class="[
              'flex items-center justify-between gap-2 px-3 py-2 transition-opacity',
              showLiveStatus && row.is_eliminated
                ? 'opacity-40 bg-[#07090d]'
                : row.rank === 1
                  ? 'bg-amber-500/10'
                  : 'bg-[#0c1018]'
            ]"
          >
            <!-- Left: Rank + Tag + Squad Name -->
            <div class="flex items-center gap-2 min-w-0 flex-1">
              <span
                class="w-5 text-center font-mono text-xs font-black shrink-0 tabular-nums"
                :class="row.rank <= 3 ? 'text-amber-300' : 'text-zinc-400'"
              >
                {{ row.rank }}
              </span>

              <span class="rounded bg-[#1a2232] px-1.5 py-0.5 text-[9px] font-mono font-bold text-zinc-300 shrink-0">
                {{ row.team_short_name || shortFallback(row.team_name) }}
              </span>

              <span
                :class="[
                  'truncate text-xs font-bold uppercase tracking-tight min-w-0',
                  showLiveStatus && row.is_eliminated ? 'text-zinc-500 line-through' : 'text-white'
                ]"
              >
                {{ row.team_name }}
              </span>
            </div>

            <!-- Right: Stats Cluster (Fixed non-overlapping widths) -->
            <div class="flex items-center gap-2 shrink-0 font-mono tabular-nums">
              <div class="hidden @[400px]:flex w-11 items-center justify-center">
                <template v-if="showLiveStatus">
                  <span v-if="row.is_eliminated" class="text-[9px] font-bold text-zinc-500">OUT</span>
                  <div v-else class="flex items-center gap-[3px]">
                    <span
                      v-for="pip in (row.max_players || 4)"
                      :key="pip"
                      :class="[
                        'h-3 w-1 rounded-[1px] transition-colors',
                        resolvePlayerPipClass(row, pip, { standingClass: 'bg-emerald-400' })
                      ]"
                    ></span>
                  </div>
                </template>
                <span v-else class="text-[11px] text-zinc-300">
                  {{ row.matches }}<span class="text-zinc-600">/</span><span class="text-amber-300">{{ row.wins }}</span>
                </span>
              </div>

              <span class="hidden @[480px]:inline-block w-8 text-right text-[11px] text-zinc-300">
                {{ row.placement_points }}
              </span>
              <span class="w-7 text-right text-[11px] text-zinc-200">
                {{ row.kills }}
              </span>
              <span
                class="w-9 text-right text-xs @[600px]:text-sm font-black"
                :class="row.rank === 1 ? 'text-amber-300' : 'text-white'"
              >
                {{ row.points }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { resolvePlayerPipClass } from './pipHelpers';

const props = defineProps({
  data: {
    type: Object,
    required: true,
  },
});

const rows = computed(() => props.data?.standings || []);
const podiumRows = computed(() => rows.value.slice(0, 3));
const showLiveStatus = computed(() => Boolean(props.data?.is_live));

const topKiller = computed(() => {
  if (rows.value.length === 0) return null;
  return [...rows.value].sort((a, b) => Number(b.kills) - Number(a.kills))[0];
});

const splitColumns = computed(() => {
  const list = rows.value;
  if (list.length <= 8) return [list];
  const mid = Math.ceil(list.length / 2);
  return [list.slice(0, mid), list.slice(mid)];
});

const shortFallback = (name) =>
  String(name || 'TEAM')
    .replace(/[^A-Za-z0-9]/g, '')
    .slice(0, 4)
    .toUpperCase() || 'TEAM';
</script>
