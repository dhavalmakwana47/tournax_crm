<template>
  <div class="w-full max-w-[385px] select-none rounded-xl border border-amber-400/25 bg-[#0a0d14]/95 shadow-2xl overflow-hidden text-zinc-100 font-sans">
    <!-- Top Championship Strip -->
    <div class="bg-gradient-to-r from-[#171e2e] via-[#121826] to-[#171e2e] border-b border-amber-400/20 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <span class="h-7 w-1 rounded-full bg-amber-400 shrink-0"></span>
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <span
              v-if="data.is_live"
              class="inline-flex items-center gap-1 rounded bg-rose-600 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-white"
            >
              <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
              LIVE
            </span>
            <span
              v-else
              class="inline-flex items-center rounded bg-amber-500/20 border border-amber-400/40 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-amber-300"
            >
              PRO SERIES
            </span>
            <span class="text-[11px] font-black uppercase tracking-wider text-white truncate">
              {{ data.scope_label || 'LIVE RANKINGS' }}
            </span>
          </div>
          <p class="mt-0.5 text-[10px] font-medium uppercase tracking-wider text-zinc-400 truncate">
            {{ data.subtitle || data.tournament_name }}
          </p>
        </div>
      </div>

      <div class="rounded-lg bg-[#0d111a] border border-white/10 px-2 py-1 text-right shrink-0">
        <div class="text-[10px] font-mono font-black text-emerald-400">
          {{ data.alive_squads ?? 0 }}/{{ data.total_squads ?? 0 }}
        </div>
        <div class="text-[8px] font-bold uppercase tracking-widest text-zinc-400">
          ALIVE
        </div>
      </div>
    </div>

    <!-- Header Row -->
    <div class="grid grid-cols-12 items-center bg-[#07090e] border-b border-white/10 px-3 py-1.5 text-[9px] font-extrabold uppercase tracking-wider text-zinc-500">
      <div class="col-span-2 text-center">POS</div>
      <div class="col-span-5">SQUAD</div>
      <div class="col-span-2 text-center">STATUS</div>
      <div class="col-span-1 text-right">K</div>
      <div class="col-span-2 text-right">PTS</div>
    </div>

    <div v-if="rows.length === 0" class="px-4 py-6 text-center text-[11px] text-zinc-400">
      Waiting for squads...
    </div>

    <!-- Ranked Cards -->
    <TransitionGroup v-else name="pro-rank" tag="div" class="divide-y divide-white/[0.05]">
      <div
        v-for="row in rows"
        :key="row.team_id"
        :class="[
          'grid grid-cols-12 items-center px-3 py-1.5 transition-all duration-300 border-l-[3px]',
          row.is_eliminated
            ? 'bg-[#080a0f]/80 opacity-40 border-l-zinc-700'
            : row.rank === 1
              ? 'bg-[#1f1c12]/95 border-l-amber-400'
              : row.rank === 2
                ? 'bg-[#171c26]/95 border-l-slate-300'
                : row.rank === 3
                  ? 'bg-[#1a1816]/95 border-l-amber-600'
                  : 'bg-[#101520]/95 border-l-accent/70'
        ]"
      >
        <!-- Rank Badge -->
        <div class="col-span-2 flex items-center justify-center">
          <span
            :class="[
              'inline-flex h-5 min-w-[26px] items-center justify-center rounded text-[10px] font-mono font-black tabular-nums',
              row.is_eliminated
                ? 'bg-zinc-900 text-zinc-500'
                : row.rank === 1
                  ? 'bg-amber-400 text-slate-950'
                  : row.rank === 2
                    ? 'bg-slate-200 text-slate-950'
                    : row.rank === 3
                      ? 'bg-amber-600 text-white'
                      : 'bg-[#1b2232] text-zinc-200'
            ]"
          >
            {{ row.rank }}
          </span>
        </div>

        <!-- Team -->
        <div class="col-span-5 flex items-center gap-1.5 min-w-0 pr-1">
          <img
            v-if="row.team_logo"
            :src="row.team_logo"
            :alt="row.team_short_name"
            class="h-4 w-4 rounded object-cover shrink-0 bg-elevated"
          />
          <span
            v-else
            :class="[
              'inline-flex h-4 min-w-[28px] items-center justify-center rounded px-1 text-[8px] font-mono font-black shrink-0',
              row.is_eliminated
                ? 'bg-zinc-800 text-zinc-500'
                : row.rank === 1
                  ? 'bg-amber-400/20 text-amber-300 border border-amber-400/40'
                  : 'bg-[#1d2536] text-zinc-200'
            ]"
          >
            {{ row.team_short_name }}
          </span>
          <span
            :class="[
              'truncate text-[11px] font-bold uppercase tracking-tight',
              row.is_eliminated ? 'text-zinc-500 line-through' : 'text-white'
            ]"
          >
            {{ row.team_name }}
          </span>
        </div>

        <!-- Alive Diamond / Bar Pips -->
        <div class="col-span-2 flex items-center justify-center">
          <span
            v-if="row.is_eliminated"
            class="rounded bg-zinc-900 px-1.5 py-0.5 text-[8px] font-mono font-black uppercase text-zinc-500"
          >
            OUT
          </span>
          <div v-else class="flex items-center gap-[3px]">
            <span
              v-for="pip in (row.max_players || 4)"
              :key="pip"
              :class="[
                'h-3 w-[4px] rounded-[1px] transition-colors',
                resolvePlayerPipClass(row, pip, {
                  standingClass: row.rank === 1 ? 'bg-amber-400' : 'bg-emerald-400',
                })
              ]"
            ></span>
          </div>
        </div>

        <!-- Kills (Shows chosen/active match kills when viewing Stage/Round/Group/Tournament) -->
        <div class="col-span-1 text-right font-mono text-[11px] font-bold tabular-nums text-zinc-300">
          {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
        </div>

        <!-- Points Chip -->
        <div class="col-span-2 flex justify-end">
          <span
            :class="[
              'min-w-[34px] rounded px-1.5 py-0.5 text-right font-mono text-xs font-black tabular-nums',
              row.is_eliminated
                ? 'text-zinc-500'
                : row.rank === 1
                  ? 'bg-amber-400/15 text-amber-300'
                  : 'bg-white/[0.06] text-white'
            ]"
          >
            {{ row.points }}
          </span>
        </div>
      </div>
    </TransitionGroup>

    <!-- Footer Strip -->
    <div class="bg-[#07090e] border-t border-white/10 px-3.5 py-1.5 flex items-center justify-between text-[9px] font-semibold uppercase tracking-widest text-zinc-500">
      <span>{{ data.game_name || 'BGMI' }} &middot; {{ data.alive_players ?? 0 }} Players Up</span>
      <span>Tourna<span class="text-amber-400">X</span></span>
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
  limit: {
    type: Number,
    default: 16,
  },
});

const rows = computed(() => (props.data?.standings || []).slice(0, props.limit));
</script>

<style scoped>
.pro-rank-move {
  transition: transform 0.35s ease;
}
</style>

