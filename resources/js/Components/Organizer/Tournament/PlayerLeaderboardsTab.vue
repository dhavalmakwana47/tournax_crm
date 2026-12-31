<template>
  <div class="space-y-5">
    <!-- Top Header & 5-Level Scope Switcher -->
    <div class="tx-panel rounded-2xl p-4 sm:p-6 space-y-4">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-bold tx-ink flex items-center gap-2">
            <i class="bi bi-bar-chart-steps text-amber-400"></i>
            Statistics
          </h3>
          <p class="text-xs tx-muted mt-0.5">
            Player statistics and MVP rankings across Tournament, Stage, Round, Lobby Group, or Match.
            Tie-breaker: Kills &gt; Damage &gt; Survival &gt; Assists &gt; Headshots &gt; Revives &gt; Fewer Matches.
          </p>
        </div>

        <div v-if="!publicMode" class="flex flex-wrap items-center gap-2 self-start md:self-auto">
          <span
            v-if="pusherConfig?.enabled"
            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-[11px] font-semibold text-emerald-500"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
            Pusher Auto-Sync
          </span>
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

      <!-- 5-Level Scope Pills -->
      <div class="flex flex-wrap items-center gap-2 pt-3 border-t tx-divider">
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

      <!-- Target Selector + Search + Sort Dropdown -->
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
        <div v-if="activeScope !== 'tournament'" class="md:col-span-5">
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
            <option v-if="allMatches.length === 0" :value="null" disabled>No matches created yet</option>
            <option v-for="m in allMatches" :key="m.id" :value="String(m.id)">
              {{ m.label }}
            </option>
          </select>
        </div>

        <div :class="activeScope === 'tournament' ? 'md:col-span-8' : 'md:col-span-4'" class="relative">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 tx-muted text-xs"></i>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search player name, UID, or squad..."
            class="w-full tx-well rounded-xl pl-9 pr-3.5 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
          />
        </div>

        <div :class="activeScope === 'tournament' ? 'md:col-span-4' : 'md:col-span-3'">
          <select
            :value="sortSelectValue"
            @change="onSortSelect($event.target.value)"
            class="w-full tx-well rounded-xl px-3 py-2.5 text-xs tx-ink focus:outline-none focus:border-gold"
            aria-label="Sort statistics by column"
          >
            <option v-for="opt in sortOptions" :key="opt.value" :value="opt.value">
              Sort: {{ opt.label }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- Compact MVP Spotlight Banner (#1 Player in Current Scope) -->
    <div
      v-if="mvpPlayer"
      class="relative overflow-hidden rounded-2xl border border-amber-400/45 bg-gradient-to-r from-amber-500/15 via-[#101828] to-[#0b1220] p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-lg"
    >
      <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-amber-300 via-amber-400 to-transparent"></div>

      <div class="flex items-center gap-3.5 min-w-0">
        <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-amber-300 via-amber-400 to-orange-500 text-zinc-950 flex flex-col items-center justify-center shrink-0 shadow-[0_0_20px_rgba(251,191,36,0.4)]">
          <i class="bi bi-crown-fill text-xs leading-none"></i>
          <span class="text-[9px] font-black uppercase tracking-wider mt-0.5 leading-none">MVP</span>
        </div>

        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded bg-amber-400/20 border border-amber-400/40 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-widest text-amber-300">
              {{ activeScopeLabel }} MVP
            </span>
            <span v-if="mvpPlayer.team_name" class="inline-flex items-center gap-1.5 text-xs text-zinc-300 truncate">
              <img
                v-if="mvpPlayer.team_logo"
                :src="mvpPlayer.team_logo"
                :alt="mvpPlayer.team_name"
                class="h-4 w-4 rounded-sm object-cover shrink-0"
              />
              <span class="font-semibold truncate">{{ mvpPlayer.team_name }}</span>
            </span>
          </div>

          <h4 class="mt-0.5 text-xl sm:text-2xl font-display font-black uppercase tracking-wide text-white truncate">
            {{ mvpPlayer.player_name }}
          </h4>
          <p v-if="mvpPlayer.player_uid" class="text-[10px] font-mono text-zinc-400">
            UID: {{ mvpPlayer.player_uid }}
          </p>
        </div>
      </div>

      <div class="grid grid-cols-4 sm:flex sm:items-center gap-2 sm:gap-3 shrink-0">
        <div class="rounded-xl bg-black/35 border border-amber-400/35 px-3 py-2 text-center min-w-[66px]">
          <div class="text-[9px] font-bold uppercase tracking-wider text-amber-300">Kills</div>
          <div class="text-lg font-mono font-black text-white leading-tight tabular-nums">{{ mvpPlayer.kills }}</div>
        </div>
        <div class="rounded-xl bg-black/30 border border-white/10 px-3 py-2 text-center min-w-[66px]">
          <div class="text-[9px] font-bold uppercase tracking-wider text-zinc-400">Damage</div>
          <div class="text-lg font-mono font-black text-white leading-tight tabular-nums">{{ mvpPlayer.damage }}</div>
        </div>
        <div class="rounded-xl bg-black/30 border border-white/10 px-3 py-2 text-center min-w-[66px]">
          <div class="text-[9px] font-bold uppercase tracking-wider text-zinc-400">Avg K</div>
          <div class="text-lg font-mono font-black text-sky-300 leading-tight tabular-nums">{{ mvpPlayer.avg_kills }}</div>
        </div>
        <div class="rounded-xl bg-black/30 border border-white/10 px-3 py-2 text-center min-w-[66px]">
          <div class="text-[9px] font-bold uppercase tracking-wider text-zinc-400">Matches</div>
          <div class="text-lg font-mono font-black text-zinc-200 leading-tight tabular-nums">{{ mvpPlayer.matches }}</div>
        </div>
      </div>
    </div>

    <!-- Full Player Rankings Table -->
    <div class="tx-panel rounded-2xl overflow-hidden">
      <div class="px-4 sm:px-5 py-3 border-b tx-divider flex items-center justify-between gap-2">
        <span class="text-xs font-bold tx-ink uppercase tracking-wider">
          {{ activeScopeLabel }} Statistics
        </span>
        <span class="text-[11px] font-mono tx-muted">
          {{ filteredRows.length }} {{ filteredRows.length === 1 ? 'player' : 'players' }}
        </span>
      </div>

      <div v-if="filteredRows.length === 0" class="px-6 py-12 text-center space-y-2">
        <i class="bi bi-person-x text-3xl tx-muted block"></i>
        <p class="text-sm font-semibold tx-ink">No player stats recorded for this selection yet</p>
        <p class="text-xs tx-muted max-w-md mx-auto">
          Submit finalized match results with per-player kills/stats to automatically compute MVP and player leaderboards across all 5 levels.
        </p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="tx-well border-b tx-divider text-[10px] font-extrabold uppercase tracking-wider tx-muted">
              <th
                class="py-2.5 px-3 text-center w-14 cursor-pointer hover:tx-ink"
                title="MVP Rank — Click to sort by official MVP ranking"
                @mouseenter="showTooltip($event, 'Rank', 'Official MVP ranking position. Click to reset default sort.')"
                @mouseleave="hideTooltip"
                @click="toggleSort('rank')"
              >
                <span class="border-b border-dotted border-current/40 pb-0.5">#</span>
                <SortArrow :active="sortKey === 'rank'" :dir="sortDir" />
              </th>
              <th
                class="py-2.5 px-3 cursor-pointer hover:tx-ink transition-colors"
                title="Player Name — Click to sort alphabetically"
                @mouseenter="showTooltip($event, 'Player', 'Sort players alphabetically by name.')"
                @mouseleave="hideTooltip"
                @click="toggleSort('player_name')"
              >
                <span class="inline-flex items-center gap-0.5 border-b border-dotted border-current/40 pb-0.5">
                  <span>Player</span>
                  <SortArrow :active="sortKey === 'player_name'" :dir="sortDir" />
                </span>
              </th>
              <th
                class="py-2.5 px-3 cursor-pointer hover:tx-ink transition-colors"
                title="Squad Name — Click to sort by team name"
                @mouseenter="showTooltip($event, 'Squad', 'Sort players alphabetically by squad name.')"
                @mouseleave="hideTooltip"
                @click="toggleSort('team_name')"
              >
                <span class="inline-flex items-center gap-0.5 border-b border-dotted border-current/40 pb-0.5">
                  <span>Squad</span>
                  <SortArrow :active="sortKey === 'team_name'" :dir="sortDir" />
                </span>
              </th>
              <th
                v-for="col in statColumns"
                :key="col.key"
                :class="[
                  'py-2.5 cursor-pointer hover:tx-ink transition-colors',
                  col.align === 'center' ? 'text-center px-2.5' : 'text-right',
                  col.key === 'survival_time' ? 'px-3' : 'px-2.5'
                ]"
                :title="`${col.title} — ${col.desc}`"
                @mouseenter="showTooltip($event, col.title, col.desc)"
                @mouseleave="hideTooltip"
                @focus="showTooltip($event, col.title, col.desc)"
                @blur="hideTooltip"
                @click="toggleSort(col.key)"
              >
                <span class="inline-flex items-center gap-0.5 border-b border-dotted border-current/40 pb-0.5">
                  <span>{{ col.label }}</span>
                  <SortArrow :active="sortKey === col.key" :dir="sortDir" />
                </span>
              </th>
            </tr>
          </thead>
          <tbody class="divide-y tx-divider">
            <tr
              v-for="row in paginatedRows"
              :key="`${row.player_id}-${row.team_id}`"
              :class="[
                'transition-colors hover:bg-white/[0.03]',
                row.rank === 1 ? 'bg-amber-500/[0.07]' : ''
              ]"
            >
              <td class="py-2.5 px-3 text-center">
                <span
                  :class="[
                    'inline-flex h-6 min-w-[26px] items-center justify-center rounded-md px-1.5 font-mono text-[11px] font-black tabular-nums',
                    row.rank === 1
                      ? 'bg-gradient-to-br from-amber-300 to-orange-500 text-zinc-950'
                      : row.rank === 2
                        ? 'bg-slate-200 text-slate-950'
                        : row.rank === 3
                          ? 'bg-amber-700 text-white'
                          : 'tx-well tx-muted'
                  ]"
                >
                  {{ row.rank }}
                </span>
              </td>

              <td class="py-2.5 px-3">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="font-bold tx-ink truncate">{{ row.player_name }}</span>
                  <span
                    v-if="row.is_mvp"
                    class="rounded bg-amber-400/20 border border-amber-400/40 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-amber-400 shrink-0"
                  >
                    MVP
                  </span>
                </div>
                <div v-if="row.player_uid" class="text-[10px] font-mono tx-muted">{{ row.player_uid }}</div>
              </td>

              <td class="py-2.5 px-3">
                <div class="flex items-center gap-2 min-w-0">
                  <img
                    v-if="row.team_logo"
                    :src="row.team_logo"
                    :alt="row.team_name"
                    class="h-5 w-5 rounded object-cover shrink-0 bg-elevated"
                  />
                  <span v-else class="rounded tx-well px-1.5 py-0.5 text-[9px] font-mono font-bold tx-muted shrink-0">
                    {{ row.team_short_name || shortTag(row.team_name) }}
                  </span>
                  <span class="tx-muted truncate max-w-[160px]">{{ row.team_name }}</span>
                </div>
              </td>

              <td class="py-2.5 px-2.5 text-center font-mono tx-muted tabular-nums">{{ row.matches }}</td>
              <td class="py-2.5 px-2.5 text-right font-mono font-black tabular-nums" :class="row.rank === 1 ? 'text-amber-400' : 'tx-ink'">
                {{ row.kills }}
              </td>
              <td class="py-2.5 px-2.5 text-right font-mono text-sky-400 tabular-nums">{{ row.avg_kills }}</td>
              <td class="py-2.5 px-2.5 text-right font-mono tx-muted tabular-nums">{{ row.damage }}</td>
              <td class="py-2.5 px-2.5 text-right font-mono tx-muted tabular-nums">{{ row.assists }}</td>
              <td class="py-2.5 px-2.5 text-right font-mono tx-muted tabular-nums">{{ row.headshots }}</td>
              <td class="py-2.5 px-2.5 text-right font-mono tx-muted tabular-nums">{{ row.revives }}</td>
              <td class="py-2.5 px-3 text-right font-mono tx-muted tabular-nums">{{ formatSurvival(row.survival_time) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Responsive Pagination Footer -->
      <div
        v-if="filteredRows.length > 0"
        class="px-4 sm:px-5 py-3 border-t tx-divider flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs"
      >
        <div class="flex flex-wrap items-center gap-2.5 tx-muted">
          <span>
            Showing <strong class="tx-ink font-mono">{{ pageStart }}</strong>–<strong class="tx-ink font-mono">{{ pageEnd }}</strong>
            of <strong class="tx-ink font-mono">{{ filteredRows.length }}</strong> players
          </span>
          <span class="opacity-40">&middot;</span>
          <label class="inline-flex items-center gap-1.5">
            <span>Rows:</span>
            <select
              v-model.number="perPage"
              class="tx-well rounded-lg px-2 py-1 text-[11px] font-mono tx-ink focus:outline-none focus:border-gold cursor-pointer"
              aria-label="Players per page"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="0">All</option>
            </select>
          </label>
        </div>

        <div v-if="totalPages > 1" class="flex items-center gap-1 self-start sm:self-auto flex-wrap">
          <button
            type="button"
            @click="goToPage(currentPage - 1)"
            :disabled="currentPage <= 1"
            class="px-2.5 py-1.5 rounded-lg tx-well border tx-divider tx-ink text-[11px] font-semibold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:border-gold/50"
          >
            <i class="bi bi-chevron-left"></i>
          </button>

          <template v-for="(item, idx) in visiblePageItems" :key="`pg-${idx}-${item}`">
            <span v-if="item === '...'" class="px-1.5 text-[11px] tx-muted select-none">…</span>
            <button
              v-else
              type="button"
              @click="goToPage(item)"
              :class="[
                'min-w-[30px] px-2 py-1.5 rounded-lg border text-[11px] font-mono font-bold transition-colors cursor-pointer',
                item === currentPage
                  ? 'tx-gold-btn-flat border-gold/60'
                  : 'tx-well tx-divider tx-muted hover:tx-ink hover:border-gold/40'
              ]"
            >
              {{ item }}
            </button>
          </template>

          <button
            type="button"
            @click="goToPage(currentPage + 1)"
            :disabled="currentPage >= totalPages"
            class="px-2.5 py-1.5 rounded-lg tx-well border tx-divider tx-ink text-[11px] font-semibold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed hover:border-gold/50"
          >
            <i class="bi bi-chevron-right"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Floating Zero-Clip Header Tooltip -->
    <Teleport to="body">
      <div
        v-if="tooltip.visible"
        class="pointer-events-none fixed z-[90] -translate-x-1/2 -translate-y-full px-3 py-2 rounded-xl border border-amber-400/35 bg-[#090f1d]/96 shadow-2xl max-w-[220px] text-left backdrop-blur-md"
        :style="{ left: `${tooltip.x}px`, top: `${tooltip.y}px` }"
        role="tooltip"
      >
        <div class="text-[11px] font-bold text-amber-300 leading-tight">{{ tooltip.title }}</div>
        <div class="mt-0.5 text-[10px] text-zinc-300 leading-snug">{{ tooltip.desc }}</div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { getGroups, getMatches, getRounds } from './tournamentHelpers';
import { usePusherLiveOverlay } from '@/Composables/usePusherLiveOverlay';

const SortArrow = defineComponent({
  props: {
    active: { type: Boolean, default: false },
    dir: { type: String, default: 'desc' },
  },
  setup(props) {
    return () =>
      props.active
        ? h('i', { class: ['bi ml-0.5 text-amber-400', props.dir === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill'] })
        : null;
  },
});

const props = defineProps({
  tournamentId: { type: [Number, String], default: null },
  tournamentName: { type: String, default: '' },
  stages: { type: Array, default: () => [] },
  publicMode: { type: Boolean, default: false },
  playerLeaderboards: {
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

const statColumns = [
  { key: 'matches', label: 'M', align: 'center', title: 'Matches Played', desc: 'Total finalized matches played in this scope. Fewer matches wins ties.' },
  { key: 'kills', label: 'Kills', align: 'right', title: 'Total Kills (Finishes)', desc: 'Primary MVP ranking stat. Click column to sort.' },
  { key: 'avg_kills', label: 'Avg K', align: 'right', title: 'Average Kills / Match', desc: 'Total kills divided by matches played.' },
  { key: 'damage', label: 'DMG', align: 'right', title: 'Total Damage', desc: 'Cumulative damage dealt (1st tie-breaker).' },
  { key: 'assists', label: 'AST', align: 'right', title: 'Assists', desc: 'Total assisted eliminations (3rd tie-breaker).' },
  { key: 'headshots', label: 'HS', align: 'right', title: 'Headshots', desc: 'Total headshot eliminations (4th tie-breaker).' },
  { key: 'revives', label: 'REV', align: 'right', title: 'Revives', desc: 'Total teammate revives (5th tie-breaker).' },
  { key: 'survival_time', label: 'Surv', align: 'right', title: 'Survival Time', desc: 'Total survival duration in mm:ss (2nd tie-breaker).' },
];

const tooltip = ref({ visible: false, title: '', desc: '', x: 0, y: 0 });

const showTooltip = (event, title, desc) => {
  const el = event?.currentTarget;
  if (!el || typeof window === 'undefined') return;
  const rect = el.getBoundingClientRect();
  const halfWidth = 110;
  const clampedX = Math.max(halfWidth + 8, Math.min(window.innerWidth - halfWidth - 8, rect.left + rect.width / 2));
  tooltip.value = {
    visible: true,
    title,
    desc,
    x: clampedX,
    y: Math.max(12, rect.top - 8),
  };
};

const hideTooltip = () => {
  tooltip.value.visible = false;
};

onMounted(() => {
  window.addEventListener('scroll', hideTooltip, { passive: true, capture: true });
});

onUnmounted(() => {
  window.removeEventListener('scroll', hideTooltip, { capture: true });
});

const activeScope = ref('tournament');
const searchQuery = ref('');
const sortKey = ref('rank');
const sortDir = ref('asc');
const currentPage = ref(1);
const perPage = ref(10);

const selectedStageId = ref(null);
const selectedRoundId = ref(null);
const selectedGroupId = ref(null);
const selectedMatchId = ref(null);

const page = usePage();
const pusherConfig = computed(() => page.props.pusher || { enabled: false });

usePusherLiveOverlay({
  tournamentId: props.tournamentId,
  pusherConfig: pusherConfig.value,
  onScoreEvent: (payload) => {
    const action = payload?.action || '';
    if (action === 'finalized' || action === 'official_updated') {
      router.reload({ only: ['playerLeaderboards'], preserveScroll: true, preserveState: true });
    }
  },
});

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
            label: `${s.name} → ${r.name} → ${g.name} → M${m.match_number}${m.map ? ` (${m.map})` : ''}`,
          });
        });
      });
    });
  });
  return list;
});

