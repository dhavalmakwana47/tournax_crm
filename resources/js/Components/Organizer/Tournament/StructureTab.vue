<template>
  <div class="space-y-6">
    <!-- Empty State when no stages -->
    <div
      v-if="stages.length === 0"
      class="bg-surface border-2 border-dashed border-line rounded-2xl p-12 text-center space-y-4"
    >
      <div class="w-14 h-14 rounded-2xl bg-elevated border border-line text-zinc-300 flex items-center justify-center mx-auto text-2xl">
        <i class="bi bi-diagram-3-fill"></i>
      </div>
      <div class="space-y-1 max-w-md mx-auto">
        <h3 class="text-base font-bold text-white">Build Your Tournament Structure</h3>
        <p class="text-xs text-zinc-400 leading-relaxed">
          Start by creating your first Stage (e.g. Qualifiers or Finals), then add Rounds and Lobby Groups.
        </p>
      </div>
      <button
        type="button"
        @click="emit('create-stage')"
        class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all  cursor-pointer"
      >
        <i class="bi bi-plus-lg"></i>
        <span>Create First Stage</span>
      </button>
    </div>

    <!-- Master-Detail Split Layout -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- LEFT RAIL: Stages & Rounds Tree (4 cols) -->
      <div class="lg:col-span-4 bg-surface border border-line rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between border-b border-line pb-3">
          <div>
            <h3 class="text-xs font-black uppercase tracking-wider text-zinc-300">Stages & Rounds</h3>
            <p class="text-[11px] text-zinc-500">Select a round to manage its lobbies</p>
          </div>
          <button
            type="button"
            @click="emit('create-stage')"
            class="bg-elevated hover:bg-line text-zinc-200 border border-line text-[11px] font-bold px-2.5 py-1.5 rounded-lg transition-all cursor-pointer flex items-center gap-1"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Stage</span>
          </button>
        </div>

        <div class="space-y-3">
          <div
            v-for="stage in stages"
            :key="stage.id"
            class="rounded-xl bg-canvas border border-line overflow-hidden"
          >
            <!-- Stage Header -->
            <div class="p-3 bg-surface border-b border-line flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-lg bg-elevated border border-line text-zinc-200 text-[10px] font-black flex items-center justify-center flex-shrink-0">
                  #{{ stage.order }}
                </span>
                <div class="min-w-0">
                  <div class="text-xs font-bold text-white truncate">{{ stage.name }}</div>
                  <div class="flex items-center gap-1.5 mt-0.5">
                    <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStageTypeClass(stage.stage_type)]">
                      {{ formatStageType(stage.stage_type) }}
                    </span>
                    <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStatusClass(stage.status)]">
                      {{ stage.status }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-1 flex-shrink-0">
                <button
                  type="button"
                  @click="emit('create-round', stage)"
                  class="p-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-200 border border-line transition-colors cursor-pointer"
                  title="Add Round"
                >
                  <i class="bi bi-plus-lg text-[10px]"></i>
                </button>
                <button
                  type="button"
                  @click="emit('edit-stage', stage)"
                  class="p-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-300 transition-colors cursor-pointer"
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
                  class="text-[11px] font-bold text-accent hover:underline cursor-pointer"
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
                    ? 'bg-elevated border-accent text-zinc-100'
                    : 'bg-transparent border-transparent hover:bg-surface text-zinc-300'
                ]"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <span
                    :class="[
                      'px-1.5 py-0.5 rounded font-mono text-[10px] font-black',
                      selectedRound?.id === round.id
                        ? 'bg-accent text-white'
                        : 'bg-elevated text-zinc-400'
                    ]"
                  >
                    R{{ round.round_number }}
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold truncate">{{ round.name }}</div>
                    <div class="text-[10px] text-zinc-400">
                      {{ getGroups(round).length }} / {{ round.number_of_groups }} lobbies
                    </div>
                  </div>
                </div>
                <i class="bi bi-chevron-right text-[10px] text-zinc-500"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT WORKSPACE: Active Round Lobbies & Quick Actions (8 cols) -->
      <div class="lg:col-span-8 bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5">
        <div v-if="!selectedRound" class="py-16 text-center space-y-3">
          <i class="bi bi-layers text-3xl text-zinc-600 block"></i>
          <h4 class="text-sm font-bold text-white">No Round Selected</h4>
          <p class="text-xs text-zinc-400">Add or select a round on the left to manage its lobby groups and matches.</p>
        </div>

        <template v-else>
          <!-- Active Round Header -->
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-line pb-4">
            <div class="space-y-1">
              <div class="flex items-center gap-2 text-[11px] text-zinc-400">
                <span class="text-zinc-200 font-bold">{{ selectedStage?.name }}</span>
                <i class="bi bi-chevron-right text-[9px]"></i>
                <span>Round {{ selectedRound.round_number }}</span>
                <span :class="['text-[9px] font-bold px-1.5 py-0.2 rounded border uppercase', getStatusClass(selectedRound.status)]">
                  {{ selectedRound.status }}
                </span>
              </div>
              <h3 class="text-lg font-black text-white flex items-center gap-2">
                <span>{{ selectedRound.name }} — Lobby Groups</span>
              </h3>
              <p class="text-xs text-zinc-400">
                {{ getGroups(selectedRound).length }} of {{ selectedRound.number_of_groups }} planned lobbies created.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                v-if="getGroups(selectedRound).length < selectedRound.number_of_groups"
                type="button"
                @click="emit('auto-generate-groups', selectedRound)"
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer "
              >
                <i class="bi bi-magic"></i>
                <span>Auto-Generate {{ selectedRound.number_of_groups - getGroups(selectedRound).length }} Lobbies</span>
              </button>

              <button
                type="button"
                @click="emit('create-group', { stage: selectedStage, round: selectedRound })"
                class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-plus-lg"></i>
                <span>Add Lobby</span>
              </button>

              <button
                v-if="getGroups(selectedRound).length > 0"
                type="button"
                @click="emit('bulk-matches', { round: selectedRound, group: null })"
                class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-3 py-2 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-calendar-plus text-zinc-200"></i>
                <span>Quick Schedule Round</span>
              </button>

              <button
                type="button"
                @click="emit('edit-round', { stage: selectedStage, round: selectedRound })"
                class="p-2 rounded-xl bg-elevated hover:bg-line text-zinc-300 border border-line cursor-pointer"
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
            class="py-10 px-4 text-center rounded-2xl border-2 border-dashed border-line bg-canvas space-y-3"
          >
            <p class="text-xs text-zinc-400">No lobby groups created for {{ selectedRound.name }} yet.</p>
            <div class="flex flex-wrap items-center justify-center gap-2">
              <button
                type="button"
                @click="emit('auto-generate-groups', selectedRound)"
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2 rounded-xl transition-all inline-flex items-center gap-1.5 cursor-pointer"
              >
                <i class="bi bi-magic"></i>
                <span>Auto-Generate {{ selectedRound.number_of_groups }} Lobbies</span>
              </button>
              <button
                type="button"
                @click="emit('create-group', { stage: selectedStage, round: selectedRound })"
                class="bg-elevated hover:bg-line text-zinc-200 text-xs font-bold px-4 py-2 rounded-xl transition-all cursor-pointer"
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
              class="rounded-2xl bg-canvas border border-line hover:border-line transition-all overflow-hidden flex flex-col justify-between"
            >
              <!-- Group Header -->
              <div class="p-3.5 sm:p-4 bg-surface border-b border-line flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-8 h-8 rounded-xl bg-elevated border border-line text-zinc-200 font-black flex items-center justify-center text-xs flex-shrink-0">
                    {{ formatGroupBadge(group.name, group.display_order) }}
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                      <h4 class="text-sm font-bold text-white truncate">{{ group.name }}</h4>
                      <span :class="['text-[9px] font-bold uppercase px-1.5 py-0.2 rounded border', getStatusClass(group.status)]">
                        {{ group.status }}
                      </span>
                    </div>
                    <p class="text-[11px] text-zinc-400">
                      {{ getGroupTeams(group).length }} Squads • {{ getMatches(group).length }} Matches
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-1">
                  <button
                    type="button"
                    @click="emit('configure-points', { round: selectedRound, group, pointSystem: getGroupPointSystems(group)[0] || null })"
                    class="px-2 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-[10px] font-semibold text-zinc-300 cursor-pointer"
                    title="Modify Lobby Scoring"
                  >
                    {{ getGroupPointSystems(group)[0]?.name || 'Set Points' }}
                  </button>
                  <button
                    type="button"
                    @click="emit('edit-group', { round: selectedRound, group })"
                    class="p-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-300 cursor-pointer"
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
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">Assigned Squads</span>
                    <button
                      type="button"
                      @click="emit('open-seeding', selectedRound.id)"
                      class="text-[10px] font-bold text-accent hover:underline cursor-pointer"
                    >
                      Manage in Seeding Board →
                    </button>
                  </div>
                  <div v-if="getGroupTeams(group).length === 0" class="text-[11px] text-zinc-500 italic">
                    No squads assigned yet.
                  </div>
                  <div v-else class="flex flex-wrap gap-1.5">
                    <span
                      v-for="t in getGroupTeams(group).slice(0, 8)"
                      :key="t.id"
                      class="px-2 py-0.5 rounded-md bg-surface border border-line text-[11px] text-zinc-200 font-medium"
                    >
                      {{ t.short_name || t.name }}
                    </span>
                    <span
                      v-if="getGroupTeams(group).length > 8"
                      class="px-2 py-0.5 rounded-md bg-elevated text-[11px] text-zinc-400 font-bold"
                    >
                      +{{ getGroupTeams(group).length - 8 }} more
                    </span>
                  </div>
                </div>

                <div class="pt-2 border-t border-line">
                  <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">Scheduled Matches</span>
                    <div class="flex items-center gap-2">
                      <button
                        type="button"
                        @click="emit('bulk-matches', { round: selectedRound, group })"
                        class="text-[10px] font-bold text-accent hover:underline cursor-pointer"
                      >
                        + Quick Generate
                      </button>
                      <button
                        type="button"
                        @click="emit('create-match', { round: selectedRound, group })"
                        class="text-[10px] font-bold text-zinc-300 hover:text-white cursor-pointer"
                      >
                        + Single Match
                      </button>
                    </div>
                  </div>
                  <div v-if="getMatches(group).length === 0" class="text-[11px] text-zinc-500 italic">
                    No matches scheduled yet.
                  </div>
                  <div v-else class="flex flex-wrap gap-1.5">
                    <button
                      v-for="m in getMatches(group)"
                      :key="m.id"
                      type="button"
                      @click="emit('manage-lineup', { group, match: m })"
                      class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-surface hover:bg-elevated border border-line text-[11px] text-zinc-200 cursor-pointer transition-colors"
                      title="Manage Match Lineup & Slots"
                    >
                      <span class="font-mono font-bold text-zinc-200">M{{ m.match_number }}</span>
                      <span>{{ m.map || 'Erangel' }}</span>
                      <span class="text-[10px] text-zinc-400">({{ unwrapList(m.teams).length }})</span>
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

