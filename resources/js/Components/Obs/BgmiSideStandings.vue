<template>
  <div class="w-full max-w-[365px] select-none rounded-xl border border-white/15 bg-[#0d1118]/92 shadow-2xl overflow-hidden text-zinc-100 font-sans">
    <!-- Broadcast Top Header -->
    <div class="bg-[#151b26] border-b border-white/10 px-3.5 py-2.5 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="flex items-center gap-1.5">
          <span
            v-if="data.is_live"
            class="inline-flex items-center gap-1 rounded bg-rose-600/90 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-white"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
            LIVE
          </span>
          <span
            v-else
            class="inline-flex items-center rounded bg-accent/25 border border-accent/40 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-zinc-200"
          >
            STANDINGS
          </span>
          <span class="text-[11px] font-black uppercase tracking-wider text-white truncate">
            {{ data.scope_label || 'LIVE STANDINGS' }}
          </span>
        </div>
        <p class="mt-0.5 text-[10px] font-medium uppercase tracking-wider text-zinc-400 truncate">
          {{ data.subtitle || data.tournament_name }}
        </p>
      </div>

      <div class="text-right shrink-0">
        <div class="text-[10px] font-mono font-bold text-emerald-400">
          {{ data.alive_squads ?? 0 }}/{{ data.total_squads ?? 0 }} SQ
        </div>
        <div class="text-[9px] font-mono text-zinc-400">
          {{ data.alive_players ?? 0 }} ALIVE
        </div>
      </div>
    </div>

    <!-- Column Labels -->
    <div class="grid grid-cols-12 items-center bg-[#0a0d13] border-b border-white/10 px-3 py-1.5 text-[9px] font-extrabold uppercase tracking-wider text-zinc-400">
      <div class="col-span-2 text-center">#</div>
      <div class="col-span-5">TEAM</div>
      <div class="col-span-2 text-center">ALIVE</div>
      <div class="col-span-1 text-right">K</div>
      <div class="col-span-2 text-right">PTS</div>
    </div>

    <!-- Empty State -->
    <div v-if="rows.length === 0" class="px-4 py-6 text-center text-[11px] text-zinc-400">
      Waiting for squads...
    </div>

    <!-- Ranked Squad Rows (Fades out eliminated squads per official BGMI broadcast standard) -->
    <TransitionGroup v-else name="bgmi-rank" tag="div" class="divide-y divide-white/[0.06]">
      <div
        v-for="row in rows"
        :key="row.team_id"
        :class="[
          'grid grid-cols-12 items-center px-3 py-1.5 transition-all duration-300',
          row.is_eliminated
            ? 'bg-[#090b10]/80 opacity-40'
            : row.rank === 1
              ? 'bg-[#192338]/95 border-l-2 border-accent'
              : 'bg-[#111620]/95 border-l-2 border-transparent'
        ]"
      >
        <!-- Rank -->
        <div class="col-span-2 flex items-center justify-center">
          <span
            :class="[
              'font-mono text-xs font-black tabular-nums',
              row.is_eliminated
                ? 'text-zinc-500'
                : row.rank === 1
                  ? 'text-amber-400'
                  : row.rank <= 3
                    ? 'text-white'
                    : 'text-zinc-300'
            ]"
          >
            {{ row.rank }}
          </span>
        </div>

        <!-- Team Emblem / Tag / Name -->
        <div class="col-span-5 flex items-center gap-1.5 min-w-0 pr-1">
          <img
            v-if="row.team_logo"
            :src="row.team_logo"
            :alt="row.team_short_name"
            class="h-4 w-4 rounded-sm object-cover shrink-0 bg-elevated"
          />
          <span
            v-else
            :class="[
              'inline-flex h-4 min-w-[26px] items-center justify-center rounded-sm px-1 text-[8px] font-mono font-black tracking-tight shrink-0',
              row.is_eliminated
                ? 'bg-zinc-800 text-zinc-500'
                : row.rank === 1
                  ? 'bg-accent text-white'
                  : 'bg-[#1e2636] text-zinc-200'
            ]"
          >
            {{ row.team_short_name }}
          </span>
          <span
            :class="[
              'truncate text-[11px] font-bold uppercase tracking-tight',
              row.is_eliminated ? 'text-zinc-400 line-through decoration-zinc-600/70' : 'text-white'
            ]"
          >
            {{ row.team_name }}
          </span>
        </div>

        <!-- Official BGMI 4-Bar Alive Status Pips -->
        <div class="col-span-2 flex items-center justify-center">
          <span
            v-if="row.is_eliminated"
            class="text-[9px] font-mono font-bold uppercase tracking-wider text-zinc-500"
          >
            OUT
          </span>
          <div v-else class="flex items-center gap-[3px]" :aria-label="`${row.alive_players} alive`">
            <span
              v-for="pip in (row.max_players || 4)"
              :key="pip"
              :class="[
                'h-3 w-[4px] rounded-[1px] transition-colors',
                resolvePlayerPipClass(row, pip, { standingClass: 'bg-white' })
              ]"
            ></span>
          </div>
        </div>

        <!-- Kills (Shows chosen/active match kills when viewing Stage/Round/Group/Tournament) -->
        <div
          :class="[
            'col-span-1 text-right font-mono text-[11px] font-semibold tabular-nums',
            row.is_eliminated ? 'text-zinc-500' : 'text-zinc-300'
          ]"
        >
          {{ data.has_match_kills ? (row.match_kills ?? 0) : row.kills }}
        </div>

        <!-- Live Total Points -->
        <div
          :class="[
            'col-span-2 text-right font-mono text-xs font-black tabular-nums',
            row.is_eliminated ? 'text-zinc-500' : row.rank === 1 ? 'text-amber-400' : 'text-white'
          ]"
        >
          {{ row.points }}
        </div>
      </div>
    </TransitionGroup>

    <!-- Subtle Footer Brand -->
    <div class="bg-[#0a0d13] border-t border-white/10 px-3 py-1 flex items-center justify-between text-[9px] font-semibold uppercase tracking-widest text-zinc-500">
      <span>{{ data.game_name || 'BGMI' }}</span>
      <span>Tourna<span class="text-accent">X</span> Live</span>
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
.bgmi-rank-move {
  transition: transform 0.35s ease;
}
</style>

