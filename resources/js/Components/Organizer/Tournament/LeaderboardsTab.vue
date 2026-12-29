<template>
  <div class="space-y-6">
    <!-- Top Header & 5-Level Scope Switcher -->
    <div class="tx-panel rounded-2xl p-4 sm:p-6 space-y-5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h3 class="text-base font-bold tx-ink flex items-center gap-2">
            <i class="bi bi-bar-chart-line text-gold-light"></i>
            Leaderboards & Standings
          </h3>
          <p class="text-xs tx-muted mt-0.5">
            View standings by Tournament, Stage, Round, Lobby Group, or Match.
            Round Robin multi-group matches count toward each linked lobby’s group standings (that lobby’s squads only).
            Tie-breaker: Points &gt; Placement Pts &gt; Kill Pts.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
          <span
            v-if="liveMatchInProgress"
            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-[11px] font-semibold text-rose-500"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span>
            Live Match Active (Official Pending Finalize)
          </span>
          <span
            v-else-if="pusherConfig?.enabled"
            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-[11px] font-semibold text-emerald-500"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
            Pusher Auto-Sync
          </span>
          <button
            type="button"
            @click="showPosterModal = true"
            :disabled="currentRows.length === 0"
            class="tx-gold-btn-flat disabled:opacity-45 text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-image"></i>
            <span>Download Poster</span>
          </button>
          <button
            type="button"
            @click="emit('navigate-tab', 'matches')"
            class="tx-elevated hover:opacity-90 border tx-divider tx-ink text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-trophy"></i>
            <span>Submit Match Results</span>
          </button>
        </div>
      </div>

      <!-- Scope Pills & Design Switcher -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-3 border-t tx-divider">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="s in scopes"
            :key="s.id"
            type="button"
            @click="activeScope = s.id"
            :class="[
              'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer border flex items-center gap-1.5',
              activeScope === s.id
                ? 'tx-gold-btn-flat border border-gold/60'
                : 'tx-well tx-divider tx-muted hover:tx-ink'
            ]"
          >
            <i :class="['bi', s.icon]"></i>
            <span>{{ s.label }}</span>
          </button>
        </div>

        <!-- Leaderboard Design Toggle -->
        <div class="inline-flex items-center gap-1 rounded-xl border tx-divider tx-well p-1 self-start lg:self-auto">
          <button
            type="button"
            @click="boardDesign = 'classic'"
            :class="[
              'px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer flex items-center gap-1.5',
              boardDesign === 'classic'
                ? 'tx-elevated tx-ink border tx-divider'
                : 'tx-muted hover:tx-ink'
            ]"
          >
            <i class="bi bi-table"></i>
            <span>Classic Table</span>
          </button>
          <button
            type="button"
            @click="boardDesign = 'pro'"
            :class="[
              'px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer flex items-center gap-1.5',
              boardDesign === 'pro'
                ? 'bg-amber-500/20 text-amber-500 border border-amber-400/40'
                : 'tx-muted hover:tx-ink'
            ]"
          >
            <i class="bi bi-stars"></i>
            <span>Pro Board</span>
          </button>
        </div>
      </div>

      <!-- Target Selector + Search -->
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div v-if="activeScope !== 'tournament'" class="md:col-span-7">
          <select
            v-if="activeScope === 'stage'"
            v-model="selectedStageId"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
          >
            <option v-if="stages.length === 0" :value="null" disabled>No stages created yet</option>
            <option v-for="st in stages" :key="st.id" :value="String(st.id)">
              #{{ st.order }} · {{ st.name }}
            </option>
          </select>

          <select
            v-else-if="activeScope === 'round'"
            v-model="selectedRoundId"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
          >
            <option v-if="allRounds.length === 0" :value="null" disabled>No rounds created yet</option>
            <option v-for="r in allRounds" :key="r.id" :value="String(r.id)">
              {{ r.label }}
            </option>
          </select>

          <select
            v-else-if="activeScope === 'group'"
            v-model="selectedGroupId"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
          >
            <option v-if="allGroups.length === 0" :value="null" disabled>No lobby groups created yet</option>
            <option v-for="g in allGroups" :key="g.id" :value="String(g.id)">
              {{ g.label }}
            </option>
          </select>

          <select
            v-else-if="activeScope === 'match'"
            v-model="selectedMatchId"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
          >
            <option v-if="allMatches.length === 0" :value="null" disabled>No matches scheduled yet</option>
            <option v-for="m in allMatches" :key="m.id" :value="String(m.id)">
              {{ m.label }}
            </option>
          </select>
        </div>

        <div :class="activeScope === 'tournament' ? 'md:col-span-12' : 'md:col-span-5'" class="relative">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 tx-subtle text-xs"></i>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Filter squad in standings..."
            class="w-full tx-well rounded-xl pl-9 pr-4 py-2.5 text-xs tx-ink placeholder-zinc-500 focus:outline-none focus:border-gold"
          />
        </div>
      </div>

      <!-- Direct OBS Broadcast Overlay Strip for Active Scope -->
      <div
        v-if="obsToken"
        class="pt-3 border-t tx-divider flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
      >
        <div class="flex items-center gap-2 tx-muted min-w-0">
          <i class="bi bi-display text-gold-light shrink-0"></i>
          <span class="font-semibold tx-ink shrink-0">OBS Overlay ({{ activeScope }}):</span>
          <span class="truncate font-mono text-[11px] tx-muted">{{ obsOverlayUrl }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <select
            v-model="obsLayout"
            class="tx-well rounded-lg px-2.5 py-1.5 text-[11px] tx-ink focus:outline-none focus:border-gold"
          >
            <option value="side">OBS: Side Classic</option>
            <option value="side_pro">OBS: Side LAN Pro</option>
            <option value="table_pro">OBS: Pro Board</option>
            <option value="table">OBS: Classic Table</option>
          </select>
          <button
            type="button"
            @click="copyObsUrl"
            class="px-3 py-1.5 rounded-lg tx-gold-btn-flat text-[11px] font-semibold cursor-pointer flex items-center gap-1.5"
          >
            <i :class="['bi', copiedObs ? 'bi-check2' : 'bi-clipboard']"></i>
            <span>{{ copiedObs ? 'Copied' : 'Copy OBS URL' }}</span>
          </button>
          <a
            :href="obsOverlayUrl"
            target="_blank"
            rel="noopener"
            class="px-3 py-1.5 rounded-lg tx-elevated hover:opacity-90 border tx-divider tx-ink text-[11px] font-semibold flex items-center gap-1"
          >
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Preview</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Summary KPI Strip (when standings exist) -->
    <div v-if="currentRows.length > 0" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="tx-panel rounded-2xl p-4">
        <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block mb-1">Ranked Squads</span>
        <div class="text-xl font-bold tx-ink">{{ currentRows.length }}</div>
      </div>
      <div class="tx-panel rounded-2xl p-4">
        <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block mb-1">Current Leader</span>
        <div class="text-sm font-bold tx-ink truncate">{{ currentRows[0]?.team_name || '—' }}</div>
        <span class="text-[11px] tx-muted">{{ currentRows[0]?.points ?? 0 }} pts</span>
      </div>
      <div class="tx-panel rounded-2xl p-4">
        <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block mb-1">Most Kills</span>
        <div class="text-sm font-bold tx-ink truncate">{{ topKillsRow?.team_name || '—' }}</div>
        <span class="text-[11px] tx-muted">{{ topKillsRow?.kills ?? 0 }} kills</span>
      </div>
      <div class="tx-panel rounded-2xl p-4">
        <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle block mb-1">Scope</span>
        <div class="text-sm font-bold tx-ink truncate">{{ activeScopeLabel }}</div>
      </div>
    </div>

    <!-- Empty Standings State -->
    <div
      v-if="filteredRows.length === 0"
      class="tx-panel rounded-2xl p-10 sm:p-14 text-center space-y-3"
    >
      <div class="w-12 h-12 rounded-xl tx-elevated tx-muted text-xl flex items-center justify-center mx-auto">
        <i class="bi bi-bar-chart"></i>
      </div>
      <h4 class="text-sm font-bold tx-ink">
        {{ searchQuery ? 'No Squads Match Your Search' : 'No Standings Recorded Yet' }}
      </h4>
      <p class="text-xs tx-muted max-w-md mx-auto">
        {{
          searchQuery
            ? 'Try clearing your search filter to view all ranked squads.'
            : 'Standings update automatically once you submit results for at least one match in this scope.'
        }}
      </p>
      <div v-if="!searchQuery" class="pt-1">
        <button
          type="button"
          @click="emit('navigate-tab', 'matches')"
          class="px-4 py-2 rounded-xl tx-gold-btn-flat text-xs font-semibold cursor-pointer"
        >
          Go to Match Schedule
        </button>
      </div>
    </div>

    <!-- New Pro Championship Dual-Column Board Design -->
    <BgmiProBoard v-else-if="boardDesign === 'pro'" :data="proBoardPayload" />

    <!-- Classic Standings View -->
    <div v-else class="tx-panel rounded-2xl overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="tx-well border-b tx-divider text-[10px] uppercase tracking-wider tx-muted">
            <tr>
              <th class="px-5 py-3.5 font-bold">Rank</th>
              <th class="px-5 py-3.5 font-bold">Squad</th>
              <th class="px-4 py-3.5 font-bold text-center">Matches</th>
              <th class="px-4 py-3.5 font-bold text-center">Wins</th>
              <th class="px-4 py-3.5 font-bold text-center">Place Pts</th>
              <th class="px-4 py-3.5 font-bold text-center">Kills</th>
              <th class="px-5 py-3.5 font-bold text-right">Total Points</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--tx-border)]">
            <tr
              v-for="row in filteredRows"
              :key="`${row.team_id}-${row.rank}`"
              class="hover:tx-elevated/40 transition-colors"
            >
              <td class="px-5 py-3.5">
                <span
                  :class="[
                    'inline-flex items-center justify-center w-7 h-7 rounded-lg font-mono font-bold text-xs border',
                    row.rank === 1
                      ? 'bg-gold/15 border-gold tx-ink'
                      : row.rank <= 3
                        ? 'tx-elevated border-zinc-600 tx-ink'
                        : 'tx-well tx-divider tx-muted'
                  ]"
                >
                  #{{ row.rank }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <div class="font-bold tx-ink">{{ row.team_name }}</div>
                <div v-if="row.team_short_name" class="text-[10px] font-mono tx-subtle">
                  [{{ row.team_short_name }}]
                </div>
              </td>
              <td class="px-4 py-3.5 text-center font-mono tx-muted">{{ row.matches }}</td>
              <td class="px-4 py-3.5 text-center font-mono tx-muted">{{ row.wins }}</td>
              <td class="px-4 py-3.5 text-center font-mono tx-muted">{{ row.placement_points }}</td>
              <td class="px-4 py-3.5 text-center font-mono tx-muted">{{ row.kills }}</td>
              <td class="px-5 py-3.5 text-right font-mono font-bold text-sm tx-ink">
                {{ row.points }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List -->
      <div class="md:hidden divide-y divide-[var(--tx-border)]">
        <div
          v-for="row in filteredRows"
          :key="`mob-${row.team_id}-${row.rank}`"
          class="p-4 space-y-3"
        >
          <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <span
                :class="[
                  'inline-flex items-center justify-center w-8 h-8 rounded-lg font-mono font-bold text-xs border flex-shrink-0',
                  row.rank === 1
                    ? 'bg-gold/15 border-gold tx-ink'
                    : 'tx-well tx-divider tx-muted'
                ]"
              >
                #{{ row.rank }}
              </span>
              <div class="min-w-0">
                <div class="text-sm font-bold tx-ink truncate">{{ row.team_name }}</div>
                <div v-if="row.team_short_name" class="text-[10px] font-mono tx-subtle">
                  [{{ row.team_short_name }}]
                </div>
              </div>
            </div>

            <div class="text-right flex-shrink-0">
              <div class="text-base font-bold font-mono tx-ink">{{ row.points }}</div>
              <div class="text-[10px] uppercase tx-subtle font-semibold">Pts</div>
            </div>
          </div>

          <div class="grid grid-cols-4 gap-2 p-2.5 rounded-xl tx-well text-center">
            <div>
              <div class="text-[10px] tx-subtle">Matches</div>
              <div class="text-xs font-mono font-bold tx-ink">{{ row.matches }}</div>
            </div>
            <div>
              <div class="text-[10px] tx-subtle">Wins</div>
              <div class="text-xs font-mono font-bold tx-ink">{{ row.wins }}</div>
            </div>
            <div>
              <div class="text-[10px] tx-subtle">Place</div>
              <div class="text-xs font-mono font-bold tx-ink">{{ row.placement_points }}</div>
            </div>
            <div>
              <div class="text-[10px] tx-subtle">Kills</div>
              <div class="text-xs font-mono font-bold tx-ink">{{ row.kills }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <TemplatePosterModal
      :show="showPosterModal"
      category-type="leaderboard"
      :rows="posterRows"
      :default-tournament-name="tournamentName || 'Tournament Standings'"
      :default-group-name="activeScopeLabel"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { getGroups, getMatches, getRounds, unwrapList } from './tournamentHelpers';
import { usePusherLiveOverlay } from '@/Composables/usePusherLiveOverlay';
import BgmiProBoard from '@/Components/Obs/BgmiProBoard.vue';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  tournamentId: { type: [Number, String], default: null },
  tournamentName: { type: String, default: '' },
  obsToken: { type: String, default: '' },
  stages: { type: Array, default: () => [] },
  leaderboards: {
    type: Object,
    default: () => ({
      tournament: [],
      stages: {},
      rounds: {},
      groups: {},
      matches: {},
    }),
  },
});

