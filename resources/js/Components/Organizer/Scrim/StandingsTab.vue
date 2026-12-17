<template>
  <div class="space-y-5">
    <!-- Mode & Date Toolbar -->
    <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-canvas border border-line self-start">
        <button
          type="button"
          class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
          :class="viewMode === 'series' ? 'bg-accent text-white' : 'text-zinc-400 hover:text-zinc-200'"
          @click="viewMode = 'series'"
        >
          <i class="bi bi-trophy mr-1"></i>
          Series Cumulative ({{ cumulativeRows.length }})
        </button>
        <button
          type="button"
          class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
          :class="viewMode === 'slots' ? 'bg-accent text-white' : 'text-zinc-400 hover:text-zinc-200'"
          @click="viewMode = 'slots'"
        >
          <i class="bi bi-grid-3x3-gap mr-1"></i>
          Per-Slot ({{ sessions.length }})
        </button>
      </div>

      <div v-if="viewMode === 'slots'" class="flex flex-wrap items-center gap-3">
        <ScrimDateNav :date="filters.date" label="Slot date" @change="emit('change-date', $event)" />
        <span class="text-[11px] text-zinc-500">Slot standings after results</span>
      </div>

      <div v-else class="flex flex-wrap items-center gap-1.5">
        <button
          v-for="opt in periodOptions"
          :key="opt.id"
          type="button"
          class="px-3 py-1.5 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer"
          :class="activePeriod === opt.id
            ? 'bg-accent/15 border-accent text-zinc-100'
            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200'"
          @click="selectPeriod(opt.id)"
        >
          {{ opt.label }}
        </button>
      </div>
    </div>

    <!-- Cumulative Series-Wide Standings -->
    <template v-if="viewMode === 'series'">
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-bar-chart-line text-accent"></i>
              <span>Cumulative Series Standings</span>
            </h3>
            <p class="text-[11px] text-zinc-400 mt-0.5">
              Aggregated across all scored scrim matches
              <template v-if="seriesStandings.from_date && seriesStandings.to_date">
                ({{ seriesStandings.from_date }} → {{ seriesStandings.to_date }})
              </template>
              <template v-else>
                (All dates)
              </template>
            </p>
          </div>

          <div v-if="activePeriod === 'custom'" class="flex flex-wrap items-center gap-2 text-xs">
            <input
              v-model="customFrom"
              type="date"
              class="rounded-lg bg-canvas border border-line px-2.5 py-1.5 text-xs text-zinc-100"
            />
            <span class="text-zinc-500">to</span>
            <input
              v-model="customTo"
              type="date"
              class="rounded-lg bg-canvas border border-line px-2.5 py-1.5 text-xs text-zinc-100"
            />
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg bg-accent text-white text-xs font-bold cursor-pointer"
              @click="applyCustomRange"
            >
              Apply
            </button>
          </div>
        </div>

        <div v-if="cumulativeRows.length === 0" class="rounded-xl bg-canvas border border-line px-4 py-8 text-center text-xs text-zinc-500">
          No match results recorded in this date window yet.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-line text-[10px] uppercase tracking-wider text-zinc-500">
                <th class="py-2.5 px-2.5">#</th>
                <th class="py-2.5 px-2.5">Squad</th>
                <th class="py-2.5 px-2.5 text-right">Slots</th>
                <th class="py-2.5 px-2.5 text-right">Matches</th>
                <th class="py-2.5 px-2.5 text-right">WWCD</th>
                <th class="py-2.5 px-2.5 text-right">Kills</th>
                <th class="py-2.5 px-2.5 text-right">Place Pts</th>
                <th class="py-2.5 px-2.5 text-right">Kill Pts</th>
                <th class="py-2.5 px-2.5 text-right text-zinc-200">Total Pts</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line/60">
              <tr
                v-for="row in cumulativeRows"
                :key="row.team_id"
                class="hover:bg-elevated/40 transition-colors"
              >
                <td class="py-2.5 px-2.5 font-mono font-black text-zinc-400">#{{ row.rank }}</td>
                <td class="py-2.5 px-2.5">
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="font-bold text-zinc-100 truncate">{{ row.team_name }}</span>
                    <span v-if="row.short_name" class="px-1.5 py-0.5 rounded bg-canvas border border-line text-[10px] font-mono text-zinc-400">
                      {{ row.short_name }}
                    </span>
                  </div>
                </td>
                <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.sessions_played }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.matches }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono text-amber-300 font-bold">{{ row.wins }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono text-zinc-300">{{ row.kills }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.placement_points }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.kill_points }}</td>
                <td class="py-2.5 px-2.5 text-right font-mono font-black text-white">{{ row.points }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Per-Date / Per-Slot Standings -->
    <template v-else>
      <div v-if="sessions.length === 0" class="bg-surface border border-line rounded-2xl p-6 text-center text-sm text-zinc-400">
        No sessions for this date.
      </div>

      <div
        v-for="session in sessions"
        :key="session.id"
        class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3"
      >
        <div>
          <h3 class="text-sm font-extrabold text-white">{{ session.slot?.label || 'Slot' }}</h3>
          <p class="text-[11px] text-zinc-500 mt-0.5">{{ session.status }} · {{ session.standings?.length || 0 }} ranked</p>
        </div>

        <div v-if="!(session.standings?.length)" class="rounded-xl bg-canvas border border-line px-4 py-6 text-center text-xs text-zinc-500">
          Standings appear after match results are entered for this session.
        </div>

        <div v-else class="space-y-1.5">
          <div
            v-for="row in session.standings"
            :key="row.rank + '-' + row.team?.id"
            class="flex items-center justify-between gap-3 rounded-xl bg-canvas border border-line px-3.5 py-2.5"
          >
            <div class="flex items-center gap-3 min-w-0">
              <span class="text-xs font-black text-zinc-500 tabular-nums w-7">#{{ row.rank }}</span>
              <span class="text-xs font-bold text-zinc-100 truncate">{{ row.team?.name }}</span>
            </div>
            <span class="text-[11px] text-zinc-400 tabular-nums shrink-0">
              {{ row.points }} pts · {{ row.kills }} kills
            </span>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';

const props = defineProps({
  sessions: { type: Array, default: () => [] },
  seriesStandings: {
    type: Object,
    default: () => ({ period: 'all', from_date: null, to_date: null, rows: [] }),
  },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['change-date', 'change-standings-period']);

const viewMode = ref('series');
const customFrom = ref(props.seriesStandings?.from_date || '');
const customTo = ref(props.seriesStandings?.to_date || '');

const periodOptions = [
  { id: 'all', label: 'All Time' },
  { id: '7d', label: 'Last 7 Days' },
  { id: '30d', label: 'Last 30 Days' },
  { id: 'custom', label: 'Custom Range' },
];

const activePeriod = computed(() => props.seriesStandings?.period || 'all');
const cumulativeRows = computed(() => props.seriesStandings?.rows || []);

function selectPeriod(period) {
  if (period === 'custom') {
    emit('change-standings-period', {
      period: 'custom',
      from: customFrom.value || undefined,
      to: customTo.value || undefined,
    });
    return;
  }
  emit('change-standings-period', { period });
}

function applyCustomRange() {
  emit('change-standings-period', {
    period: 'custom',
    from: customFrom.value || undefined,
    to: customTo.value || undefined,
  });
}
</script>
