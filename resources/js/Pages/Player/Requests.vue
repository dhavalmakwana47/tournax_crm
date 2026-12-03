<template>
  <Head title="My Participation Requests" />

  <PlayerLayout>
    <template #title>My Participation Requests</template>
    <template #subtitle>Track every tournament squad application, review submitted rosters, and re-apply if needed.</template>

    <template #actions>
      <div class="flex items-center gap-2.5">
        <Link
          href="/player/dashboard"
          class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-arrow-left text-xs"></i>Dashboard
        </Link>
        <Link
          href="/tournaments"
          class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
        >
          <i class="bi bi-search text-xs"></i>Find Tournaments
        </Link>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Status Filters & Search Bar -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="tab in statusTabs"
            :key="tab.key"
            type="button"
            @click="activeStatus = tab.key"
            :class="[
              'px-3.5 py-2 rounded-xl text-xs font-bold border transition-all cursor-pointer inline-flex items-center gap-2',
              activeStatus === tab.key
                ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:border-slate-700'
            ]"
          >
            <span>{{ tab.label }}</span>
            <span
              :class="[
                'px-1.5 py-0.5 rounded-md text-[10px] font-extrabold tabular-nums',
                activeStatus === tab.key ? 'bg-cyan-500/20 text-cyan-200' : 'bg-slate-800 text-slate-400'
              ]"
            >
              {{ tab.count }}
            </span>
          </button>
        </div>

        <div class="relative w-full lg:w-72">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Search TX code, team, tournament..."
            class="w-full bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-xl pl-9 pr-4 py-2 text-xs text-slate-200 placeholder-slate-500"
          />
        </div>
      </div>

      <!-- Focused Filter Banner -->
      <div
        v-if="searchQuery.trim() !== '' || activeStatus !== 'all'"
        class="bg-cyan-950/30 border border-cyan-500/35 rounded-2xl p-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3"
      >
        <p class="text-xs font-semibold text-cyan-200 flex items-center gap-2">
          <i class="bi bi-funnel-fill text-cyan-400"></i>
          <span>Showing filtered applications ({{ filteredRequests.length }} matching)</span>
        </p>
        <button
          type="button"
          @click="resetFilters"
          class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-white cursor-pointer"
        >
          Show All Requests
        </button>
      </div>

      <!-- Requests List (2-Column Balanced Desktop Grid) -->
      <div v-if="filteredRequests.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <article
          v-for="req in filteredRequests"
          :key="req.id"
          class="bg-slate-900/60 border border-slate-800/80 hover:border-slate-700/80 rounded-2xl p-4 sm:p-5 transition-colors flex flex-col justify-between gap-4"
        >
          <div class="space-y-3.5">
            <!-- Top Row: Reference Code + Tournament + Status -->
            <div class="flex items-start justify-between gap-3">
              <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <button
                    type="button"
                    @click="copyCode(req.referenceCode)"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-500/40 text-[11px] font-mono font-bold text-cyan-300 cursor-pointer transition-colors"
                    title="Copy reference code"
                  >
                    <span>{{ req.referenceCode }}</span>
                    <i :class="copiedCode === req.referenceCode ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy text-slate-500 text-[10px]'"></i>
                  </button>

                  <span v-if="req.tournament?.game" class="text-[11px] font-semibold text-slate-400">
                    {{ req.tournament.game }}
                  </span>
                  <span v-if="req.tournament?.mode" class="text-[10px] text-slate-500 uppercase">
                    &middot; {{ req.tournament.mode }}
                  </span>
                </div>

                <div class="flex flex-wrap items-baseline gap-2">
                  <Link
                    v-if="req.tournament?.url"
                    :href="req.tournament.url"
                    class="text-base font-extrabold text-white hover:text-cyan-400 transition-colors leading-snug"
                  >
                    {{ req.tournament.name }}
                  </Link>
                  <span v-else class="text-base font-extrabold text-white leading-snug">Tournament Unavailable</span>
                </div>

                <p class="text-xs text-slate-400 leading-relaxed">
                  Squad:
                  <span class="text-white font-bold">{{ req.teamName }}</span>
                  <span v-if="req.shortName" class="ml-1 text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                    {{ req.shortName }}
                  </span>
                  <span v-if="req.captainName"> &middot; Capt: {{ req.captainName }}</span>
                </p>
              </div>

              <div class="flex flex-col items-end gap-1.5 shrink-0">
                <span :class="['inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-lg border whitespace-nowrap', statusBadgeClass(req.status)]">
                  <i :class="statusIcon(req.status)"></i>
                  {{ req.statusLabel }}
                </span>
                <span v-if="req.reviewedAtHuman || req.createdAt" class="text-[10px] text-slate-500 whitespace-nowrap">
                  {{ req.reviewedAtHuman ? `Reviewed ${req.reviewedAtHuman}` : req.createdAt }}
                </span>
              </div>
            </div>

            <!-- Rejection Reason & 1-Click Re-submit CTA -->
            <div
              v-if="req.status === 'rejected'"
              class="bg-rose-950/30 border border-rose-500/30 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="space-y-0.5 min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-400 flex items-center gap-1.5">
                  <i class="bi bi-exclamation-triangle-fill"></i>
                  Organizer Feedback
                </p>
                <p class="text-xs text-rose-100/90 leading-snug">
                  {{ req.rejectionReason || 'No specific reason was provided by the tournament organizer.' }}
                </p>
              </div>

              <div class="shrink-0">
                <Link
                  v-if="req.resubmitUrl"
                  :href="req.resubmitUrl"
                  class="bg-rose-500 hover:bg-rose-400 active:scale-95 text-slate-950 font-bold text-xs px-3 py-2 rounded-xl transition-all inline-flex items-center gap-1.5 shadow-lg shadow-rose-500/10"
                >
                  <i class="bi bi-arrow-repeat"></i> Re-submit
                </Link>
                <span
                  v-else
                  class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800 text-[10px] font-bold text-slate-400"
                >
                  <i class="bi bi-lock-fill"></i> Closed
                </span>
              </div>
            </div>

            <!-- Approved / Enrolled Confirmation Strip -->
            <div
              v-else-if="req.status === 'approved'"
              class="bg-emerald-950/25 border border-emerald-500/25 rounded-xl px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2"
            >
              <p class="text-xs text-emerald-200">
                <i class="bi bi-patch-check-fill text-emerald-400 mr-1.5"></i>
                <strong class="text-white">{{ req.approvedTeam?.name || req.teamName }}</strong>
                enrolled in tournament.
              </p>
              <Link
                v-if="req.tournament?.url"
                :href="req.tournament.url"
                class="text-[11px] font-bold text-emerald-300 hover:text-emerald-200 inline-flex items-center gap-1 shrink-0"
              >
                Standings <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>
          </div>

          <!-- Submitted Roster (Balanced 2x2 Grid) -->
          <div class="space-y-2 pt-3 border-t border-slate-800/70">
            <div class="flex items-center justify-between gap-2">
              <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                Submitted Roster ({{ req.playerCount }} Players)
              </h4>
              <Link
                v-if="req.tournament?.url"
                :href="req.tournament.url"
                class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1 shrink-0"
              >
                Tournament Page <i class="bi bi-box-arrow-up-right text-[10px]"></i>
              </Link>
            </div>

            <div v-if="req.players.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <div
                v-for="(player, idx) in req.players"
                :key="`${req.id}-p-${idx}`"
                class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-950/60 border border-slate-800/80 rounded-xl"
              >
                <div class="min-w-0">
                  <p class="text-xs font-bold text-slate-200 truncate">{{ player.name }}</p>
                  <p class="text-[10px] text-slate-500 truncate">
                    {{ player.gameUid ? `UID: ${player.gameUid}` : 'UID not provided' }}
                  </p>
                </div>
                <span
                  :class="[
                    'text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded shrink-0',
                    player.role === 'igl' || player.role === 'captain'
                      ? 'bg-amber-500/10 border border-amber-500/20 text-amber-400'
                      : 'bg-slate-800/70 border border-slate-700 text-slate-400'
                  ]"
                >
                  {{ player.role }}
                </span>
              </div>
            </div>

            <p v-else class="text-xs text-slate-500">No player entries attached to this submission.</p>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-10 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-clipboard2-check"></i>
        </div>
        <h3 class="text-base font-extrabold text-white">
          {{ allRequests.length === 0 ? 'No Participation Requests Yet' : 'No Matching Requests' }}
        </h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto">
          {{
            allRequests.length === 0
              ? 'When you submit your squad for an open tournament while signed in, your TX tracking code, roster, and live review status will appear here.'
              : 'Try switching status tabs or clearing your search filter.'
          }}
        </p>
        <div class="pt-2">
          <button
            v-if="allRequests.length > 0"
            type="button"
            @click="resetFilters"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white cursor-pointer transition-colors"
          >
            Reset Filters
          </button>
          <Link
            v-else
            href="/tournaments"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition-colors"
          >
            Browse Open Tournaments <i class="bi bi-arrow-right"></i>
          </Link>
        </div>
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';