const emit = defineEmits(['navigate-tab']);

const scopes = [
  { id: 'tournament', label: 'Tournament', icon: 'bi-trophy' },
  { id: 'stage', label: 'Stage', icon: 'bi-diagram-3' },
  { id: 'round', label: 'Round', icon: 'bi-layers' },
  { id: 'group', label: 'Lobby Group', icon: 'bi-collection' },
  { id: 'match', label: 'Match', icon: 'bi-controller' },
];

const activeScope = ref('tournament');
const boardDesign = ref('pro');
const obsLayout = ref('side_pro');
const searchQuery = ref('');
const liveMatchInProgress = ref(false);
const showPosterModal = ref(false);

const page = usePage();
const pusherConfig = computed(() => page.props.pusher || { enabled: false });

usePusherLiveOverlay({
  tournamentId: props.tournamentId,
  pusherConfig: pusherConfig.value,
  onScoreEvent: (payload) => {
    const action = payload?.action || '';
    if (action === 'finalized' || action === 'official_updated') {
      liveMatchInProgress.value = false;
      router.reload({ only: ['leaderboards'], preserveScroll: true, preserveState: true });
      return;
    }

    // Live mid-match updates only affect OBS live overlay, leaving official leaderboards untouched.
    liveMatchInProgress.value = true;
  },
});

