<template>
  <OrganizerLayout>
    <template #title>Organizer Hub</template>

    <div class="space-y-8">
      <!-- Quick Info Bar / Announcement -->
      <div class="bg-gradient-to-r from-orange-500/10 to-transparent border border-orange-500/20 rounded-2xl p-6 relative overflow-hidden">
        <div class="max-w-xl z-10 relative">
          <h3 class="text-lg font-bold text-white mb-1">Host your next Championship</h3>
          <p class="text-sm text-slate-300">Set up leagues, qualifiers, knockout brackets, or Swiss events in under 5 minutes. Invite teams, assign group stages, and manage matches.</p>
          <div class="mt-4 flex gap-3">
            <Link 
              href="/organizer/tournaments/create"
              class="bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all cursor-pointer shadow-lg shadow-orange-500/10 flex items-center gap-1.5"
            >
              <i class="bi bi-plus-lg"></i>
              <span>Create Tournament</span>
            </Link>
            <Link 
              href="/organizer/tournaments"
              class="bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:bg-slate-800/50 text-xs font-bold px-4 py-2.5 rounded-xl transition-all cursor-pointer"
            >
              View Tournaments
            </Link>
          </div>
        </div>
        <i class="bi bi-trophy-fill absolute right-8 top-1/2 -translate-y-1/2 text-orange-500/10 text-8xl pointer-events-none"></i>
      </div>

      <!-- Stats Widgets -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="stat in displayStats" :key="stat.label" class="bg-slate-900 border border-slate-800/80 rounded-2xl p-5 hover:border-slate-700/80 transition-all group">
          <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ stat.label }}</span>
            <div :class="['w-9 h-9 rounded-xl flex items-center justify-center text-lg transition-transform group-hover:scale-105', stat.iconBg, stat.iconColor]">
              <i :class="['bi', stat.icon]"></i>
            </div>
          </div>
          <div class="text-2xl font-black text-white mb-1">{{ stat.value }}</div>
          <div class="text-[11px] text-slate-400 font-medium flex items-center gap-1">
            <i class="bi bi-arrow-up-short text-emerald-500 text-sm"></i>
            <span class="text-emerald-500 font-bold">{{ stat.delta }}</span> from last month
          </div>
        </div>
      </div>

      <!-- Main Layout Body (Left side list, Right side quick actions) -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left Side: Tournaments Table/List -->
        <div class="lg:col-span-2 bg-slate-900 border border-slate-800/80 rounded-2xl p-6">
          <div class="flex items-center justify-between mb-6">
            <h4 class="font-extrabold text-white">Recent Tournaments</h4>
            <Link href="/organizer/tournaments" class="text-xs font-bold text-orange-500 hover:text-orange-400 transition-colors">
              View All
            </Link>
          </div>

          <!-- Dynamic tournaments list -->
          <div v-if="recentTournaments.length > 0" class="space-y-4">
            <div 
              v-for="t in recentTournaments" 
              :key="t.id" 
              class="flex items-center justify-between p-4 bg-slate-950/40 border border-slate-800 rounded-xl hover:border-slate-700/60 transition-all"
            >
              <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-slate-900 border border-slate-800 rounded-xl flex items-center justify-center text-lg text-orange-500">
                  <i class="bi bi-controller"></i>
                </div>
                <div>
                  <h5 class="text-sm font-bold text-white">{{ t.name }}</h5>
                  <p class="text-xs text-slate-400 capitalize">{{ t.mode }} &middot; {{ formatType(t.tournament_type) }}</p>
                </div>
              </div>
              
              <div class="flex items-center gap-4">
                <div class="text-right">
                  <span 
                    :class="[
                      'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border',
                      t.status === 'live' 
                        ? 'bg-emerald-950/50 border-emerald-500/20 text-emerald-400' 
                        : t.status === 'completed'
                          ? 'bg-slate-950 border-slate-800 text-slate-400'
                          : 'bg-amber-950/50 border-amber-500/20 text-amber-400'
                    ]"
                  >
                    {{ t.status }}
                  </span>
                  <p class="text-[10px] text-slate-500 mt-1 font-semibold">{{ t.max_teams }} slots</p>
                </div>
                <div class="flex items-center gap-1.5">
                  <Link 
                    :href="`/organizer/tournaments/${t.id}/edit`"
                    class="p-2 text-slate-400 hover:text-white bg-slate-900 border border-slate-800 rounded-lg hover:border-slate-700 transition-all cursor-pointer"
                    title="Edit Tournament"
                  >
                    <i class="bi bi-pencil text-xs"></i>
                  </Link>
                  <Link 
                    :href="`/organizer/tournaments/${t.id}`"
                    class="p-2 text-slate-400 hover:text-white bg-slate-900 border border-slate-800 rounded-lg hover:border-slate-700 transition-all cursor-pointer"
                    title="Manage Details"
                  >
                    <i class="bi bi-gear-fill text-xs"></i>
                  </Link>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty fallback -->
          <div v-else class="text-center py-10 bg-slate-950/30 rounded-xl border border-slate-800/60 p-6 space-y-3">
            <i class="bi bi-trophy text-3xl text-slate-600 block"></i>
            <p class="text-xs text-slate-400">No tournaments created yet.</p>
            <Link 
              href="/organizer/tournaments/create"
              class="inline-flex items-center gap-1.5 text-xs font-bold text-orange-400 hover:text-orange-300"
            >
              <i class="bi bi-plus-lg"></i> Create your first tournament
            </Link>
          </div>
        </div>

        <!-- Right Side: Platform Actions / Reminders -->
        <div class="space-y-6">
          <!-- Pending Approvals -->
          <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6">
            <h4 class="font-extrabold text-white mb-4">Pending Registrations</h4>
            <div class="space-y-3">
              <div v-for="app in approvals" :key="app.team" class="p-3 bg-slate-950/30 border border-slate-800/80 rounded-xl flex items-center justify-between">
                <div>
                  <p class="text-xs font-bold text-white">{{ app.team }}</p>
                  <p class="text-[10px] text-slate-400">wants to join: {{ app.tournament }}</p>
                </div>
                <div class="flex gap-1.5">
                  <button class="w-6 h-6 rounded-md bg-emerald-500/10 hover:bg-emerald-500 text-emerald-400 hover:text-slate-950 border border-emerald-500/20 flex items-center justify-center transition-all cursor-pointer">
                    <i class="bi bi-check text-sm"></i>
                  </button>
                  <button class="w-6 h-6 rounded-md bg-red-500/10 hover:bg-red-500 text-red-400 hover:text-white border border-red-500/20 flex items-center justify-center transition-all cursor-pointer">
                    <i class="bi bi-x text-sm"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick Tips -->
          <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6">
            <h4 class="font-extrabold text-white mb-2">Organizer Tip</h4>
            <p class="text-xs text-slate-400 leading-relaxed">Ensure you create stage configurations (like groups or brackets) before launching rounds, so player match schedules populate automatically.</p>
          </div>
        </div>

      </div>

    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import OrganizerLayout from '../../Layouts/OrganizerLayout.vue';

