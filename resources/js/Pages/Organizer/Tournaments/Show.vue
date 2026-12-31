<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2 min-w-0">
        <Link href="/organizer/tournaments" class="tx-muted hover:tx-ink transition-colors shrink-0">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span class="truncate tx-ink">{{ tournamentData.name || 'Tournament Workspace' }}</span>
      </div>
    </template>

    <div class="max-w-[1440px] mx-auto space-y-4 sm:space-y-5 pb-6">
      <!-- HERO COMMAND HEADER WITH ARTWORK BANNER -->
      <section class="tx-panel rounded-2xl overflow-hidden relative">
        <span
          aria-hidden="true"
          class="absolute left-0 top-0 bottom-0 w-[3px] z-10"
          :style="{ backgroundColor: gameTheme(tournamentData.game?.name).accent }"
        ></span>

        <div class="relative p-4 sm:p-5 overflow-hidden">
          <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <img
              :src="getTournamentBgUrl(tournamentData.id)"
              alt=""
              class="w-full h-full object-cover object-center opacity-20"
            />
            <div
              class="absolute inset-0"
              style="background: linear-gradient(135deg, color-mix(in srgb, var(--tx-surface) 92%, transparent) 0%, color-mix(in srgb, var(--tx-surface) 78%, transparent) 100%);"
            ></div>
          </div>

          <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2 min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <Link
                  href="/organizer/tournaments"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full tx-well tx-muted hover:tx-ink text-[10px] font-semibold transition-colors"
                >
                  <i class="bi bi-arrow-left"></i>
                  <span>All Tournaments</span>
                </Link>
                <span
                  v-if="tournamentData.game?.name"
                  :class="[
                    'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border',
                    gameTheme(tournamentData.game?.name).softBadge,
                  ]"
                >
                  {{ tournamentData.game.name }}
                </span>
                <span class="text-[10px] font-mono font-bold uppercase tracking-wider px-2.5 py-1 rounded-full tx-well tx-ink">
                  {{ formatMode(tournamentData.mode) }}
                </span>
                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full tx-well tx-muted">
                  {{ formatType(tournamentData.tournament_type) }}
                </span>
              </div>

              <h2 class="text-lg sm:text-2xl font-display font-extrabold tx-ink tracking-tight break-words leading-snug">
                {{ tournamentData.name }}
              </h2>
              <p v-if="tournamentData.description" class="text-[11px] sm:text-xs tx-muted max-w-2xl line-clamp-2">
                {{ tournamentData.description }}
              </p>
            </div>

            <!-- Action Cluster -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <div data-tour="workspace-status" class="flex items-center gap-1.5 tx-well rounded-full px-3 h-9">
                <span :class="['w-1.5 h-1.5 rounded-full shrink-0', statusDotClass(tournamentData.status)]"></span>
                <select
                  :value="tournamentData.status"
                  @change="updateStatus($event.target.value)"
                  class="bg-transparent text-[11px] font-bold uppercase tracking-wider tx-ink focus:outline-none cursor-pointer"
                >
                  <option value="draft" class="bg-[var(--tx-surface)] tx-ink">Draft</option>
                  <option value="published" class="bg-[var(--tx-surface)] tx-ink">Published</option>
                  <option value="live" class="bg-[var(--tx-surface)] tx-ink">Live</option>
                  <option value="completed" class="bg-[var(--tx-surface)] tx-ink">Completed</option>
                </select>
              </div>

              <a
                v-if="tournamentData.slug && ['published', 'live', 'completed'].includes(tournamentData.status)"
                :href="`/tournaments/${tournamentData.slug}`"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl tx-well tx-ink hover:opacity-90 text-xs font-semibold transition-all"
              >
                <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                <span class="hidden sm:inline">Public Page</span>
              </a>

              <Link
                :href="`/organizer/participation-requests?tournament_id=${tournamentData.id}`"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl tx-well tx-ink hover:opacity-90 text-xs font-bold transition-all"
              >
                <i class="bi bi-inbox"></i>
                <span>Requests</span>
                <span
                  v-if="pendingRequestsCount > 0"
                  class="px-1.5 py-0.5 rounded-full bg-amber-500/20 border border-amber-500/35 text-amber-500 text-[10px] font-black leading-none"
                >
                  {{ pendingRequestsCount }}
                </span>
              </Link>

              <Link
                :href="`/organizer/tournaments/${tournamentData.id}/edit`"
                class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl tx-gold-btn-flat text-xs font-bold shadow-sm transition-all"
              >
                <i class="bi bi-pencil-square"></i>
                <span>Edit Settings</span>
              </Link>
            </div>
          </div>

          <!-- Compact Clickable Telemetry Strip -->
          <div class="relative grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3 mt-4 pt-4 border-t tx-divider">
            <button
              type="button"
              @click="switchTab('structure')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Stages</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ stageList.length }}
              </p>
            </button>
            <button
              type="button"
              @click="switchTab('teams')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Squads</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ teamList.length }}<span class="text-xs font-semibold tx-subtle">/{{ tournamentData.max_teams || '∞' }}</span>
              </p>
            </button>
            <button
              type="button"
              @click="switchTab('matches')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Matches</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ totalMatchesCount }}
              </p>
            </button>
            <Link
              :href="`/organizer/participation-requests?tournament_id=${tournamentData.id}`"
              :class="[
                'text-left p-2.5 sm:p-3 rounded-xl border transition-all block',
                pendingRequestsCount > 0
                  ? 'bg-amber-500/12 border-amber-500/35'
                  : 'tx-well',
              ]"
            >
              <p :class="['text-[10px] font-bold uppercase tracking-wider', pendingRequestsCount > 0 ? 'text-amber-500' : 'tx-subtle']">
                Pending Requests
              </p>
              <p :class="['text-base sm:text-lg font-display font-extrabold tabular-nums mt-0.5 leading-none', pendingRequestsCount > 0 ? 'text-amber-500' : 'tx-ink']">
                {{ pendingRequestsCount }}
              </p>
            </Link>
          </div>
        </div>
      </section>

      <!-- STICKY UNIFIED SEGMENTED TAB BAR -->
      <div class="sticky top-0 z-20 -mx-1 px-1 py-1 backdrop-blur-md" style="background-color: color-mix(in srgb, var(--tx-canvas) 88%, transparent);">
        <div class="relative">
          <nav class="tx-panel rounded-2xl p-1 sm:p-1.5 flex items-center gap-1 overflow-x-auto no-scrollbar lg:flex-wrap pr-8 lg:pr-1.5">
            <button
              v-for="tab in tabs"
              :key="tab.id"
              type="button"
              :data-tour="`tab-${tab.id}`"
              @click="switchTab(tab.id)"
              :class="[
                'inline-flex items-center gap-1.5 px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer',
                activeTab === tab.id
                  ? 'tx-gold-btn-flat shadow-sm'
                  : 'tx-muted hover:tx-ink hover:bg-[var(--tx-elevated)]',
              ]"
            >
              <i :class="['bi', tab.icon]"></i>
              <span>{{ tab.label }}</span>
              <span
                v-if="tab.badge !== undefined"
                :class="[
                  'text-[10px] px-1.5 py-0.5 rounded-md font-bold tabular-nums leading-none',
                  activeTab === tab.id
                    ? 'bg-white/20 text-white'
                    : 'tx-elevated tx-muted',
                ]"
              >
                {{ tab.badge }}
              </span>
            </button>
          </nav>
          <div
            aria-hidden="true"
            class="lg:hidden pointer-events-none absolute inset-y-0 right-0 w-9 rounded-r-2xl"
            style="background: linear-gradient(to left, var(--tx-surface), transparent);"
          ></div>
        </div>
      </div>

      <!-- TAB 1: OVERVIEW & SETUP CHECKLIST -->
      <OverviewTab
        v-if="activeTab === 'overview'"
        :tournament="tournamentData"
        :stages="stageList"
        :teams="teamList"
        :pending-requests-count="pendingRequestsCount"
        @navigate-tab="switchTab"
      />

      <!-- TAB 2: STRUCTURE & LOBBIES (MASTER-DETAIL) -->
      <StructureTab
        v-else-if="activeTab === 'structure'"
        :stages="stageList"
        @create-stage="openStructureModal('stage', 'create')"
        @edit-stage="(stage) => openStructureModal('stage', 'edit', { stage })"
        @delete-stage="(stage) => openDelete('stage', stage.id, stage.name)"
        @create-round="(stage) => openStructureModal('round', 'create', { stage })"
        @edit-round="({ stage, round }) => openStructureModal('round', 'edit', { stage, round })"
        @delete-round="({ round }) => openDelete('round', round.id, round.name)"
        @create-group="({ stage, round }) => openStructureModal('group', 'create', { stage, round })"
        @edit-group="({ round, group }) => openStructureModal('group', 'edit', { round, group })"
        @delete-group="({ group }) => openDelete('group', group.id, group.name)"
        @auto-generate-groups="autoGenerateGroups"
        @create-match="({ round, group }) => openStructureModal('match', 'create', { round, group })"
        @edit-match="({ group, match }) => openStructureModal('match', 'edit', { group, match })"
        @manage-lineup="({ group, match }) => openMatchLineup(group, match)"
        @bulk-matches="openBulkMatches"
        @open-seeding="openSeedingForRound"
        @configure-points="({ round, group, pointSystem }) => pointSystem ? openPointSystemModal('edit', { pointSystem }) : openPointSystemModal('create', { round, group })"
      />

      <!-- TAB 3: SQUADS & PLAYER ROSTERS -->
      <TeamsTab
        v-else-if="activeTab === 'teams'"
        :tournament="tournamentData"
        :teams="teamList"
        :participation-requests="participationRequestList"
        :stages="stageList"
        :max-teams="tournamentData.max_teams || 16"
        :max-players="tournamentData.max_players_per_team || 4"
        @create-team="openCreateTeamModal"
        @edit-team="openEditTeamModal"
        @delete-team="(team) => openDelete('team', team.id, team.name)"
        @open-roster="(team) => { activeRosterTeamId = team.id; }"
        @open-seeding="switchTab('seeding')"
      />

      <!-- TAB 4: LOBBY SEEDING BOARD -->
      <SeedingTab
        v-else-if="activeTab === 'seeding'"
        :stages="stageList"
        :teams="teamList"
        :initial-round-id="seedingRoundId"
        @navigate-tab="switchTab"
        @unassign-team="({ groupId, teamId, groupName, teamName }) => openDelete('group_team', teamId, teamName, groupName, groupId)"
        @reset-group="({ groupId, groupName }) => openDelete('group_seeding', groupId, groupName)"
      />

      <!-- TAB 5: MATCH SCHEDULE -->
      <MatchesTab
        v-else-if="activeTab === 'matches'"
        :stages="stageList"
        @create-match="({ round, group }) => openStructureModal('match', 'create', { round, group })"
        @edit-match="({ group, match }) => openStructureModal('match', 'edit', { group, match })"
        @manage-lineup="({ group, match }) => openMatchLineup(group, match)"
        @manage-results="({ group, match }) => openMatchResults(group, match)"
        @delete-match="({ match, group }) => openDelete('match', match.id, match.name || `Match ${match.match_number}`, group.name)"
        @bulk-matches="openBulkMatches"
        @navigate-tab="switchTab"
      />

      <!-- TAB 6: POINT SYSTEMS -->
      <PointSystemsTab
        v-else-if="activeTab === 'points'"
        :stages="stageList"
        :default-point-systems="defaultPointSystemList"
        @create-point-system="({ group, round }) => openPointSystemModal('create', { group, round })"
        @edit-point-system="(ps) => openPointSystemModal('edit', { pointSystem: ps })"
        @navigate-tab="switchTab"
      />

      <!-- TAB 7: LEADERBOARDS (5 SCOPES) -->
      <LeaderboardsTab
        v-else-if="activeTab === 'leaderboards'"
        :tournament-id="tournamentData.id"
        :tournament-name="tournamentData.name || ''"
        :obs-token="tournamentData.obs_token || ''"
        :stages="stageList"
        :leaderboards="leaderboards"
        @navigate-tab="switchTab"
      />

      <!-- TAB 8: STATISTICS (PLAYER / MVP - 5 SCOPES) -->
      <PlayerLeaderboardsTab
        v-else-if="activeTab === 'statistics'"
        :tournament-id="tournamentData.id"
        :tournament-name="tournamentData.name || ''"
        :stages="stageList"
        :player-leaderboards="playerLeaderboards"
        @navigate-tab="switchTab"
      />

      <!-- TAB 8: POLLS -->
      <VotingTab
        v-else-if="activeTab === 'polls'"
        :tournament="tournamentData"
        :stages="stageList"
        :teams="teamList"
        :polls="pollList"
        @update:polls="pollList = $event"
      />
    </div>

    <!-- TEAM CREATE / EDIT MODAL -->
    <div v-if="showTeamModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-sm">
      <div class="tx-panel rounded-t-3xl sm:rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-2xl">
        <div class="flex items-center justify-between border-b tx-divider pb-4">
          <h3 class="text-sm font-display font-bold tx-ink flex items-center gap-2">
            <i class="bi bi-shield-shaded text-gold-light"></i>
            {{ teamModalMode === 'create' ? 'Register New Squad' : 'Edit Squad Details' }}
          </h3>
          <button type="button" @click="showTeamModal = false" class="tx-muted hover:tx-ink cursor-pointer"><i class="bi bi-x-lg"></i></button>
        </div>

        <form @submit.prevent="submitTeamForm" novalidate class="space-y-4 text-xs">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Squad Name <span class="text-rose-500">*</span></label>
            <input v-model="teamForm.name" type="text" required maxlength="40" placeholder="e.g. Team Soul" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
            <p v-if="teamForm.errors.name" class="text-rose-500 text-[11px]">{{ teamForm.errors.name }}</p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <label class="block font-bold tx-muted">Short Tag</label>
              <input v-model="teamForm.short_name" type="text" maxlength="6" placeholder="SOUL" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink uppercase focus:outline-none focus:border-gold" />
              <p v-if="teamForm.errors.short_name" class="text-rose-500 text-[11px]">{{ teamForm.errors.short_name }}</p>
            </div>
            <div class="space-y-1.5">
              <label class="block font-bold tx-muted">Country Code</label>
              <input v-model="teamForm.country" type="text" maxlength="4" placeholder="IN" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink uppercase focus:outline-none focus:border-gold" />
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t tx-divider">
            <button type="button" @click="showTeamModal = false" class="px-4 py-2 rounded-xl tx-elevated tx-muted font-bold cursor-pointer">Cancel</button>
            <button type="submit" :disabled="teamForm.processing" class="px-4 py-2 rounded-xl tx-gold-btn-flat font-bold cursor-pointer">
              {{ teamModalMode === 'create' ? 'Register Squad' : 'Save Changes' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- SLIDE-OVER ROSTER DRAWER -->
    <TeamRosterDrawer
      :team="activeRosterTeam"
      :tournament-id="tournamentData.id"
      :max-players="tournamentData.max_players_per_team || 4"
      :metadata="metadata"
      @close="activeRosterTeamId = null"
      @edit-team="openEditTeamModal"
      @delete-player="({ team, player }) => openDelete('player', player.id, `${player.name} (${team.name})`)"
    />

    <!-- SLIDE-OVER MATCH LINEUP & SLOTS DRAWER -->
    <MatchLineupDrawer
      :match="activeLineupContext?.match || null"
      :group="activeLineupContext?.group || null"
      :round-groups="activeLineupContext?.roundGroups || []"
      :tournament-name="tournamentData.name || ''"
      @close="activeLineupMatchId = null"
      @open-seeding="activeLineupMatchId = null; switchTab('seeding')"
    />

    <!-- SLIDE-OVER MATCH RESULTS & SCOREBOARD DRAWER -->
    <MatchResultsDrawer
      :match="activeResultsContext?.match || null"
      :group="activeResultsContext?.group || null"
      :teams="teamList"
      :default-point-systems="defaultPointSystemList"
      @close="closeMatchResults"
      @reset-results="({ match }) => openDelete('match_results', match.id, match.name || `Match ${match.match_number}`)"
      @open-lineup="openLineupFromResults"
      @open-seeding="activeResultsMatchId = null; switchTab('seeding')"
      @open-teams="activeResultsMatchId = null; switchTab('teams')"
    />

    <!-- STRUCTURE / MATCH MODALS -->
    <StructureModals
      :modal-type="structureModal.type"
      :mode="structureModal.mode"
      :context="structureModal.context"
      :tournament-id="tournamentData.id"
      :stages="stageList"
      :metadata="metadata"
      @close="structureModal.type = null"
    />

    <BulkMatchModal
      :show="bulkMatchState.show"
      :stages="stageList"
      :initial-round="bulkMatchState.round"
      :initial-group="bulkMatchState.group"
      @close="bulkMatchState.show = false"
    />

    <PointSystemModal
      :show="pointSystemModal.show"
      :mode="pointSystemModal.mode"
      :stages="stageList"
      :default-point-systems="defaultPointSystemList"
      :initial-group="pointSystemModal.group"
      :initial-round="pointSystemModal.round"
      :point-system="pointSystemModal.pointSystem"
      @close="pointSystemModal.show = false"
    />

    <DeleteConfirmModal
      :show="deleteModal.show"
      :target="deleteModal.target"
      :is-deleting="deleteModal.isDeleting"
      @close="deleteModal.show = false"
      @confirm="executeDelete"
    />
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { applyValidationErrors } from '../../../Utils/formValidation';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import OverviewTab from '../../../Components/Organizer/Tournament/OverviewTab.vue';
import StructureTab from '../../../Components/Organizer/Tournament/StructureTab.vue';
import TeamsTab from '../../../Components/Organizer/Tournament/TeamsTab.vue';
import SeedingTab from '../../../Components/Organizer/Tournament/SeedingTab.vue';
import MatchesTab from '../../../Components/Organizer/Tournament/MatchesTab.vue';
import MatchLineupDrawer from '../../../Components/Organizer/Tournament/MatchLineupDrawer.vue';
import MatchResultsDrawer from '../../../Components/Organizer/Tournament/MatchResultsDrawer.vue';
import PointSystemsTab from '../../../Components/Organizer/Tournament/PointSystemsTab.vue';
import LeaderboardsTab from '../../../Components/Organizer/Tournament/LeaderboardsTab.vue';
import PlayerLeaderboardsTab from '../../../Components/Organizer/Tournament/PlayerLeaderboardsTab.vue';
import VotingTab from '../../../Components/Organizer/Tournament/VotingTab.vue';
import PointSystemModal from '../../../Components/Organizer/Tournament/PointSystemModal.vue';
import TeamRosterDrawer from '../../../Components/Organizer/Tournament/TeamRosterDrawer.vue';
import StructureModals from '../../../Components/Organizer/Tournament/StructureModals.vue';
import BulkMatchModal from '../../../Components/Organizer/Tournament/BulkMatchModal.vue';
import DeleteConfirmModal from '../../../Components/Organizer/Tournament/DeleteConfirmModal.vue';
import { getTournamentBgUrl } from '@/Composables/useTournamentArtwork';

const gameTheme = (gameName) => {
  const key = String(gameName || '').toLowerCase();
  if (key.includes('bgmi') || key.includes('battlegrounds') || key.includes('pubg')) {
    return { accent: '#f59e0b', softBadge: 'bg-amber-500/12 border-amber-500/30 text-amber-500' };
  }
  if (key.includes('free fire') || key.includes('ff')) {
    return { accent: '#f97316', softBadge: 'bg-orange-500/12 border-orange-500/30 text-orange-500' };
  }
  if (key.includes('valorant')) {
    return { accent: '#f43f5e', softBadge: 'bg-rose-500/12 border-rose-500/30 text-rose-500' };
  }
  if (key.includes('cod') || key.includes('call of duty')) {
    return { accent: '#10b981', softBadge: 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500' };
  }
  return { accent: '#d4a853', softBadge: 'bg-gold/15 border-gold/30 text-gold-light' };
};

const statusDotClass = (status) => {
  if (status === 'live') return 'bg-emerald-400';
  if (status === 'published') return 'bg-gold';
  if (status === 'completed') return 'bg-amber-400';
  return 'bg-zinc-400';
};
import {
  formatMode,
  formatType,
  getGroupPointSystems,
  getGroups,
  getMatches,
  getRounds,
  getStatusClass,
  unwrapList,
} from '../../../Components/Organizer/Tournament/tournamentHelpers';

const props = defineProps({
  tournament: { type: Object, required: true },
  stages: { type: [Array, Object], default: () => [] },
  teams: { type: [Array, Object], default: () => [] },
  participationRequests: { type: [Array, Object], default: () => [] },
  defaultPointSystems: { type: [Array, Object], default: () => [] },
  leaderboards: { type: Object, default: () => ({ tournament: [], stages: {}, rounds: {}, groups: {}, matches: {} }) },
  playerLeaderboards: { type: Object, default: () => ({ tournament: [], stages: {}, rounds: {}, groups: {}, matches: {} }) },
  polls: { type: Array, default: () => [] },
  metadata: { type: Object, default: () => ({}) },
  initialTab: { type: String, default: 'overview' },
});

const validTabs = ['overview', 'teams', 'structure', 'seeding', 'matches', 'points', 'leaderboards', 'statistics', 'polls'];
const normalizedInitialTab = props.initialTab === 'voting'
  ? 'polls'
  : (props.initialTab === 'player-leaderboards' ? 'statistics' : props.initialTab);
const activeTab = ref(validTabs.includes(normalizedInitialTab) ? normalizedInitialTab : 'overview');
const seedingRoundId = ref(null);
const pollList = ref([...(props.polls || [])]);

const tournamentData = computed(() => props.tournament?.data || props.tournament);
const stageList = computed(() => unwrapList(props.stages));
const teamList = computed(() => unwrapList(props.teams));
const participationRequestList = computed(() => unwrapList(props.participationRequests));
const pendingRequestsCount = computed(
  () => participationRequestList.value.filter((req) => req.status === 'pending').length,
);
const defaultPointSystemList = computed(() => unwrapList(props.defaultPointSystems));

const totalMatchesCount = computed(() =>
  stageList.value.reduce(
    (acc, s) =>
      acc +
      getRounds(s).reduce(
        (rAcc, r) => rAcc + getGroups(r).reduce((gAcc, g) => gAcc + getMatches(g).length, 0),
        0
      ),
    0
  )
);

const totalPointSystemsCount = computed(() =>
  stageList.value.reduce(
    (acc, s) =>
      acc +
      getRounds(s).reduce(
        (rAcc, r) => rAcc + getGroups(r).reduce((gAcc, g) => gAcc + getGroupPointSystems(g).length, 0),
        0
      ),
    0
  )
);

const tabs = computed(() => [
  { id: 'overview', label: 'Overview', icon: 'bi-compass' },
  {
    id: 'teams',
    label: 'Squads & Rosters',
    icon: 'bi-people-fill',
    badge: pendingRequestsCount.value > 0
      ? `${teamList.value.length} (+${pendingRequestsCount.value})`
      : teamList.value.length,
  },
  { id: 'structure', label: 'Structure & Lobbies', icon: 'bi-diagram-3-fill', badge: stageList.value.length },
  { id: 'seeding', label: 'Lobby Seeding', icon: 'bi-grid-1x2-fill' },
  { id: 'matches', label: 'Match Schedule', icon: 'bi-calendar2-week', badge: totalMatchesCount.value },
  { id: 'points', label: 'Point Systems', icon: 'bi-award', badge: totalPointSystemsCount.value },
  { id: 'leaderboards', label: 'Leaderboards', icon: 'bi-bar-chart-line' },
  { id: 'statistics', label: 'Statistics', icon: 'bi-bar-chart-steps' },
  { id: 'polls', label: 'Polls', icon: 'bi-check2-square', badge: pollList.value.length },
]);

const switchTab = (tabId) => {
  activeTab.value = tabId;
  const url = new URL(window.location.href);
  url.searchParams.set('tab', tabId);
  window.history.replaceState({}, '', url.toString());
};

const openSeedingForRound = (roundId) => {
  seedingRoundId.value = roundId;
  switchTab('seeding');
};

const updateStatus = (status) => {
  router.patch(
    `/organizer/tournaments/${tournamentData.value.id}/status`,
    { status },
    { preserveState: true, preserveScroll: true }
  );
};

// Structure / Match Modals
const structureModal = reactive({ type: null, mode: 'create', context: {} });
const openStructureModal = (type, mode, context = {}) => {
  structureModal.type = type;
  structureModal.mode = mode;
  structureModal.context = context;
};

const bulkMatchState = reactive({ show: false, round: null, group: null });
const openBulkMatches = ({ round, group }) => {
  bulkMatchState.round = round || null;
  bulkMatchState.group = group || null;
  bulkMatchState.show = true;
};

const pointSystemModal = reactive({
  show: false,
  mode: 'create',
  group: null,
  round: null,
  pointSystem: null,
});
const openPointSystemModal = (mode, { group = null, round = null, pointSystem = null } = {}) => {
  pointSystemModal.mode = mode;
  pointSystemModal.group = group;
  pointSystemModal.round = round;
  pointSystemModal.pointSystem = pointSystem;
  pointSystemModal.show = true;
};

const autoGenerateGroups = (round) => {
  router.post(
    '/organizer/groups/generate',
    { round_id: round.id, count: round.number_of_groups },
    { preserveState: true, preserveScroll: true }
  );
};

// Team Modal & Roster Drawer
const activeRosterTeamId = ref(null);
const activeRosterTeam = computed(
  () => teamList.value.find((t) => Number(t.id) === Number(activeRosterTeamId.value)) || null
);

const activeLineupMatchId = ref(null);
const activeLineupContext = computed(() => {
  if (!activeLineupMatchId.value) return null;
  for (const s of stageList.value) {
    for (const r of getRounds(s)) {
      const roundGroups = getGroups(r);
      for (const g of roundGroups) {
        const found = getMatches(g).find((m) => Number(m.id) === Number(activeLineupMatchId.value));
        if (found) {
          const linkedIds = Array.isArray(found.group_ids)
            ? found.group_ids.map((id) => Number(id)).filter((id) => id > 0)
            : [];
          const linkedGroups = linkedIds.length > 0
            ? roundGroups.filter((rg) => linkedIds.includes(Number(rg.id)))
            : roundGroups;
          return {
            group: g,
            match: found,
            roundGroups: linkedGroups.length > 0 ? linkedGroups : [g],
          };
        }
      }
    }
  }
  return null;
});

const openMatchLineup = (_group, match) => {
  activeLineupMatchId.value = match.id;
};

const activeResultsMatchId = ref(null);
const activeResultsContext = computed(() => {
  if (!activeResultsMatchId.value) return null;
  for (const s of stageList.value) {
    for (const r of getRounds(s)) {
      for (const g of getGroups(r)) {
        const found = getMatches(g).find((m) => Number(m.id) === Number(activeResultsMatchId.value));
        if (found) return { group: g, match: found };
      }
    }
  }
  return null;
});

const openMatchResults = (_group, match) => {
  activeResultsMatchId.value = match.id;
};

const closeMatchResults = () => {
  activeResultsMatchId.value = null;
  if (typeof window === 'undefined') return;
  const url = new URL(window.location.href);
  if (url.searchParams.has('results_match')) {
    url.searchParams.delete('results_match');
    window.history.replaceState({}, '', url.toString());
  }
};

onMounted(() => {
  if (typeof window === 'undefined') return;
  const url = new URL(window.location.href);
  const resultsMatch = Number(url.searchParams.get('results_match') || 0);
  if (resultsMatch > 0) {
    activeTab.value = 'matches';
    activeResultsMatchId.value = resultsMatch;
    url.searchParams.delete('results_match');
    window.history.replaceState({}, '', url.toString());
  }
});

const openLineupFromResults = () => {
  const id = activeResultsMatchId.value;
  activeResultsMatchId.value = null;
  activeLineupMatchId.value = id;
};

const showTeamModal = ref(false);
const teamModalMode = ref('create');
const teamForm = useForm({ tournament_id: null, team_id: null, name: '', short_name: '', country: 'US' });

const openCreateTeamModal = () => {
  teamModalMode.value = 'create';
  teamForm.clearErrors();
  teamForm.reset();
  teamForm.tournament_id = tournamentData.value.id;
  teamForm.country = 'US';
  showTeamModal.value = true;
};

const openEditTeamModal = (team) => {
  teamModalMode.value = 'edit';
  teamForm.clearErrors();
  teamForm.tournament_id = tournamentData.value.id;
  teamForm.team_id = team.id;
  teamForm.name = team.name;
  teamForm.short_name = team.short_name || '';
  teamForm.country = team.country || 'US';
  showTeamModal.value = true;
};

const submitTeamForm = () => {
  const errors = {};
  const trimmedName = teamForm.name.trim();
  if (!trimmedName || trimmedName.length > 40) {
    errors.name = trimmedName
      ? 'Squad name cannot exceed 40 characters.'
      : 'Squad name is required.';
  }
  if (teamForm.short_name && teamForm.short_name.trim().length > 6) {
    errors.short_name = 'Short tag cannot exceed 6 characters.';
  }
  if (!applyValidationErrors(teamForm, errors)) {
    return;
  }

  const opts = {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => {
      showTeamModal.value = false;
      teamForm.reset();
    },
  };
  if (teamModalMode.value === 'create') teamForm.post('/organizer/teams', opts);
  else teamForm.put('/organizer/teams', opts);
};

// Delete Confirmation Modal
const deleteModal = reactive({ show: false, isDeleting: false, target: null });
const openDelete = (type, id, name, parentName = '', groupId = null) => {
  deleteModal.target = { type, id, name, parentName, groupId };
  deleteModal.show = true;
};

const executeDelete = () => {
  const t = deleteModal.target;
  if (!t) return;
  deleteModal.isDeleting = true;

  const opts = {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => {
      deleteModal.isDeleting = false;
      deleteModal.show = false;
      deleteModal.target = null;
    },
  };

  if (t.type === 'stage') router.delete('/organizer/stages', { data: { stage_id: t.id }, ...opts });
  else if (t.type === 'round') router.delete('/organizer/rounds', { data: { round_id: t.id }, ...opts });
  else if (t.type === 'group') router.delete('/organizer/groups', { data: { group_id: t.id }, ...opts });
  else if (t.type === 'match') router.delete('/organizer/matches', { data: { match_id: t.id }, ...opts });
  else if (t.type === 'team') router.delete('/organizer/teams', { data: { team_id: t.id, tournament_id: tournamentData.value.id }, ...opts });
  else if (t.type === 'player') router.delete('/organizer/players', { data: { player_id: t.id, tournament_id: tournamentData.value.id }, ...opts });
  else if (t.type === 'group_team') router.post('/organizer/groups/remove-team', { group_id: t.groupId, team_id: t.id }, opts);
  else if (t.type === 'group_seeding') router.post('/organizer/groups/reset-seeding', { group_id: t.id }, opts);
  else if (t.type === 'point_system') router.delete('/organizer/point-systems', { data: { point_system_id: t.id }, ...opts });
  else if (t.type === 'match_results') router.delete('/organizer/matches/results', { data: { match_id: t.id }, ...opts });
};
</script>
