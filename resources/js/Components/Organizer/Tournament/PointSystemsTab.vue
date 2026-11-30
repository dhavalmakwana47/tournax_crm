<template>
  <div class="space-y-6">
    <!-- Top Header & Explanation -->
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1">
        <h3 class="text-base font-bold text-zinc-100 flex items-center gap-2">
          <i class="bi bi-award text-accent"></i>
          Scoring & Point Systems
        </h3>
        <p class="text-xs text-zinc-400 max-w-2xl leading-relaxed">
          A default point system is automatically created for every lobby group and is required for all matches. You can modify kill points and placement rules per lobby or across an entire round anytime.
        </p>
      </div>

      <button
        v-if="allGroups.length > 0"
        type="button"
        @click="emit('create-point-system', { group: null, round: firstRound })"
        class="bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer self-start md:self-auto"
      >
        <i class="bi bi-sliders"></i>
        <span>Apply Preset to Round / Lobby</span>
      </button>
    </div>

    <!-- Global Defaults Banner -->
    <div class="bg-surface border border-line rounded-2xl p-5 space-y-3">
      <div class="flex items-center justify-between">
        <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-2">
          <i class="bi bi-globe"></i>
          Default Template Used for New Matches
        </h4>
        <span class="text-[11px] text-zinc-500">Auto-assigned whenever a new lobby group is created</span>
      </div>

      <div v-if="defaultPointSystems.length === 0" class="p-3.5 rounded-xl bg-canvas border border-line text-xs text-zinc-400">
        Default template: <strong class="text-zinc-200">Standard 10-Point System</strong> (<strong class="text-zinc-200">1.0 pt / kill</strong>, placements #1: 10, #2: 6, #3: 5, #4: 4, #5: 3, #6: 2, #7–8: 1).
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div
          v-for="def in defaultPointSystems"
          :key="def.id"
          class="p-4 rounded-xl bg-canvas border border-line space-y-2.5"
        >
          <div class="flex items-center justify-between gap-2">
            <div>
              <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-zinc-100">{{ def.name }}</span>
                <span v-if="def.is_default" class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300">
                  Global Default
                </span>
              </div>
              <p class="text-[11px] text-zinc-400 mt-0.5">{{ def.kill_point }} pt per kill • {{ unwrapList(def.rules).length }} ranked placements</p>
            </div>
          </div>

          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="r in unwrapList(def.rules).slice(0, 8)"
              :key="r.id || r.placement"
              class="text-[10px] px-2 py-0.5 rounded bg-surface border border-line text-zinc-300 font-mono"
            >
              #{{ r.placement }}: {{ r.placement_points }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty Lobbies State -->
    <div
      v-if="allGroups.length === 0"
      class="bg-surface border border-line rounded-2xl p-12 text-center space-y-3"
    >
      <p class="text-xs text-zinc-400">Create a Stage, Round, and Lobby Group first before managing point systems.</p>
      <button
        type="button"
        @click="emit('navigate-tab', 'structure')"
        class="bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2 rounded-xl cursor-pointer"
      >
        Go to Structure & Lobbies
      </button>
    </div>

    <!-- Lobby Groups Point Systems List -->
    <div v-else class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
        <div>
          <h4 class="text-sm font-bold text-zinc-100">Lobby Group Point Systems</h4>
          <p class="text-xs text-zinc-400">Modify kill points and placement tables for any lobby group.</p>
        </div>

        <select
          v-model="filterRoundId"
          class="bg-canvas border border-line rounded-xl px-3.5 py-2 text-xs text-zinc-200 focus:outline-none focus:border-accent"
        >
          <option value="all">All Rounds</option>
          <option v-for="r in allRounds" :key="r.id" :value="r.id">
            {{ r.stageName }} → {{ r.name }}
          </option>
        </select>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div
          v-for="entry in filteredGroups"
          :key="entry.group.id"
          class="p-4 rounded-2xl bg-canvas border border-line space-y-4 flex flex-col justify-between"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="text-[10px] font-semibold text-zinc-500 uppercase tracking-wider">
                  {{ entry.stageName }} → {{ entry.roundName }}
                </div>
                <h5 class="text-sm font-bold text-zinc-100 mt-0.5">{{ entry.group.name }}</h5>
              </div>

              <button
                v-if="getGroupPointSystems(entry.group).length === 0"
                type="button"
                @click="emit('create-point-system', { group: entry.group, round: entry.round })"
                class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              >
                + Set Scoring
              </button>
            </div>

            <!-- No matches / point system created yet -->
            <div
              v-if="getGroupPointSystems(entry.group).length === 0"
              class="p-3 rounded-xl bg-surface border border-line text-xs text-zinc-400 flex items-center justify-between"
            >
              <span>Auto-created when a match is added to this lobby</span>
              <button
                type="button"
                @click="emit('create-point-system', { group: entry.group, round: entry.round })"
                class="text-accent hover:underline font-semibold cursor-pointer"
              >
                Configure Now →
              </button>
            </div>

            <!-- Active Point System (Modify only, no Delete) -->
            <div v-else class="space-y-2.5">
              <div
                v-for="ps in getGroupPointSystems(entry.group)"
                :key="ps.id"
                class="p-3.5 rounded-xl bg-surface border border-line space-y-2.5"
              >
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="text-xs font-bold text-zinc-100">{{ ps.name }}</span>
                      <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        Required / Active
                      </span>
                    </div>
                    <p class="text-[11px] text-zinc-400 mt-0.5">
                      <strong class="text-zinc-200">{{ ps.kill_point }}</strong> pt / kill
                      <span v-if="ps.description"> • {{ ps.description }}</span>
                    </p>
                  </div>

                  <button
                    type="button"
                    @click="emit('edit-point-system', ps)"
                    class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer flex items-center gap-1.5 flex-shrink-0"
                    title="Modify Point System"
                  >
                    <i class="bi bi-pencil text-[10px]"></i>
                    <span>Modify</span>
                  </button>
                </div>

                <!-- Placement Chips -->
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="rule in sortedRules(ps)"
                    :key="rule.id || rule.placement"
                    class="text-[10px] px-2 py-0.5 rounded bg-canvas border border-line text-zinc-300 font-mono"
                  >
                    #{{ rule.placement }}: {{ rule.placement_points }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { getGroupPointSystems, getGroups, getRounds, unwrapList } from './tournamentHelpers';

const props = defineProps({
  stages: { type: Array, default: () => [] },
  defaultPointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits([
  'create-point-system',
  'edit-point-system',
  'navigate-tab',
]);

const filterRoundId = ref('all');

const allRounds = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      list.push({ id: r.id, stageName: s.name, name: r.name, round: r });
    });
  });
  return list;
});

const firstRound = computed(() => allRounds.value[0]?.round || null);

const allGroups = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        list.push({
          stageName: s.name,
          roundName: r.name,
          roundId: r.id,
          round: r,
          group: g,
        });
      });
    });
  });
  return list;
});

const filteredGroups = computed(() => {
  if (filterRoundId.value === 'all') return allGroups.value;
  return allGroups.value.filter((g) => g.roundId === filterRoundId.value);
});

const sortedRules = (ps) =>
  [...unwrapList(ps.rules)].sort((a, b) => Number(a.placement) - Number(b.placement));
</script>
