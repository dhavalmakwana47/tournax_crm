<template>
  <div class="space-y-6">
    <!-- Open Registration Link & Toggle Bar -->
    <OpenRegistrationCard v-if="tournament" :tournament="tournament" />

    <!-- Shortcut to Separate Requests Page -->
    <div
      v-if="tournament"
      class="tx-panel rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl tx-well flex items-center justify-center text-blue-500 flex-shrink-0">
          <i class="bi bi-inbox-fill"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h3 class="text-xs sm:text-sm font-bold tx-ink">Team Participation Requests</h3>
            <span
              v-if="pendingCount > 0"
              class="px-2 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-[10px] font-bold text-amber-500"
            >
              {{ pendingCount }} Pending
            </span>
          </div>
          <p class="text-[11px] tx-muted">
            Review, accept, or reject open-link team applications on the dedicated Requests page.
          </p>
        </div>
      </div>

      <Link
        :href="`/organizer/participation-requests?tournament_id=${tournament.id}`"
        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl tx-elevated hover:opacity-90 border tx-divider text-xs font-bold tx-ink transition-colors flex-shrink-0"
      >
        <span>Open Requests Page</span>
        <i class="bi bi-arrow-right"></i>
      </Link>
    </div>

    <div class="tx-panel rounded-2xl p-4 sm:p-6 space-y-6">
    <!-- Import Report Banner -->
    <ImportReportPanel
      v-if="visibleImportReport"
      :report="visibleImportReport"
      @dismiss="reportDismissed = true"
    />

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b tx-divider pb-5">
      <div>
        <h3 class="text-base font-black tx-ink flex items-center gap-2">
          <i class="bi bi-people-fill tx-ink"></i>
          Squads & Player Rosters
        </h3>
        <p class="text-xs tx-muted mt-0.5">
          Click any squad to open its roster drawer and add players inline without modal hopping.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a
          v-if="tournament && teams.length > 0"
          :href="`/organizer/tournaments/${tournament.id}/teams/export`"
          class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5"
        >
          <i class="bi bi-download text-blue-500"></i>
          <span>Export Excel</span>
        </a>

        <button
          v-if="tournament"
          type="button"
          @click="showImportModal = true"
          class="tx-elevated hover:opacity-90 text-emerald-500 border border-emerald-500/30 text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-file-earmark-spreadsheet"></i>
          <span>Import Excel</span>
        </button>

        <button
          type="button"
          @click="emit('open-seeding')"
          class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-diagram-3 tx-ink"></i>
          <span>Seeding Board</span>
        </button>

        <button
          type="button"
          @click="emit('create-team')"
          class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all  flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-plus-circle-fill"></i>
          <span>Register Squad</span>
        </button>
      </div>
    </div>

    <!-- Enrollment Progress + Filter Pills + Search -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 p-3.5 rounded-xl tx-well space-y-1.5">
        <div class="flex items-center justify-between text-xs">
          <span class="tx-muted font-semibold">Enrollment</span>
          <span class="font-black tx-ink">
            {{ teams.length }} / {{ maxTeams }} Teams
            <span class="tx-ink">({{ Math.round((teams.length / (maxTeams || 1)) * 100) }}%)</span>
          </span>
        </div>
        <div class="w-full h-2 rounded-full tx-elevated overflow-hidden">
          <div
            class="h-full bg-blue-600 transition-all duration-500"
            :style="{ width: `${Math.min(100, (teams.length / (maxTeams || 1)) * 100)}%` }"
          ></div>
        </div>
      </div>

      <div class="lg:col-span-4 flex flex-wrap gap-1.5">
        <button
          v-for="f in filterTabs"
          :key="f.value"
          type="button"
          @click="statusFilter = f.value"
          :class="[
            'px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer border',
            statusFilter === f.value
              ? 'tx-elevated border-blue-500 tx-ink'
              : 'tx-well tx-divider tx-muted hover:tx-ink'
          ]"
        >
          {{ f.label }}
        </button>
      </div>

      <div class="lg:col-span-4 relative">
        <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 tx-subtle text-xs"></i>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search squad, tag, or player..."
          class="w-full tx-well focus:border-blue-500 rounded-xl pl-9 pr-4 py-2.5 text-xs tx-ink placeholder-zinc-500 outline-none"
        />
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-if="filteredTeams.length === 0"
      class="py-12 px-4 text-center border-2 border-dashed tx-divider rounded-2xl tx-well space-y-3"
    >
      <i class="bi bi-shield-x text-3xl tx-subtle block"></i>
      <h4 class="text-sm font-bold tx-ink">
        {{ searchQuery || statusFilter !== 'all' ? 'No Squads Match Filters' : 'No Squads Registered Yet' }}
      </h4>
      <button
        v-if="!searchQuery && statusFilter === 'all'"
        type="button"
        @click="emit('create-team')"
        class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl cursor-pointer"
      >
        <i class="bi bi-plus-lg"></i> Register First Squad
      </button>
    </div>

    <!-- Clean Squad Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div
        v-for="team in filteredTeams"
        :key="team.id"
        class="p-4 rounded-2xl tx-well hover:border-zinc-700 transition-all flex flex-col justify-between gap-4 min-w-0"
      >
        <div class="space-y-3 min-w-0">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
              <div class="w-10 h-10 rounded-xl tx-panel flex items-center justify-center text-xs font-black tx-ink uppercase flex-shrink-0 overflow-hidden">
                {{ (team.short_name || team.name || '').slice(0, 3) }}
              </div>
              <div class="min-w-0 flex-1">
                <h4 class="text-sm font-bold tx-ink truncate">{{ team.name }}</h4>
                <p class="text-[11px] tx-muted truncate">
                  <span v-if="team.short_name" class="font-mono">[{{ team.short_name }}]</span>
                  <span v-if="team.country" class="ml-1 uppercase">• {{ team.country }}</span>
                </p>
              </div>
            </div>

            <span
              :class="[
                'text-[10px] font-bold px-2 py-0.5 rounded-md border flex-shrink-0',
                getTeamPlayers(team).length >= maxPlayers
                  ? 'tx-elevated tx-divider text-emerald-400'
                  : 'tx-elevated tx-divider tx-muted'
              ]"
            >
              {{ getTeamPlayers(team).length }} / {{ maxPlayers }}
            </span>
          </div>

          <!-- Players Preview Chips -->
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="p in getTeamPlayers(team)"
              :key="p.id"
              class="text-[10px] px-2 py-0.5 rounded-md tx-panel tx-muted inline-flex items-center gap-1.5"
            >
              <img
                v-if="p.user?.avatar"
                :src="p.user.avatar"
                :alt="p.name"
                class="w-4 h-4 rounded-full object-cover shrink-0"
              />
              <span>{{ p.name }}</span>
            </span>
            <span v-if="getTeamPlayers(team).length === 0" class="text-[11px] tx-subtle italic">
              No players added yet
            </span>
          </div>

          <!-- Assigned Lobbies -->
          <div class="text-[11px]">
            <span v-if="getAssignedGroups(team.id).length === 0" class="tx-muted font-medium">
              <i class="bi bi-exclamation-circle mr-1"></i>Unassigned to any lobby
            </span>
            <div v-else class="flex flex-wrap gap-1">
              <span
                v-for="grp in getAssignedGroups(team.id)"
                :key="grp.id"
                class="text-[10px] px-2 py-0.5 rounded tx-elevated tx-muted"
              >
                {{ grp.round_name }} → {{ grp.name }}
              </span>
            </div>
          </div>
        </div>

        <!-- Card Actions -->
        <div class="flex items-center justify-between pt-3 border-t tx-divider">
          <button
            type="button"
            @click="emit('open-roster', team)"
            class="text-xs font-bold text-blue-500 hover:underline flex items-center gap-1.5 cursor-pointer"
          >
            <i class="bi bi-people"></i>
            <span>Manage Roster ({{ getTeamPlayers(team).length }})</span>
          </button>

          <div class="flex items-center gap-1">
            <button
              type="button"
              @click="emit('edit-team', team)"
              class="p-1.5 rounded-lg tx-elevated hover:opacity-90 tx-muted cursor-pointer"
              title="Edit Squad"
            >
              <i class="bi bi-pencil text-[10px]"></i>
            </button>
            <button
              type="button"
              @click="emit('delete-team', team)"
              class="p-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 cursor-pointer"
              title="Delete Squad"
            >
              <i class="bi bi-trash text-[10px]"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
    </div>

    <TeamImportModal
      v-if="tournament"
      :open="showImportModal"
      :tournament-id="Number(tournament.id)"
      :max-players="maxPlayers"
      :remaining-slots="Math.max(0, maxTeams - teams.length)"
      @close="showImportModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ImportReportPanel from './ImportReportPanel.vue';
