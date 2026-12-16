<template>
  <div class="space-y-4">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Slots today</span>
        <div class="text-xl font-black text-white">{{ sessions.length }}</div>
        <span class="text-[10px] text-zinc-400">{{ filters.date || 'Selected day' }}</span>
      </div>
      <button
        type="button"
        class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 text-left cursor-pointer hover:border-amber-500/40 transition-colors"
        @click="emit('navigate-tab', 'requests')"
      >
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Pending requests</span>
        <div class="text-xl font-black" :class="seriesPendingCount > 0 ? 'text-amber-300' : 'text-white'">
          {{ seriesPendingCount }}
        </div>
        <span class="text-[10px] text-zinc-400">{{ confirmedCount }} confirmed today · open Requests</span>
      </button>
      <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Matches</span>
        <div class="text-xl font-black text-white">{{ matchesCount }}</div>
        <span class="text-[10px] text-zinc-400">{{ series.matches_per_session }} / session target</span>
      </div>
      <button
        type="button"
        class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 text-left cursor-pointer hover:border-accent/40 transition-colors"
        @click="emit('navigate-tab', 'points')"
      >
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Point system</span>
        <div class="text-sm font-black text-zinc-100 truncate">{{ series.point_system?.name || 'Default' }}</div>
        <span class="text-[10px] text-accent font-semibold">Configure scoring →</span>
      </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-list-check text-zinc-300"></i>
          Workspace checklist
        </h3>
        <button
          v-for="step in steps"
          :key="step.id"
          type="button"
          class="w-full flex items-center justify-between gap-3 p-3 rounded-xl bg-canvas border border-line text-left cursor-pointer hover:border-accent/40 transition-colors"
          @click="emit('navigate-tab', step.tab)"
        >
          <div class="min-w-0">
            <p class="text-xs font-bold text-zinc-200">{{ step.label }}</p>
            <p class="text-[10px] text-zinc-500 mt-0.5">{{ step.hint }}</p>
          </div>
          <span
            :class="[
              'text-[10px] font-black uppercase px-2 py-0.5 rounded-md border shrink-0',
              step.done ? 'border-emerald-500/40 text-emerald-400' : 'border-line text-zinc-500',
            ]"
          >
            {{ step.done ? 'Done' : 'Open' }}
          </span>
        </button>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-info-circle text-zinc-300"></i>
          Series snapshot
        </h3>
        <div class="space-y-2 text-xs">
          <div
            v-if="series.description"
            class="p-3 bg-canvas border border-line rounded-xl space-y-1"
          >
            <span class="text-zinc-400 block">Public description</span>
            <p class="text-zinc-200 leading-relaxed whitespace-pre-wrap break-words">{{ series.description }}</p>
          </div>
          <div
            v-else
            class="p-3 bg-canvas border border-dashed border-line rounded-xl space-y-1"
          >
            <span class="text-zinc-400 block">Public description</span>
            <p class="text-zinc-500">Not set — add one in Settings so players see it on the public page.</p>
            <button
              type="button"
              class="text-[11px] font-bold text-accent hover:text-accent-hover cursor-pointer"
              @click="emit('navigate-tab', 'settings')"
            >
              Open Settings →
            </button>
          </div>
          <div class="flex justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Game</span>
            <span class="text-zinc-200 font-bold">{{ series.game?.name || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Schedule window</span>
            <span class="text-zinc-200 font-bold">{{ series.start_date || '—' }} → {{ series.end_date || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Days</span>
            <span class="text-zinc-200 font-bold uppercase">{{ (series.days_of_week || []).join(', ') || '—' }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Time slots</span>
            <span class="text-zinc-200 font-bold">{{ (series.slots || []).length }}</span>
          </div>
          <div class="flex justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Auto-confirm</span>
            <span :class="series.auto_confirm_bookings ? 'text-emerald-400 font-bold' : 'text-zinc-500'">
              {{ series.auto_confirm_bookings ? 'On' : 'Off' }}
            </span>
          </div>
        </div>
      </div>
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
</script>
