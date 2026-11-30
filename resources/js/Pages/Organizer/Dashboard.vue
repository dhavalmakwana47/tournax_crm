<template>
  <OrganizerLayout>
    <template #title>Organizer Hub</template>

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Quick Info Bar -->
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="max-w-xl">
          <h3 class="text-base font-bold text-zinc-100 mb-1">Host your next Championship</h3>
          <p class="text-xs text-zinc-400 leading-relaxed">
            Set up leagues, qualifiers, knockout brackets, or Swiss events. Invite teams, assign lobby groups, and manage matches cleanly.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
          <Link
            href="/organizer/tournaments/create"
            class="bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Tournament</span>
          </Link>
          <Link
            href="/organizer/tournaments"
            class="bg-elevated hover:bg-line/70 border border-line text-zinc-200 text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer"
          >
            View Tournaments
          </Link>
        </div>
      </div>

      <!-- Stats Widgets -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div
          v-for="stat in displayStats"
          :key="stat.label"
          class="bg-surface border border-line rounded-2xl p-4 sm:p-5"
        >
          <div class="flex items-center justify-between mb-3">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wider">{{ stat.label }}</span>
            <div class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center text-sm text-zinc-300">
              <i :class="['bi', stat.icon]"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-zinc-100 mb-0.5">{{ stat.value }}</div>
          <div class="text-[11px] text-zinc-500">{{ stat.sub }}</div>
        </div>
      </div>

      <!-- Main Layout Body -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Side: Recent Tournaments -->
        <div class="lg:col-span-2 bg-surface border border-line rounded-2xl p-4 sm:p-6">
          <div class="flex items-center justify-between mb-4 sm:mb-5">
            <h4 class="text-sm font-bold text-zinc-100">Recent Tournaments</h4>
            <Link href="/organizer/tournaments" class="text-xs font-semibold text-accent hover:underline">
              View All
            </Link>
          </div>

          <div v-if="recentTournaments.length > 0" class="space-y-3">
            <div
              v-for="t in recentTournaments"
              :key="t.id"
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:p-4 bg-canvas border border-line rounded-xl hover:border-zinc-700 transition-colors"
            >
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 bg-elevated border border-line rounded-xl flex items-center justify-center text-sm text-zinc-300 flex-shrink-0">
                  <i class="bi bi-trophy"></i>
                </div>
                <div class="min-w-0">
                  <h5 class="text-sm font-semibold text-zinc-100 truncate">{{ t.name }}</h5>
                  <p class="text-xs text-zinc-400 capitalize">{{ t.mode }} &middot; {{ formatType(t.tournament_type) }}</p>
                </div>
              </div>

              <div class="flex items-center justify-between sm:justify-end gap-3 sm:gap-4 flex-shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-line">
                <div class="sm:text-right flex sm:block items-center gap-2">
                  <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-md bg-elevated border border-line text-zinc-300">
                    <span
                      :class="[
                        'w-1.5 h-1.5 rounded-full',
                        t.status === 'live' ? 'bg-emerald-400' : t.status === 'published' ? 'bg-accent' : 'bg-zinc-500'
                      ]"
                    ></span>
                    {{ t.status }}
                  </span>
                  <p class="text-[10px] text-zinc-500 sm:mt-1">{{ t.max_teams }} slots</p>
                </div>
                <div class="flex items-center gap-1.5">
                  <Link
                    :href="`/organizer/tournaments/${t.id}/edit`"
                    class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors cursor-pointer"
                    title="Edit Tournament"
                  >
                    <i class="bi bi-pencil text-xs"></i>
                  </Link>
                  <Link
                    :href="`/organizer/tournaments/${t.id}`"
                    class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors cursor-pointer"
                    title="Manage Workspace"
                  >
                    <i class="bi bi-gear text-xs"></i>
                  </Link>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty fallback -->
          <div v-else class="text-center py-10 bg-canvas rounded-xl border border-line p-6 space-y-3">
            <i class="bi bi-trophy text-2xl text-zinc-600 block"></i>
            <p class="text-xs text-zinc-400">No tournaments created yet.</p>
            <Link
              href="/organizer/tournaments/create"
              class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent hover:underline"
            >
              <i class="bi bi-plus-lg"></i> Create your first tournament
            </Link>
          </div>
        </div>

        <!-- Right Side: Platform Actions / Tips -->
        <div class="space-y-6">
          <div class="bg-surface border border-line rounded-2xl p-6">
            <h4 class="text-sm font-bold text-zinc-100 mb-3">Pending Registrations</h4>
            <div class="space-y-2.5">
              <div
                v-for="app in approvals"
                :key="app.team"
                class="p-3 bg-canvas border border-line rounded-xl flex items-center justify-between"
              >
                <div>
                  <p class="text-xs font-semibold text-zinc-200">{{ app.team }}</p>
                  <p class="text-[11px] text-zinc-500">{{ app.tournament }}</p>
                </div>
                <div class="flex gap-1.5">
                  <button class="w-6 h-6 rounded-md bg-elevated hover:bg-line text-emerald-400 border border-line flex items-center justify-center transition-colors cursor-pointer">
                    <i class="bi bi-check text-sm"></i>
                  </button>
                  <button class="w-6 h-6 rounded-md bg-elevated hover:bg-line text-zinc-400 hover:text-red-400 border border-line flex items-center justify-center transition-colors cursor-pointer">
                    <i class="bi bi-x text-sm"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-surface border border-line rounded-2xl p-6">
            <h4 class="text-sm font-bold text-zinc-100 mb-2">Organizer Tip</h4>
            <p class="text-xs text-zinc-400 leading-relaxed">
              Configure your stage rounds and lobby groups first, then use the Seeding Board to auto-distribute squads in one click.
            </p>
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
    default: () => ({ data: [] }),
  },
  stats: {
    type: Object,
    default: () => ({}),
  },
});

const recentTournaments = computed(() => props.tournaments?.data || []);

const displayStats = computed(() => [
  {
    label: 'Active Events',
    value: String(
      props.stats?.activeTournaments ??
        recentTournaments.value.filter((t) => t.status === 'live' || t.status === 'published').length
    ),
    sub: 'Live or published',
    icon: 'bi-trophy',
  },
  {
    label: 'Total Championships',
    value: String(props.stats?.totalTournaments ?? recentTournaments.value.length),
    sub: 'All created events',
    icon: 'bi-award',
  },
  {
    label: 'Matches Played',
    value: '482',
    sub: 'Completed lobbies',
    icon: 'bi-controller',
  },
  {
    label: 'Total Earnings',
    value: '$840.00',
    sub: 'Tournament payouts',
    icon: 'bi-wallet2',
  },
]);

const approvals = [
  { team: 'StormX Roster', tournament: 'BGMI Championship Series' },
  { team: 'PhantomRise', tournament: 'Valorant Firefight Cup' },
];

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace('_', ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};
</script>