import OpenRegistrationCard from './OpenRegistrationCard.vue';
import TeamImportModal from './TeamImportModal.vue';
import { getGroups, getGroupTeams, getRounds, getTeamPlayers } from './tournamentHelpers';

const props = defineProps({
  tournament: { type: Object, default: null },
  teams: { type: Array, default: () => [] },
  participationRequests: { type: Array, default: () => [] },
  stages: { type: Array, default: () => [] },
  maxTeams: { type: Number, default: 16 },
  maxPlayers: { type: Number, default: 4 },
});

const emit = defineEmits([
  'create-team',
  'edit-team',
  'delete-team',
  'open-roster',
  'open-seeding',
]);

const page = usePage();
const searchQuery = ref('');
const statusFilter = ref('all');
const showImportModal = ref(false);
const reportDismissed = ref(false);

const teamsImportReport = computed(() => {
  const r = page.props.flash?.import_report;
  return r && r.scope === 'teams' ? r : null;
});

watch(teamsImportReport, () => {
  reportDismissed.value = false;
});

const visibleImportReport = computed(() =>
  !reportDismissed.value && !showImportModal.value ? teamsImportReport.value : null,
);

const pendingCount = computed(() => props.participationRequests.filter((r) => r.status === 'pending').length);

const filterTabs = [
  { value: 'all', label: 'All Squads' },
  { value: 'incomplete', label: 'Incomplete Roster' },
  { value: 'unassigned', label: 'Unassigned Lobby' },
];

const allGroups = computed(() => {
  const result = [];
  props.stages.forEach((stage) => {
    getRounds(stage).forEach((round) => {
      getGroups(round).forEach((group) => {
        result.push({
          id: group.id,
          name: group.name,
          round_name: round.name,
          teams: getGroupTeams(group),
        });
      });
    });
  });
  return result;
});

const getAssignedGroups = (teamId) =>
  allGroups.value.filter((g) => g.teams.some((t) => Number(t.id) === Number(teamId)));

const filteredTeams = computed(() => {
  return props.teams.filter((team) => {
    if (statusFilter.value === 'incomplete' && getTeamPlayers(team).length >= props.maxPlayers) {
      return false;
    }
    if (statusFilter.value === 'unassigned' && getAssignedGroups(team.id).length > 0) {
      return false;
    }

    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return true;

    const matchName = (team.name || '').toLowerCase().includes(q);
    const matchTag = (team.short_name || '').toLowerCase().includes(q);
    const matchPlayer = getTeamPlayers(team).some(
      (p) => (p.name || '').toLowerCase().includes(q) || (p.game_uid || '').toLowerCase().includes(q)
    );
    return matchName || matchTag || matchPlayer;
  });
});
</script>

