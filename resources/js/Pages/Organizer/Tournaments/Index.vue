<template>
  <OrganizerLayout>
    <template #title>My Tournaments</template>

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-zinc-100">Championships & Events</h2>
          <p class="text-xs text-zinc-400 mt-1">Manage, schedule, and track all tournaments under your organizer account.</p>
        </div>

        <Link
          href="/organizer/tournaments/create"
          class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors self-start sm:self-auto cursor-pointer"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Create Tournament</span>
        </Link>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-surface border border-line rounded-2xl p-3.5 flex flex-col md:flex-row items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 w-full md:w-auto">
          <button
            type="button"
            v-for="filter in statusFilters"
            :key="filter.value"
            @click="applyStatusFilter(filter.value)"
            :class="[
              'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer border',
              activeFilter === filter.value
                ? 'bg-elevated border-line text-zinc-100'
                : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/50'
            ]"
          >
            {{ filter.label }}
          </button>
        </div>

        <div class="relative w-full md:w-72">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-xs"></i>
          <input
            type="text"
            v-model="searchQuery"
            placeholder="Search tournaments..."
            class="w-full bg-canvas border border-line rounded-xl pl-9 pr-4 py-2 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent transition-colors"
          />
        </div>
      </div>

      <!-- Tournaments Grid -->
      <div v-if="filteredTournaments.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
          v-for="t in filteredTournaments"
          :key="t.id"
          class="bg-surface border border-line rounded-2xl p-5 hover:border-zinc-700 transition-colors flex flex-col justify-between group"
        >
          <div>
            <div class="flex items-center justify-between gap-2 mb-4">
              <span class="text-[10px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-md bg-elevated border border-line text-zinc-300 flex items-center gap-1.5">
                <i class="bi bi-controller"></i>
                {{ formatMode(t.mode) }}
              </span>

              <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-elevated border border-line">
                <span
                  v-if="updatingId === t.id"
                  class="w-2.5 h-2.5 border-2 border-accent/30 border-t-accent rounded-full animate-spin shrink-0"
                ></span>
                <span
                  v-else
                  :class="[
                    'w-1.5 h-1.5 rounded-full shrink-0',
                    t.status === 'live' ? 'bg-emerald-400' : t.status === 'published' ? 'bg-accent' : t.status === 'completed' ? 'bg-amber-400' : 'bg-zinc-500'
                  ]"
                ></span>
                <select
                  :value="t.status"
                  :disabled="updatingId === t.id"
                  @change="updateStatus(t.id, $event.target.value)"
                  aria-label="Update tournament status"
                  class="bg-transparent text-[10px] font-bold uppercase tracking-wider text-zinc-200 focus:outline-none cursor-pointer disabled:opacity-50"
                >
                  <option value="draft" class="bg-surface text-zinc-100">Draft</option>
                  <option value="published" class="bg-surface text-zinc-100">Published</option>
                  <option value="live" class="bg-surface text-zinc-100">Live</option>
                  <option value="completed" class="bg-surface text-zinc-100">Completed</option>
                </select>
              </div>
            </div>

            <h3 class="text-base font-bold text-zinc-100 mb-1 line-clamp-1">
              {{ t.name }}
            </h3>
            <p class="text-xs text-zinc-400 mb-4 line-clamp-2 min-h-[32px]">
              {{ t.description || 'No description provided.' }}
            </p>

            <div class="space-y-2 p-3 bg-canvas border border-line rounded-xl mb-5 text-xs">
              <div class="flex items-center justify-between">
                <span class="text-zinc-500">Format:</span>
                <span class="font-semibold text-zinc-200 capitalize">{{ formatType(t.tournament_type) }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-zinc-500">Capacity:</span>
                <span class="font-semibold text-zinc-200">{{ t.max_teams }} Teams ({{ t.max_players_per_team }}/sq)</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-zinc-500">Start Date:</span>
                <span class="font-semibold text-zinc-200">{{ formatDate(t.start_date) }}</span>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-3.5 border-t border-line">
            <span class="text-[11px] text-zinc-500">
              Created {{ formatDate(t.created_at) }}
            </span>

            <div class="flex items-center gap-3">
              <Link
                :href="`/organizer/tournaments/${t.id}/edit`"
                class="inline-flex items-center gap-1 text-xs font-medium text-zinc-400 hover:text-zinc-100 transition-colors cursor-pointer"
              >
                <i class="bi bi-pencil text-[11px]"></i>
                <span>Edit</span>
              </Link>
              <span class="text-line">|</span>
              <Link
                :href="`/organizer/tournaments/${t.id}`"
                class="inline-flex items-center gap-1 text-xs font-semibold text-accent hover:underline cursor-pointer"
              >
                <span>Open Hub</span>
                <i class="bi bi-chevron-right text-[10px]"></i>
              </Link>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div
        v-else
        class="bg-surface border border-line rounded-2xl p-8 sm:p-14 text-center max-w-xl mx-auto space-y-4"
      >
        <div class="w-12 h-12 rounded-xl bg-elevated border border-line text-zinc-400 text-2xl flex items-center justify-center mx-auto">
          <i class="bi bi-trophy"></i>
        </div>

        <div>
          <h3 class="text-base font-bold text-zinc-100 mb-1">
            {{ searchQuery ? 'No tournaments match your search' : 'No tournaments created yet' }}
          </h3>
          <p class="text-xs text-zinc-400 max-w-md mx-auto">
            {{
              searchQuery
                ? `We couldn't find any championships matching "${searchQuery}". Try a different keyword or reset filters.`
                : 'Get started by creating your first tournament, then set up stages, lobbies, and squads.'
            }}
          </p>
        </div>

        <div class="pt-1">
          <Link
            v-if="!searchQuery"
            href="/organizer/tournaments/create"
            class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition-colors cursor-pointer"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Your First Tournament</span>
          </Link>
          <button
            v-else
            type="button"
            @click="searchQuery = ''; activeFilter = 'all'"
            class="text-xs font-semibold text-accent hover:underline cursor-pointer"
          >
            Clear Filters
          </button>
        </div>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';

const props = defineProps({
  tournaments: {
    type: Object,
    default: () => ({ data: [] }),
  },
  currentStatus: {
    type: String,
    default: null,
  },
  metadata: {
    type: Object,
    default: () => ({}),
  },
});

const searchQuery = ref('');
const activeFilter = ref(props.currentStatus || 'all');
const updatingId = ref(null);

const statusFilters = [
  { label: 'All', value: 'all' },
  { label: 'Draft', value: 'draft' },
  { label: 'Published', value: 'published' },
  { label: 'Live', value: 'live' },
  { label: 'Completed', value: 'completed' },
];

const tournamentList = computed(() => props.tournaments?.data || []);

const filteredTournaments = computed(() => {
  let list = tournamentList.value;

  if (activeFilter.value !== 'all') {
    list = list.filter((t) => t.status === activeFilter.value);
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(
      (t) =>
        t.name.toLowerCase().includes(q) ||
        (t.description && t.description.toLowerCase().includes(q)) ||
        t.mode.toLowerCase().includes(q)
    );
  }

  return list;
});

const applyStatusFilter = (val) => {
  activeFilter.value = val;
  const statusParam = val === 'all' ? null : val;
  router.get('/organizer/tournaments', { status: statusParam }, {
    preserveState: true,
    replace: true,
  });
};

const updateStatus = (tournamentId, nextStatus) => {
  updatingId.value = tournamentId;
  router.patch(
    `/organizer/tournaments/${tournamentId}/status`,
    { status: nextStatus },
    {
      preserveScroll: true,
      preserveState: true,
      onFinish: () => {
        updatingId.value = null;
      },
    }
  );
};

const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
};

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace('_', ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

const formatDate = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (isNaN(d.getTime())) return val;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};
</script>
