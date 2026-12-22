<template>
  <div class="tx-panel rounded-2xl p-4 sm:p-6 space-y-6">
    <!-- Header + Round Picker + Auto Distribute -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b tx-divider pb-5">
      <div>
        <h3 class="text-base font-black tx-ink flex items-center gap-2">
          <i class="bi bi-grid-1x2-fill tx-ink"></i>
          Lobby Seeding Board
        </h3>
        <p class="text-xs tx-muted mt-0.5">
          Select multiple squads and move them into a lobby at once, or auto-distribute everyone evenly in 1 click.
        </p>
      </div>

      <div v-if="allRounds.length > 0" class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
        <select
          v-model="selectedRoundId"
          class="w-full sm:w-auto tx-well rounded-xl px-3.5 py-2 text-xs tx-ink font-semibold focus:outline-none focus:border-blue-500"
        >
          <option v-for="r in allRounds" :key="r.id" :value="r.id">
            {{ r.stageName }} → {{ r.round.name }}
          </option>
        </select>

        <a
          v-if="selectedRoundId && totalAssignedInRound > 0"
          :href="`/organizer/rounds/${selectedRoundId}/seeding/export`"
          class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5"
        >
          <i class="bi bi-download text-blue-500"></i>
          <span>Export Excel</span>
        </a>

        <button
          v-if="selectedRoundId && activeGroups.length > 0"
          type="button"
          @click="showImportModal = true"
          class="tx-elevated hover:opacity-90 text-emerald-500 border border-emerald-500/30 text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-file-earmark-spreadsheet"></i>
          <span>Import Excel</span>
        </button>

        <label class="flex items-center gap-2 text-xs tx-muted tx-well px-3 py-2 rounded-xl cursor-pointer select-none">
          <input v-model="shuffleOnAuto" type="checkbox" class="rounded tx-panel tx-divider tx-muted focus:ring-0" />
          <span>Randomize</span>
        </label>

        <button
          type="button"
          @click="autoDistribute"
          :disabled="isDistributing || unassignedTeams.length === 0 || activeGroups.length === 0"
          class="bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white text-xs font-bold px-4 py-2 rounded-xl transition-all  flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-shuffle"></i>
          <span>Auto-Distribute ({{ unassignedTeams.length }})</span>
        </button>
      </div>
    </div>

    <!-- Import Report Banner -->
    <ImportReportPanel
      v-if="visibleImportReport"
      :report="visibleImportReport"
      @dismiss="reportDismissed = true"
    />

    <!-- Empty Prerequisites -->
    <div
      v-if="allRounds.length === 0 || activeGroups.length === 0"
      class="py-12 px-4 text-center border-2 border-dashed tx-divider rounded-2xl tx-well space-y-3"
    >
      <p class="text-xs tx-muted">
        {{ allRounds.length === 0 ? 'Create a Stage and Round first.' : 'Create Lobby Groups for this round before seeding squads.' }}
      </p>
      <button
        type="button"
        @click="emit('navigate-tab', 'structure')"
        class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-4 py-2 rounded-xl cursor-pointer"
      >
        Go to Structure & Lobbies
      </button>
    </div>

    <!-- Split Assignment Board -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- LEFT COLUMN: Unassigned Squads (5 cols) -->
      <div class="lg:col-span-5 tx-well rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between">
          <h4 class="text-xs font-black uppercase tracking-wider tx-muted">
            Unassigned Squads ({{ unassignedTeams.length }})
          </h4>
          <button
            v-if="filteredUnassigned.length > 0"
            type="button"
            @click="toggleSelectAll"
            class="text-[11px] font-bold text-blue-500 hover:underline cursor-pointer"
          >
            {{ allVisibleSelected ? 'Clear Selection' : 'Select All' }}
          </button>
        </div>

        <div class="relative">
          <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 tx-subtle text-xs"></i>
          <input
            v-model="searchUnassigned"
            type="text"
            placeholder="Filter unassigned squads..."
            class="w-full tx-panel rounded-xl pl-8 pr-3 py-2 text-xs tx-ink placeholder-zinc-500 focus:outline-none focus:border-blue-500"
          />
        </div>

        <!-- Bulk Move Bar -->
        <div
          v-if="selectedTeamIds.length > 0"
          class="p-3 rounded-xl tx-elevated space-y-2.5"
        >
          <div class="text-[11px] font-bold tx-ink">
            {{ selectedTeamIds.length }} squad(s) selected
          </div>
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <select
              v-model="bulkTargetGroupId"
              class="flex-1 tx-panel rounded-lg px-2.5 py-1.5 text-xs tx-ink"
            >
              <option v-for="g in activeGroups" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
            <button
              type="button"
              @click="submitBulkAssign"
              :disabled="isBulkAssigning || !bulkTargetGroupId"
              class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              Move →
            </button>
          </div>
        </div>

        <!-- Unassigned List -->
        <div v-if="filteredUnassigned.length === 0" class="py-8 text-center text-xs tx-subtle">
          {{ unassignedTeams.length === 0 ? 'All registered squads are assigned in this round!' : 'No squads match your filter.' }}
        </div>

        <div v-else class="space-y-1.5 max-h-[420px] overflow-y-auto pr-1">
          <label
            v-for="team in filteredUnassigned"
            :key="team.id"
            :class="[
              'flex items-center justify-between gap-3 p-2.5 rounded-xl border cursor-pointer transition-all',
              selectedTeamIds.includes(team.id)
                ? 'bg-blue-600/10 border-blue-500/40'
                : 'tx-panel tx-divider hover:tx-divider'
            ]"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <input
                type="checkbox"
                :value="team.id"
                v-model="selectedTeamIds"
                class="rounded tx-well tx-divider text-blue-500 focus:ring-0"
              />
              <div class="min-w-0">
                <div class="text-xs font-bold tx-ink truncate">{{ team.name }}</div>
                <div class="text-[10px] tx-muted">
                  {{ team.short_name ? `[${team.short_name}] • ` : '' }}{{ getTeamPlayers(team).length }} players
                </div>
              </div>
            </div>
          </label>
        </div>
      </div>

      <!-- RIGHT COLUMN: Group Buckets (7 cols) -->
      <div class="lg:col-span-7 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div
          v-for="group in activeGroups"
          :key="group.id"
          class="tx-well rounded-2xl overflow-hidden flex flex-col"
        >
          <div class="p-3.5 tx-panel border-b tx-divider flex items-center justify-between">
            <div class="flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg tx-elevated tx-ink font-black text-xs flex items-center justify-center">
                {{ formatGroupBadge(group.name, group.display_order) }}
              </span>
              <div>
                <h4 class="text-xs font-bold tx-ink">{{ group.name }}</h4>
                <p class="text-[10px] tx-muted">{{ getGroupTeams(group).length }} squad(s)</p>
              </div>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                v-if="selectedTeamIds.length > 0"
                type="button"
                @click="assignSelectedTo(group.id)"
                class="text-[10px] font-bold px-2.5 py-1 rounded-lg tx-elevated hover:opacity-90 tx-ink border tx-divider cursor-pointer"
              >
                + Drop {{ selectedTeamIds.length }} here
              </button>

              <button
                v-if="getGroupTeams(group).length > 0"
                type="button"
                @click="emit('reset-group', { groupId: group.id, groupName: group.name })"
                class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-rose-500 border border-red-500/30 cursor-pointer flex items-center gap-1"
                title="Reset all seeded squads in this group"
              >
                <i class="bi bi-arrow-counterclockwise"></i>
                <span>Reset</span>
              </button>
            </div>
          </div>

          <div class="p-3 space-y-1.5 flex-1">
            <div v-if="getGroupTeams(group).length === 0" class="py-6 text-center text-[11px] tx-subtle italic">
              Empty lobby. Select squads on the left or click Auto-Distribute.
            </div>

            <div
              v-for="team in getGroupTeams(group)"
              :key="team.id"
              class="px-3 py-2 rounded-xl tx-panel flex items-center justify-between gap-2 text-xs"
            >
              <div class="flex items-center gap-2 min-w-0">
                <span v-if="team.seed" class="text-[10px] font-mono font-bold tx-ink">#{{ team.seed }}</span>
                <span class="font-bold tx-ink truncate">{{ team.name }}</span>
                <span v-if="team.short_name" class="text-[10px] tx-subtle font-mono">[{{ team.short_name }}]</span>
              </div>

              <button
                type="button"
                @click="emit('unassign-team', { groupId: group.id, teamId: team.id, groupName: group.name, teamName: team.name })"
                class="tx-subtle hover:text-red-400 p-1 cursor-pointer"
                title="Remove from group"
              >
                <i class="bi bi-x-lg text-[10px]"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <SeedingImportModal
      :open="showImportModal"
      :round-id="selectedRoundId"
      :round-label="activeRoundLabel"
      :group-count="activeGroups.length"
      :unassigned-count="unassignedTeams.length"
      @close="showImportModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { formatGroupBadge, getGroups, getGroupTeams, getRounds, getTeamPlayers } from './tournamentHelpers';
