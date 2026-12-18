<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2">
        <Link href="/organizer/scrims" class="text-zinc-400 hover:text-white transition-colors">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span class="truncate">{{ series.name || 'Scrim Workspace' }}</span>
      </div>
    </template>

    <div class="max-w-7xl mx-auto space-y-4">
      <div class="bg-surface border border-line rounded-2xl p-4 space-y-3 sm:space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-elevated border border-line text-zinc-300">
                {{ series.game?.name || 'Game' }}
              </span>
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-elevated border border-line text-zinc-300">
                {{ formatMode(series.mode) }}
              </span>
              <span :class="['text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border', statusClass(series.status)]">
                {{ series.status }}
              </span>
            </div>

            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">
              {{ series.name }}
            </h2>
            <p class="text-xs text-zinc-400 max-w-2xl">
              {{ series.matches_per_session }} matches / session
              · {{ series.point_system?.name || 'Default point system' }}
              · {{ series.max_teams_per_slot }} teams / slot
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <button
              v-if="series.status === 'draft' || series.status === 'paused' || series.status === 'closed'"
              type="button"
              @click="postAction(`/organizer/scrims/${series.id}/activate`)"
              class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer"
            >
              Activate
            </button>
            <button
              v-if="series.status === 'active'"
              type="button"
              @click="postAction(`/organizer/scrims/${series.id}/pause`)"
              class="bg-amber-600/80 hover:bg-amber-500 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer"
            >
              Pause
            </button>
            <button
              v-if="series.status !== 'closed'"
              type="button"
              @click="postAction(`/organizer/scrims/${series.id}/close`)"
              class="bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer"
            >
              Close
            </button>
            <button
              type="button"
              @click="switchTab('settings')"
              class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
            >
              <i class="bi bi-pencil-square"></i>
              <span>Edit Settings</span>
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-3 border-t border-line">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            type="button"
            @click="switchTab(tab.id)"
            :class="[
              'px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer border',
              activeTab === tab.id
                ? 'bg-elevated border-accent text-zinc-100'
                : 'bg-canvas border-line text-zinc-400 hover:text-white hover:border-line',
            ]"
          >
            <i :class="['bi', tab.icon]"></i>
            <span>{{ tab.label }}</span>
            <span
              v-if="tab.badge !== undefined"
              :class="[
                'text-[10px] px-1.5 py-0.5 rounded font-black',
                tab.badgeTone === 'amber'
                  ? 'bg-amber-500/20 text-amber-300'
                  : 'bg-elevated text-zinc-300',
              ]"
            >
              {{ tab.badge }}
            </span>
          </button>
        </div>
      </div>

      <OverviewTab
        v-if="activeTab === 'overview'"
        :series="series"
        :sessions="sessions"
        :filters="filters"
        :pending-requests-count="pendingRequestsCount"
        @navigate-tab="switchTab"
      />

      <SettingsTab
        v-else-if="activeTab === 'settings'"
        :series="series"
        :point-systems="pointSystems"
        @navigate-tab="switchTab"
      />

      <PointSystemsTab
        v-else-if="activeTab === 'points'"
        :series="series"
        :sessions="sessions"
        :point-systems="pointSystems"
        :filters="filters"
        @create-point-system="openPointSystemModal"
        @edit-point-system="(ps) => openPointSystemModal({ pointSystem: ps, mode: 'edit' })"
        @set-series-default="setSeriesPointSystemDefault"
        @clear-session-override="clearSessionPointSystem"
        @navigate-tab="switchTab"
      />

      <SessionsTab
        v-else-if="activeTab === 'sessions'"
        :series="series"
        :sessions="sessions"
        :filters="filters"
        :point-systems="pointSystems"
        @change-date="changeDate"
        @generate-sessions="postAction(`/organizer/scrims/${series.id}/generate-sessions`)"
        @lock-session="(id) => postAction(`/organizer/scrims/sessions/${id}/lock`)"
        @unlock-session="(id) => postAction(`/organizer/scrims/sessions/${id}/unlock`)"
        @navigate-tab="switchTab"
        @customize-point-system="openPointSystemModal"
      />

      <RequestsTab
        v-else-if="activeTab === 'requests'"
        :series="series"
        :requests="pendingRequests"
        :pending-count="pendingRequestsCount"
      />

      <SquadsTab
        v-else-if="activeTab === 'squads'"
        :series="series"
        :sessions="sessions"
        :filters="filters"
        @change-date="changeDate"
      />

      <MatchesTab
        v-else-if="activeTab === 'matches'"
        :series="series"
        :sessions="sessions"
        :filters="filters"
        @change-date="changeDate"
        @lock-session="(id) => postAction(`/organizer/scrims/sessions/${id}/lock`)"
        @manage-results="openMatchResults"
        @manage-lineup="openMatchLineup"
      />

      <StandingsTab
        v-else-if="activeTab === 'standings'"
        :sessions="sessions"
        :series-standings="seriesStandings"
        :filters="filters"
        @change-date="changeDate"
        @change-standings-period="changeStandingsPeriod"
      />

      <VotingTab
        v-else-if="activeTab === 'polls'"
        parent-type="scrim"
        :tournament="series"
        :sessions="sessions"
        :teams="teams"
        :polls="pollList"
        @update:polls="pollList = $event"
      />
    </div>

    <MatchResultsDrawer
      :match="activeResultsContext?.match || null"
      :group="activeResultsContext?.group || null"
      :teams="teams"
      :default-point-systems="pointSystems"
      @close="closeMatchResults"
      @reset-results="resetMatchResults"
      @open-lineup="openLineupFromResults"
      @open-seeding="closeMatchResults(); switchTab('squads')"
      @open-teams="closeMatchResults(); switchTab('squads')"
    />

    <ScrimLineupDrawer
      :open="!!activeLineupContext"
      :session="activeLineupContext?.session || null"
      :match="activeLineupContext?.match || null"
      @close="activeLineupMatchId = null"
      @open-squads="activeLineupMatchId = null; switchTab('squads')"
    />

    <ScrimPointSystemModal
      :show="!!pointSystemModal"
      :mode="pointSystemModal?.mode || 'create'"
      :series-id="series.id"
      :assign-to="pointSystemModal?.assignTo || 'series'"
      :session-id="pointSystemModal?.sessionId || null"
      :point-system="pointSystemModal?.pointSystem || null"
      :default-point-systems="pointSystems"
      @close="pointSystemModal = null"
    />

    <DeleteConfirmModal
      :show="!!deleteModal.target"
      :target="deleteModal.target"
      :is-deleting="deleteModal.isDeleting"
      @close="closeDeleteModal"
      @confirm="confirmDelete"
    />
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';
import OverviewTab from '@/Components/Organizer/Scrim/OverviewTab.vue';
import SettingsTab from '@/Components/Organizer/Scrim/SettingsTab.vue';
import PointSystemsTab from '@/Components/Organizer/Scrim/PointSystemsTab.vue';
import SessionsTab from '@/Components/Organizer/Scrim/SessionsTab.vue';
import RequestsTab from '@/Components/Organizer/Scrim/RequestsTab.vue';
import SquadsTab from '@/Components/Organizer/Scrim/SquadsTab.vue';
import MatchesTab from '@/Components/Organizer/Scrim/MatchesTab.vue';
import StandingsTab from '@/Components/Organizer/Scrim/StandingsTab.vue';
import MatchResultsDrawer from '@/Components/Organizer/Tournament/MatchResultsDrawer.vue';
import VotingTab from '@/Components/Organizer/Tournament/VotingTab.vue';
import ScrimLineupDrawer from '@/Components/Organizer/Scrim/ScrimLineupDrawer.vue';
import ScrimPointSystemModal from '@/Components/Organizer/Scrim/ScrimPointSystemModal.vue';
import DeleteConfirmModal from '@/Components/Organizer/Tournament/DeleteConfirmModal.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  pendingRequests: { type: Array, default: () => [] },
  pendingRequestsCount: { type: Number, default: 0 },
  filters: { type: Object, default: () => ({ date: '' }) },
  pointSystems: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  seriesStandings: {
    type: Object,
    default: () => ({ period: 'all', from_date: null, to_date: null, rows: [] }),
  },
  polls: { type: Array, default: () => [] },
  initialTab: { type: String, default: 'overview' },
});

