<template>
  <Head title="Match Lobbies & Slot Cards" />

  <PlayerLayout>
    <template #title>Match Lobbies &amp; Slot Tracker</template>
    <template #subtitle>Check your Stage → Round → Group assignment, lobby slot numbers, start countdowns, and completed scorecards.</template>

    <template #actions>
      <Link
        href="/player/stats"
        class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
      >
        <i class="bi bi-bar-chart-line text-cyan-400"></i>Career Stats
      </Link>
    </template>

    <div class="space-y-6">
      <!-- Summary KPI Strip -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Live Now</p>
            <p class="text-2xl font-black text-emerald-400 mt-0.5 tabular-nums">{{ summary.liveCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
            <i class="bi bi-broadcast"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Upcoming Lobbies</p>
            <p class="text-2xl font-black text-cyan-400 mt-0.5 tabular-nums">{{ summary.upcomingCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center">
            <i class="bi bi-clock-history"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Completed Matches</p>
            <p class="text-2xl font-black text-white mt-0.5 tabular-nums">{{ summary.completedCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-slate-800 border border-slate-700 text-slate-300 flex items-center justify-center">
            <i class="bi bi-check2-all"></i>
          </div>
        </div>
      </div>

      <!-- Filter Tabs & Search -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            @click="activeFilter = tab.key"
            :class="[
              'px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors cursor-pointer inline-flex items-center gap-2',
              activeFilter === tab.key
                ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'
            ]"
          >
            <span>{{ tab.label }}</span>
            <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] tabular-nums">{{ tab.count }}</span>
          </button>
        </div>

        <div class="relative w-full lg:w-72">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Search tournament, scrim, group, map..."
            class="w-full bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-xl pl-9 pr-4 py-2 text-xs text-white placeholder-slate-500"
          />
        </div>
      </div>

      <!-- Focused Notification Match Banner -->
      <div
        v-if="focusedId"
        class="bg-cyan-950/35 border border-cyan-500/40 rounded-2xl p-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3"
      >
        <p class="text-xs font-semibold text-cyan-200 flex items-center gap-2">
          <i class="bi bi-bullseye text-cyan-400"></i>
          <span>Opened from alert — showing only the selected match.</span>
        </p>
        <button
          type="button"
          @click="clearFocusedMatch"
          class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-white cursor-pointer"
        >
          Show All Matches
        </button>
      </div>

      <!-- Matches List -->
      <div v-if="filteredMatches.length > 0" class="space-y-4">
        <article
          v-for="match in filteredMatches"
          :key="match.id"
          :class="[
            'bg-slate-900/60 border rounded-2xl p-5 sm:p-6 space-y-4 transition-colors',
            match.isLive ? 'border-emerald-500/40' : 'border-slate-800/80 hover:border-slate-700/80'
          ]"
        >
          <!-- Header Row -->
          <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span
                  v-if="match.isLive"
                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/35 text-[10px] font-black uppercase tracking-widest text-emerald-300"
                >
                  <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                  LIVE
                </span>
                <span
                  v-else-if="match.isCompleted"
                  class="px-2.5 py-0.5 rounded-md bg-slate-800 border border-slate-700 text-[10px] font-bold uppercase tracking-wider text-slate-300"
                >
                  Completed
                </span>
                <span
                  v-else
                  class="px-2.5 py-0.5 rounded-md bg-cyan-950/60 border border-cyan-500/25 text-[10px] font-bold uppercase tracking-wider text-cyan-300"
                >
                  Scheduled
                </span>

                <span v-if="match.tournament?.game" class="text-[11px] font-semibold text-slate-400">
                  {{ match.tournament.game }}
                </span>

                <Link
                  v-if="match.tournament?.url"
                  :href="match.tournament.url"
                  class="text-xs font-bold text-cyan-400 hover:text-cyan-300 truncate"
                >
                  {{ match.tournament.name }}
                </Link>
              </div>

              <h3 class="text-base sm:text-lg font-extrabold text-white">
                {{ match.name }}
              </h3>

              <!-- Hierarchy Breadcrumb: Stage -> Round -> Group -->
              <p class="text-xs text-slate-300 flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-slate-400">{{ match.hierarchy.stage }}</span>
                <i class="bi bi-chevron-right text-[10px] text-slate-600"></i>
                <span class="font-semibold text-slate-400">{{ match.hierarchy.round }}</span>
                <i class="bi bi-chevron-right text-[10px] text-slate-600"></i>
                <span class="font-bold text-cyan-300">{{ match.hierarchy.group }}</span>
              </p>
            </div>

            <!-- Live Countdown / Time Pill -->
            <div class="flex flex-col items-start sm:items-end gap-1 shrink-0">
              <span class="text-xs font-bold text-white">{{ match.scheduledLabel }}</span>
              <span
                v-if="!match.isCompleted"
                :class="[
                  'text-[11px] font-mono font-bold',
                  match.isLive ? 'text-emerald-400' : 'text-cyan-400'
                ]"
              >
                {{ match.isLive ? 'Match Active' : formatCountdown(match.scheduledAt, match.relativeTime) }}
              </span>
            </div>
          </div>

          <!-- Slot Card Details Grid -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Lobby Slot</p>
              <p class="text-sm font-black text-cyan-400 mt-1">
                {{ match.team?.slot !== null && match.team?.slot !== undefined ? `Slot #${match.team.slot}` : 'TBD' }}
                <span v-if="match.team?.lane" class="text-[11px] font-normal text-slate-400"> ({{ match.team.lane }})</span>
              </p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Map</p>
              <p class="text-sm font-bold text-white mt-1 truncate">{{ match.map }}</p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Squad</p>
              <p class="text-sm font-bold text-white mt-1 truncate">
                {{ match.team?.name || 'Assigned Squad' }}
              </p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Group Standing</p>
              <p v-if="match.groupStanding" class="text-sm font-bold text-emerald-400 mt-1 tabular-nums">
                #{{ match.groupStanding.rank }} &middot; {{ match.groupStanding.points }} pts
              </p>
              <p v-else class="text-xs font-semibold text-slate-400 mt-1.5">
                {{ match.teamsCount }} Teams in Lobby
              </p>
            </div>
          </div>

          <!-- Secure Lobby Room Vault & Check-In Gate -->
          <MatchRoomVault
            :room-access="match.roomAccess"
            :tournament-id="match.tournament?.id ?? null"
            :team-id="match.team?.id ?? null"
            :is-completed="match.isCompleted"
          />

          <!-- Action & Completed Scorecard Toggle -->
          <div class="pt-3 border-t border-slate-800/70 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
              <Link
                v-if="match.tournament?.url"
                :href="match.tournament.url"
                class="text-xs font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1"
              >
                Tournament Leaderboard &amp; Bracket <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>

              <span
                v-if="match.proofSubmission && !match.proofSubmission.canSubmit && match.proofSubmission.lockReason"
                class="inline-flex items-center gap-1.5 text-[11px] text-slate-400 bg-slate-950/70 border border-slate-800 px-2.5 py-1 rounded-lg"
              >
                <i class="bi bi-lock-fill text-slate-500 text-[10px]"></i>
                {{ match.proofSubmission.lockReason }}
              </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                v-if="match.proofSubmission?.canSubmit"
                type="button"
                @click="proofModalMatch = match"
                :class="[
                  'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-bold cursor-pointer transition-colors',
                  match.isCompleted && match.scorecard?.hasSummary
                    ? 'bg-amber-500/10 hover:bg-amber-500/20 border-amber-500/35 text-amber-300'
                    : 'bg-cyan-500/10 hover:bg-cyan-500/20 border-cyan-500/35 text-cyan-300',
                ]"
              >
                <i class="bi" :class="match.isCompleted && match.scorecard?.hasSummary ? 'bi-flag-fill' : 'bi-camera-fill'"></i>
                <span>
                  {{ match.isCompleted && match.scorecard?.hasSummary ? 'Upload Proof / Flag Dispute' : 'Upload Match Proof' }}
                </span>
              </button>

              <button
                v-if="match.isCompleted && match.scorecard"
                type="button"
                @click="toggleScorecard(match.id)"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-white cursor-pointer transition-colors"
              >
                <i :class="expandedMatchId === match.id ? 'bi bi-chevron-up' : 'bi bi-bar-chart-fill text-cyan-400'"></i>
                <span>{{ expandedMatchId === match.id ? 'Hide Match Scorecard' : 'View Match Scorecard & Player Stats' }}</span>
              </button>
            </div>
          </div>

          <!-- Submitted Proof & Dispute History for this Squad -->
          <div
            v-if="match.proofSubmission?.submissions?.length > 0"
            class="bg-slate-950/70 border border-slate-800 rounded-xl p-3.5 space-y-2.5"
          >
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                <i class="bi bi-images text-cyan-400"></i>
                Submitted Proofs &amp; Disputes ({{ match.proofSubmission.submissions.length }})
              </span>
            </div>

            <div class="space-y-2">
              <div
                v-for="sub in match.proofSubmission.submissions"
                :key="sub.id"
                class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 space-y-2"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <span
                      :class="[
                        'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border',
                        sub.type === 'dispute'
                          ? 'bg-amber-500/15 border-amber-500/35 text-amber-300'
                          : 'bg-cyan-500/15 border-cyan-500/35 text-cyan-300',
                      ]"
                    >
                      {{ sub.type === 'dispute' ? 'Score Dispute' : 'Match Proof' }}
                    </span>
                    <span
                      :class="[
                        'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border',
                        sub.status === 'approved'
                          ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300'
                          : sub.status === 'rejected'
                            ? 'bg-red-500/15 border-red-500/35 text-red-300'
                            : 'bg-slate-800 border-slate-700 text-slate-300',
                      ]"
                    >
                      {{ sub.status === 'approved' ? 'Verified' : (sub.status === 'rejected' ? 'Declined' : 'Pending Review') }}
                    </span>
                    <span v-if="sub.claimedRank !== null" class="text-[11px] text-slate-300 font-semibold">
                      Claimed #{{ sub.claimedRank }}
                    </span>
                    <span v-if="sub.claimedKills !== null" class="text-[11px] text-slate-300 font-semibold">
                      &middot; {{ sub.claimedKills }} Kills
                    </span>
                  </div>
                  <span class="text-[10px] text-slate-500">
                    {{ sub.submitterName ? `${sub.submitterName} · ` : '' }}{{ sub.createdAt }}
                  </span>
                </div>

                <p v-if="sub.reason" class="text-xs text-slate-300">
                  {{ sub.reason }}
                </p>

                <p
                  v-if="sub.organizerNote"
                  class="text-[11px] text-cyan-200 bg-cyan-950/30 border border-cyan-500/25 rounded-lg px-2.5 py-1.5"
                >
                  <strong>Organizer Note:</strong> {{ sub.organizerNote }}
                </p>

                <div v-if="sub.images?.length > 0" class="flex flex-wrap gap-2">
                  <button
                    v-for="img in sub.images"
                    :key="img.index"
                    type="button"
                    @click="previewImageUrl = img.url"
                    class="w-16 h-12 rounded-lg overflow-hidden border border-slate-700 hover:border-cyan-400 transition cursor-pointer shrink-0"
                  >
                    <img :src="img.url" alt="Match proof screenshot" class="w-full h-full object-cover" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Expandable Completed Scorecard -->
          <div
            v-if="match.isCompleted && match.scorecard && expandedMatchId === match.id"
            class="bg-slate-950/80 border border-slate-800 rounded-xl p-4 sm:p-5 space-y-4"
          >
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
              <div class="p-3 rounded-lg bg-slate-900 border border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Placement</p>
                <p class="text-lg font-black text-amber-400 mt-0.5 tabular-nums">
                  {{ match.scorecard.placement !== null ? `#${match.scorecard.placement}` : 'N/A' }}
                </p>
              </div>
              <div class="p-3 rounded-lg bg-slate-900 border border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Squad Kills</p>
                <p class="text-lg font-black text-white mt-0.5 tabular-nums">{{ match.scorecard.kills }}</p>
              </div>
              <div class="p-3 rounded-lg bg-slate-900 border border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Placement Pts</p>
                <p class="text-lg font-black text-slate-200 mt-0.5 tabular-nums">{{ match.scorecard.placementPoints }}</p>
              </div>
              <div class="p-3 rounded-lg bg-slate-900 border border-slate-800">
                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Kill Pts</p>
                <p class="text-lg font-black text-slate-200 mt-0.5 tabular-nums">{{ match.scorecard.killPoints }}</p>
              </div>
              <div class="p-3 rounded-lg bg-cyan-950/40 border border-cyan-500/25 col-span-2 sm:col-span-1">
                <p class="text-[10px] uppercase tracking-wider text-cyan-300 font-bold">Total Points</p>
                <p class="text-lg font-black text-cyan-400 mt-0.5 tabular-nums">{{ match.scorecard.totalPoints }}</p>
              </div>
            </div>

            <!-- Per-Player Breakdown -->
            <div v-if="match.scorecard.players.length > 0" class="overflow-x-auto">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b border-slate-800 text-[10px] uppercase tracking-wider text-slate-400">
                    <th class="py-2 pr-3">Player</th>
                    <th class="py-2 px-2 text-right">Kills</th>
                    <th class="py-2 px-2 text-right">Assists</th>
                    <th class="py-2 px-2 text-right">Damage</th>
                    <th class="py-2 px-2 text-right">Headshots</th>
                    <th class="py-2 pl-2 text-right">Revives</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-900">
                  <tr v-for="p in match.scorecard.players" :key="p.id">
                    <td class="py-2.5 pr-3">
                      <span class="font-bold text-white">{{ p.name }}</span>
                      <span v-if="p.isCurrentUser" class="ml-1.5 text-[10px] text-cyan-400 font-semibold">(You)</span>
                      <span v-if="p.gameUid" class="block text-[10px] font-mono text-slate-500">{{ p.gameUid }}</span>
                    </td>
                    <td class="py-2.5 px-2 text-right font-bold text-emerald-400 tabular-nums">{{ p.kills }}</td>
                    <td class="py-2.5 px-2 text-right text-slate-300 tabular-nums">{{ p.assists }}</td>
                    <td class="py-2.5 px-2 text-right text-slate-300 tabular-nums">{{ p.damage }}</td>
                    <td class="py-2.5 px-2 text-right text-slate-300 tabular-nums">{{ p.headshots }}</td>
                    <td class="py-2.5 pl-2 text-right text-slate-300 tabular-nums">{{ p.revives }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p v-else class="text-xs text-slate-500">Individual player breakdown was not logged for this match.</p>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-10 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-calendar2-week"></i>
        </div>
        <h3 class="text-base font-extrabold text-white">No Match Lobbies Found</h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto">
          Once your team is seeded into a tournament stage or confirmed for a scrim session, every live, upcoming, and completed match appears here.
        </p>
        <Link
          href="/tournaments"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition-colors"
        >
          Find Open Tournaments <i class="bi bi-arrow-right"></i>
        </Link>
      </div>
    </div>

    <MatchProofModal
      :match="proofModalMatch"
      @close="proofModalMatch = null"
      @submitted="handleProofSubmitted"
    />

    <!-- Screenshot Lightbox -->
    <div
      v-if="previewImageUrl"
      @click="previewImageUrl = ''"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/90 backdrop-blur-sm"
    >
      <img :src="previewImageUrl" alt="Match proof preview" class="max-w-full max-h-[88vh] rounded-xl border border-slate-700 shadow-2xl" />
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import MatchRoomVault from '../../Components/Player/MatchRoomVault.vue';
import MatchProofModal from '../../Components/Player/MatchProofModal.vue';

const props = defineProps({
  matchCenter: {
    type: Object,
    default: () => ({
      summary: { liveCount: 0, upcomingCount: 0, completedCount: 0, totalCount: 0 },
      liveMatches: [],
      upcomingMatches: [],
      completedMatches: [],
      allMatches: [],
    }),
  },
  initialFilter: {
    type: String,
    default: 'all',
  },
  focusedMatchId: {
    type: Number,
    default: null,
  },
});

const activeFilter = ref(props.initialFilter || 'all');
const focusedId = ref(props.focusedMatchId || null);
const searchQuery = ref('');
const expandedMatchId = ref(null);
const proofModalMatch = ref(null);
const previewImageUrl = ref('');
const nowMs = ref(Date.now());
let timer = null;

function handleProofSubmitted() {
  proofModalMatch.value = null;
  router.reload({ only: ['matchCenter'], preserveScroll: true });
}

function applyInitialExpanded() {
  if (!focusedId.value) return;
  const target = (props.matchCenter?.allMatches ?? []).find((m) => m.id === focusedId.value);
  if (target?.isCompleted) {
    expandedMatchId.value = target.id;
  }
}

watch(
  () => props.focusedMatchId,
  (next) => {
    focusedId.value = next || null;
    applyInitialExpanded();
  },
);

onMounted(() => {
  applyInitialExpanded();
  timer = setInterval(() => {
    nowMs.value = Date.now();
  }, 1000);
});

onBeforeUnmount(() => {
  if (timer) clearInterval(timer);
});

const summary = computed(() => props.matchCenter?.summary ?? { liveCount: 0, upcomingCount: 0, completedCount: 0, totalCount: 0 });

const tabs = computed(() => [
  { key: 'all', label: 'All Matches', count: summary.value.totalCount ?? 0 },
  { key: 'live', label: 'Live Now', count: summary.value.liveCount ?? 0 },
  { key: 'upcoming', label: 'Upcoming', count: summary.value.upcomingCount ?? 0 },
  { key: 'completed', label: 'Completed', count: summary.value.completedCount ?? 0 },
]);

const filteredMatches = computed(() => {
  if (focusedId.value) {
    return (props.matchCenter?.allMatches ?? []).filter((m) => m.id === focusedId.value);
  }

  let base = props.matchCenter?.allMatches ?? [];
  if (activeFilter.value === 'live') base = props.matchCenter?.liveMatches ?? [];
  else if (activeFilter.value === 'upcoming') base = props.matchCenter?.upcomingMatches ?? [];
  else if (activeFilter.value === 'completed') base = props.matchCenter?.completedMatches ?? [];

  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return base;

  return base.filter((m) => {
    const text = [
      m.name,
      m.map,
      m.tournament?.name,
      m.tournament?.game,
      m.hierarchy?.stage,
      m.hierarchy?.round,
      m.hierarchy?.group,
      m.team?.name,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return text.includes(q);
  });
});

function toggleScorecard(matchId) {
  expandedMatchId.value = expandedMatchId.value === matchId ? null : matchId;
}

function clearFocusedMatch() {
  focusedId.value = null;
  activeFilter.value = 'all';
  if (typeof window !== 'undefined' && window.history?.replaceState) {
    window.history.replaceState({}, '', '/player/matches');
  }
}

function formatCountdown(iso, fallback) {
  if (!iso) return fallback || 'Schedule TBD';
  const target = new Date(iso).getTime();
  if (Number.isNaN(target)) return fallback || 'Schedule TBD';
  const diffSec = Math.floor((target - nowMs.value) / 1000);
  if (diffSec <= 0) return 'Starting soon';

  const days = Math.floor(diffSec / 86400);
  const hrs = Math.floor((diffSec % 86400) / 3600);
  const mins = Math.floor((diffSec % 3600) / 60);
  const secs = diffSec % 60;

  if (days > 0) return `Starts in ${days}d ${hrs}h ${mins}m`;
  return `Starts in ${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}
</script>