import ImportReportPanel from './ImportReportPanel.vue';
import SeedingImportModal from './SeedingImportModal.vue';

const props = defineProps({
  stages: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  initialRoundId: { type: Number, default: null },
});

const emit = defineEmits(['navigate-tab', 'unassign-team', 'reset-group']);

const page = usePage();
const selectedRoundId = ref(props.initialRoundId || null);
const searchUnassigned = ref('');
const selectedTeamIds = ref([]);
const bulkTargetGroupId = ref(null);
const shuffleOnAuto = ref(false);
const isBulkAssigning = ref(false);
const isDistributing = ref(false);
const showImportModal = ref(false);
const reportDismissed = ref(false);

const seedingImportReport = computed(() => {
  const r = page.props.flash?.import_report;
  return r && r.scope === 'seeding' ? r : null;
});

watch(seedingImportReport, () => {
  reportDismissed.value = false;
});

const visibleImportReport = computed(() =>
  !reportDismissed.value && !showImportModal.value ? seedingImportReport.value : null,
);

const allRounds = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      list.push({ id: r.id, stageName: s.name, round: r });
    });
  });
  return list;
});

watch(
  () => props.initialRoundId,
  (val) => {
    if (val) selectedRoundId.value = val;
  }
);

watch(
  allRounds,
  (rounds) => {
    if (rounds.length === 0) {
      selectedRoundId.value = null;
      return;
    }
    if (!rounds.some((r) => r.id === selectedRoundId.value)) {
      selectedRoundId.value = rounds[0].id;
    }
  },
  { immediate: true }
);