const validTabs = ['overview', 'settings', 'points', 'sessions', 'requests', 'squads', 'matches', 'standings', 'polls'];
const activeTab = ref(validTabs.includes(props.initialTab) ? props.initialTab : 'overview');
const pollList = ref([...(props.polls || [])]);
watch(() => props.polls, (next) => {
  pollList.value = [...(next || [])];
});
const activeResultsMatchId = ref(null);
const activeLineupMatchId = ref(null);
const pointSystemModal = ref(null);

function openPointSystemModal({
  pointSystem = null,
  mode = 'create',
  sessionId = null,
  assignTo = null,
} = {}) {
  const resolvedAssign = assignTo
    || (sessionId ? 'session' : 'series');
  pointSystemModal.value = {
    mode: mode === 'edit' && pointSystem?.is_custom ? 'edit' : 'create',
    pointSystem,
    sessionId,
    assignTo: resolvedAssign,
  };
}

function setSeriesPointSystemDefault(pointSystemId) {
  router.put(
    `/organizer/scrims/${props.series.id}`,
    { points_system_id: pointSystemId },
    { preserveScroll: true },
  );
}

function clearSessionPointSystem(sessionId) {
  router.put(
    `/organizer/scrims/sessions/${sessionId}/point-system`,
    { points_system_id: null },
    { preserveScroll: true },
  );
}

const bookingsCount = computed(() =>
  (props.sessions || []).reduce((n, s) => n + (s.bookings?.length || 0), 0),
);
const matchesCount = computed(() =>
  (props.sessions || []).reduce((n, s) => n + (s.matches?.length || 0), 0),
);
const openRequestsCount = computed(() =>
  (props.pendingRequests || []).filter((r) => r.status === 'pending' || r.status === 'waitlisted').length,
);
const pendingBadge = computed(() => props.pendingRequestsCount || openRequestsCount.value);

