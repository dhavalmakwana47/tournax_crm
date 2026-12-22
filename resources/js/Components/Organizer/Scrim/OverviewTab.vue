<template>
  <div class="space-y-4 sm:space-y-5">
    <!-- KPI Strip (2x2 Mobile, 4x1 Desktop) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
      <div class="tx-panel rounded-2xl p-3.5 sm:p-4">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] font-bold tx-subtle uppercase tracking-wider block">Slots Today</span>
            <div class="text-xl sm:text-2xl font-display font-extrabold tabular-nums tx-ink mt-1 leading-none">
              {{ sessions.length }}
            </div>
            <span class="text-[10px] sm:text-[11px] tx-muted mt-1.5 block truncate">{{ filters.date || 'Selected day' }}</span>
          </div>
          <span class="w-8 h-8 rounded-xl bg-blue-600/15 border border-blue-500/25 text-blue-500 flex items-center justify-center shrink-0">
            <i class="bi bi-grid-3x3-gap text-sm"></i>
          </span>
        </div>
      </div>

      <button
        type="button"
        @click="emit('navigate-tab', 'requests')"
        :class="[
          'tx-panel tx-panel-hover rounded-2xl p-3.5 sm:p-4 text-left cursor-pointer transition-all',
          seriesPendingCount > 0 ? 'ring-1 ring-amber-500/45' : '',
        ]"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <span :class="['text-[10px] font-bold uppercase tracking-wider block', seriesPendingCount > 0 ? 'text-amber-500' : 'tx-subtle']">
              Pending Requests
            </span>
            <div :class="['text-xl sm:text-2xl font-display font-extrabold tabular-nums mt-1 leading-none', seriesPendingCount > 0 ? 'text-amber-500' : 'tx-ink']">
              {{ seriesPendingCount }}
            </div>
            <span class="text-[10px] sm:text-[11px] tx-muted mt-1.5 block truncate">
              {{ confirmedCount }} confirmed today
            </span>
          </div>
          <span
            :class="[
              'w-8 h-8 rounded-xl border flex items-center justify-center shrink-0',
              seriesPendingCount > 0
                ? 'bg-amber-500/15 border-amber-500/30 text-amber-500'
                : 'tx-well tx-muted',
            ]"
          >
            <i class="bi bi-inbox text-sm"></i>
          </span>
        </div>
      </button>

      <button
        type="button"
        @click="emit('navigate-tab', 'matches')"
        class="tx-panel tx-panel-hover rounded-2xl p-3.5 sm:p-4 text-left cursor-pointer transition-all"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] font-bold tx-subtle uppercase tracking-wider block">Matches</span>
            <div class="text-xl sm:text-2xl font-display font-extrabold tabular-nums tx-ink mt-1 leading-none">
              {{ matchesCount }}
            </div>
            <span class="text-[10px] sm:text-[11px] tx-muted mt-1.5 block truncate">
              {{ series.matches_per_session }} / session target
            </span>
          </div>
          <span class="w-8 h-8 rounded-xl bg-emerald-500/15 border border-emerald-500/25 text-emerald-500 flex items-center justify-center shrink-0">
            <i class="bi bi-controller text-sm"></i>
          </span>
        </div>
      </button>

      <button
        type="button"
        @click="emit('navigate-tab', 'points')"
        class="tx-panel tx-panel-hover rounded-2xl p-3.5 sm:p-4 text-left cursor-pointer transition-all"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <span class="text-[10px] font-bold tx-subtle uppercase tracking-wider block">Point System</span>
            <div class="text-sm font-display font-extrabold tx-ink truncate mt-1.5">
              {{ series.point_system?.name || 'Default' }}
            </div>
            <span class="text-[10px] sm:text-[11px] text-blue-500 font-semibold mt-1.5 block">Configure scoring →</span>
          </div>
          <span class="w-8 h-8 rounded-xl bg-indigo-500/15 border border-indigo-500/25 text-indigo-500 flex items-center justify-center shrink-0">
            <i class="bi bi-award text-sm"></i>
          </span>
        </div>
      </button>
    </div>

    <!-- Two-column Desktop Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
      <!-- Setup Checklist -->
      <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between gap-2 pb-2 border-b tx-divider">
          <h3 class="text-sm font-display font-bold tx-ink flex items-center gap-2">
            <i class="bi bi-list-check text-blue-500"></i>
            <span>Workspace Checklist</span>
          </h3>
          <span class="text-[11px] font-mono font-bold tx-muted tabular-nums">
            {{ completedStepsCount }}/{{ steps.length }} done
          </span>
        </div>

        <div class="h-1.5 rounded-full tx-elevated overflow-hidden">
          <div
            class="h-full rounded-full bg-gradient-to-r from-blue-500 to-emerald-400 transition-all duration-300"
            :style="{ width: `${Math.round((completedStepsCount / Math.max(1, steps.length)) * 100)}%` }"
          ></div>
        </div>

        <div class="space-y-2 pt-1">
          <button
            v-for="step in steps"
            :key="step.id"
            type="button"
            class="w-full flex items-center justify-between gap-3 p-3 rounded-xl tx-well hover:border-blue-500/40 text-left cursor-pointer transition-colors"
            @click="emit('navigate-tab', step.tab)"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <span
                :class="[
                  'w-5 h-5 rounded-full flex items-center justify-center shrink-0 text-[10px] border',
                  step.done
                    ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-500'
                    : 'tx-elevated tx-subtle',
                ]"
              >
                <i :class="['bi', step.done ? 'bi-check-lg' : 'bi-arrow-right-short']"></i>
              </span>
              <div class="min-w-0">
                <p class="text-xs font-bold tx-ink truncate">{{ step.label }}</p>
                <p class="text-[10px] sm:text-[11px] tx-muted mt-0.5 truncate">{{ step.hint }}</p>
              </div>
            </div>
            <span
              :class="[
                'text-[10px] font-bold uppercase px-2 py-0.5 rounded-full border shrink-0',
                step.done
                  ? 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500'
                  : 'tx-elevated tx-subtle',
              ]"
            >
              {{ step.done ? 'Done' : 'Open' }}
            </span>
          </button>
        </div>
      </section>

      <!-- Series Snapshot -->
      <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="pb-2 border-b tx-divider">
          <h3 class="text-sm font-display font-bold tx-ink flex items-center gap-2">
            <i class="bi bi-info-circle text-blue-500"></i>
            <span>Series Snapshot</span>
          </h3>
        </div>

        <div class="space-y-2 text-xs">
          <div v-if="series.description" class="p-3 rounded-xl tx-well space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block">Public Description</span>
            <p class="tx-ink leading-relaxed whitespace-pre-wrap break-words">{{ series.description }}</p>
          </div>
          <div v-else class="p-3 rounded-xl border border-dashed tx-divider tx-well space-y-1">
            <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block">Public Description</span>
            <p class="tx-muted">Not set — add one in Settings so players see it on the public page.</p>
            <button
              type="button"
              class="text-[11px] font-bold text-blue-500 hover:underline cursor-pointer"
              @click="emit('navigate-tab', 'settings')"
            >
              Open Settings →
            </button>
          </div>

          <div class="flex justify-between gap-2 p-3 rounded-xl tx-well">
            <span class="tx-muted">Game</span>
            <span class="tx-ink font-bold">{{ series.game?.name || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 rounded-xl tx-well">
            <span class="tx-muted">Schedule Window</span>
            <span class="tx-ink font-bold font-mono text-[11px]">{{ series.start_date || '—' }} → {{ series.end_date || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 rounded-xl tx-well">
            <span class="tx-muted">Active Days</span>
            <span class="tx-ink font-bold uppercase font-mono text-[11px]">{{ (series.days_of_week || []).join(', ') || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 rounded-xl tx-well">
            <span class="tx-muted">Time Slots</span>
            <span class="tx-ink font-bold font-mono">{{ (series.slots || []).length }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 rounded-xl tx-well">
            <span class="tx-muted">Auto-confirm</span>
            <span
              :class="[
                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border',
                series.auto_confirm_bookings
                  ? 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500'
                  : 'tx-elevated tx-muted',
              ]"
            >
              {{ series.auto_confirm_bookings ? 'Enabled' : 'Manual' }}
            </span>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  pendingRequestsCount: { type: Number, default: 0 },
});

const emit = defineEmits(['navigate-tab']);

const confirmedCount = computed(() =>
  props.sessions.reduce((n, s) => n + (s.confirmed_count || 0), 0),
);
const seriesPendingCount = computed(() => props.pendingRequestsCount);
const matchesCount = computed(() =>
  props.sessions.reduce((n, s) => n + (s.matches?.length || 0), 0),
);

const steps = computed(() => [
  {
    id: 'settings',
    tab: 'settings',
    label: 'Configure series',
    hint: 'Mode, slots, days, point system',
    done: (props.series.slots || []).length > 0 && (props.series.days_of_week || []).length > 0,
  },
  {
    id: 'points',
    tab: 'points',
    label: 'Configure point systems',
    hint: 'Kill points, placement table, session overrides',
    done: !!props.series.points_system_id || !!props.series.point_system,
  },
  {
    id: 'sessions',
    tab: 'sessions',
    label: 'Generate & configure slots',
    hint: 'Create match shells and assign lobby lineup',
    done: props.sessions.some((s) => (s.matches || []).length > 0),
  },
  {
    id: 'requests',
    tab: 'requests',
    label: 'Review participation requests',
    hint: seriesPendingCount.value > 0
      ? `${seriesPendingCount.value} pending booking(s) need approval`
      : 'Approve or reject player bookings',
    done: seriesPendingCount.value === 0,
  },
  {
    id: 'squads',
    tab: 'squads',
    label: 'Register squads & rosters',
    hint: 'Manual registration and player lists',
    done: confirmedCount.value > 0,
  },
  {
    id: 'matches',
    tab: 'matches',
    label: 'Configure matches',
    hint: 'Maps, room codes, publish credentials',
    done: matchesCount.value > 0,
  },
  {
    id: 'standings',
    tab: 'standings',
    label: 'Review standings',
    hint: 'Session points after results',
    done: props.sessions.some((s) => (s.standings || []).length > 0),
  },
]);

const completedStepsCount = computed(() => steps.value.filter((s) => s.done).length);
</script>
