<template>
  <Head title="Participation Requests - TournaX" />

  <OrganizerLayout>
    <template #title>Participation Requests</template>

    <div class="max-w-7xl mx-auto space-y-5 sm:space-y-6 min-w-0">
      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
          <h2 class="text-lg sm:text-xl font-bold text-zinc-100">Team Participation Requests</h2>
          <p class="text-xs text-zinc-400 mt-1 leading-relaxed">
            Review incoming teams from open registration links. Accepting adds the team and players into the tournament.
          </p>
        </div>

        <Link
          href="/organizer/tournaments"
          class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-semibold text-zinc-200 transition-colors flex-shrink-0"
        >
          <i class="bi bi-trophy"></i>
          <span>All Tournaments</span>
        </Link>
      </div>

      <!-- Summary Counters -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block mb-1">Pending Review</span>
          <div class="text-xl sm:text-2xl font-black text-amber-300">{{ pendingRequests.length }}</div>
          <span class="text-[11px] text-zinc-400">Awaiting your approval</span>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block mb-1">Accepted</span>
          <div class="text-xl sm:text-2xl font-black text-emerald-300">{{ approvedRequests.length }}</div>
          <span class="text-[11px] text-zinc-400">Added to tournaments</span>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block mb-1">Rejected</span>
          <div class="text-xl sm:text-2xl font-black text-zinc-300">{{ rejectedRequests.length }}</div>
          <span class="text-[11px] text-zinc-400">Declined submissions</span>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-3.5 sm:p-4 min-w-0">
          <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block mb-1">Total Received</span>
          <div class="text-xl sm:text-2xl font-black text-white">{{ requestList.length }}</div>
          <span class="text-[11px] text-zinc-400">Across selected view</span>
        </div>
      </div>

      <!-- Selected Tournament Link & Toggle Card -->
      <OpenRegistrationCard
        v-if="selectedTournament"
        :tournament="selectedTournament"
      />

      <!-- Filter Bar -->
      <div class="bg-surface border border-line rounded-2xl p-3.5 grid grid-cols-1 xl:grid-cols-12 gap-3 items-center min-w-0">
        <div class="xl:col-span-5 flex flex-wrap items-center gap-1.5 min-w-0">
          <button
            v-for="tab in statusTabs"
            :key="tab.value"
            type="button"
            @click="statusFilter = tab.value"
            :class="[
              'px-3 sm:px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors cursor-pointer',
              statusFilter === tab.value
                ? 'bg-elevated border-accent text-zinc-100'
                : 'bg-canvas border-line text-zinc-400 hover:text-zinc-100',
            ]"
          >
            {{ tab.label }} ({{ tab.count }})
          </button>
        </div>

        <div class="xl:col-span-7 grid grid-cols-1 sm:grid-cols-12 gap-2.5 min-w-0">
          <div class="sm:col-span-5 min-w-0">
            <select
              v-model="selectedTournamentId"
              @change="applyTournamentFilter"
              class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 focus:outline-none focus:border-accent truncate"
            >
              <option value="">All Tournaments</option>
              <option v-for="t in tournamentList" :key="t.id" :value="String(t.id)">
                {{ t.name }} ({{ t.registration?.joined_teams_count ?? 0 }}/{{ t.max_teams }} teams)
              </option>
            </select>
          </div>

          <div class="sm:col-span-7 relative min-w-0">
            <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500 text-xs pointer-events-none"></i>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search team, captain, or player UID..."
              aria-label="Search team, captain, or player UID"
              class="w-full min-w-0 pl-8 pr-8 py-2.5 sm:py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
            <button
              v-if="searchQuery"
              type="button"
              @click="searchQuery = ''"
              class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-200 cursor-pointer p-0.5"
              title="Clear search"
            >
              <i class="bi bi-x-lg text-[11px]"></i>
            </button>
          </div>
        </div>
      </div>

      <p v-if="reviewForm.errors.request_id" class="text-xs text-red-400">
        {{ reviewForm.errors.request_id }}
      </p>

      <!-- Empty State -->
      <div
        v-if="filteredRequests.length === 0"
        class="bg-surface border border-dashed border-line rounded-2xl p-8 sm:p-12 text-center space-y-3"
      >
        <i class="bi bi-inbox text-3xl text-zinc-600 block"></i>
        <h3 class="text-sm font-bold text-zinc-200">
          No {{ statusFilter === 'all' ? '' : statusFilter }} participation requests found
        </h3>
        <p class="text-xs text-zinc-400 max-w-md mx-auto leading-relaxed">
          Share your tournament's open registration link from a tournament page to start receiving team requests here.
        </p>
      </div>

      <!-- Requests List -->
      <div v-else class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <article
          v-for="req in filteredRequests"
          :key="req.id"
          class="bg-surface border border-line rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-4 min-w-0"
        >
          <div class="space-y-3 min-w-0">
            <!-- Top Row: Tournament & Status -->
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line">
              <div class="flex flex-wrap items-center gap-2 min-w-0 flex-1">
                <Link
                  v-if="req.tournament"
                  :href="`/organizer/tournaments/${req.tournament.id}?tab=teams`"
                  class="text-xs font-semibold text-blue-400 hover:text-blue-300 break-words"
                >
                  {{ req.tournament.name }}
                </Link>
                <span
                  v-if="req.tournament"
                  class="text-[10px] px-2 py-0.5 rounded bg-canvas border border-line font-mono text-zinc-400 flex-shrink-0"
                >
                  {{ req.tournament.joined_teams_count }} / {{ req.tournament.max_teams }} Teams
                </span>
              </div>

              <span :class="requestStatusBadgeClass(req.status)">
                {{ req.status === 'approved' ? 'Accepted' : req.status }}
              </span>
            </div>

            <!-- Team & Captain Info -->
            <div class="space-y-1.5 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span
                  v-if="req.reference_code"
                  class="px-2 py-0.5 rounded bg-canvas border border-line text-[10px] font-mono font-bold text-zinc-300 flex-shrink-0"
                >
                  {{ req.reference_code }}
                </span>
                <h3 class="text-base font-bold text-white break-words">{{ req.team_name }}</h3>
                <span
                  v-if="req.short_name"
                  class="px-1.5 py-0.5 rounded bg-elevated border border-line text-[10px] font-mono text-blue-300 flex-shrink-0"
                >
                  {{ req.short_name }}
                </span>
                <span v-if="req.country" class="text-[10px] font-mono text-zinc-400 uppercase flex-shrink-0">
                  {{ req.country }}
                </span>
              </div>

              <div class="text-xs text-zinc-400 flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0">
                <span class="inline-flex items-center gap-1.5 break-words">
                  <img
                    v-if="req.captain_avatar"
                    :src="req.captain_avatar"
                    :alt="req.captain_name"
                    class="w-5 h-5 rounded-full object-cover border border-line shrink-0"
                  />
                  <i v-else class="bi bi-person"></i>
                  <span>{{ req.captain_name }}</span>
                </span>
                <span class="break-all"><i class="bi bi-envelope mr-1"></i>{{ req.captain_email }}</span>
                <span v-if="req.captain_phone" class="break-words"><i class="bi bi-telephone mr-1"></i>{{ req.captain_phone }}</span>
                <span class="text-zinc-500"><i class="bi bi-clock mr-1"></i>{{ formatDate(req.created_at) }}</span>
              </div>
            </div>

            <!-- Submitted Players -->
            <div class="space-y-2 pt-2 border-t border-line/70">
              <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
                Submitted Roster ({{ (req.players || []).length }} / {{ req.tournament?.max_players_per_team || 4 }})
              </p>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div
                  v-for="(player, pIdx) in (req.players || [])"
                  :key="pIdx"
                  class="px-3 py-2 rounded-xl bg-canvas border border-line text-xs flex items-center justify-between gap-2 min-w-0"
                >
                  <div class="min-w-0 truncate">
                    <div class="font-semibold text-zinc-100 truncate">{{ player.name }}</div>
                    <div v-if="player.game_uid" class="font-mono text-[10px] text-zinc-400 truncate">
                      UID: {{ player.game_uid }}
                    </div>
                  </div>
                  <span class="px-1.5 py-0.5 rounded bg-elevated text-[10px] uppercase text-zinc-300 flex-shrink-0">
                    {{ player.role }}
                  </span>
                </div>
              </div>
            </div>

            <p v-if="req.status === 'rejected' && req.rejection_reason" class="text-xs text-red-300 break-words">
              Reason: {{ req.rejection_reason }}
            </p>
          </div>

          <!-- Action Footer -->
          <div v-if="req.status === 'pending'" class="pt-3 border-t border-line space-y-2">
            <div v-if="rejectingId === req.id" class="flex flex-col sm:flex-row sm:items-center gap-2">
              <input
                v-model="rejectionReason"
                type="text"
                maxlength="255"
                placeholder="Optional rejection reason..."
                class="flex-1 min-w-0 px-3 py-2 sm:py-1.5 rounded-lg bg-canvas border border-line text-base sm:text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-red-400"
              />
              <div class="flex items-center gap-2 flex-shrink-0">
                <button
                  type="button"
                  :disabled="reviewForm.processing"
                  @click="submitReject(req.id)"
                  class="flex-1 sm:flex-initial px-3 py-2 sm:py-1.5 rounded-lg bg-red-600 hover:bg-red-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
                >
                  Confirm Reject
                </button>
                <button
                  type="button"
                  @click="rejectingId = null"
                  class="px-2.5 py-2 sm:py-1.5 rounded-lg bg-elevated text-zinc-300 text-xs cursor-pointer"
                >
                  Cancel
                </button>
              </div>
            </div>

            <div v-else class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
              <span v-if="isTournamentFull(req)" class="text-xs text-red-400 font-semibold">
                Max teams ({{ req.tournament.max_teams }}) reached
              </span>
              <span v-else class="text-[11px] text-zinc-500">
                Accepting adds team &amp; {{ (req.players || []).length }} player(s)
              </span>

              <div class="flex items-center gap-2 w-full sm:w-auto">
                <button
                  type="button"
                  :disabled="reviewForm.processing"
                  @click="startReject(req.id)"
                  class="flex-1 sm:flex-initial px-3 py-2 rounded-xl bg-elevated hover:bg-red-500/15 border border-line text-xs font-semibold text-zinc-300 hover:text-red-300 transition-colors cursor-pointer disabled:opacity-50"
                >
                  Reject
                </button>
                <button
                  type="button"
                  :disabled="reviewForm.processing || isTournamentFull(req)"
                  @click="approveRequest(req.id)"
                  class="flex-1 sm:flex-initial px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold transition-colors cursor-pointer"
                >
                  <i class="bi bi-check2-circle mr-1"></i>
                  <span>Accept &amp; Add Team</span>
                </button>
              </div>
            </div>
          </div>

          <div
            v-else
            class="pt-3 border-t border-line flex items-center justify-between gap-2 text-[11px] text-zinc-500"
          >
            <span>Reviewed {{ formatDate(req.reviewed_at) }}</span>
            <Link
              v-if="req.tournament"
              :href="`/organizer/tournaments/${req.tournament.id}?tab=teams`"
              class="text-blue-400 hover:text-blue-300 font-semibold"
            >
              View Squads →
            </Link>
          </div>
        </article>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import OpenRegistrationCard from '../../../Components/Organizer/Tournament/OpenRegistrationCard.vue';
