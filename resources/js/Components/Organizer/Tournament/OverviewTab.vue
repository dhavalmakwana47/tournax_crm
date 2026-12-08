<template>
  <div class="space-y-6">
    <!-- Interactive Step-by-Step Tournament Walkthrough & Summary -->
    <TournamentTutorialGuide
      context="workspace"
      :progress="workspaceTutorialProgress"
      @navigate-tab="emit('navigate-tab', $event)"
    />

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
import { Link, usePage } from '@inertiajs/vue3';
import OpenRegistrationCard from './OpenRegistrationCard.vue';
import TournamentTutorialGuide from '../TournamentTutorialGuide.vue';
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
const completedMatchesCount = computed(() => allMatches.value.filter((m) => m.status === 'completed').length);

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

const page = usePage();

const workspaceTutorialProgress = computed(() => ({
  orgConfigured: Boolean(page.props.auth?.user?.organization_name),
  hasTournament: true,
  tournamentId: props.tournament?.id ?? null,
  tournamentName: props.tournament?.name ?? null,
  hasPublished: Boolean(props.tournament?.status && props.tournament.status !== 'draft'),
  hasGroups: totalGroupsCount.value > 0,
  groupsCount: totalGroupsCount.value,
  hasTeams: props.teams.length > 0,
  teamsCount: props.teams.length,
  hasSeededTeams: assignedTeamsCount.value > 0 && totalGroupsCount.value > 0,
  hasMatches: totalMatchesCount.value > 0,
  matchesCount: totalMatchesCount.value,
  hasCompletedMatch: completedMatchesCount.value > 0,
  hasCompletedTournament: props.tournament?.status === 'completed',
}));
</script>