const selectedStageId = ref(null);
const selectedRoundId = ref(null);
const selectedGroupId = ref(null);
const selectedMatchId = ref(null);

const allRounds = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      list.push({ id: r.id, label: `${s.name} → ${r.name}` });
    });
  });
  return list;
});

const allGroups = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        list.push({ id: g.id, label: `${s.name} → ${r.name} → ${g.name}` });
      });
    });
  });
  return list;
});

const allMatches = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        getMatches(g).forEach((m) => {
          list.push({
            id: m.id,
            label: `${s.name} → ${r.name} → ${g.name} → M${m.match_number} (${m.map || 'Erangel'})`,
          });
        });
      });
    });
  });
  return list;
});

watch(
  () => props.stages,
  (stages) => {
    if (stages.length > 0 && !stages.some((s) => String(s.id) === selectedStageId.value)) {
      selectedStageId.value = String(stages[0].id);
    }
    if (allRounds.value.length > 0 && !allRounds.value.some((r) => String(r.id) === selectedRoundId.value)) {
      selectedRoundId.value = String(allRounds.value[0].id);
    }
    if (allGroups.value.length > 0 && !allGroups.value.some((g) => String(g.id) === selectedGroupId.value)) {
      selectedGroupId.value = String(allGroups.value[0].id);
    }
    if (allMatches.value.length > 0 && !allMatches.value.some((m) => String(m.id) === selectedMatchId.value)) {
      selectedMatchId.value = String(allMatches.value[0].id);
    }
  },
  { immediate: true, deep: true }
);