import { unwrapList } from '../../../Components/Organizer/Tournament/tournamentHelpers';

const props = defineProps({
  requests: { type: [Array, Object], default: () => [] },
  tournaments: { type: [Array, Object], default: () => [] },
  filters: { type: Object, default: () => ({ tournament_id: '', status: 'pending' }) },
});

const requestList = computed(() => unwrapList(props.requests));
const tournamentList = computed(() => unwrapList(props.tournaments));

const statusFilter = ref(props.filters?.status || 'pending');
const selectedTournamentId = ref(props.filters?.tournament_id || '');
const searchQuery = ref('');
const rejectingId = ref(null);
const rejectionReason = ref('');

const reviewForm = useForm({
  request_id: null,
  rejection_reason: '',
});

const selectedTournament = computed(() => {
  if (!selectedTournamentId.value) return null;
  return tournamentList.value.find((t) => String(t.id) === String(selectedTournamentId.value)) || null;
});

const pendingRequests = computed(() => requestList.value.filter((r) => r.status === 'pending'));
const approvedRequests = computed(() => requestList.value.filter((r) => r.status === 'approved'));
const rejectedRequests = computed(() => requestList.value.filter((r) => r.status === 'rejected'));

const statusTabs = computed(() => [
  { value: 'pending', label: 'Pending', count: pendingRequests.value.length },
  { value: 'approved', label: 'Accepted', count: approvedRequests.value.length },
  { value: 'rejected', label: 'Rejected', count: rejectedRequests.value.length },
  { value: 'all', label: 'All', count: requestList.value.length },
]);