const props = defineProps({
  tracker: {
    type: Object,
    default: () => ({
      counts: { all: 0, pending: 0, approved: 0, rejected: 0 },
      requests: [],
    }),
  },
  initialStatus: {
    type: String,
    default: 'all',
  },
  initialSearch: {
    type: String,
    default: '',
  },
});

const activeStatus = ref(props.initialStatus || 'all');
const searchQuery = ref(props.initialSearch || '');
const copiedCode = ref(null);

watch(
  () => [props.initialStatus, props.initialSearch],
  ([nextStatus, nextSearch]) => {
    activeStatus.value = nextStatus || 'all';
    searchQuery.value = nextSearch || '';
  },
);

const counts = computed(() => props.tracker?.counts ?? { all: 0, pending: 0, approved: 0, rejected: 0 });
const allRequests = computed(() => props.tracker?.requests ?? []);

const statusTabs = computed(() => [
  { key: 'all', label: 'All Applications', count: counts.value.all ?? 0 },
  { key: 'pending', label: 'Pending Review', count: counts.value.pending ?? 0 },
  { key: 'approved', label: 'Accepted & Enrolled', count: counts.value.approved ?? 0 },
  { key: 'rejected', label: 'Rejected', count: counts.value.rejected ?? 0 },
]);

const filteredRequests = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  return allRequests.value.filter((item) => {
    if (activeStatus.value !== 'all' && item.status !== activeStatus.value) {
      return false;
    }

    if (!q) {
      return true;
    }

    const haystack = [
      item.referenceCode,
      item.teamName,
      item.shortName,
      item.tournament?.name,
      item.tournament?.game,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return haystack.includes(q);
  });
});

function statusBadgeClass(status) {
  if (status === 'approved') {
    return 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400';
  }
  if (status === 'rejected') {
    return 'bg-rose-500/10 border-rose-500/30 text-rose-400';
  }
  return 'bg-amber-500/10 border-amber-500/30 text-amber-400';
}

function statusIcon(status) {
  if (status === 'approved') {
    return 'bi bi-check-circle-fill';
  }
  if (status === 'rejected') {
    return 'bi bi-x-circle-fill';
  }
  return 'bi bi-hourglass-split';
}

function resetFilters() {
  activeStatus.value = 'all';
  searchQuery.value = '';
}

async function copyCode(code) {
  if (!code || !navigator?.clipboard) {
    return;
  }

  try {
    await navigator.clipboard.writeText(code);
    copiedCode.value = code;
    setTimeout(() => {
      if (copiedCode.value === code) {
        copiedCode.value = null;
      }
    }, 1800);
  } catch {
    copiedCode.value = null;
  }
}
</script>