const customPointSystemsCount = computed(() =>
  (props.pointSystems || []).filter((ps) => ps.is_custom || Number(ps.scrim_series_id) === Number(props.series.id)).length,
);

const tabs = computed(() => [
  { id: 'overview', label: 'Overview', icon: 'bi-compass' },
  { id: 'settings', label: 'Settings', icon: 'bi-sliders' },
  { id: 'points', label: 'Point Systems', icon: 'bi-award', badge: customPointSystemsCount.value || undefined },
  { id: 'sessions', label: 'Slots', icon: 'bi-grid-3x3-gap', badge: props.sessions.length },
  {
    id: 'requests',
    label: 'Requests',
    icon: 'bi-inbox-fill',
    badge: pendingBadge.value,
    badgeTone: pendingBadge.value > 0 ? 'amber' : undefined,
  },
  { id: 'squads', label: 'Squads & Rosters', icon: 'bi-people-fill', badge: bookingsCount.value },
  { id: 'matches', label: 'Matches', icon: 'bi-controller', badge: matchesCount.value },
  { id: 'standings', label: 'Standings', icon: 'bi-bar-chart-line' },
  { id: 'polls', label: 'Polls', icon: 'bi-check2-square', badge: pollList.value.length || undefined },
]);

const activeResultsContext = computed(() => {
  if (!activeResultsMatchId.value) return null;
  for (const session of props.sessions) {
    const match = (session.matches || []).find(
      (m) => Number(m.id) === Number(activeResultsMatchId.value),
    );
    if (match) {
      const sessionPs = session.effective_point_system
        || session.point_system
        || props.series.point_system
        || null;
      return {
        match,
        session,
        group: {
          name: session.slot?.label || 'Session',
          point_systems: sessionPs ? [sessionPs] : [],
        },
      };
    }
  }
  return null;
});

const activeLineupContext = computed(() => {
  if (!activeLineupMatchId.value) return null;
  for (const session of props.sessions) {
    const match = (session.matches || []).find(
      (m) => Number(m.id) === Number(activeLineupMatchId.value),
    );
    if (match) {
      return { match, session };
    }
  }
  return null;
});

onMounted(() => {
  if (typeof window === 'undefined') return;
  const url = new URL(window.location.href);
  const resultsMatch = Number(url.searchParams.get('results_match') || 0);
  if (resultsMatch > 0) {
    activeTab.value = 'matches';
    activeResultsMatchId.value = resultsMatch;
    url.searchParams.delete('results_match');
    url.searchParams.delete('tab');
    window.history.replaceState({}, '', url.toString());
  }
});

function switchTab(tabId) {
  if (validTabs.includes(tabId)) activeTab.value = tabId;
}

function formatMode(mode) {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
}

function statusClass(status) {
  switch (status) {
    case 'active':
      return 'bg-elevated border-line text-emerald-400';
    case 'paused':
      return 'bg-elevated border-line text-amber-400';
    case 'closed':
      return 'bg-elevated border-line text-zinc-300';
    default:
      return 'bg-elevated border-line text-zinc-400';
  }
}

function changeDate(date) {
  router.get(`/organizer/scrims/${props.series.id}`, { date, tab: activeTab.value }, { preserveState: true, replace: true });
}

function changeStandingsPeriod({ period, from, to }) {
  router.get(`/organizer/scrims/${props.series.id}`, {
    date: props.filters?.date || undefined,
    tab: 'standings',
    standings_period: period || 'all',
    standings_from: from || undefined,
    standings_to: to || undefined,
  }, { preserveState: true, replace: true });
}

function postAction(url) {
  router.post(url);
}

function openMatchResults({ match }) {
  if (!match?.id) return;
  activeResultsMatchId.value = match.id;
  activeTab.value = 'matches';
}

function closeMatchResults() {
  activeResultsMatchId.value = null;
}

function openMatchLineup({ match }) {
  if (!match?.id) return;
  activeLineupMatchId.value = match.id;
}

function openLineupFromResults({ match }) {
  activeResultsMatchId.value = null;
  if (match?.id) activeLineupMatchId.value = match.id;
}

const deleteModal = reactive({ show: false, isDeleting: false, target: null });

function resetMatchResults({ match }) {
  if (!match?.id) return;
  deleteModal.target = {
    type: 'match_results',
    id: match.id,
    name: match.name || `Match ${match.match_number}`,
  };
}

function closeDeleteModal() {
  if (deleteModal.isDeleting) return;
  deleteModal.target = null;
}

function confirmDelete() {
  const t = deleteModal.target;
  if (!t || deleteModal.isDeleting) return;
  deleteModal.isDeleting = true;

  const opts = {
    preserveScroll: true,
    onFinish: () => {
      deleteModal.isDeleting = false;
      deleteModal.target = null;
    },
  };

  if (t.type === 'match_results') {
    router.delete('/organizer/matches/results', { data: { match_id: t.id }, ...opts });
  }
}
</script>
