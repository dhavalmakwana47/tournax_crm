<template>
  <OrganizerLayout>
    <template #title>Scrims</template>

    <div class="space-y-5 max-w-7xl mx-auto">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-zinc-100">Scrim Series</h2>
          <p class="text-xs text-zinc-400 mt-1">
            Recurring weekday slots, per-session bookings, and instant standings.
          </p>
        </div>
        <Link
          href="/organizer/scrims/create"
          class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Create Scrim Series</span>
        </Link>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-3">
        <div class="flex flex-wrap items-center gap-1.5">
          <button
            v-for="tab in statusTabs"
            :key="tab.value"
            type="button"
            @click="setStatus(tab.value)"
            :class="[
              'inline-flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer border',
              filters.status === tab.value
                ? 'bg-elevated border-line text-zinc-100'
                : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/50',
            ]"
          >
            <span>{{ tab.label }}</span>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-canvas text-zinc-300 tabular-nums">
              {{ tab.count }}
            </span>
          </button>
        </div>
      </div>

      <div v-if="rows.length === 0" class="bg-surface border border-line rounded-2xl p-10 text-center">
        <p class="text-sm text-zinc-400">No scrim series yet. Create one to schedule recurring slots.</p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <Link
          v-for="item in rows"
          :key="item.id"
          :href="seriesHref(item)"
          :class="[
            'block bg-surface rounded-2xl p-4 transition-colors border',
            pendingCount(item) > 0
              ? 'border-amber-500/50 ring-1 ring-amber-500/20 hover:border-amber-400/70'
              : 'border-line hover:border-accent/40',
          ]"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-semibold text-zinc-100 truncate">{{ item.name }}</h3>
                <span
                  v-if="pendingCount(item) > 0"
                  class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wide px-2 py-0.5 rounded-md bg-amber-500/20 border border-amber-500/40 text-amber-300"
                >
                  <i class="bi bi-inbox-fill text-[9px]"></i>
                  {{ pendingCount(item) }} request{{ pendingCount(item) === 1 ? '' : 's' }}
                </span>
              </div>
              <p class="text-[11px] text-zinc-500 mt-1">{{ item.game?.name || 'Game' }} · {{ item.mode }}</p>
            </div>
            <span
              :class="[
                'text-[10px] uppercase font-bold tracking-wide px-2 py-0.5 rounded-md border shrink-0',
                statusClass(item.status),
              ]"
            >
              {{ item.status }}
            </span>
          </div>
          <div class="mt-3 flex flex-wrap gap-1.5">
            <span
              v-for="day in item.days_of_week || []"
              :key="day"
              class="text-[10px] px-1.5 py-0.5 rounded bg-canvas border border-line text-zinc-400 uppercase"
            >
              {{ day }}
            </span>
          </div>
          <p class="text-[11px] text-zinc-500 mt-3">
            {{ item.slot_templates_count || item.slots?.length || 0 }} slots ·
            {{ item.matches_per_session }} matches / session
            <span v-if="pendingCount(item) > 0" class="text-amber-400 font-semibold">
              · review requests
            </span>
          </p>
        </Link>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';

const props = defineProps({
  series: { type: Object, required: true },
  statusCounts: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({ status: 'all' }) },
});

const rows = computed(() => {
  const data = props.series?.data ?? props.series;
  return Array.isArray(data) ? data : [];
});

const statusTabs = computed(() => [
  { value: 'all', label: 'All', count: props.statusCounts.all ?? 0 },
  { value: 'draft', label: 'Draft', count: props.statusCounts.draft ?? 0 },
  { value: 'active', label: 'Active', count: props.statusCounts.active ?? 0 },
  { value: 'paused', label: 'Paused', count: props.statusCounts.paused ?? 0 },
  { value: 'closed', label: 'Closed', count: props.statusCounts.closed ?? 0 },
]);

function pendingCount(item) {
  return Number(item.pending_requests_count || 0);
}

function seriesHref(item) {
  const base = `/organizer/scrims/${item.id}`;
  return pendingCount(item) > 0 ? `${base}?tab=requests` : base;
}

function setStatus(status) {
  router.get('/organizer/scrims', { status }, { preserveState: true, replace: true });
}

function statusClass(status) {
  return {
    draft: 'bg-zinc-500/10 border-zinc-500/30 text-zinc-300',
    active: 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
    paused: 'bg-amber-500/10 border-amber-500/30 text-amber-300',
    closed: 'bg-red-500/10 border-red-500/30 text-red-300',
  }[status] || 'bg-zinc-500/10 border-zinc-500/30 text-zinc-300';
}
</script>
