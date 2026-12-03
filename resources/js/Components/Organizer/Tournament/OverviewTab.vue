<template>
  <div class="space-y-6">
    <!-- Guided Setup Checklist -->
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h3 class="text-sm sm:text-base font-black text-white flex items-center gap-2">
            <i class="bi bi-check2-circle text-zinc-200"></i>
            Tournament Setup Checklist
          </h3>
          <p class="text-xs text-zinc-400 mt-0.5">
            Follow these steps in order to get your lobbies and matches ready without confusion.
          </p>
        </div>

        <div class="flex items-center gap-3">
          <div class="text-right">
            <span class="text-xs font-black text-white">{{ completedCount }} / {{ checklistSteps.length }}</span>
            <span class="text-[10px] text-zinc-400 block">Steps Ready</span>
          </div>
          <div class="w-24 h-2 rounded-full bg-elevated overflow-hidden">
            <div
              class="h-full bg-accent transition-all duration-500"
              :style="{ width: `${Math.round((completedCount / checklistSteps.length) * 100)}%` }"
            ></div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div
          v-for="(step, idx) in checklistSteps"
          :key="step.key"
          :class="[
            'p-4 rounded-xl border flex flex-col justify-between gap-3 transition-all',
            step.done
              ? 'bg-canvas border-emerald-500/25'
              : 'bg-canvas border-line hover:border-line'
          ]"
        >
          <div class="space-y-1.5">
            <div class="flex items-center justify-between">
              <span
                :class="[
                  'w-6 h-6 rounded-lg flex items-center justify-center text-xs font-black',
                  step.done ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-elevated text-zinc-300'
                ]"
              >
                <i v-if="step.done" class="bi bi-check-lg"></i>
                <span v-else>{{ idx + 1 }}</span>
              </span>
              <span :class="['text-[10px] font-bold uppercase tracking-wider', step.done ? 'text-emerald-400' : 'text-zinc-400']">
                {{ step.done ? 'Complete' : 'Pending' }}
              </span>
            </div>
            <h4 class="text-xs font-bold text-white">{{ step.title }}</h4>
            <p class="text-[11px] text-zinc-400 leading-snug">{{ step.hint }}</p>
          </div>

          <button
            type="button"
            @click="emit('navigate-tab', step.targetTab)"
            :class="[
              'w-full py-2 px-3 rounded-lg text-[11px] font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5',
              step.done
                ? 'bg-elevated hover:bg-elevated text-zinc-300'
                : 'bg-elevated hover:bg-line text-zinc-200 border border-line'
            ]"
          >
            <span>{{ step.cta }}</span>
            <i class="bi bi-arrow-right"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Open Participation Link Control -->
    <OpenRegistrationCard :tournament="tournament" />

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Enrolled Squads</span>
        <div class="text-xl font-black text-white">{{ teams.length }} <span class="text-xs font-semibold text-zinc-500">/ {{ tournament.max_teams }}</span></div>
        <span class="text-[10px] text-zinc-400">{{ totalPlayersCount }} total players</span>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Competition Tree</span>
        <div class="text-xl font-black text-zinc-200">{{ stages.length }} Stages • {{ totalRoundsCount }} Rounds</div>
        <span class="text-[10px] text-zinc-400">{{ totalGroupsCount }} lobby groups</span>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Scheduled Matches</span>
        <div class="text-xl font-black text-zinc-200">{{ totalMatchesCount }}</div>
        <span class="text-[10px] text-zinc-400">{{ liveMatchesCount }} live right now</span>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-4">
        <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block mb-1">Schedule Window</span>
        <div class="text-xs font-bold text-white truncate">{{ formatDate(tournament.start_date) }}</div>
        <span class="text-[10px] text-zinc-400">Ends: {{ formatDate(tournament.end_date) }}</span>
      </div>
    </div>

    <!-- Settings & Official Rules -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4 min-w-0">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-gear text-zinc-300"></i>
            Tournament Settings
          </h3>
          <Link
            :href="`/organizer/tournaments/${tournament.id}/edit`"
            class="text-[11px] font-bold text-accent hover:underline flex-shrink-0"
          >
            Edit Settings
          </Link>
        </div>

        <div class="space-y-2.5 text-xs">
          <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Scoring System</span>
            <span class="text-zinc-200 font-bold capitalize">{{ tournament.settings?.leaderboard_type || 'Combined' }}</span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Check-in Required</span>
            <span :class="tournament.settings?.check_in_enabled ? 'text-emerald-400 font-bold' : 'text-zinc-500'">
              {{ tournament.settings?.check_in_enabled ? 'Yes' : 'No' }}
            </span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Allow Substitutes</span>
            <span :class="tournament.settings?.allow_substitute ? 'text-emerald-400 font-bold' : 'text-zinc-500'">
              {{ tournament.settings?.allow_substitute ? 'Yes' : 'No' }}
            </span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Auto-Qualify Teams</span>
            <span :class="tournament.settings?.auto_qualify ? 'text-emerald-400 font-bold' : 'text-zinc-500'">
              {{ tournament.settings?.auto_qualify ? 'Yes' : 'No' }}
            </span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-canvas border border-line rounded-xl">
            <span class="text-zinc-400">Registration Closes</span>
            <span class="text-zinc-200 font-bold">
              {{ tournament.settings?.registration_end ? formatDate(tournament.settings.registration_end) : 'Not set' }}
            </span>
          </div>
        </div>
      </div>

      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4 min-w-0">
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-shield-check text-zinc-300"></i>
          Official Rules
        </h3>

        <div class="p-4 bg-canvas border border-line rounded-xl min-h-[210px] max-h-[360px] overflow-y-auto overflow-x-hidden text-xs text-zinc-300 font-mono whitespace-pre-line break-words [overflow-wrap:anywhere] leading-relaxed">
          {{ tournament.settings?.rules || 'No custom rules defined for this tournament yet.' }}
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import OpenRegistrationCard from './OpenRegistrationCard.vue';
import {
  formatDate,
  getGroups,
  getGroupTeams,
  getMatches,
  getRounds,
  getTeamPlayers,
} from './tournamentHelpers';