watch(
  [() => props.stages, allRounds, allGroups, allMatches],
  () => {
    if (!selectedStageId.value && props.stages.length > 0) {
      selectedStageId.value = String(props.stages[0].id);
    }
    if (!selectedRoundId.value && allRounds.value.length > 0) {
      selectedRoundId.value = String(allRounds.value[0].id);
    }
    if (!selectedGroupId.value && allGroups.value.length > 0) {
      selectedGroupId.value = String(allGroups.value[0].id);
    }
    if (!selectedMatchId.value && allMatches.value.length > 0) {
      selectedMatchId.value = String(allMatches.value[0].id);
    }
  },
  { immediate: true },
);

const activeScopeLabel = computed(() => {
  const found = scopes.find((s) => s.id === activeScope.value);
  return found ? found.label : 'Tournament';
});

const currentRows = computed(() => {
  const lb = props.playerLeaderboards || {};
  if (activeScope.value === 'stage') {
    return selectedStageId.value ? (lb.stages?.[selectedStageId.value] || []) : [];
  }
  if (activeScope.value === 'round') {
    return selectedRoundId.value ? (lb.rounds?.[selectedRoundId.value] || []) : [];
  }
  if (activeScope.value === 'group') {
    return selectedGroupId.value ? (lb.groups?.[selectedGroupId.value] || []) : [];
  }
  if (activeScope.value === 'match') {
    return selectedMatchId.value ? (lb.matches?.[selectedMatchId.value] || []) : [];
  }
  return lb.tournament || [];
});