const currentRows = computed(() => {
  const lb = props.leaderboards || {};
  if (activeScope.value === 'tournament') return unwrapList(lb.tournament);
  if (activeScope.value === 'stage') return unwrapList(lb.stages?.[selectedStageId.value]);
  if (activeScope.value === 'round') return unwrapList(lb.rounds?.[selectedRoundId.value]);
  if (activeScope.value === 'group') return unwrapList(lb.groups?.[selectedGroupId.value]);
  if (activeScope.value === 'match') return unwrapList(lb.matches?.[selectedMatchId.value]);
  return [];
});

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return currentRows.value;
  return currentRows.value.filter(
    (r) =>
      (r.team_name || '').toLowerCase().includes(q) ||
      (r.team_short_name || '').toLowerCase().includes(q)
  );
});

const topKillsRow = computed(() => {
  if (currentRows.value.length === 0) return null;
  return [...currentRows.value].sort((a, b) => Number(b.kills) - Number(a.kills))[0];
});

const activeScopeLabel = computed(() => {
  if (activeScope.value === 'tournament') return 'Overall Tournament';
  if (activeScope.value === 'stage') {
    return props.stages.find((s) => String(s.id) === selectedStageId.value)?.name || 'Stage';
  }
  if (activeScope.value === 'round') {
    return allRounds.value.find((r) => String(r.id) === selectedRoundId.value)?.label || 'Round';
  }
  if (activeScope.value === 'group') {
    return allGroups.value.find((g) => String(g.id) === selectedGroupId.value)?.label || 'Group';
  }
  return allMatches.value.find((m) => String(m.id) === selectedMatchId.value)?.label || 'Match';
});

