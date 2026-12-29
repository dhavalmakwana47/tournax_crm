<template>
  <div class="space-y-4 sm:space-y-5">
    <!-- Mode & Date Toolbar -->
    <div class="tx-panel rounded-xl sm:rounded-2xl p-2.5 sm:p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
      <div class="grid grid-cols-2 sm:inline-flex items-center gap-1 p-1 rounded-xl tx-well w-full sm:w-auto sm:self-start">
        <button
          type="button"
          class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
          :class="viewMode === 'series' ? 'tx-gold-btn-flat shadow-sm' : 'tx-muted hover:tx-ink'"
          @click="viewMode = 'series'"
        >
          <i class="bi bi-trophy"></i>
          <span>Series ({{ cumulativeRows.length }})</span>
        </button>
        <button
          type="button"
          class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
          :class="viewMode === 'slots' ? 'tx-gold-btn-flat shadow-sm' : 'tx-muted hover:tx-ink'"
          @click="viewMode = 'slots'"
        >
          <i class="bi bi-grid-3x3-gap"></i>
          <span>Per-Lobby ({{ sessions.length }})</span>
        </button>
      </div>

      <div v-if="viewMode === 'slots'" class="flex items-center justify-between gap-2.5">
        <ScrimDateNav :date="filters.date" label="Lobby date" @change="emit('change-date', $event)" />
        <span class="hidden sm:inline text-[11px] tx-subtle shrink-0">Lobby standings after results</span>
      </div>

      <div v-else class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
        <button
          v-for="opt in periodOptions"
          :key="opt.id"
          type="button"
          class="px-3 py-1.5 rounded-full text-[11px] font-bold border transition-all cursor-pointer whitespace-nowrap shrink-0"
          :class="activePeriod === opt.id
            ? 'tx-gold-btn-flat border border-gold/60 shadow-sm'
            : 'tx-well tx-muted hover:tx-ink'"
          @click="selectPeriod(opt.id)"
        >
          {{ opt.label }}
        </button>
        <button
          type="button"
          :disabled="cumulativeRows.length === 0"
          class="px-3 py-1.5 rounded-full text-[11px] font-bold tx-gold-btn-flat disabled:opacity-45 transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-1.5"
          @click="openSeriesPoster"
        >
          <i class="bi bi-image"></i>
          <span>Download Poster</span>
        </button>
      </div>
    </div>

    <!-- Cumulative Series-Wide Standings -->
    <template v-if="viewMode === 'series'">
      <!-- Top 3 Podium Strip -->
      <div v-if="podiumRows.length > 0" class="grid grid-cols-3 gap-2 sm:gap-3">
        <div
          v-for="row in podiumRows"
          :key="`pod-${row.team_id}`"
          class="tx-panel rounded-2xl p-2.5 sm:p-4 relative overflow-hidden flex flex-col sm:flex-row sm:items-center justify-between gap-2"
        >
          <span
            aria-hidden="true"
            :class="[
              'absolute inset-x-0 top-0 h-[3px]',
              row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
            ]"
          ></span>
          <div class="flex items-center gap-2 min-w-0 pt-0.5">
            <span
              :class="[
                'w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center font-mono text-[11px] font-black shrink-0',
                row.rank === 1 ? 'bg-amber-400 text-slate-950' : (row.rank === 2 ? 'bg-slate-200 text-slate-950' : 'bg-amber-700 text-white'),
              ]"
            >
              {{ row.rank }}
            </span>
            <div class="min-w-0">
              <p class="text-[11px] sm:text-xs font-bold tx-ink truncate">{{ row.team_name }}</p>
              <p class="text-[9px] sm:text-[10px] font-mono tx-muted truncate">{{ row.wins }}W · {{ row.kills }}K</p>
            </div>
          </div>
          <div class="text-right shrink-0 border-t sm:border-t-0 tx-divider pt-1 sm:pt-0">
            <p :class="['text-sm sm:text-lg font-mono font-black leading-none', row.rank === 1 ? 'text-amber-500' : 'tx-ink']">
              {{ row.points }}
            </p>
            <p class="text-[9px] uppercase tracking-wider tx-subtle mt-0.5">PTS</p>
          </div>
        </div>
      </div>

      <div class="tx-panel rounded-2xl overflow-hidden">
        <div class="p-4 sm:px-5 border-b tx-divider flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
          <div>
            <h3 class="text-sm font-display font-bold tx-ink flex items-center gap-2">
              <i class="bi bi-bar-chart-line text-gold-light"></i>
              <span>Cumulative Series Standings</span>
            </h3>
            <p class="text-[11px] tx-muted mt-0.5">
              Aggregated across all scored scrim matches
              <template v-if="seriesStandings.from_date && seriesStandings.to_date">
                ({{ seriesStandings.from_date }} → {{ seriesStandings.to_date }})
              </template>
              <template v-else>(All dates)</template>
            </p>
          </div>

          <div v-if="activePeriod === 'custom'" class="flex flex-wrap items-center gap-2 text-xs">
            <input v-model="customFrom" type="date" class="rounded-lg tx-well px-2.5 py-1.5 text-xs font-mono tx-ink" />
            <span class="tx-subtle">to</span>
            <input v-model="customTo" type="date" class="rounded-lg tx-well px-2.5 py-1.5 text-xs font-mono tx-ink" />
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg tx-gold-btn-flat text-xs font-bold cursor-pointer"
              @click="applyCustomRange"
            >
              Apply
            </button>
          </div>
        </div>

        <div v-if="cumulativeRows.length === 0" class="p-8 text-center text-xs tx-muted">
          No match results recorded in this date window yet.
        </div>

        <template v-else>
          <!-- Mobile Stacked Cards -->
          <div class="md:hidden divide-y tx-divider">
            <div
              v-for="row in cumulativeRows"
              :key="`mob-lb-${row.team_id}`"
              class="p-3.5 flex items-center justify-between gap-3 relative"
            >
              <span
                v-if="row.rank <= 3"
                aria-hidden="true"
                :class="[
                  'absolute left-0 top-0 bottom-0 w-[3px]',
                  row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
                ]"
              ></span>
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="text-xs font-mono font-black tx-subtle w-6 text-center">#{{ row.rank }}</span>
                <div class="min-w-0">
                  <p class="text-xs font-bold tx-ink truncate">{{ row.team_name }}</p>
                  <p class="text-[10px] font-mono tx-muted mt-0.5">
                    {{ row.matches }}M · {{ row.wins }}W · {{ row.kills }}K · {{ row.placement_points }}Plc
                  </p>
                </div>
              </div>
              <span class="text-sm font-mono font-black tx-ink tabular-nums shrink-0">{{ row.points }}</span>
            </div>
          </div>

          <!-- Desktop Operations Table -->
          <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="tx-well border-x-0 border-t-0 text-[10px] font-bold uppercase tracking-wider tx-subtle">
                  <th class="py-3 px-4 w-12">#</th>
                  <th class="py-3 px-3">Squad</th>
                  <th class="py-3 px-3 text-right">Lobbies</th>
                  <th class="py-3 px-3 text-right">Matches</th>
                  <th class="py-3 px-3 text-right">WWCD</th>
                  <th class="py-3 px-3 text-right">Kills</th>
                  <th class="py-3 px-3 text-right">Place Pts</th>
                  <th class="py-3 px-3 text-right">Kill Pts</th>
                  <th class="py-3 px-4 text-right tx-ink">Total Pts</th>
                </tr>
              </thead>
              <tbody class="divide-y tx-divider">
                <tr
                  v-for="row in cumulativeRows"
                  :key="row.team_id"
                  class="hover:bg-[var(--tx-elevated)]/60 transition-colors"
                >
                  <td class="relative py-3 px-4 font-mono font-black tx-subtle">
                    <span
                      v-if="row.rank <= 3"
                      aria-hidden="true"
                      :class="[
                        'absolute left-0 top-0 bottom-0 w-[3px]',
                        row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
                      ]"
                    ></span>
                    #{{ row.rank }}
                  </td>
                  <td class="py-3 px-3">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="font-bold tx-ink truncate">{{ row.team_name }}</span>
                      <span v-if="row.short_name" class="px-1.5 py-0.5 rounded tx-well text-[10px] font-mono tx-muted">
                        {{ row.short_name }}
                      </span>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-right font-mono tx-muted tabular-nums">{{ row.sessions_played }}</td>
                  <td class="py-3 px-3 text-right font-mono tx-muted tabular-nums">{{ row.matches }}</td>
                  <td class="py-3 px-3 text-right font-mono text-amber-500 font-bold tabular-nums">{{ row.wins }}</td>
                  <td class="py-3 px-3 text-right font-mono tx-ink tabular-nums">{{ row.kills }}</td>
                  <td class="py-3 px-3 text-right font-mono tx-muted tabular-nums">{{ row.placement_points }}</td>
                  <td class="py-3 px-3 text-right font-mono tx-muted tabular-nums">{{ row.kill_points }}</td>
                  <td class="py-3 px-4 text-right font-mono text-sm font-black tx-ink tabular-nums">{{ row.points }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </div>
    </template>

    <!-- Per-Date / Per-Lobby Standings (single selected lobby at a time) -->
    <template v-else>
      <div v-if="sessions.length === 0" class="tx-panel rounded-2xl p-6 text-center text-sm tx-muted">
        No lobbies for this date.
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 items-start">
        <!-- Mobile: compact horizontal scrollable lobby strip | Desktop: tight vertical sidebar -->
        <div class="lg:col-span-3 space-y-1.5 min-w-0">
          <p class="hidden lg:block text-[10px] font-bold tx-subtle uppercase tracking-wider px-1">
            Lobbies ({{ sessions.length }})
          </p>
          <div class="flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0">
            <button
              v-for="session in sessions"
              :key="session.id"
              type="button"
              class="shrink-0 lg:shrink lg:w-full text-left rounded-xl border px-3 py-2 lg:py-2.5 transition-all cursor-pointer"
              :class="selectedSessionId === session.id
                ? 'bg-gold/15 border-gold/60 shadow-sm'
                : 'tx-panel hover:border-gold/35'"
              @click="selectedSessionId = session.id"
            >
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold tx-ink whitespace-nowrap lg:truncate">{{ session.slot?.label || 'Lobby' }}</h3>
                <span
                  class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded-full shrink-0"
                  :class="selectedSessionId === session.id
                    ? 'tx-gold-btn-flat'
                    : 'tx-well tx-muted'"
                >
                  {{ session.standings?.length || 0 }}
                </span>
              </div>
              <p class="hidden lg:flex items-center justify-between gap-2 text-[10px] tx-subtle mt-1">
                <span>{{ session.standings?.length || 0 }} ranked</span>
                <span class="uppercase font-semibold">{{ session.status }}</span>
              </p>
            </button>
          </div>
        </div>

        <!-- Selected Lobby Standings -->
        <div class="lg:col-span-9 min-w-0">
          <div v-if="!selectedSession" class="tx-panel border-dashed rounded-2xl p-6 text-center text-xs tx-subtle">
            Select a lobby to view its standings.
          </div>

          <div v-else class="tx-panel rounded-2xl overflow-hidden">
            <div class="p-3.5 sm:px-5 border-b tx-divider flex items-center justify-between gap-2">
              <div class="min-w-0">
                <h3 class="text-sm font-display font-bold tx-ink truncate">{{ selectedSession.slot?.label || 'Lobby' }}</h3>
                <p class="text-[11px] tx-muted mt-0.5">
                  {{ selectedSession.standings?.length || 0 }} ranked · {{ selectedSession.status }}
                </p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <button
                  v-if="selectedSession.standings?.length"
                  type="button"
                  class="px-2.5 py-1 rounded-lg tx-gold-btn-flat text-[11px] font-semibold cursor-pointer flex items-center gap-1"
                  @click="openLobbyPoster"
                >
                  <i class="bi bi-image"></i>
                  <span class="hidden sm:inline">Poster</span>
                </button>
                <span class="px-2 py-0.5 rounded-full tx-well text-[10px] font-mono tx-muted uppercase shrink-0">
                  {{ selectedSession.status }}
                </span>
              </div>
            </div>

            <div v-if="!(selectedSession.standings?.length)" class="p-8 text-center text-xs tx-muted">
              Standings appear after match results are entered for this lobby.
            </div>

            <div v-else class="divide-y tx-divider">
              <div
                v-for="row in selectedSession.standings"
                :key="row.rank + '-' + row.team?.id"
                class="relative flex items-center justify-between gap-3 px-4 py-3 hover:bg-[var(--tx-elevated)]/50 transition-colors"
              >
                <span
                  v-if="row.rank <= 3"
                  aria-hidden="true"
                  :class="[
                    'absolute left-0 top-0 bottom-0 w-[3px]',
                    row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
                  ]"
                ></span>
                <div class="flex items-center gap-3 min-w-0">
                  <span
                    :class="[
                      'text-xs font-mono font-black tabular-nums w-7 text-center shrink-0',
                      row.rank === 1 ? 'text-amber-500' : 'tx-subtle',
                    ]"
                  >
                    #{{ row.rank }}
                  </span>
                  <span class="text-xs sm:text-sm font-bold tx-ink truncate">{{ row.team?.name }}</span>
                </div>
                <div class="flex items-center gap-3 shrink-0 font-mono text-xs tabular-nums">
                  <span class="tx-muted">{{ row.kills }} kills</span>
                  <span class="font-black tx-ink text-sm">{{ row.points }} <span class="text-[10px] font-semibold tx-subtle">pts</span></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <TemplatePosterModal
      :show="showPosterModal"
      category-type="leaderboard"
      :rows="posterRows"
      :default-tournament-name="seriesName || 'Scrim Standings'"
      :default-group-name="posterGroupLabel"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  sessions: { type: Array, default: () => [] },
  seriesName: { type: String, default: '' },
  seriesStandings: {
    type: Object,
    default: () => ({ period: 'all', from_date: null, to_date: null, rows: [] }),
  },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['change-date', 'change-standings-period']);