const props = defineProps({
  tournaments: {
    type: Object,
    default: () => ({ data: [] })
  },
  stats: {
    type: Object,
    default: () => ({})
  }
});

const recentTournaments = computed(() => {
  return props.tournaments?.data || [];
});

const displayStats = computed(() => [
  { 
    label: 'Active Events', 
    value: String(props.stats?.activeTournaments ?? recentTournaments.value.filter(t => t.status === 'live' || t.status === 'published').length), 
    delta: '12%', 
    icon: 'bi-trophy', 
    iconBg: 'bg-orange-950/40', 
    iconColor: 'text-orange-500' 
  },
  { 
    label: 'Total Championships', 
    value: String(props.stats?.totalTournaments ?? recentTournaments.value.length), 
    delta: '100%', 
    icon: 'bi-award', 
    iconBg: 'bg-blue-950/40', 
    iconColor: 'text-blue-500' 
  },
  { 
    label: 'Matches Played', 
    value: '482', 
    delta: '24%', 
    icon: 'bi-controller', 
    iconBg: 'bg-emerald-950/40', 
    iconColor: 'text-emerald-500' 
  },
  { 
    label: 'Total Earnings', 
    value: '$840.00', 
    delta: '15.6%', 
    icon: 'bi-wallet2', 
    iconBg: 'bg-purple-950/40', 
    iconColor: 'text-purple-500' 
  },
]);

const approvals = [
  { team: 'StormX Roster', tournament: 'BGMI Championship Series' },
  { team: 'PhantomRise', tournament: 'Valorant Firefight Cup' },
];

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
};
</script>