const copiedObs = ref(false);

const activeTargetId = computed(() => {
  if (activeScope.value === 'tournament') return props.tournamentId;
  if (activeScope.value === 'stage') return selectedStageId.value;
  if (activeScope.value === 'round') return selectedRoundId.value;
  if (activeScope.value === 'group') return selectedGroupId.value;
  return selectedMatchId.value;
});

const proBoardPayload = computed(() => ({
  tournament_id: props.tournamentId,
  tournament_name: props.tournamentName || 'Tournament Standings',
  game_name: 'BGMI',
  scope: activeScope.value,
  scope_label: activeScopeLabel.value,
  subtitle: `${filteredRows.value.length} Ranked Squads`,
  is_live: liveMatchInProgress.value,
  alive_squads: filteredRows.value.length,
  total_squads: filteredRows.value.length,
  standings: filteredRows.value.map((r) => ({
    ...r,
    matches: r.matches ?? 1,
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    points: r.points ?? 0,
  })),
}));

const posterRows = computed(() =>
  currentRows.value.map((r, idx) => ({
    rank: r.rank ?? idx + 1,
    team_name: r.team_name || r.name || '',
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    kill_points: r.kill_points ?? r.kills ?? 0,
    points: r.points ?? 0,
  })),
);

const posterFilenamePrefix = computed(() =>
  `${props.tournamentName || 'tournament'}-${activeScope.value}-standings`,
);

const obsOverlayUrl = computed(() => {
  if (!props.obsToken) return '';
  const origin = typeof window !== 'undefined' ? window.location.origin : '';
  const params = new URLSearchParams({
    scope: activeScope.value,
    target_id: String(activeTargetId.value || props.tournamentId || 0),
    layout: obsLayout.value,
  });
  if (obsLayout.value === 'side' || obsLayout.value === 'side_pro') {
    params.set('side', 'right');
  }
  return `${origin}/obs/${props.obsToken}?${params.toString()}`;
});

const copyObsUrl = async () => {
  if (!obsOverlayUrl.value) return;
  try {
    await navigator.clipboard.writeText(obsOverlayUrl.value);
    copiedObs.value = true;
    setTimeout(() => {
      copiedObs.value = false;
    }, 2000);
  } catch {
    copiedObs.value = false;
  }
};
</script>

