<template>
  <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-6">
    <!-- Header + Round Picker + Auto Distribute -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-line pb-5">
      <div>
        <h3 class="text-base font-black text-white flex items-center gap-2">
          <i class="bi bi-grid-1x2-fill text-zinc-200"></i>
          Lobby Seeding Board
        </h3>
        <p class="text-xs text-zinc-400 mt-0.5">
          Select multiple squads and move them into a lobby at once, or auto-distribute everyone evenly in 1 click.
        </p>
      </div>

      <div v-if="allRounds.length > 0" class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
        <select
          v-model="selectedRoundId"
          class="w-full sm:w-auto bg-canvas border border-line rounded-xl px-3.5 py-2 text-xs text-white font-semibold focus:outline-none focus:border-accent"
        >
          <option v-for="r in allRounds" :key="r.id" :value="r.id">
            {{ r.stageName }} → {{ r.round.name }}
          </option>
        </select>

        <a
          v-if="selectedRoundId && totalAssignedInRound > 0"
          :href="`/organizer/rounds/${selectedRoundId}/seeding/export`"
          class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5"
        >
          <i class="bi bi-download text-accent"></i>
          <span>Export Excel</span>
        </a>

        <button
          v-if="selectedRoundId && activeGroups.length > 0"
          type="button"
          @click="showImportModal = true"
          class="bg-elevated hover:bg-line text-emerald-300 border border-emerald-500/30 text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-file-earmark-spreadsheet"></i>
          <span>Import Excel</span>
        </button>

        <label class="flex items-center gap-2 text-xs text-zinc-300 bg-canvas border border-line px-3 py-2 rounded-xl cursor-pointer select-none">
          <input v-model="shuffleOnAuto" type="checkbox" class="rounded bg-surface border-line text-zinc-300 focus:ring-0" />
          <span>Randomize</span>
        </label>

        <button
          type="button"
          @click="autoDistribute"
          :disabled="isDistributing || unassignedTeams.length === 0 || activeGroups.length === 0"
          class="bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-bold px-4 py-2 rounded-xl transition-all  flex items-center gap-1.5 cursor-pointer"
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
      class="py-12 px-4 text-center border-2 border-dashed border-line rounded-2xl bg-canvas space-y-3"
    >
      <p class="text-xs text-zinc-400">
        {{ allRounds.length === 0 ? 'Create a Stage and Round first.' : 'Create Lobby Groups for this round before seeding squads.' }}
      </p>
      <button
        type="button"
        @click="emit('navigate-tab', 'structure')"
        class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2 rounded-xl cursor-pointer"
      >
        Go to Structure & Lobbies
      </button>
    </div>

    <!-- Split Assignment Board -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- LEFT COLUMN: Unassigned Squads (5 cols) -->
      <div class="lg:col-span-5 bg-canvas border border-line rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between">
          <h4 class="text-xs font-black uppercase tracking-wider text-zinc-300">
            Unassigned Squads ({{ unassignedTeams.length }})
          </h4>
          <button
            v-if="filteredUnassigned.length > 0"
            type="button"
            @click="toggleSelectAll"
            class="text-[11px] font-bold text-accent hover:underline cursor-pointer"
          >
            {{ allVisibleSelected ? 'Clear Selection' : 'Select All' }}
          </button>
        </div>

        <div class="relative">
          <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500 text-xs"></i>
          <input
            v-model="searchUnassigned"
            type="text"
            placeholder="Filter unassigned squads..."
            class="w-full bg-surface border border-line rounded-xl pl-8 pr-3 py-2 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-accent"
          />
        </div>

        <!-- Bulk Move Bar -->
        <div
          v-if="selectedTeamIds.length > 0"
          class="p-3 rounded-xl bg-elevated border border-line space-y-2.5"
        >
          <div class="text-[11px] font-bold text-zinc-200">
            {{ selectedTeamIds.length }} squad(s) selected
          </div>
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <select
              v-model="bulkTargetGroupId"
              class="flex-1 bg-surface border border-line rounded-lg px-2.5 py-1.5 text-xs text-white"
            >
              <option v-for="g in activeGroups" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
            <button
              type="button"
              @click="submitBulkAssign"
              :disabled="isBulkAssigning || !bulkTargetGroupId"
              class="px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-bold cursor-pointer"
            >
              Move →
            </button>
          </div>
        </div>

        <!-- Unassigned List -->
        <div v-if="filteredUnassigned.length === 0" class="py-8 text-center text-xs text-zinc-500">
          {{ unassignedTeams.length === 0 ? 'All registered squads are assigned in this round!' : 'No squads match your filter.' }}
        </div>

        <div v-else class="space-y-1.5 max-h-[420px] overflow-y-auto pr-1">
          <label
            v-for="team in filteredUnassigned"
            :key="team.id"
            :class="[
              'flex items-center justify-between gap-3 p-2.5 rounded-xl border cursor-pointer transition-all',
              selectedTeamIds.includes(team.id)
                ? 'bg-accent/10 border-accent/40'
                : 'bg-surface border-line hover:border-line'
            ]"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <input
                type="checkbox"
                :value="team.id"
                v-model="selectedTeamIds"
                class="rounded bg-canvas border-line text-accent focus:ring-0"
              />
              <div class="min-w-0">
                <div class="text-xs font-bold text-white truncate">{{ team.name }}</div>
                <div class="text-[10px] text-zinc-400">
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
          class="bg-canvas border border-line rounded-2xl overflow-hidden flex flex-col"
        >
          <div class="p-3.5 bg-surface border-b border-line flex items-center justify-between">
            <div class="flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-elevated border border-line text-zinc-200 font-black text-xs flex items-center justify-center">
                {{ formatGroupBadge(group.name, group.display_order) }}
              </span>
              <div>
                <h4 class="text-xs font-bold text-white">{{ group.name }}</h4>
                <p class="text-[10px] text-zinc-400">{{ getGroupTeams(group).length }} squad(s)</p>
              </div>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                v-if="selectedTeamIds.length > 0"
                type="button"
                @click="assignSelectedTo(group.id)"
                class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-elevated hover:bg-line text-zinc-200 border border-line cursor-pointer"
              >
                + Drop {{ selectedTeamIds.length }} here
              </button>

              <button
                v-if="getGroupTeams(group).length > 0"
                type="button"
                @click="emit('reset-group', { groupId: group.id, groupName: group.name })"
                class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-300 border border-red-500/30 cursor-pointer flex items-center gap-1"
                title="Reset all seeded squads in this group"
              >
                <i class="bi bi-arrow-counterclockwise"></i>
                <span>Reset</span>
              </button>
            </div>
          </div>

          <div class="p-3 space-y-1.5 flex-1">
            <div v-if="getGroupTeams(group).length === 0" class="py-6 text-center text-[11px] text-zinc-500 italic">
              Empty lobby. Select squads on the left or click Auto-Distribute.
            </div>

            <div
              v-for="team in getGroupTeams(group)"
              :key="team.id"
              class="px-3 py-2 rounded-xl bg-surface border border-line flex items-center justify-between gap-2 text-xs"
            >
              <div class="flex items-center gap-2 min-w-0">
                <span v-if="team.seed" class="text-[10px] font-mono font-bold text-zinc-200">#{{ team.seed }}</span>
                <span class="font-bold text-zinc-200 truncate">{{ team.name }}</span>
                <span v-if="team.short_name" class="text-[10px] text-zinc-500 font-mono">[{{ team.short_name }}]</span>
              </div>

              <button
                type="button"
                @click="emit('unassign-team', { groupId: group.id, teamId: team.id, groupName: group.name, teamName: team.name })"
                class="text-zinc-500 hover:text-red-400 p-1 cursor-pointer"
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