const mvpPlayer = computed(() => currentRows.value.find((r) => r.is_mvp) || null);

const toggleSort = (key) => {
  if (sortKey.value === key) {
    sortDir.value = sortDir.value === 'desc' ? 'asc' : 'desc';
    return;
  }
  sortKey.value = key;
  sortDir.value = (key === 'rank' || key === 'player_name' || key === 'team_name') ? 'asc' : 'desc';
};

const sortOptions = [
  { value: 'rank:asc', label: 'MVP Rank' },
  { value: 'matches:desc', label: 'Matches (High → Low)' },
  { value: 'matches:asc', label: 'Matches (Low → High)' },
  { value: 'kills:desc', label: 'Kills (High → Low)' },
  { value: 'kills:asc', label: 'Kills (Low → High)' },
  { value: 'avg_kills:desc', label: 'Avg Kills (High → Low)' },
  { value: 'damage:desc', label: 'Damage (High → Low)' },
  { value: 'assists:desc', label: 'Assists (High → Low)' },
  { value: 'headshots:desc', label: 'Headshots (High → Low)' },
  { value: 'revives:desc', label: 'Revives (High → Low)' },
  { value: 'survival_time:desc', label: 'Survival (High → Low)' },
  { value: 'player_name:asc', label: 'Player (A → Z)' },
  { value: 'player_name:desc', label: 'Player (Z → A)' },
  { value: 'team_name:asc', label: 'Squad (A → Z)' },
  { value: 'team_name:desc', label: 'Squad (Z → A)' },
];