const viewMode = ref('series');
const selectedSessionId = ref(props.sessions[0]?.id || null);
const customFrom = ref(props.seriesStandings?.from_date || '');
const customTo = ref(props.seriesStandings?.to_date || '');
const showPosterModal = ref(false);
const posterMode = ref('series');

const selectedSession = computed(() =>
  props.sessions.find((s) => s.id === selectedSessionId.value) || null,
);

watch(() => props.sessions, (sessions) => {
  if (!selectedSessionId.value || !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = sessions[0]?.id || null;
  }
}, { immediate: true, deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = props.sessions[0]?.id || null;
});

const periodOptions = [
  { id: 'all', label: 'All Time' },
  { id: '7d', label: 'Last 7 Days' },
  { id: '30d', label: 'Last 30 Days' },
  { id: 'custom', label: 'Custom Range' },
];

const activePeriod = computed(() => props.seriesStandings?.period || 'all');
const cumulativeRows = computed(() => props.seriesStandings?.rows || []);
const podiumRows = computed(() => cumulativeRows.value.slice(0, 3));

const posterRows = computed(() => {
  const source = posterMode.value === 'lobby'
    ? (selectedSession.value?.standings || [])
    : cumulativeRows.value;

  return source.map((r, idx) => ({
    rank: r.rank ?? idx + 1,
    team_name: r.team_name || r.team?.name || '',
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    kill_points: r.kill_points ?? r.kills ?? 0,
    points: r.points ?? 0,
  }));
});

const posterGroupLabel = computed(() => {
  if (posterMode.value === 'lobby') {
    return selectedSession.value?.slot?.label || 'Lobby Standings';
  }
  const opt = periodOptions.find((o) => o.id === activePeriod.value);
  return opt ? `Series - ${opt.label}` : 'Overall Standings';
});

const posterFilenamePrefix = computed(() =>
  `${props.seriesName || 'scrim'}-${posterGroupLabel.value}-standings`,
);

function openSeriesPoster() {
  posterMode.value = 'series';
  showPosterModal.value = true;
}

function openLobbyPoster() {
  posterMode.value = 'lobby';
  showPosterModal.value = true;
}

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
