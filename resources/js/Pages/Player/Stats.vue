<template>
  <Head title="Player Career Stats & Game UIDs" />

  <PlayerLayout>
    <template #title>Competitive Player Resume</template>
    <template #subtitle>Verified tournament telemetry, per-event standings, match history, and default Game UID profiles.</template>

    <template #actions>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          @click="showCareerCard = true"
          class="bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-extrabold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-card-image"></i>Share My Career Card
        </button>

        <Link
          v-if="authUsername"
          :href="`/players/${authUsername}`"
          class="bg-slate-900 hover:bg-slate-800 border border-cyan-500/40 text-cyan-300 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-box-arrow-up-right text-[11px]"></i>Public Resume
        </Link>

        <Link
          v-else
          href="/player/profile"
          class="bg-slate-900 hover:bg-slate-800 border border-amber-500/40 text-amber-300 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-at"></i>Claim Public Username
        </Link>

        <Link
          href="/player/matches"
          class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-calendar2-check text-cyan-400"></i>Match Lobbies
        </Link>
      </div>
    </template>

    <div class="space-y-5">
      <!-- Verified Career Telemetry Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div
          v-for="card in telemetryCards"
          :key="card.label"
          class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 space-y-1.5"
        >
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ card.label }}</span>
            <i :class="['bi text-sm', card.icon, card.color]"></i>
          </div>
          <div class="text-xl font-bold text-white tabular-nums">{{ card.value }}</div>
          <p class="text-[11px] font-semibold text-slate-400">{{ card.sub }}</p>
        </div>
      </div>

      <!-- Awards Strip (if any) -->
      <section v-if="awards.length > 0 || awardsPagination.total > 0" class="bg-slate-900/60 border border-amber-500/25 rounded-2xl p-4 space-y-4">
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-award-fill text-amber-400"></i>
          <span>Competitive Honors &amp; Awards</span>
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div
            v-for="award in awards"
            :key="award.id"
            class="p-3.5 bg-slate-950/70 border border-slate-800 rounded-xl flex items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-400">{{ award.label }}</span>
              <Link
                v-if="award.tournamentUrl"
                :href="award.tournamentUrl"
                class="text-xs font-bold text-white hover:text-cyan-400 block truncate mt-0.5"
              >
                {{ award.tournamentName }}
              </Link>
              <p v-if="award.teamName" class="text-[11px] text-slate-400 truncate">{{ award.teamName }}</p>
            </div>
            <span v-if="award.value" class="text-xs font-mono font-bold text-amber-300 shrink-0">{{ award.value }}</span>
          </div>
        </div>
        <PaginationBar
          v-if="awardsPagination.last_page > 1"
          :pagination="awardsPagination"
          @page="goToAwardsPage"
        />
      </section>

      <!-- Per-Tournament Breakdown Table -->
      <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-base font-extrabold text-white">Tournament Performance Breakdown</h3>
            <p class="text-xs text-slate-400">Leaderboard rank, kills, wins, and placement points across competed events.</p>
          </div>
        </div>

        <template v-if="tournamentBreakdown.length > 0">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-800 text-[10px] uppercase tracking-wider text-slate-400">
                  <th class="py-2.5 pr-4">Tournament</th>
                  <th class="py-2.5 px-3">Squad</th>
                  <th class="py-2.5 px-3 text-center">Rank</th>
                  <th class="py-2.5 px-3 text-right">Matches</th>
                  <th class="py-2.5 px-3 text-right">Wins (#1)</th>
                  <th class="py-2.5 px-3 text-right">Kills</th>
                  <th class="py-2.5 px-3 text-right">Placement Pts</th>
                  <th class="py-2.5 pl-3 text-right">Total Pts</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <tr v-for="row in tournamentBreakdown" :key="`${row.tournamentId}-${row.teamName}`" class="hover:bg-slate-950/40">
                  <td class="py-3 pr-4">
                    <Link :href="row.tournamentUrl" class="font-bold text-white hover:text-cyan-400 block">
                      {{ row.tournamentName }}
                    </Link>
                    <span class="text-[11px] text-slate-400">{{ row.game || 'Esports' }}</span>
                  </td>
                  <td class="py-3 px-3 text-slate-200 font-semibold">{{ row.teamName }}</td>
                  <td class="py-3 px-3 text-center">
                    <span class="px-2 py-0.5 rounded bg-cyan-500/15 border border-cyan-500/30 font-black text-cyan-300 tabular-nums">
                      #{{ row.rank }}
                    </span>
                  </td>
                  <td class="py-3 px-3 text-right text-slate-300 tabular-nums">{{ row.matches }}</td>
                  <td class="py-3 px-3 text-right text-amber-400 font-bold tabular-nums">{{ row.wins }}</td>
                  <td class="py-3 px-3 text-right text-emerald-400 font-bold tabular-nums">{{ row.kills }}</td>
                  <td class="py-3 px-3 text-right text-slate-300 tabular-nums">{{ row.placementPoints }}</td>
                  <td class="py-3 pl-3 text-right font-black text-white tabular-nums">{{ row.points }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <PaginationBar
            v-if="breakdownPagination.last_page > 1"
            :pagination="breakdownPagination"
            @page="goToBreakdownPage"
          />
        </template>

        <p v-else class="text-xs text-slate-400">
          No tournament leaderboard entries recorded yet. Standings populate automatically as matches finish.
        </p>
      </section>

      <!-- Recent Match History -->
      <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 space-y-4">
        <div>
          <h3 class="text-base font-extrabold text-white">Recent Match History</h3>
          <p class="text-xs text-slate-400">Latest verified match performance logs from completed tournament lobbies.</p>
        </div>

        <template v-if="recentMatches.length > 0">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-800 text-[10px] uppercase tracking-wider text-slate-400">
                  <th class="py-2.5 pr-4">Match &amp; Event</th>
                  <th class="py-2.5 px-3">Map</th>
                  <th class="py-2.5 px-3 text-center">Squad Rank</th>
                  <th class="py-2.5 px-3 text-right">Kills</th>
                  <th class="py-2.5 px-3 text-right">Damage</th>
                  <th class="py-2.5 px-3 text-right">Headshots</th>
                  <th class="py-2.5 pl-3 text-right">Assists</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <tr v-for="m in recentMatches" :key="m.id" class="hover:bg-slate-950/40">
                  <td class="py-3 pr-4">
                    <p class="font-bold text-white">{{ m.matchName }}</p>
                    <Link v-if="m.tournamentUrl" :href="m.tournamentUrl" class="text-[11px] text-cyan-400 hover:text-cyan-300">
                      {{ m.tournamentName }}
                    </Link>
                    <span class="text-[11px] text-slate-500 ml-1">&middot; {{ m.playedAt }}</span>
                  </td>
                  <td class="py-3 px-3 text-slate-300">{{ m.map }}</td>
                  <td class="py-3 px-3 text-center">
                    <span v-if="m.teamPlacement !== null" class="font-bold text-amber-400 tabular-nums">#{{ m.teamPlacement }}</span>
                    <span v-else class="text-slate-500">-</span>
                  </td>
                  <td class="py-3 px-3 text-right font-bold text-emerald-400 tabular-nums">{{ m.kills }}</td>
                  <td class="py-3 px-3 text-right text-slate-300 tabular-nums">{{ m.damage }}</td>
                  <td class="py-3 px-3 text-right text-slate-300 tabular-nums">{{ m.headshots }}</td>
                  <td class="py-3 pl-3 text-right text-slate-300 tabular-nums">{{ m.assists }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <PaginationBar
            v-if="historyPagination.last_page > 1"
            :pagination="historyPagination"
            @page="goToHistoryPage"
          />
        </template>

        <p v-else class="text-xs text-slate-400">No individual match statistics recorded yet.</p>
      </section>

      <!-- Default Game UID Manager -->
      <GameUidManager
        :game-profiles="statsData.gameProfiles"
        :games="statsData.games"
        :player-roles="statsData.playerRoles"
        :show-profile-link="true"
      />
    </div>

    <ShareCareerCardModal
      :show="showCareerCard"
      :resume="cardResumePayload"
      :resume-url="publicResumeUrl"
      @close="showCareerCard = false"
    />
  </PlayerLayout>
</template>

<script setup>
import { computed, defineComponent, h, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import GameUidManager from '../../Components/Player/GameUidManager.vue';
import ShareCareerCardModal from '../../Components/Player/ShareCareerCardModal.vue';

const PaginationBar = defineComponent({
  name: 'PaginationBar',
  props: {
    pagination: { type: Object, required: true },
  },
  emits: ['page'],
  setup(props, { emit }) {
    return () => h('div', {
      class: 'flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1',
    }, [
      h('p', { class: 'text-[11px] text-slate-400 tabular-nums' }, [
        `Page ${props.pagination.current_page} of ${props.pagination.last_page}`,
        ` · ${props.pagination.from || 0}–${props.pagination.to || 0} of ${props.pagination.total}`,
      ]),
      h('div', { class: 'flex items-center gap-1.5' }, [
        h('button', {
          type: 'button',
          disabled: props.pagination.current_page <= 1,
          class: 'px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer',
          onClick: () => emit('page', props.pagination.current_page - 1),
        }, 'Prev'),
        h('button', {
          type: 'button',
          disabled: props.pagination.current_page >= props.pagination.last_page,
          class: 'px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer',
          onClick: () => emit('page', props.pagination.current_page + 1),
        }, 'Next'),
      ]),
    ]);
  },
});

const page = usePage();
const showCareerCard = ref(false);

const props = defineProps({
  statsData: {
    type: Object,
    default: () => ({
      telemetry: {},
      tournamentBreakdown: [],
      recentMatches: [],
      awards: [],
      gameProfiles: [],
      games: [],
      playerRoles: [],
      pagination: {
        breakdown: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
        awards: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
        history: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
      },
    }),
  },
  filters: {
    type: Object,
    default: () => ({ b_page: 1, a_page: 1, h_page: 1 }),
  },
});

const telemetry = computed(() => props.statsData?.telemetry ?? {});
const tournamentBreakdown = computed(() => props.statsData?.tournamentBreakdown ?? []);
const recentMatches = computed(() => props.statsData?.recentMatches ?? []);
const awards = computed(() => props.statsData?.awards ?? []);
const breakdownPagination = computed(() => normalizePagination(props.statsData?.pagination?.breakdown));
const awardsPagination = computed(() => normalizePagination(props.statsData?.pagination?.awards));
const historyPagination = computed(() => normalizePagination(props.statsData?.pagination?.history));
const authUser = computed(() => page.props.auth?.user ?? null);

function normalizePagination(source = {}) {
  return {
    current_page: Number(source?.current_page ?? 1),
    last_page: Number(source?.last_page ?? 1),
    per_page: Number(source?.per_page ?? 10),
    total: Number(source?.total ?? 0),
    from: source?.from ?? null,
    to: source?.to ?? null,
  };
}

function navigateStats(partial = {}) {
  const params = {
    b_page: props.filters?.b_page || 1,
    a_page: props.filters?.a_page || 1,
    h_page: props.filters?.h_page || 1,
    ...partial,
  };
  Object.keys(params).forEach((key) => {
    if (!params[key] || Number(params[key]) <= 1) delete params[key];
  });
  router.get('/player/stats', params, { preserveState: true, replace: true, preserveScroll: true });
}

function goToBreakdownPage(pageNum) {
  if (pageNum < 1 || pageNum > breakdownPagination.value.last_page) return;
  navigateStats({ b_page: pageNum });
}

function goToAwardsPage(pageNum) {
  if (pageNum < 1 || pageNum > awardsPagination.value.last_page) return;
  navigateStats({ a_page: pageNum });
}

function goToHistoryPage(pageNum) {
  if (pageNum < 1 || pageNum > historyPagination.value.last_page) return;
  navigateStats({ h_page: pageNum });
}
const authUsername = computed(() => authUser.value?.username || null);
const publicResumeUrl = computed(() => {
  if (!authUsername.value || typeof window === 'undefined') return '';
  return `${window.location.origin}/players/${authUsername.value}`;
});
const cardResumePayload = computed(() => {
  const gp = props.statsData?.gameProfiles ?? [];
  const firstProfile = gp[0] ?? null;

  return {
    player: {
      name: authUser.value?.name || 'Player',
      username: authUsername.value || 'player',
      avatar: authUser.value?.avatar || '/images/avatars/avatar-01.jpg',
      primaryIgn: firstProfile?.in_game_name || authUser.value?.name || 'Player',
      primaryGame: firstProfile?.game_name || null,
      primaryRoleLabel: firstProfile?.preferred_role ? String(firstProfile.preferred_role).toUpperCase() : 'Competitor',
    },
    telemetry: telemetry.value,
    awards: awards.value,
    gameProfiles: gp,
  };
});

const telemetryCards = computed(() => [
  {
    label: 'Total Kills',
    value: String(telemetry.value.totalKills ?? 0),
    sub: `${telemetry.value.killsPerMatch ?? 0} K/M`,
    icon: 'bi-crosshair',
    color: 'text-emerald-400',
  },
  {
    label: 'Avg Placement',
    value: telemetry.value.avgPlacement !== null && telemetry.value.avgPlacement !== undefined
      ? `#${telemetry.value.avgPlacement}`
      : 'N/A',
    sub: `${telemetry.value.totalDamage ?? 0} Total DMG`,
    icon: 'bi-graph-up',
    color: 'text-cyan-400',
  },
  {
    label: 'Chicken Dinners',
    value: String(telemetry.value.chickenDinners ?? 0),
    sub: '#1 Match Wins',
    icon: 'bi-trophy-fill',
    color: 'text-amber-400',
  },
  {
    label: 'Total Matches',
    value: String(telemetry.value.totalMatches ?? 0),
    sub: `${telemetry.value.totalHeadshots ?? 0} Headshots`,
    icon: 'bi-controller',
    color: 'text-blue-400',
  },
  {
    label: 'MVP Awards',
    value: String(telemetry.value.mvpCount ?? 0),
    sub: `${awardsPagination.value.total || awards.value.length} Total Honors`,
    icon: 'bi-star-fill',
    color: 'text-purple-400',
  },
  {
    label: 'Best Event Finish',
    value: telemetry.value.bestTournamentFinish !== null && telemetry.value.bestTournamentFinish !== undefined
      ? `#${telemetry.value.bestTournamentFinish}`
      : 'N/A',
    sub: 'Tournament Rank',
    icon: 'bi-award',
    color: 'text-rose-400',
  },
]);
</script>

