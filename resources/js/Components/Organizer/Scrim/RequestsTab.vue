<template>
  <div class="space-y-4">
    <div class="tx-panel rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="min-w-0">
        <h3 class="text-sm font-extrabold tx-ink flex items-center gap-2">
          <i class="bi bi-inbox-fill text-amber-400"></i>
          Participation Requests
        </h3>
        <p class="text-xs tx-muted mt-1">
          Review player bookings waiting for approval, and browse rejected history across all sessions.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/35 text-[11px] font-bold text-amber-500">
          {{ pendingOnlyCount }} pending
        </span>
        <span
          v-if="waitlistedCount > 0"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-500/15 border border-blue-500/35 text-[11px] font-bold text-blue-500"
        >
          {{ waitlistedCount }} waitlisted
        </span>
        <span
          v-if="rejectedCount > 0"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/35 text-[11px] font-bold text-rose-500"
        >
          {{ rejectedCount }} rejected
        </span>
      </div>
    </div>

    <div class="tx-panel rounded-2xl p-3 sm:p-4 flex flex-wrap items-center gap-2">
      <button
        v-for="filter in statusFilters"
        :key="filter.id"
        type="button"
        class="px-3 py-1.5 rounded-xl text-[11px] font-bold border cursor-pointer transition-colors"
        :class="statusFilter === filter.id
          ? 'tx-elevated border-blue-500 tx-ink'
          : 'tx-well tx-divider tx-muted hover:tx-ink'"
        @click="statusFilter = filter.id"
      >
        {{ filter.label }}
        <span class="ml-1 tabular-nums opacity-80">({{ filter.count }})</span>
      </button>
    </div>

    <div v-if="filteredRequests.length === 0" class="tx-panel border-dashed rounded-2xl p-6 text-center space-y-2">
      <div class="w-12 h-12 mx-auto rounded-2xl tx-elevated flex items-center justify-center tx-muted">
        <i :class="emptyIcon" class="text-xl"></i>
      </div>
      <p class="text-sm font-semibold tx-ink">{{ emptyTitle }}</p>
      <p class="text-xs tx-subtle">{{ emptySubtitle }}</p>
    </div>

    <div v-else class="space-y-3">
      <div
        v-for="request in filteredRequests"
        :key="request.id"
        class="tx-panel rounded-2xl overflow-hidden"
      >
        <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-start justify-between gap-4">
          <div class="min-w-0 space-y-2 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h4 class="text-sm font-extrabold tx-ink">
                {{ request.team?.name || 'Unknown squad' }}
                <span v-if="request.team?.short_name" class="font-mono text-xs text-blue-500 font-bold">
                  [{{ request.team.short_name }}]
                </span>
              </h4>
              <span :class="statusBadgeClass(request.status)">
                {{ request.status }}
              </span>
              <span
                v-if="request.reference_code"
                class="px-2 py-0.5 rounded-md tx-well font-mono text-[10px] font-bold text-blue-500"
              >
                {{ request.reference_code }}
              </span>
            </div>

            <p class="text-xs tx-muted">
              <span v-if="request.session?.session_date">{{ request.session.session_date }}</span>
              <span v-if="request.session?.slot_label"> · {{ request.session.slot_label }}</span>
              <span v-if="request.session?.starts_at"> · {{ request.session.starts_at }}–{{ request.session.ends_at }}</span>
              <span> · {{ request.team?.players?.length || 0 }} player(s)</span>
              <span v-if="request.created_at"> · Submitted {{ formatDate(request.created_at) }}</span>
              <span v-if="request.status === 'rejected' && request.reviewed_at"> · Rejected {{ formatDate(request.reviewed_at) }}</span>
            </p>

            <p v-if="request.booker" class="text-[11px] tx-subtle">
              Booked by {{ request.booker.name }}
              <span v-if="request.booker.username"> (@{{ request.booker.username }})</span>
            </p>

            <div
              v-if="request.status === 'rejected'"
              class="rounded-xl bg-rose-950/30 border border-rose-500/30 px-3 py-2"
            >
              <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-400 mb-0.5">
                Rejection reason
              </p>
              <p class="text-xs text-rose-100/90">
                {{ request.rejection_reason || 'No reason provided.' }}
              </p>
            </div>

            <div v-if="(request.team?.players || []).length" class="flex flex-wrap gap-1.5 pt-1">
              <span
                v-for="player in request.team.players"
                :key="player.id"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg tx-well text-[10px] tx-muted"
              >
                <span class="font-semibold tx-ink">{{ player.name }}</span>
                <span v-if="player.game_uid" class="font-mono tx-subtle">{{ player.game_uid }}</span>
                <span v-if="player.role" class="uppercase tx-subtle">{{ player.role }}</span>
              </span>
            </div>
          </div>

          <div
            v-if="canReview(request.status)"
            class="flex flex-wrap items-center gap-2 shrink-0"
          >
            <button
              type="button"
              class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
              :disabled="actingId === request.id"
              @click="approve(request.id)"
            >
              Approve
            </button>
            <button
              type="button"
              class="px-3.5 py-2 rounded-xl bg-red-600/80 hover:bg-red-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
              :disabled="actingId === request.id"
              @click="openRejectModal(request)"
            >
              Reject
            </button>
          </div>
        </div>
      </div>
    </div>

    <div
      v-if="rejectTarget"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
      @click.self="closeRejectModal"
    >
      <div class="tx-panel border border-rose-500/30 rounded-2xl w-full max-w-md p-5 sm:p-6 space-y-4 shadow-lg relative">
        <div class="flex items-start justify-between gap-3">
          <div class="space-y-1 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-rose-950/40 border border-rose-500/30 text-rose-400 flex items-center justify-center text-lg">
              <i class="bi bi-x-circle-fill"></i>
            </div>
            <h4 class="text-sm font-bold tx-ink pt-1">Reject booking</h4>
            <p class="text-xs tx-muted">
              Reject
              <strong class="tx-ink">{{ rejectTarget.team?.name || 'this squad' }}</strong>
              <span v-if="rejectTarget.session?.slot_label"> for {{ rejectTarget.session.slot_label }}</span>?
            </p>
          </div>
          <button
            type="button"
            class="tx-muted hover:tx-ink cursor-pointer shrink-0"
            :disabled="actingId === rejectTarget.id"
            @click="closeRejectModal"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <label class="block space-y-1.5">
          <span class="text-[11px] font-semibold tx-muted">
            Rejection reason <span class="tx-subtle font-normal">(optional)</span>
          </span>
          <textarea
            v-model="rejectionReason"
            rows="3"
            maxlength="500"
            placeholder="Tell the player why this request was declined…"
            class="w-full rounded-xl tx-well px-3 py-2.5 text-sm tx-ink placeholder-zinc-600 focus:outline-none focus:border-rose-500/50 resize-y min-h-[84px]"
            :disabled="actingId === rejectTarget.id"
          />
        </label>

        <div class="flex items-center justify-end gap-2.5 pt-1">
          <button
            type="button"
            class="px-4 py-2 rounded-xl tx-elevated hover:opacity-90 tx-muted text-xs font-bold cursor-pointer disabled:opacity-50"
            :disabled="actingId === rejectTarget.id"
            @click="closeRejectModal"
          >
            Cancel
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5"
            :disabled="actingId === rejectTarget.id"
            @click="confirmReject"
          >
            <span
              v-if="actingId === rejectTarget.id"
              class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"
            />
            {{ actingId === rejectTarget.id ? 'Rejecting…' : 'Reject booking' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  series: { type: Object, required: true },
  requests: { type: Array, default: () => [] },
  pendingCount: { type: Number, default: 0 },
});