const filteredRequests = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  return requestList.value.filter((req) => {
    if (statusFilter.value !== 'all' && req.status !== statusFilter.value) {
      return false;
    }

    if (!q) return true;

    const matchTeam =
      (req.reference_code || '').toLowerCase().includes(q) ||
      (req.team_name || '').toLowerCase().includes(q) ||
      (req.short_name || '').toLowerCase().includes(q) ||
      (req.captain_name || '').toLowerCase().includes(q) ||
      (req.captain_email || '').toLowerCase().includes(q);

    const matchPlayer = (req.players || []).some(
      (p) =>
        (p.name || '').toLowerCase().includes(q) ||
        (p.game_uid || '').toLowerCase().includes(q),
    );

    return matchTeam || matchPlayer;
  });
});

const isTournamentFull = (req) => {
  const max = Number(req.tournament?.max_teams || 0);
  const joined = Number(req.tournament?.joined_teams_count || 0);
  return max > 0 && joined >= max;
};

const applyTournamentFilter = () => {
  const query = {};
  if (selectedTournamentId.value) {
    query.tournament_id = selectedTournamentId.value;
  }
  if (statusFilter.value && statusFilter.value !== 'pending') {
    query.status = statusFilter.value;
  }

  router.get('/organizer/participation-requests', query, {
    preserveScroll: true,
  });
};

const approveRequest = (requestId) => {
  reviewForm.clearErrors();
  reviewForm.request_id = requestId;
  reviewForm.rejection_reason = '';
  reviewForm.post('/organizer/participation-requests/approve', {
    preserveScroll: true,
  });
};

const startReject = (requestId) => {
  rejectingId.value = requestId;
  rejectionReason.value = '';
};

const submitReject = (requestId) => {
  reviewForm.clearErrors();
  reviewForm.request_id = requestId;
  reviewForm.rejection_reason = rejectionReason.value;
  reviewForm.post('/organizer/participation-requests/reject', {
    preserveScroll: true,
    onSuccess: () => {
      rejectingId.value = null;
      rejectionReason.value = '';
    },
  });
};

const requestStatusBadgeClass = (status) => {
  const base = 'px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase flex-shrink-0';
  if (status === 'approved') return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-300`;
  if (status === 'rejected') return `${base} bg-red-500/15 border-red-500/30 text-red-300`;
  return `${base} bg-amber-500/15 border-amber-500/30 text-amber-300`;
};

const formatDate = (value) => {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
};
</script>