const sortSelectValue = computed(() => `${sortKey.value}:${sortDir.value}`);

const onSortSelect = (raw) => {
  const [key, dir] = String(raw || 'rank:asc').split(':');
  sortKey.value = key || 'rank';
  sortDir.value = dir === 'asc' ? 'asc' : 'desc';
};

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  const base = !q
    ? [...currentRows.value]
    : currentRows.value.filter(
        (r) =>
          (r.player_name || '').toLowerCase().includes(q) ||
          (r.player_uid || '').toLowerCase().includes(q) ||
          (r.team_name || '').toLowerCase().includes(q) ||
          (r.team_short_name || '').toLowerCase().includes(q),
      );

  if (sortKey.value === 'rank') {
    const mult = sortDir.value === 'desc' ? -1 : 1;
    return base.sort((a, b) => (Number(a.rank) - Number(b.rank)) * mult);
  }

  const mult = sortDir.value === 'asc' ? 1 : -1;
  if (sortKey.value === 'player_name' || sortKey.value === 'team_name') {
    return base.sort((a, b) => {
      const cmp = String(a[sortKey.value] || '').localeCompare(String(b[sortKey.value] || '')) * mult;
      return cmp !== 0 ? cmp : Number(a.rank) - Number(b.rank);
    });
  }

  return base.sort((a, b) => {
    const diff = (Number(a[sortKey.value] ?? 0) - Number(b[sortKey.value] ?? 0)) * mult;
    return diff !== 0 ? diff : Number(a.rank) - Number(b.rank);
  });
});

