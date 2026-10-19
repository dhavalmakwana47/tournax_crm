<template>
  <OrganizerLayout>
    <template #title>My Tournaments</template>

    <div class="space-y-8 max-w-7xl mx-auto">
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-black text-white">Championships & Events</h2>
          <p class="text-xs text-slate-400 mt-1">Manage, schedule, and track all tournaments created under your organizer account.</p>
        </div>

        <Link 
          href="/organizer/tournaments/create"
          class="inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-95 text-white text-xs font-bold px-5 py-3 rounded-xl transition-all shadow-lg shadow-orange-500/20 border border-orange-400/20 self-start sm:self-auto cursor-pointer"
        >
          <i class="bi bi-plus-lg text-sm"></i>
          <span>Create Tournament</span>
        </Link>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-4 flex flex-col md:flex-row items-center justify-between gap-4">
        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5 w-full md:w-auto">
          <button 
            type="button"
            v-for="filter in statusFilters"
            :key="filter.value"
            @click="applyStatusFilter(filter.value)"
            :class="[
              'px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer',
              activeFilter === filter.value
                ? 'bg-orange-500 text-white shadow-md shadow-orange-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/50'
            ]"
          >
            {{ filter.label }}
          </button>
        </div>

        <!-- Search Input -->
        <div class="relative w-full md:w-72">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
          <input 
            type="text" 
            v-model="searchQuery"
            placeholder="Search tournaments..."
            class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-4 py-2 text-xs text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-700 transition-colors"
          />
        </div>
      </div>

      <!-- Tournaments Grid -->
      <div v-if="filteredTournaments.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div 
          v-for="t in filteredTournaments" 
          :key="t.id"
          class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 hover:border-slate-700/80 transition-all flex flex-col justify-between group relative overflow-hidden shadow-xl"
        >
          <!-- Top Badges & Status -->
          <div>
            <div class="flex items-center justify-between mb-4">
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-orange-500/10 border border-orange-500/20 text-orange-400 flex items-center gap-1.5">
                <i class="bi bi-controller"></i>
                {{ formatMode(t.mode) }}
              </span>

              <span 
                :class="[
                  'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border flex items-center gap-1.5',
                  t.status === 'live'
                    ? 'bg-emerald-950/50 border-emerald-500/30 text-emerald-400'
                    : t.status === 'published'
                      ? 'bg-cyan-950/50 border-cyan-500/30 text-cyan-400'
                      : t.status === 'completed'
                        ? 'bg-slate-950 border-slate-800 text-slate-400'
                        : 'bg-amber-950/50 border-amber-500/30 text-amber-400'
                ]"
              >
                <span v-if="t.status === 'live'" class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                {{ t.status }}
              </span>
            </div>

            <!-- Title & Format -->
            <h3 class="text-base font-bold text-white mb-1 group-hover:text-orange-400 transition-colors line-clamp-1">
              {{ t.name }}
            </h3>
            <p class="text-xs text-slate-400 mb-4 line-clamp-2 min-h-[32px]">
              {{ t.description || 'No description provided.' }}
            </p>

            <!-- Key Info Box -->
            <div class="space-y-2 p-3 bg-slate-950/40 border border-slate-800/80 rounded-xl mb-6 text-xs">
              <div class="flex items-center justify-between">
                <span class="text-slate-400">Format:</span>
                <span class="font-bold text-slate-200 capitalize">{{ formatType(t.tournament_type) }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-slate-400">Capacity:</span>
                <span class="font-bold text-slate-200">{{ t.max_teams }} Teams ({{ t.max_players_per_team }}/sq)</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-slate-400">Start Date:</span>
                <span class="font-bold text-slate-200">{{ formatDate(t.start_date) }}</span>
              </div>
            </div>
          </div>

          <!-- Bottom Actions -->
          <div class="flex items-center justify-between pt-4 border-t border-slate-800/80">
            <span class="text-[10px] text-slate-400">
              Created {{ formatDate(t.created_at) }}
            </span>

            <div class="flex items-center gap-3">
              <Link 
                :href="`/organizer/tournaments/${t.id}/edit`"
                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-400 hover:text-white transition-colors cursor-pointer"
                title="Edit tournament"
              >
                <i class="bi bi-pencil text-xs"></i>
                <span>Edit</span>
              </Link>
              <span class="text-slate-700">|</span>
              <Link 
                :href="`/organizer/tournaments/${t.id}`"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-orange-400 hover:text-orange-300 transition-colors cursor-pointer"
              >
                <span>Details</span>
                <i class="bi bi-chevron-right text-[10px]"></i>
              </Link>
            </div>
          </div>

        </div>
      </div>

      <!-- Empty State -->
      <div 
        v-else 
        class="bg-slate-900 border border-slate-800/80 rounded-2xl p-16 text-center max-w-xl mx-auto space-y-5"
      >
        <div class="w-16 h-16 rounded-2xl bg-orange-950/40 border border-orange-500/20 text-orange-400 text-3xl flex items-center justify-center mx-auto shadow-lg shadow-orange-500/10">
          <i class="bi bi-trophy"></i>
        </div>

        <div>
          <h3 class="text-lg font-bold text-white mb-1">
            {{ searchQuery ? 'No tournaments match your search' : 'No tournaments created yet' }}
          </h3>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            {{ searchQuery 
              ? `We couldn't find any championships matching "${searchQuery}". Try a different keyword or reset filters.` 
              : 'Get started by creating your very first tournament. Configure stages, groups, and match lobbies.' 
            }}
          </p>
        </div>

        <div class="pt-2">
          <Link 
            v-if="!searchQuery"
            href="/organizer/tournaments/create"
            class="inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold px-6 py-3 rounded-xl transition-all shadow-lg shadow-orange-500/20 border border-orange-400/20 cursor-pointer"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Your First Tournament</span>
          </Link>
          <button 
            v-else 
            type="button" 
            @click="searchQuery = ''; activeFilter = 'all'"
            class="text-xs font-bold text-orange-400 hover:text-orange-300 underline cursor-pointer"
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
    default: () => ({ data: [] })
  },
  currentStatus: {
    type: String,
    default: null
  },
  metadata: {
    type: Object,
    default: () => ({})
  }
});

const searchQuery = ref('');
const activeFilter = ref(props.currentStatus || 'all');

const statusFilters = [
  { label: 'All', value: 'all' },
  { label: 'Draft', value: 'draft' },
  { label: 'Published', value: 'published' },
  { label: 'Live', value: 'live' },
  { label: 'Completed', value: 'completed' },
];

const tournamentList = computed(() => {
  return props.tournaments?.data || [];
});

const filteredTournaments = computed(() => {
  let list = tournamentList.value;

  if (activeFilter.value !== 'all') {
    list = list.filter(t => t.status === activeFilter.value);
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(t => 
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

const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
};

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const formatDate = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (isNaN(d.getTime())) return val;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};
</script>