const props = defineProps({
  tournament: { type: Object, required: true },
  stages: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  pendingRequestsCount: { type: Number, default: 0 },
});

const emit = defineEmits(['navigate-tab']);

const totalRoundsCount = computed(() =>
  props.stages.reduce((acc, s) => acc + getRounds(s).length, 0)
);

const totalGroupsCount = computed(() =>
  props.stages.reduce(
    (acc, s) => acc + getRounds(s).reduce((rAcc, r) => rAcc + getGroups(r).length, 0),
    0
  )
);

const allMatches = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        getMatches(g).forEach((m) => list.push(m));
      });
    });
  });
  return list;
});

const totalMatchesCount = computed(() => allMatches.value.length);
const liveMatchesCount = computed(() => allMatches.value.filter((m) => m.status === 'live').length);

const totalPlayersCount = computed(() =>
  props.teams.reduce((acc, t) => acc + getTeamPlayers(t).length, 0)
);

const assignedTeamsCount = computed(() => {
  const ids = new Set();
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        getGroupTeams(g).forEach((t) => ids.add(t.id));
      });
    });
  });
  return ids.size;
});

const checklistSteps = computed(() => [
  {
    key: 'teams',
    title: 'Squads & Rosters',
    done: props.teams.length >= 2,
    hint: props.teams.length > 0
      ? `${props.teams.length} squad(s) registered with ${totalPlayersCount.value} players.`
      : 'Register participating squads and their players.',
    cta: props.teams.length > 0 ? 'View Squads' : 'Add Squads',
    targetTab: 'teams',
  },
  {
    key: 'structure',
    title: 'Stages & Lobbies',
    done: totalGroupsCount.value > 0,
    hint: totalGroupsCount.value > 0
      ? `${props.stages.length} stage(s), ${totalGroupsCount.value} lobby group(s) configured.`
      : 'Create at least 1 stage, round, and lobby group.',
    cta: totalGroupsCount.value > 0 ? 'Manage Lobbies' : 'Build Structure',
    targetTab: 'structure',
  },
  {
    key: 'seeding',
    title: 'Assign Squads to Lobbies',
    done: assignedTeamsCount.value > 0 && totalGroupsCount.value > 0,
    hint: assignedTeamsCount.value > 0
      ? `${assignedTeamsCount.value} of ${props.teams.length} squad(s) placed into lobbies.`
      : 'Place registered squads into lobby groups (or auto-distribute).',
    cta: 'Open Seeding Board',
    targetTab: 'seeding',
  },
  {
    key: 'matches',
    title: 'Schedule Matches',
    done: totalMatchesCount.value > 0,
    hint: totalMatchesCount.value > 0
      ? `${totalMatchesCount.value} match(es) scheduled across your lobbies.`
      : 'Generate match schedule & maps for your lobbies.',
    cta: totalMatchesCount.value > 0 ? 'View Schedule' : 'Schedule Matches',
    targetTab: 'matches',
  },
]);

const completedCount = computed(() => checklistSteps.value.filter((s) => s.done).length);
</script>

