<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2 min-w-0">
        <Link href="/organizer/scrims" class="tx-muted hover:tx-ink transition-colors shrink-0">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span class="truncate tx-ink">{{ series.name || 'Scrim Workspace' }}</span>
      </div>
    </template>

    <div class="max-w-[1440px] mx-auto space-y-4 sm:space-y-5 pb-6">
      <!-- HERO COMMAND HEADER WITH ARTWORK BANNER -->
      <section class="tx-panel rounded-2xl overflow-hidden relative">
        <!-- Subtle game-colored left accent -->
        <span
          aria-hidden="true"
          class="absolute left-0 top-0 bottom-0 w-[3px] z-10"
          :style="{ backgroundColor: gameTheme(series.game?.name).accent }"
        ></span>

        <!-- Artwork Backdrop Header -->
        <div class="relative p-4 sm:p-5 overflow-hidden">
          <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <img
              :src="getScrimBgUrl(series.id)"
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
                  href="/organizer/scrims"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full tx-well tx-muted hover:tx-ink text-[10px] font-semibold transition-colors"
                >
                  <i class="bi bi-arrow-left"></i>
                  <span>All Scrims</span>
                </Link>
                <span
                  v-if="series.game?.name"
                  :class="[
                    'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border',
                    gameTheme(series.game?.name).softBadge,
                  ]"
                >
                  {{ series.game.name }}
                </span>
                <span class="text-[10px] font-mono font-bold uppercase tracking-wider px-2.5 py-1 rounded-full tx-well tx-ink">
                  {{ formatMode(series.mode) }}
                </span>
                <span :class="['inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border', statusClass(series.status)]">
                  <span :class="['w-1.5 h-1.5 rounded-full', statusDotClass(series.status)]"></span>
                  <span>{{ series.status }}</span>
                </span>
              </div>

              <h2 class="text-lg sm:text-2xl font-display font-extrabold tx-ink tracking-tight break-words leading-snug">
                {{ series.name }}
              </h2>
              <p class="text-[11px] sm:text-xs tx-muted max-w-2xl">
                {{ series.matches_per_session }} matches / lobby
                · {{ series.point_system?.name || 'Default point system' }}
                · {{ series.max_teams_per_slot }} teams / lobby
              </p>
            </div>

            <!-- Action Cluster -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <a
                v-if="series.slug && series.status === 'active'"
                :href="`/scrims/${series.slug}`"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl tx-well tx-ink hover:opacity-90 text-xs font-semibold transition-all"
              >
                <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                <span class="hidden sm:inline">Public Page</span>
              </a>

              <button
                v-if="series.status === 'draft' || series.status === 'paused' || series.status === 'closed'"
                type="button"
                @click="postAction(`/organizer/scrims/${series.id}/activate`)"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all cursor-pointer"
              >
                <i class="bi bi-play-fill"></i>
                <span>Activate</span>
              </button>
              <button
                v-if="series.status === 'active'"
                type="button"
                @click="postAction(`/organizer/scrims/${series.id}/pause`)"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition-all cursor-pointer"
              >
                <i class="bi bi-pause-fill"></i>
                <span>Pause</span>
              </button>
              <button
                v-if="series.status !== 'closed'"
                type="button"
                @click="postAction(`/organizer/scrims/${series.id}/close`)"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl tx-well tx-ink hover:opacity-90 text-xs font-bold transition-all cursor-pointer"
              >
                <span>Close</span>
              </button>
              <button
                type="button"
                @click="switchTab('settings')"
                class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl tx-gold-btn-flat text-xs font-bold shadow-sm transition-all cursor-pointer"
              >
                <i class="bi bi-pencil-square"></i>
                <span>Edit Settings</span>
              </button>
            </div>
          </div>

          <!-- Compact Telemetry Strip -->
          <div class="relative grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3 mt-4 pt-4 border-t tx-divider">
            <button
              type="button"
              @click="switchTab('sessions')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Lobbies</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ sessions.length }}
              </p>
            </button>
            <button
              type="button"
              @click="switchTab('squads')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Bookings</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ bookingsCount }}
              </p>
            </button>
            <button
              type="button"
              @click="switchTab('matches')"
              class="text-left p-2.5 sm:p-3 rounded-xl tx-well hover:opacity-95 transition-all cursor-pointer"
            >
              <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Matches</p>
              <p class="text-base sm:text-lg font-display font-extrabold tabular-nums tx-ink mt-0.5 leading-none">
                {{ matchesCount }}
              </p>
            </button>
            <button
              type="button"
              @click="switchTab('requests')"
              :class="[
                'text-left p-2.5 sm:p-3 rounded-xl border transition-all cursor-pointer',
                pendingBadge > 0
                  ? 'bg-amber-500/12 border-amber-500/35'
                  : 'tx-well',
              ]"
            >
              <p :class="['text-[10px] font-bold uppercase tracking-wider', pendingBadge > 0 ? 'text-amber-500' : 'tx-subtle']">
                Pending Requests
              </p>
              <p :class="['text-base sm:text-lg font-display font-extrabold tabular-nums mt-0.5 leading-none', pendingBadge > 0 ? 'text-amber-500' : 'tx-ink']">
                {{ pendingBadge }}
              </p>
            </button>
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
                    : (tab.badgeTone === 'amber'
                      ? 'bg-amber-500/20 text-amber-500'
                      : 'tx-elevated tx-muted'),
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
        :max-slot-days-ahead="maxScrimSlotDaysAhead"
        :max-slot-date="maxScrimSlotDate"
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
        :series-name="series.name || ''"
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
      :series-name="series.name || ''"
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
import { getScrimBgUrl } from '@/Composables/useTournamentArtwork';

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
  maxScrimSlotDaysAhead: { type: Number, default: null },
  maxScrimSlotDate: { type: String, default: null },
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
  { id: 'sessions', label: 'Lobbies', icon: 'bi-grid-3x3-gap', badge: props.sessions.length },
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
          name: session.slot?.label || 'Lobby',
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

function gameTheme(gameName) {
  const key = String(gameName || '').toLowerCase();
  if (key.includes('bgmi') || key.includes('battlegrounds') || key.includes('pubg')) {
    return {
      accent: '#f59e0b',
      softBadge: 'bg-amber-500/12 border-amber-500/30 text-amber-500',
    };
  }
  if (key.includes('free fire') || key.includes('ff')) {
    return {
      accent: '#f97316',
      softBadge: 'bg-orange-500/12 border-orange-500/30 text-orange-500',
    };
  }
  if (key.includes('valorant')) {
    return {
      accent: '#f43f5e',
      softBadge: 'bg-rose-500/12 border-rose-500/30 text-rose-500',
    };
  }
  if (key.includes('cod') || key.includes('call of duty')) {
    return {
      accent: '#10b981',
      softBadge: 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500',
    };
  }
  return {
    accent: '#d4a853',
    softBadge: 'bg-gold/15 border-gold/30 text-gold-light',
  };
}

function statusDotClass(status) {
  switch (status) {
    case 'active':
      return 'bg-emerald-400';
    case 'paused':
      return 'bg-amber-400';
    case 'closed':
      return 'bg-rose-400';
    default:
      return 'bg-zinc-400';
  }
}

function statusClass(status) {
  switch (status) {
    case 'active':
      return 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500';
    case 'paused':
      return 'bg-amber-500/12 border-amber-500/30 text-amber-500';
    case 'closed':
      return 'bg-rose-500/12 border-rose-500/30 text-rose-500';
    default:
      return 'tx-well tx-muted';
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
