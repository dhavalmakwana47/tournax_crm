<template>
  <div class="space-y-6">
    <!-- Empty State when no stages -->
    <div
      v-if="stages.length === 0"
      class="tx-panel border-2 border-dashed tx-divider rounded-2xl p-12 text-center space-y-4"
    >
      <div class="w-14 h-14 rounded-2xl tx-elevated tx-muted flex items-center justify-center mx-auto text-2xl">
        <i class="bi bi-diagram-3-fill"></i>
      </div>
      <div class="space-y-1 max-w-md mx-auto">
        <h3 class="text-base font-bold tx-ink">Build Your Tournament Structure</h3>
        <p class="text-xs tx-muted leading-relaxed">
          Start by creating your first Stage (e.g. Qualifiers or Finals), then add Rounds and Lobby Groups.
        </p>
      </div>
      <button
        type="button"
        @click="emit('create-stage')"
        class="inline-flex items-center gap-2 tx-gold-btn-flat text-xs font-bold px-5 py-2.5 rounded-xl transition-all  cursor-pointer"
      >
        <i class="bi bi-plus-lg"></i>
        <span>Create First Stage</span>
      </button>
    </div>

    <!-- Master-Detail Split Layout -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- LEFT RAIL: Stages & Rounds Tree (4 cols) -->
      <div class="lg:col-span-4 tx-panel rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between border-b tx-divider pb-3">
          <div>
            <h3 class="text-xs font-black uppercase tracking-wider tx-muted">Stages & Rounds</h3>
            <p class="text-[11px] tx-subtle">Select a round to manage its lobbies</p>
          </div>
          <button
            type="button"
            @click="emit('create-stage')"
            class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-all cursor-pointer flex items-center gap-1"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Stage</span>
          </button>
        </div>

        <div class="space-y-3">
          <div
            v-for="stage in stages"
            :key="stage.id"
            class="rounded-xl tx-well overflow-hidden"
          >
            <!-- Stage Header -->
            <div class="p-3 tx-panel border-b tx-divider flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-lg tx-elevated tx-ink text-[10px] font-black flex items-center justify-center flex-shrink-0">
                  #{{ stage.order }}
                </span>
                <div class="min-w-0">
                  <div class="text-xs font-bold tx-ink truncate">{{ stage.name }}</div>
                  <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                    <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStageTypeClass(stage.stage_type)]">
                      {{ formatStageType(stage.stage_type) }}
                    </span>
                    <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStatusClass(stage.status)]">
                      {{ stage.status }}
                    </span>
                  </div>
                  <p v-if="formatScheduleRange(stage.start_at, stage.end_at)" class="text-[10px] tx-subtle mt-1 flex items-center gap-1 truncate">
                    <i class="bi bi-calendar3 text-[9px]"></i>
                    <span class="truncate">{{ formatScheduleRange(stage.start_at, stage.end_at) }}</span>
                  </p>
                  <p v-if="stage.description" class="text-[10px] tx-muted mt-0.5 line-clamp-1">
                    {{ stage.description }}
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-1 flex-shrink-0">
                <button
                  type="button"
                  @click="emit('create-round', stage)"
                  class="p-1.5 rounded-lg tx-elevated hover:opacity-90 tx-ink border tx-divider transition-colors cursor-pointer"
                  title="Add Round"
                >
                  <i class="bi bi-plus-lg text-[10px]"></i>
                </button>
                <button
                  type="button"
                  @click="emit('edit-stage', stage)"
                  class="p-1.5 rounded-lg tx-elevated hover:opacity-90 tx-muted transition-colors cursor-pointer"
                  title="Edit Stage"
                >
                  <i class="bi bi-pencil text-[10px]"></i>
                </button>
                <button
                  type="button"
                  @click="emit('delete-stage', stage)"
                  class="p-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
                  title="Delete Stage"
                >
                  <i class="bi bi-trash text-[10px]"></i>
                </button>
              </div>
            </div>

            <!-- Rounds List under Stage -->
            <div class="p-2 space-y-1">
              <div v-if="getRounds(stage).length === 0" class="py-2.5 px-2 text-center">
                <button
                  type="button"
                  @click="emit('create-round', stage)"
                  class="text-[11px] font-bold text-gold-light hover:underline cursor-pointer"
                >
                  + Add Round 1
                </button>
              </div>

              <button
                v-for="round in getRounds(stage)"
                :key="round.id"
                type="button"
                @click="selectedRoundId = round.id"
                :class="[
                  'w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left transition-all cursor-pointer border',
                  selectedRound?.id === round.id
                    ? 'tx-elevated border-gold tx-ink'
                    : 'bg-transparent border-transparent hover:tx-panel tx-muted'
                ]"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <span
                    :class="[
                      'px-1.5 py-0.5 rounded font-mono text-[10px] font-black',
                      selectedRound?.id === round.id
                        ? 'tx-gold-btn-flat'
                        : 'tx-elevated tx-muted'
                    ]"
                  >
                    R{{ round.round_number }}
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold truncate">{{ round.name }}</div>
                    <div class="text-[10px] tx-muted">
                      {{ getGroups(round).length }} / {{ round.number_of_groups }} lobbies
                    </div>
                  </div>
                </div>
                <i class="bi bi-chevron-right text-[10px] tx-subtle"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT WORKSPACE: Active Round Lobbies & Quick Actions (8 cols) -->
      <div class="lg:col-span-8 tx-panel rounded-2xl p-4 sm:p-6 space-y-5">
        <div v-if="!selectedRound" class="py-16 text-center space-y-3">
          <i class="bi bi-layers text-3xl tx-subtle block"></i>
          <h4 class="text-sm font-bold tx-ink">No Round Selected</h4>
          <p class="text-xs tx-muted">Add or select a round on the left to manage its lobby groups and matches.</p>
        </div>

        <template v-else>
          <!-- Active Round Header -->
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b tx-divider pb-4">
            <div class="space-y-1">
              <div class="flex items-center gap-2 text-[11px] tx-muted">
                <span class="tx-ink font-bold">{{ selectedStage?.name }}</span>
                <i class="bi bi-chevron-right text-[9px]"></i>
                <span>Round {{ selectedRound.round_number }}</span>
                <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStatusClass(selectedRound.status)]">
                  {{ selectedRound.status }}
                </span>
              </div>
              <h3 class="text-lg font-black tx-ink flex items-center gap-2">
                <span>{{ selectedRound.name }} — Lobby Groups</span>
              </h3>
              <p class="text-xs tx-muted">
                {{ getGroups(selectedRound).length }} of {{ selectedRound.number_of_groups }} planned lobbies created.
              </p>
              <p v-if="formatScheduleRange(selectedRound.start_at, selectedRound.end_at)" class="text-[11px] tx-subtle flex items-center gap-1.5">
                <i class="bi bi-calendar3 text-[10px]"></i>
                <span>{{ formatScheduleRange(selectedRound.start_at, selectedRound.end_at) }}</span>
              </p>
              <p v-if="selectedRound.description" class="text-xs tx-muted leading-relaxed">
                {{ selectedRound.description }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                v-if="getGroups(selectedRound).length < selectedRound.number_of_groups"
                type="button"
                @click="emit('auto-generate-groups', selectedRound)"
                class="tx-gold-btn-flat text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer "
              >
                <i class="bi bi-magic"></i>
                <span>Auto-Generate {{ selectedRound.number_of_groups - getGroups(selectedRound).length }} Lobbies</span>
              </button>

              <button
                type="button"
                @click="emit('create-group', { stage: selectedStage, round: selectedRound })"
                class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-plus-lg"></i>
                <span>Add Lobby</span>
              </button>

              <button
                v-if="getGroups(selectedRound).length > 0"
                type="button"
                @click="emit('bulk-matches', { round: selectedRound, group: null })"
                class="tx-elevated hover:opacity-90 tx-ink border tx-divider text-xs font-bold px-3 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-calendar-plus tx-ink"></i>
                <span>Quick Schedule Round</span>
              </button>

              <button
                type="button"
                @click="emit('edit-round', { stage: selectedStage, round: selectedRound })"
                class="p-2 rounded-xl tx-elevated hover:opacity-90 tx-muted border tx-divider cursor-pointer"
                title="Edit Round"
              >
                <i class="bi bi-pencil text-xs"></i>
              </button>
              <button
                type="button"
                @click="emit('delete-round', { round: selectedRound, stage: selectedStage })"
                class="p-2 rounded-xl bg-red-950/30 hover:bg-red-950/60 text-red-400 border border-red-500/20 cursor-pointer"
                title="Delete Round"
              >
                <i class="bi bi-trash text-xs"></i>
              </button>
            </div>
          </div>

          <!-- Empty Groups State -->
          <div
            v-if="getGroups(selectedRound).length === 0"
            class="py-10 px-4 text-center rounded-2xl border-2 border-dashed tx-divider tx-well space-y-3"
          >
            <p class="text-xs tx-muted">No lobby groups created for {{ selectedRound.name }} yet.</p>
            <div class="flex flex-wrap items-center justify-center gap-2">
              <button
                type="button"
                @click="emit('auto-generate-groups', selectedRound)"
                class="tx-gold-btn-flat text-xs font-bold px-4 py-2 rounded-xl transition-all inline-flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-magic"></i>
                <span>Auto-Generate {{ selectedRound.number_of_groups }} Lobbies</span>
              </button>
              <button
                type="button"
                @click="emit('create-group', { stage: selectedStage, round: selectedRound })"
                class="tx-elevated hover:opacity-90 tx-ink text-xs font-bold px-4 py-2 rounded-xl transition-all cursor-pointer"
              >
                + Create Manually
              </button>
            </div>
          </div>

          <!-- Lobby Cards Grid (Clean 2-Column) -->
          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="group in getGroups(selectedRound)"
              :key="group.id"
              class="rounded-2xl tx-well hover:tx-divider transition-all overflow-hidden flex flex-col justify-between"
            >
              <!-- Group Header -->
              <div class="p-3.5 sm:p-4 tx-panel border-b tx-divider flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-8 h-8 rounded-xl tx-elevated tx-ink font-black flex items-center justify-center text-xs flex-shrink-0">
                    {{ formatGroupBadge(group.name, group.display_order) }}
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <h4 class="text-sm font-bold tx-ink truncate">{{ group.name }}</h4>
                      <span :class="['text-[9px] font-bold uppercase px-1.5 py-0.2 rounded border', getStatusClass(group.status)]">
                        {{ group.status }}
                      </span>
                    </div>
                    <p class="text-[11px] tx-muted">
                      {{ getGroupTeams(group).length }} Squads • {{ getMatches(group).length }} Matches
                    </p>
                    <p v-if="formatScheduleRange(group.start_at, group.end_at)" class="text-[10px] tx-subtle mt-0.5 flex items-center gap-1">
                      <i class="bi bi-calendar3 text-[9px]"></i>
                      <span>{{ formatScheduleRange(group.start_at, group.end_at) }}</span>
                    </p>
                    <p v-if="group.description" class="text-[11px] tx-muted mt-0.5 line-clamp-2">
                      {{ group.description }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-1">
                  <button
                    type="button"
                    @click="emit('configure-points', { round: selectedRound, group, pointSystem: getGroupPointSystems(group)[0] || null })"
                    class="px-2 py-1 rounded-lg tx-elevated hover:opacity-90 border tx-divider text-[10px] font-semibold tx-muted cursor-pointer"
                    title="Modify Lobby Scoring"
                  >
                    {{ getGroupPointSystems(group)[0]?.name || 'Set Points' }}
                  </button>
                  <button
                    type="button"
                    @click="emit('edit-group', { round: selectedRound, group })"
                    class="p-1.5 rounded-lg tx-elevated hover:opacity-90 tx-muted cursor-pointer"
                    title="Edit Group"
                  >
                    <i class="bi bi-pencil text-[10px]"></i>
                  </button>
                  <button
                    type="button"
                    @click="emit('delete-group', { group, round: selectedRound })"
                    class="p-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 cursor-pointer"
                    title="Delete Group"
                  >
                    <i class="bi bi-trash text-[10px]"></i>
                  </button>
                </div>
              </div>

              <!-- Squads & Matches Summary -->
              <div class="p-4 space-y-3 text-xs flex-1">
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Assigned Squads</span>
                    <button
                      type="button"
                      @click="emit('open-seeding', selectedRound.id)"
                      class="text-[10px] font-bold text-gold-light hover:underline cursor-pointer"
                    >
                      Manage in Seeding Board →
                    </button>
                  </div>
                  <div v-if="getGroupTeams(group).length === 0" class="text-[11px] tx-subtle italic">
                    No squads assigned yet.
                  </div>
                  <div v-else class="flex flex-wrap gap-1.5">
                    <span
                      v-for="t in getGroupTeams(group).slice(0, 8)"
                      :key="t.id"
                      class="px-2 py-0.5 rounded-md tx-panel text-[11px] tx-ink font-medium"
                    >
                      {{ t.short_name || t.name }}
                    </span>
                    <span
                      v-if="getGroupTeams(group).length > 8"
                      class="px-2 py-0.5 rounded-md tx-elevated text-[11px] tx-muted font-bold"
                    >
                      +{{ getGroupTeams(group).length - 8 }} more
                    </span>
                  </div>
                </div>

                <div class="pt-2 border-t tx-divider">
                  <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Scheduled Matches</span>
                    <div class="flex items-center gap-2">
                      <button
                        type="button"
                        @click="emit('bulk-matches', { round: selectedRound, group })"
                        class="text-[10px] font-bold text-gold-light hover:underline cursor-pointer"
                      >
                        + Quick Generate
                      </button>
                      <button
                        type="button"
                        @click="emit('create-match', { round: selectedRound, group })"
                        class="text-[10px] font-bold tx-muted hover:tx-ink cursor-pointer"
                      >
                        + Single Match
                      </button>
                    </div>
                  </div>
                  <div v-if="getMatches(group).length === 0" class="text-[11px] tx-subtle italic">
                    No matches scheduled yet.
                  </div>
                  <div v-else class="flex flex-wrap gap-1.5">
                    <button
                      v-for="m in getMatches(group)"
                      :key="m.id"
                      type="button"
                      @click="emit('manage-lineup', { group, match: m })"
                      class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg tx-panel hover:tx-elevated text-[11px] tx-ink cursor-pointer transition-colors"
                      title="Manage Match Lineup & Slots"
                    >
                      <span class="font-mono font-bold tx-ink">M{{ m.match_number }}</span>
                      <span>{{ m.map || 'Erangel' }}</span>
                      <span class="text-[10px] tx-muted">({{ unwrapList(m.teams).length }})</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import {
  formatGroupBadge,
  formatScheduleRange,
  formatStageType,
  getGroupPointSystems,
  getGroups,
  getGroupTeams,
  getMatches,
  getRounds,
  getStageTypeClass,
  getStatusClass,
  unwrapList,
} from './tournamentHelpers';

const props = defineProps({
  stages: { type: Array, default: () => [] },
});

const emit = defineEmits([
  'create-stage',
  'edit-stage',
  'delete-stage',
  'create-round',
  'edit-round',
  'delete-round',
  'create-group',
  'edit-group',
  'delete-group',
  'auto-generate-groups',
  'create-match',
  'edit-match',
  'manage-lineup',
  'bulk-matches',
  'open-seeding',
  'configure-points',
]);

const selectedRoundId = ref(null);

const allRoundEntries = computed(() => {
  const entries = [];
  props.stages.forEach((stage) => {
    getRounds(stage).forEach((round) => {
      entries.push({ stage, round });
    });
  });
  return entries;
});

watch(
  allRoundEntries,
  (entries) => {
    if (entries.length === 0) {
      selectedRoundId.value = null;
      return;
    }
    const stillExists = entries.some((e) => e.round.id === selectedRoundId.value);
    if (!stillExists) {
      selectedRoundId.value = entries[0].round.id;
    }
  },
  { immediate: true }
);

const activeEntry = computed(() =>
  allRoundEntries.value.find((e) => e.round.id === selectedRoundId.value) || null
);

const selectedStage = computed(() => activeEntry.value?.stage || null);
const selectedRound = computed(() => activeEntry.value?.round || null);
</script>