const totalPages = computed(() => {
  if (perPage.value <= 0 || filteredRows.value.length === 0) return 1;
  return Math.max(1, Math.ceil(filteredRows.value.length / perPage.value));
});

const pageStart = computed(() => {
  if (filteredRows.value.length === 0) return 0;
  if (perPage.value <= 0) return 1;
  return (currentPage.value - 1) * perPage.value + 1;
});

const pageEnd = computed(() => {
  if (filteredRows.value.length === 0) return 0;
  if (perPage.value <= 0) return filteredRows.value.length;
  return Math.min(filteredRows.value.length, currentPage.value * perPage.value);
});

const paginatedRows = computed(() => {
  if (perPage.value <= 0) return filteredRows.value;
  const start = (currentPage.value - 1) * perPage.value;
  return filteredRows.value.slice(start, start + perPage.value);
});

const visiblePageItems = computed(() => {
  const total = totalPages.value;
  const curr = currentPage.value;
  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }
  const pages = [1];
  if (curr > 3) pages.push('...');
  const start = Math.max(2, curr - 1);
  const end = Math.min(total - 1, curr + 1);
  for (let p = start; p <= end; p += 1) pages.push(p);
  if (curr < total - 2) pages.push('...');
  pages.push(total);
  return pages;
});

const goToPage = (pageNum) => {
  currentPage.value = Math.max(1, Math.min(totalPages.value, Number(pageNum || 1)));
};

watch(
  [activeScope, selectedStageId, selectedRoundId, selectedGroupId, selectedMatchId, searchQuery, sortKey, sortDir, perPage],
  () => {
    currentPage.value = 1;
  },
);

const formatSurvival = (seconds) => {
  const total = Math.max(0, Number(seconds || 0));
  if (total === 0) return '—';
  const mins = Math.floor(total / 60);
  const secs = total % 60;
  return `${mins}:${String(secs).padStart(2, '0')}`;
};

const shortTag = (name) =>
  String(name || 'TEAM').replace(/[^A-Za-z0-9]/g, '').slice(0, 4).toUpperCase() || 'TEAM';
</script>