const activeRound = computed(() =>
  allRounds.value.find((r) => r.id === selectedRoundId.value)?.round || null
);

const activeRoundLabel = computed(() => {
  const item = allRounds.value.find((r) => r.id === selectedRoundId.value);
  return item ? `${item.stageName} → ${item.round.name}` : '';
});

const activeGroups = computed(() => getGroups(activeRound.value));

const totalAssignedInRound = computed(() => assignedIdsInRound.value.size);

watch(
  activeGroups,
  (groups) => {
    selectedTeamIds.value = [];
    bulkTargetGroupId.value = groups[0]?.id || null;
  },
  { immediate: true }
);

const assignedIdsInRound = computed(() => {
  const ids = new Set();
  activeGroups.value.forEach((g) => {
    getGroupTeams(g).forEach((t) => ids.add(Number(t.id)));
  });
  return ids;
});

const unassignedTeams = computed(() =>
  props.teams.filter((t) => !assignedIdsInRound.value.has(Number(t.id)))
);

const filteredUnassigned = computed(() => {
  const q = searchUnassigned.value.trim().toLowerCase();
  if (!q) return unassignedTeams.value;
  return unassignedTeams.value.filter(
    (t) => (t.name || '').toLowerCase().includes(q) || (t.short_name || '').toLowerCase().includes(q)
  );
});

const allVisibleSelected = computed(
  () =>
    filteredUnassigned.value.length > 0 &&
    filteredUnassigned.value.every((t) => selectedTeamIds.value.includes(t.id))
);

const toggleSelectAll = () => {
  if (allVisibleSelected.value) {
    selectedTeamIds.value = [];
  } else {
    selectedTeamIds.value = filteredUnassigned.value.map((t) => t.id);
  }
};

const assignSelectedTo = (groupId) => {
  if (!groupId || selectedTeamIds.value.length === 0) return;
  isBulkAssigning.value = true;
  router.post(
    '/organizer/groups/bulk-assign',
    { group_id: groupId, team_ids: selectedTeamIds.value },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        selectedTeamIds.value = [];
      },
      onFinish: () => {
        isBulkAssigning.value = false;
      },
    }
  );
};

const submitBulkAssign = () => assignSelectedTo(bulkTargetGroupId.value);

const autoDistribute = () => {
  if (!selectedRoundId.value) return;
  isDistributing.value = true;
  router.post(
    '/organizer/groups/auto-distribute',
    { round_id: selectedRoundId.value, shuffle: shuffleOnAuto.value },
    {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => {
        isDistributing.value = false;
      },
    }
  );
};
</script>

