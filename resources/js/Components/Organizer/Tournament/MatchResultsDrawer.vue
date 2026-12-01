<template>
  <div v-if="match" class="fixed inset-0 z-50 flex justify-end bg-canvas/80 backdrop-blur-sm">
    <div class="flex-1" @click="emit('close')"></div>

    <div class="w-full max-w-4xl bg-surface border-l border-line h-full flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center font-mono font-bold text-xs text-zinc-200 flex-shrink-0">
            M{{ match.match_number }}
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="text-base font-bold text-zinc-100 truncate">
                {{ match.name || `Match ${match.match_number}` }} — Results & Scoreboard
              </h3>
              <span
                v-if="hasSubmittedResults"
                class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-emerald-400 flex items-center gap-1"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Submitted
              </span>
            </div>
            <p class="text-[11px] text-zinc-400 mt-0.5">
              Lobby: <strong class="text-zinc-200">{{ group?.name }}</strong>
              • {{ match.map || 'Erangel' }}
              <span v-if="activePointSystem">
                • Rule: <strong class="text-zinc-200">{{ activePointSystem.name }}</strong> ({{ activePointSystem.kill_point }} pt/kill)
              </span>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 self-end sm:self-auto">
          <button
            v-if="hasSubmittedResults"
            type="button"
            @click="emit('reset-results', { match, group })"
            class="px-3 py-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 text-xs font-semibold cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Results</span>
          </button>

          <button
            type="button"
            @click="emit('close')"
            class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>

      <!-- Body -->
      <div class="relative flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 text-xs">
        <div
          v-if="isSubmitting"
          class="sticky top-0 z-20 rounded-xl border border-accent/40 bg-surface/95 px-4 py-3 text-xs text-zinc-100 flex items-center gap-2.5 shadow-lg"
        >
          <span class="w-4 h-4 border-2 border-accent/30 border-t-accent rounded-full animate-spin shrink-0"></span>
          <span>Saving official match results &amp; recalculating all leaderboards... Please wait.</span>
        </div>
        <!-- Empty Teams State -->
        <div
          v-if="rows.length === 0"
          class="py-12 px-4 text-center rounded-2xl border border-dashed border-line bg-canvas space-y-3"
        >
          <p class="text-zinc-400">
            No squads are assigned to this match or lobby group yet. Assign squads first to submit results.
          </p>
          <div class="flex justify-center gap-2">
            <button
              type="button"
              @click="emit('open-lineup')"
              class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-semibold cursor-pointer"
            >
              Open Match Lineup
            </button>
            <button
              type="button"
              @click="emit('open-seeding')"
              class="px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 font-semibold cursor-pointer"
            >
              Go to Seeding Board
            </button>
          </div>
        </div>

        <template v-else>
          <!-- Toolbar -->
          <div class="flex flex-wrap items-center justify-between gap-2 bg-canvas border border-line rounded-xl p-3">
            <div class="text-[11px] text-zinc-400">
              Enter each squad's finishing <strong class="text-zinc-200">Rank</strong> and <strong class="text-zinc-200">Kills</strong>. Placement & kill points calculate live.
            </div>

            <div class="flex items-center gap-2">
              <button
                type="button"
                @click="sortByRank"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
              >
                <i class="bi bi-sort-numeric-down mr-1"></i>Sort by Rank
              </button>
              <button
                type="button"
                @click="resequenceRanks"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
              >
                Auto-Rank 1..{{ rows.length }}
              </button>
            </div>
          </div>

          <p v-if="submitError" class="p-3 rounded-xl bg-red-950/30 border border-red-500/30 text-red-300 text-xs">
            {{ submitError }}
          </p>

          <!-- Scoreboard Rows -->
          <div class="space-y-2.5">
            <div
              v-for="row in rows"
              :key="row.team_id"
              class="rounded-xl bg-canvas border border-line overflow-hidden"
            >
              <!-- Main Squad Result Row -->
              <div class="p-3.5 grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-center">
                <!-- Rank -->
                <div class="col-span-1 sm:col-span-2 space-y-1">
                  <label class="block text-[10px] font-bold uppercase text-zinc-500">Rank #</label>
                  <input
                    v-model.number="row.rank"
                    type="number"
                    min="1"
                    max="99"
                    required
                    class="w-full bg-surface border border-line rounded-lg px-2.5 py-1.5 font-mono font-bold text-zinc-100 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Squad Name -->
                <div class="col-span-1 sm:col-span-3 min-w-0">
                  <div class="font-bold text-zinc-100 truncate">{{ row.name }}</div>
                  <div class="text-[10px] text-zinc-500 flex items-center gap-2 mt-0.5">
                    <span v-if="row.short_name" class="font-mono">[{{ row.short_name }}]</span>
                    <button
                      v-if="row.players.length > 0"
                      type="button"
                      @click="row.expanded = !row.expanded"
                      class="text-accent hover:underline font-semibold cursor-pointer"
                    >
                      {{ row.expanded ? 'Hide Players' : `Players (${row.players.length})` }}
                    </button>
                  </div>
                </div>

                <!-- Kills -->
                <div class="col-span-1 sm:col-span-2 space-y-1">
                  <label class="block text-[10px] font-bold uppercase text-zinc-500">Kills</label>
                  <input
                    v-model.number="row.kills"
                    type="number"
                    min="0"
                    class="w-full bg-surface border border-line rounded-lg px-2.5 py-1.5 font-mono text-zinc-100 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Bonus -->
                <div class="col-span-1 sm:col-span-1 space-y-1">
                  <label class="block text-[10px] font-bold uppercase text-zinc-500">Bonus</label>
                  <input
                    v-model.number="row.bonus_points"
                    type="number"
                    min="0"
                    class="w-full bg-surface border border-line rounded-lg px-2 py-1.5 font-mono text-zinc-200 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Penalty -->
                <div class="col-span-1 sm:col-span-1 space-y-1">
                  <label class="block text-[10px] font-bold uppercase text-zinc-500">Penalty</label>
                  <input
                    v-model.number="row.penalty_points"
                    type="number"
                    min="0"
                    class="w-full bg-surface border border-line rounded-lg px-2 py-1.5 font-mono text-zinc-200 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Live Calculated Points Breakdown -->
                <div class="col-span-2 sm:col-span-3 flex items-center justify-end gap-3 text-right">
                  <div class="text-[10px] text-zinc-500">
                    <div>Place: <strong class="text-zinc-300">{{ calcPlacementPoints(row.rank) }}</strong></div>
                    <div>Kill: <strong class="text-zinc-300">{{ calcKillPoints(row.kills) }}</strong></div>
                  </div>
                  <div class="px-3 py-1.5 rounded-lg bg-surface border border-line min-w-[64px]">
                    <div class="text-[9px] uppercase font-bold text-zinc-500">Total</div>
                    <div class="text-sm font-bold text-zinc-100 font-mono">{{ calcTotalPoints(row) }}</div>
                  </div>
                </div>
              </div>

              <!-- Expandable Player Stats -->
              <div v-if="row.expanded && row.players.length > 0" class="border-t border-line bg-surface/60 p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                    Player Stats (Optional)
                  </span>
                  <button
                    type="button"
                    @click="syncKillsFromPlayers(row)"
                    class="text-[11px] font-semibold text-accent hover:underline cursor-pointer"
                  >
                    Sum Kills to Squad ({{ sumPlayerKills(row) }})
                  </button>
                </div>

                <div class="space-y-2">
                  <div
                    v-for="p in row.players"
                    :key="p.player_id"
                    class="grid grid-cols-2 sm:grid-cols-12 gap-2 items-center p-2 rounded-lg bg-canvas border border-line"
                  >
                    <div class="col-span-2 sm:col-span-4 font-semibold text-zinc-200 truncate">
                      {{ p.name }}
                    </div>
                    <div class="col-span-1 sm:col-span-2">
                      <label class="block text-[9px] text-zinc-500">Kills</label>
                      <input v-model.number="p.kills" type="number" min="0" class="w-full bg-surface border border-line rounded px-2 py-1 text-[11px] text-zinc-100" />
                    </div>
                    <div class="col-span-1 sm:col-span-2">
                      <label class="block text-[9px] text-zinc-500">Assists</label>
                      <input v-model.number="p.assists" type="number" min="0" class="w-full bg-surface border border-line rounded px-2 py-1 text-[11px] text-zinc-100" />
                    </div>
                    <div class="col-span-1 sm:col-span-2">
                      <label class="block text-[9px] text-zinc-500">Damage</label>
                      <input v-model.number="p.damage" type="number" min="0" class="w-full bg-surface border border-line rounded px-2 py-1 text-[11px] text-zinc-100" />
                    </div>
                    <div class="col-span-1 sm:col-span-2">
                      <label class="block text-[9px] text-zinc-500">Headshots</label>
                      <input v-model.number="p.headshots" type="number" min="0" class="w-full bg-surface border border-line rounded px-2 py-1 text-[11px] text-zinc-100" />
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Footer -->
      <div v-if="rows.length > 0" class="p-4 border-t border-line bg-surface flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <span class="text-[11px] text-zinc-400">
          Saving marks the match <strong class="text-zinc-200">Completed</strong> and recalculates all leaderboards.
        </span>
        <button
          type="button"
          @click="submitResults"
          :disabled="isSubmitting"
          class="w-full sm:w-auto justify-center px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-semibold cursor-pointer flex items-center gap-1.5"
        >
          <span v-if="isSubmitting" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <span>{{ isSubmitting ? 'Saving & Recalculating...' : (hasSubmittedResults ? 'Update Results' : 'Submit Results') }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { getGroupPointSystems, getTeamPlayers, unwrapList } from './tournamentHelpers';

const props = defineProps({
  match: { type: Object, default: null },
  group: { type: Object, default: null },
  teams: { type: Array, default: () => [] },
  defaultPointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'reset-results', 'open-lineup', 'open-seeding']);

const isSubmitting = ref(false);
const submitError = ref('');
const rows = ref([]);

const existingResults = computed(() => unwrapList(props.match?.results));
const hasSubmittedResults = computed(() => existingResults.value.length > 0);

const activePointSystem = computed(() => {
  const groupSystems = getGroupPointSystems(props.group);
  return groupSystems.find((p) => p.status) || groupSystems[0] || props.defaultPointSystems[0] || null;
});

const placementRulesMap = computed(() => {
  const map = {};
  unwrapList(activePointSystem.value?.rules).forEach((r) => {
    map[Number(r.placement)] = Number(r.placement_points);
  });
  return map;
});

const killMultiplier = computed(() => Number(activePointSystem.value?.kill_point ?? 1));

const calcPlacementPoints = (rank) => placementRulesMap.value[Number(rank)] ?? 0;
const calcKillPoints = (kills) => Math.round((Number(kills) || 0) * killMultiplier.value);
const calcTotalPoints = (row) =>
  calcPlacementPoints(row.rank) +
  calcKillPoints(row.kills) +
  (Number(row.bonus_points) || 0) -
  (Number(row.penalty_points) || 0);

const findRosterPlayers = (teamId, savedPlayers = []) => {
  const fullTeam = props.teams.find((t) => Number(t.id) === Number(teamId));
  const roster = getTeamPlayers(fullTeam);
  const savedMap = new Map(savedPlayers.map((p) => [Number(p.player_id), p]));

  return roster.map((p) => {
    const saved = savedMap.get(Number(p.id));
    return {
      player_id: p.id,
      name: p.name,
      kills: saved ? Number(saved.kills) : 0,
      assists: saved ? Number(saved.assists) : 0,
      damage: saved ? Number(saved.damage) : 0,
      headshots: saved ? Number(saved.headshots) : 0,
    };
  });
};

watch(
  () => [props.match, props.group],
  ([m]) => {
    submitError.value = '';
    if (!m) {
      rows.value = [];
      return;
    }

    const matchTeams = unwrapList(m.teams);
    const groupTeams = unwrapList(props.group?.teams);
    const baseTeams = matchTeams.length > 0 ? matchTeams : groupTeams;
    const savedByTeamId = new Map(existingResults.value.map((r) => [Number(r.team_id), r]));

    // Ensure any teams with saved results are also included
    const mergedTeams = [...baseTeams];
    existingResults.value.forEach((res) => {
      if (!mergedTeams.some((t) => Number(t.id) === Number(res.team_id))) {
        mergedTeams.push({
          id: res.team_id,
          name: res.team_name || `Team #${res.team_id}`,
          short_name: res.team_short_name || '',
        });
      }
    });

    const builtRows = mergedTeams.map((t, idx) => {
      const saved = savedByTeamId.get(Number(t.id));
      const savedPlayers = unwrapList(saved?.players);
      return {
        team_id: t.id,
        name: t.name,
        short_name: t.short_name || '',
        rank: saved ? Number(saved.rank) : idx + 1,
        kills: saved ? Number(saved.kills) : 0,
        bonus_points: saved ? Number(saved.bonus_points) : 0,
        penalty_points: saved ? Number(saved.penalty_points) : 0,
        survival_time: saved ? Number(saved.survival_time) : 0,
        expanded: false,
        players: findRosterPlayers(t.id, savedPlayers),
      };
    });

    rows.value = builtRows.sort((a, b) => Number(a.rank) - Number(b.rank));
  },
  { immediate: true, deep: true }
);

const sortByRank = () => {
  rows.value = [...rows.value].sort((a, b) => Number(a.rank) - Number(b.rank));
};

const resequenceRanks = () => {
  rows.value = rows.value.map((r, idx) => ({ ...r, rank: idx + 1 }));
};

const sumPlayerKills = (row) =>
  row.players.reduce((sum, p) => sum + (Number(p.kills) || 0), 0);

const syncKillsFromPlayers = (row) => {
  row.kills = sumPlayerKills(row);
};

const submitResults = () => {
  if (!props.match || rows.value.length === 0) return;

  submitError.value = '';
  isSubmitting.value = true;

  const payload = {
    match_id: props.match.id,
    results: rows.value.map((r) => ({
      team_id: r.team_id,
      rank: Number(r.rank) || 1,
      kills: Number(r.kills) || 0,
      bonus_points: Number(r.bonus_points) || 0,
      penalty_points: Number(r.penalty_points) || 0,
      survival_time: Number(r.survival_time) || 0,
      players: r.players.map((p) => ({
        player_id: p.player_id,
        kills: Number(p.kills) || 0,
        assists: Number(p.assists) || 0,
        damage: Number(p.damage) || 0,
        headshots: Number(p.headshots) || 0,
      })),
    })),
  };

  router.post('/organizer/matches/results', payload, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => emit('close'),
    onError: (errors) => {
      submitError.value = Object.values(errors)[0] || 'Failed to submit match results.';
    },
    onFinish: () => {
      isSubmitting.value = false;
    },
  });
};
</script>