const statusFilter = ref('pending');
const actingId = ref(null);
const rejectTarget = ref(null);
const rejectionReason = ref('');

const pendingOnlyCount = computed(
  () => props.pendingCount || props.requests.filter((r) => r.status === 'pending').length,
);
const waitlistedCount = computed(
  () => props.requests.filter((r) => r.status === 'waitlisted').length,
);
const rejectedCount = computed(
  () => props.requests.filter((r) => r.status === 'rejected').length,
);
const openCount = computed(
  () => props.requests.filter((r) => r.status === 'pending' || r.status === 'waitlisted').length,
);

const statusFilters = computed(() => [
  { id: 'pending', label: 'Pending', count: pendingOnlyCount.value },
  { id: 'waitlisted', label: 'Waitlisted', count: waitlistedCount.value },
  { id: 'rejected', label: 'Rejected', count: rejectedCount.value },
  { id: 'open', label: 'All open', count: openCount.value },
  { id: 'all', label: 'All', count: props.requests.length },
]);

const filteredRequests = computed(() => {
  if (statusFilter.value === 'all') return props.requests;
  if (statusFilter.value === 'open') {
    return props.requests.filter((r) => r.status === 'pending' || r.status === 'waitlisted');
  }
  return props.requests.filter((r) => r.status === statusFilter.value);
});

const emptyIcon = computed(() => {
  if (statusFilter.value === 'rejected') return 'bi bi-x-circle';
  return 'bi bi-check2-circle';
});

const emptyTitle = computed(() => {
  if (statusFilter.value === 'rejected') return 'No rejected requests';
  if (statusFilter.value === 'pending') return 'No pending requests';
  if (statusFilter.value === 'waitlisted') return 'No waitlisted requests';
  if (statusFilter.value === 'open') return 'No open requests';
  return 'No requests';
});

const emptySubtitle = computed(() => {
  if (statusFilter.value === 'pending') return 'All caught up — no pending bookings need review.';
  if (statusFilter.value === 'rejected') return 'Rejected bookings for this scrim will appear here.';
  return 'Nothing to show for this filter.';
});

function canReview(status) {
  return status === 'pending' || status === 'waitlisted';
}

function statusBadgeClass(status) {
  const base = 'px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wider';
  if (status === 'pending') return `${base} bg-amber-500/15 border-amber-500/35 text-amber-300`;
  if (status === 'waitlisted') return `${base} bg-blue-500/15 border-blue-500/35 text-blue-300`;
  if (status === 'rejected') return `${base} bg-rose-500/15 border-rose-500/35 text-rose-300`;
  return `${base} bg-elevated border-line text-zinc-400`;
}

function formatDate(value) {
  if (!value) return '';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
}

function approve(bookingId) {
  actingId.value = bookingId;
  router.post(`/organizer/scrims/bookings/${bookingId}/approve`, {}, {
    preserveScroll: true,
    onFinish: () => { actingId.value = null; },
  });
}

function openRejectModal(request) {
  rejectTarget.value = request;
  rejectionReason.value = '';
}

function closeRejectModal() {
  if (actingId.value && rejectTarget.value && actingId.value === rejectTarget.value.id) return;
  rejectTarget.value = null;
  rejectionReason.value = '';
}

function confirmReject() {
  const booking = rejectTarget.value;
  if (!booking) return;

  const reason = rejectionReason.value.trim() || null;
  actingId.value = booking.id;
  router.post(`/organizer/scrims/bookings/${booking.id}/reject`, { reason }, {
    preserveScroll: true,
    onSuccess: () => {
      rejectTarget.value = null;
      rejectionReason.value = '';
    },
    onFinish: () => { actingId.value = null; },
  });
}
</script>
