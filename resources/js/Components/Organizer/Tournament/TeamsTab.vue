<template>
  <div class="space-y-6">
    <!-- Open Registration Link & Toggle Bar -->
    <OpenRegistrationCard v-if="tournament" :tournament="tournament" />

    <!-- Shortcut to Separate Requests Page -->
    <div
      v-if="tournament"
      class="bg-surface border border-line rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-canvas border border-line flex items-center justify-center text-accent flex-shrink-0">
          <i class="bi bi-inbox-fill"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h3 class="text-xs sm:text-sm font-bold text-white">Team Participation Requests</h3>
            <span
              v-if="pendingCount > 0"
              class="px-2 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-[10px] font-bold text-amber-300"
            >
              {{ pendingCount }} Pending
            </span>
          </div>
          <p class="text-[11px] text-zinc-400">
            Review, accept, or reject open-link team applications on the dedicated Requests page.
          </p>
        </div>
      </div>

      <Link
        :href="`/organizer/participation-requests?tournament_id=${tournament.id}`"
        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-bold text-zinc-100 transition-colors flex-shrink-0"
      >
        <span>Open Requests Page</span>
        <i class="bi bi-arrow-right"></i>
      </Link>
    </div>

    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-6">
    <!-- Import Report Banner -->
    <ImportReportPanel
      v-if="visibleImportReport"
      :report="visibleImportReport"
      @dismiss="reportDismissed = true"
    />

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-line pb-5">
      <div>
        <h3 class="text-base font-black text-white flex items-center gap-2">
          <i class="bi bi-people-fill text-zinc-200"></i>
          Squads & Player Rosters
        </h3>
        <p class="text-xs text-zinc-400 mt-0.5">
          Click any squad to open its roster drawer and add players inline without modal hopping.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a
          v-if="tournament && teams.length > 0"
          :href="`/organizer/tournaments/${tournament.id}/teams/export`"
          class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5"
        >
          <i class="bi bi-download text-accent"></i>
          <span>Export Excel</span>
        </a>

        <button
          v-if="tournament"
          type="button"
          @click="showImportModal = true"
          class="bg-elevated hover:bg-line text-emerald-300 border border-emerald-500/30 text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-file-earmark-spreadsheet"></i>
          <span>Import Excel</span>
        </button>

        <button
          type="button"
          @click="emit('open-seeding')"
          class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-diagram-3 text-zinc-200"></i>
          <span>Seeding Board</span>
        </button>

        <button
          type="button"
          @click="emit('create-team')"
          class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all  flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-plus-circle-fill"></i>
          <span>Register Squad</span>
        </button>
      </div>
    </div>

    <!-- Enrollment Progress + Filter Pills + Search -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 p-3.5 rounded-xl bg-canvas border border-line space-y-1.5">
        <div class="flex items-center justify-between text-xs">
          <span class="text-zinc-400 font-semibold">Enrollment</span>
          <span class="font-black text-white">
            {{ teams.length }} / {{ maxTeams }} Teams
            <span class="text-zinc-200">({{ Math.round((teams.length / (maxTeams || 1)) * 100) }}%)</span>
          </span>
        </div>
        <div class="w-full h-2 rounded-full bg-elevated overflow-hidden">
          <div
            class="h-full bg-accent transition-all duration-500"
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
              ? 'bg-elevated border-accent text-zinc-100'
              : 'bg-canvas border-line text-zinc-400 hover:text-white'
          ]"
        >
          {{ f.label }}
        </button>
      </div>

      <div class="lg:col-span-4 relative">
        <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-xs"></i>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search squad, tag, or player..."
          class="w-full bg-canvas border border-line focus:border-accent rounded-xl pl-9 pr-4 py-2.5 text-xs text-white placeholder-zinc-500 outline-none"
        />
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-if="filteredTeams.length === 0"
      class="py-12 px-4 text-center border-2 border-dashed border-line rounded-2xl bg-canvas space-y-3"
    >
      <i class="bi bi-shield-x text-3xl text-zinc-600 block"></i>
      <h4 class="text-sm font-bold text-white">
        {{ searchQuery || statusFilter !== 'all' ? 'No Squads Match Filters' : 'No Squads Registered Yet' }}
      </h4>
      <button
        v-if="!searchQuery && statusFilter === 'all'"
        type="button"
        @click="emit('create-team')"
        class="inline-flex items-center gap-1.5 bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl cursor-pointer"
      >
        <i class="bi bi-plus-lg"></i> Register First Squad
      </button>
    </div>

    <!-- Clean Squad Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div
        v-for="team in filteredTeams"
        :key="team.id"
        class="p-4 rounded-2xl bg-canvas border border-line hover:border-zinc-700 transition-all flex flex-col justify-between gap-4 min-w-0"
      >
        <div class="space-y-3 min-w-0">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0 flex-1">
              <div class="w-10 h-10 rounded-xl bg-surface border border-line flex items-center justify-center text-xs font-black text-zinc-200 uppercase flex-shrink-0 overflow-hidden">
                {{ (team.short_name || team.name || '').slice(0, 3) }}
              </div>
              <div class="min-w-0 flex-1">
                <h4 class="text-sm font-bold text-white truncate">{{ team.name }}</h4>
                <p class="text-[11px] text-zinc-400 truncate">
                  <span v-if="team.short_name" class="font-mono">[{{ team.short_name }}]</span>
                  <span v-if="team.country" class="ml-1 uppercase">• {{ team.country }}</span>
                </p>
              </div>
            </div>

            <span
              :class="[
                'text-[10px] font-bold px-2 py-0.5 rounded-md border flex-shrink-0',
                getTeamPlayers(team).length >= maxPlayers
                  ? 'bg-elevated border-line text-emerald-400'
                  : 'bg-elevated border-line text-zinc-400'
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
              class="text-[10px] px-2 py-0.5 rounded-md bg-surface border border-line text-zinc-300 inline-flex items-center gap-1.5"
            >
              <img
                v-if="p.user?.avatar"
                :src="p.user.avatar"
                :alt="p.name"
                class="w-4 h-4 rounded-full object-cover shrink-0"
              />
              <span>{{ p.name }}</span>
            </span>
            <span v-if="getTeamPlayers(team).length === 0" class="text-[11px] text-zinc-500 italic">
              No players added yet
            </span>
          </div>

          <!-- Assigned Lobbies -->
          <div class="text-[11px]">
            <span v-if="getAssignedGroups(team.id).length === 0" class="text-zinc-400 font-medium">
              <i class="bi bi-exclamation-circle mr-1"></i>Unassigned to any lobby
            </span>
            <div v-else class="flex flex-wrap gap-1">
              <span
                v-for="grp in getAssignedGroups(team.id)"
                :key="grp.id"
                class="text-[10px] px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300"
              >
                {{ grp.round_name }} → {{ grp.name }}
              </span>
            </div>
          </div>
        </div>

        <!-- Card Actions -->
        <div class="flex items-center justify-between pt-3 border-t border-line">
          <button
            type="button"
            @click="emit('open-roster', team)"
            class="text-xs font-bold text-accent hover:underline flex items-center gap-1.5 cursor-pointer"
          >
            <i class="bi bi-people"></i>
            <span>Manage Roster ({{ getTeamPlayers(team).length }})</span>
          </button>

          <div class="flex items-center gap-1">
            <button
              type="button"
              @click="emit('edit-team', team)"
              class="p-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-300 cursor-pointer"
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

