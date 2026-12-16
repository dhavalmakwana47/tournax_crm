<template>
  <Head title="Scrims" />

  <PlayerLayout>
    <template #title>Scrims</template>
    <template #subtitle>Book open daily slots, track SX references, and open room credentials + standings when confirmed.</template>

    <template #actions>
      <div class="flex items-center gap-2.5">
        <Link
          href="/tournaments?type=scrims"
          class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
        >
          <i class="bi bi-search text-xs"></i>Find Scrims
        </Link>
      </div>
    </template>

    <div class="space-y-5">
      <!-- Book open sessions -->
      <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-white">Open sessions</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Pick a date and team, then book into an available slot.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <label class="text-[11px] text-slate-400">
              Date
              <input
                :value="filters.date"
                type="date"
                class="ml-2 rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100"
                @change="changeFilters({ date: $event.target.value })"
              />
            </label>
            <select
              :value="filters.series_id ?? ''"
              class="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100"
              @change="changeFilters({ series_id: $event.target.value || null })"
            >
              <option value="">All series</option>
              <option v-for="s in series" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
            </select>
            <select v-model="selectedTeamId" class="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100 min-w-[10rem]">
              <option disabled value="">Select team</option>
              <option v-for="team in teams" :key="team.id" :value="String(team.id)">{{ team.name }}</option>
            </select>
          </div>
        </div>

        <div v-if="sessions.length === 0" class="rounded-xl border border-dashed border-slate-800 bg-slate-950/40 py-5 px-4 text-center text-sm text-slate-400">
          No bookable sessions for this date
          <span v-if="filters.series_id"> in the selected series</span>.
          Try another day or browse public scrims.
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div
            v-for="session in sessions"
            :key="session.id"
            class="rounded-xl border border-slate-800 bg-slate-950/50 p-4 flex flex-col gap-3"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 mb-1">
                <span v-if="session.game" class="text-[10px] font-semibold text-slate-400">{{ session.game }}</span>
                <span v-if="session.mode" class="text-[10px] uppercase text-slate-500">· {{ session.mode }}</span>
                <span
                  v-if="session.is_full"
                  class="text-[9px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded bg-rose-500/10 border border-rose-500/30 text-rose-300"
                >
                  Full
                </span>
              </div>
              <p class="text-sm font-bold text-white truncate">{{ session.series_name }}</p>
              <p class="text-[11px] text-slate-400 mt-0.5">
                {{ session.slot_label }} · {{ session.starts_at }}
                · {{ session.confirmed_count }}/{{ session.capacity }} booked
                <span v-if="session.spots_left != null"> · {{ session.spots_left }} left</span>
              </p>
              <p v-if="session.booking_closes_at" class="text-[10px] text-slate-500 mt-0.5">
                Closes {{ session.booking_closes_at }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-auto">
              <button
                type="button"
                :disabled="!selectedTeamId || booking || session.is_full"
                class="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 disabled:opacity-40 text-xs font-bold text-white cursor-pointer"
                @click="book(session.id)"
              >
                {{ session.is_full ? 'Slot full' : 'Book team' }}
              </button>
              <a
                :href="session.register_url"
                class="px-3 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:text-white hover:border-slate-500"
              >
                Full register
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- My bookings tracker -->
      <section class="space-y-4">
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
              placeholder="Search SX code, team, series..."
              class="w-full bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-xl pl-9 pr-4 py-2 text-xs text-slate-200 placeholder-slate-500"
            />
          </div>
        </div>

        <div v-if="filteredBookings.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <article
            v-for="booking in filteredBookings"
            :key="booking.id"
            :id="`booking-${booking.id}`"
            :class="[
              'bg-slate-900/60 border rounded-2xl p-4 sm:p-5 flex flex-col gap-4 transition-colors',
              focusBookingId === booking.id
                ? 'border-cyan-500/50 ring-1 ring-cyan-500/30'
                : 'border-slate-800/80 hover:border-slate-700/80'
            ]"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <button
                    v-if="booking.reference_code"
                    type="button"
                    @click="copyCode(booking.reference_code)"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-500/40 text-[11px] font-mono font-bold text-cyan-300 cursor-pointer transition-colors"
                    title="Copy reference code"
                  >
                    <span>{{ booking.reference_code }}</span>
                    <i :class="copiedCode === booking.reference_code ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy text-slate-500 text-[10px]'"></i>
                  </button>
                  <span v-if="booking.game" class="text-[11px] font-semibold text-slate-400">{{ booking.game }}</span>
                  <span v-if="booking.mode" class="text-[10px] text-slate-500 uppercase">· {{ booking.mode }}</span>
                </div>

                <a
                  v-if="booking.series_url"
                  :href="booking.series_url"
                  class="text-base font-extrabold text-white hover:text-cyan-400 transition-colors leading-snug block"
                >
                  {{ booking.series_name }}
                </a>
                <p v-else class="text-base font-extrabold text-white leading-snug">{{ booking.series_name || 'Scrim' }}</p>

                <p class="text-xs text-slate-400">
                  Squad: <span class="text-white font-bold">{{ booking.team_name }}</span>
                  <span v-if="booking.short_name" class="ml-1 text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                    {{ booking.short_name }}
                  </span>
                  · {{ booking.session_date_label || booking.session_date }}
                  · {{ booking.slot_label || booking.starts_at }}
                </p>
              </div>

              <div class="flex flex-col items-end gap-1.5 shrink-0">
                <span :class="['inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-lg border whitespace-nowrap', statusBadgeClass(booking.status)]">
                  <i :class="statusIcon(booking.status)"></i>
                  {{ booking.status_label || booking.status }}
                </span>
                <span class="text-[10px] text-slate-500 whitespace-nowrap">
                  {{ booking.reviewed_at ? `Reviewed ${booking.reviewed_at}` : booking.created_at }}
                </span>
              </div>
            </div>

            <!-- Rejection -->
            <div
              v-if="booking.status === 'rejected'"
              class="bg-rose-950/30 border border-rose-500/30 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="space-y-0.5 min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-400 flex items-center gap-1.5">
                  <i class="bi bi-exclamation-triangle-fill"></i>
                  Organizer Feedback
                </p>
                <p class="text-xs text-rose-100/90 leading-snug">
                  {{ booking.rejection_reason || 'No specific reason was provided.' }}
                </p>
              </div>
              <a
                v-if="booking.register_url"
                :href="booking.register_url"
                class="bg-rose-500 hover:bg-rose-400 text-slate-950 font-bold text-xs px-3 py-2 rounded-xl inline-flex items-center gap-1.5 shrink-0"
              >
                <i class="bi bi-arrow-repeat"></i> Re-book
              </a>
            </div>

            <!-- Confirmed strip -->
            <div
              v-else-if="booking.status === 'confirmed'"
              class="bg-emerald-950/25 border border-emerald-500/25 rounded-xl px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2"
            >
              <p class="text-xs text-emerald-200">
                <i class="bi bi-patch-check-fill text-emerald-400 mr-1.5"></i>
                Confirmed for this session.
                <span v-if="booking.my_standing" class="text-emerald-100/90">
                  Rank #{{ booking.my_standing.rank }} · {{ booking.my_standing.points }} pts
                </span>
              </p>
              <div class="flex flex-wrap gap-2">
                <button
                  v-if="booking.has_standings"
                  type="button"
                  class="text-[11px] font-bold text-emerald-300 hover:text-emerald-200 cursor-pointer"
                  @click="togglePanel(booking.id, 'standings')"
                >
                  Standings
                </button>
                <button
                  v-if="booking.has_published_room || booking.rooms?.length"
                  type="button"
                  class="text-[11px] font-bold text-cyan-300 hover:text-cyan-200 cursor-pointer"
                  @click="togglePanel(booking.id, 'rooms')"
                >
                  Room IDs
                </button>
              </div>
            </div>

            <div
              v-else-if="booking.status === 'waitlisted'"
              class="bg-amber-950/25 border border-amber-500/25 rounded-xl px-3.5 py-2.5 text-xs text-amber-100"
            >
              <i class="bi bi-hourglass-split text-amber-400 mr-1.5"></i>
              Waitlisted — you will be promoted if a confirmed team cancels or is rejected.
            </div>

            <!-- Standings panel -->
            <div v-if="openPanels[booking.id] === 'standings' && booking.standings?.length" class="space-y-2 pt-1 border-t border-slate-800/70">
              <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Session Standings</h4>
              <div class="overflow-x-auto rounded-xl border border-slate-800">
                <table class="w-full text-left text-xs">
                  <thead class="bg-slate-950/80 text-[10px] uppercase tracking-wider text-slate-500">
                    <tr>
                      <th class="px-3 py-2">#</th>
                      <th class="px-3 py-2">Team</th>
                      <th class="px-3 py-2 text-right">Pts</th>
                      <th class="px-3 py-2 text-right">Kills</th>
                      <th class="px-3 py-2 text-right">Wins</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="row in booking.standings"
                      :key="`${booking.id}-s-${row.team_id}`"
                      :class="row.is_mine ? 'bg-cyan-500/10 text-cyan-100' : 'text-slate-300'"
                    >
                      <td class="px-3 py-1.5 font-bold tabular-nums">{{ row.rank }}</td>
                      <td class="px-3 py-1.5 font-semibold truncate max-w-[10rem]">{{ row.team_name }}</td>
                      <td class="px-3 py-1.5 text-right tabular-nums">{{ row.points }}</td>
                      <td class="px-3 py-1.5 text-right tabular-nums">{{ row.kills }}</td>
                      <td class="px-3 py-1.5 text-right tabular-nums">{{ row.wins }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Room panel -->
            <div v-if="openPanels[booking.id] === 'rooms'" class="space-y-2 pt-1 border-t border-slate-800/70">
              <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Match Room Credentials</h4>
              <div v-if="!booking.rooms?.length" class="text-xs text-slate-500">No matches created yet.</div>
              <div
                v-for="room in booking.rooms"
                :key="room.id"
                class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
              >
                <div>
                  <p class="text-xs font-bold text-white">{{ room.name }}</p>
                  <p class="text-[10px] text-slate-500 uppercase">{{ room.status }}</p>
                </div>
                <div v-if="room.room_published" class="flex flex-wrap items-center gap-2 text-xs">
                  <span class="font-mono bg-slate-900 border border-slate-700 px-2 py-1 rounded-lg text-cyan-300">
                    ID: {{ room.room_id || '—' }}
                  </span>
                  <span class="font-mono bg-slate-900 border border-slate-700 px-2 py-1 rounded-lg text-amber-300">
                    PW: {{ room.room_password || '—' }}
                  </span>
                  <span v-if="room.room_published_at" class="text-[10px] text-slate-500">{{ room.room_published_at }}</span>
                </div>
                <span v-else class="text-[11px] text-slate-500">Room not published yet</span>
              </div>
            </div>

            <!-- Roster -->
            <div class="space-y-2 pt-3 border-t border-slate-800/70">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                  Roster ({{ booking.player_count }} Players)
                </h4>
                <button
                  v-if="booking.can_cancel"
                  type="button"
                  class="px-3 py-1.5 rounded-lg border border-slate-700 text-[11px] font-bold text-slate-300 hover:text-white hover:border-slate-500 cursor-pointer"
                  @click="cancel(booking.id)"
                >
                  Cancel booking
                </button>
              </div>

              <div v-if="booking.players?.length" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div
                  v-for="player in booking.players"
                  :key="`${booking.id}-p-${player.id}`"
                  class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-950/60 border border-slate-800/80 rounded-xl"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-200 truncate">{{ player.name }}</p>
                    <p class="text-[10px] text-slate-500 truncate">
                      {{ player.game_uid ? `UID: ${player.game_uid}` : 'UID not provided' }}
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
                    {{ player.role || 'player' }}
                  </span>
                </div>
              </div>
              <p v-else class="text-xs text-slate-500">No roster players linked to this team.</p>
            </div>
          </article>
        </div>

        <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 text-center space-y-2">
          <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
            <i class="bi bi-joystick"></i>
          </div>
          <h3 class="text-base font-extrabold text-white">
            {{ bookings.length === 0 ? 'No Scrim Bookings Yet' : 'No Matching Bookings' }}
          </h3>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            {{
              bookings.length === 0
                ? 'Book an open session above or register with a full roster on a public scrim page. Your SX tracking code and status will appear here.'
                : 'Try switching status tabs or clearing your search filter.'
            }}
          </p>
          <div class="pt-2">
            <button
              v-if="bookings.length > 0"
              type="button"
              @click="resetFilters"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white cursor-pointer"
            >
              Reset Filters
            </button>
            <Link
              v-else
              href="/tournaments?type=scrims"
              class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold"
            >
              <i class="bi bi-search"></i> Browse Scrims
            </Link>
          </div>
        </div>
      </section>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '@/Layouts/PlayerLayout.vue';

const props = defineProps({
  series: { type: Array, default: () => [] },
  sessions: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  bookings: { type: Array, default: () => [] },
  statusCounts: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({ date: '', series_id: null, booking: null }) },
});

const selectedTeamId = ref(props.teams[0] ? String(props.teams[0].id) : '');
const booking = ref(false);
const activeStatus = ref('all');
const searchQuery = ref('');
const copiedCode = ref('');
const openPanels = reactive({});
const focusBookingId = computed(() => props.filters?.booking ? Number(props.filters.booking) : null);

const statusTabs = computed(() => [
  { key: 'all', label: 'All', count: props.statusCounts.all ?? props.bookings.length },
  { key: 'pending', label: 'Pending', count: props.statusCounts.pending ?? 0 },
  { key: 'confirmed', label: 'Confirmed', count: props.statusCounts.confirmed ?? 0 },
  { key: 'waitlisted', label: 'Waitlist', count: props.statusCounts.waitlisted ?? 0 },
  { key: 'rejected', label: 'Rejected', count: props.statusCounts.rejected ?? 0 },
  { key: 'cancelled', label: 'Cancelled', count: props.statusCounts.cancelled ?? 0 },
]);

const filteredBookings = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return props.bookings.filter((b) => {
    if (activeStatus.value !== 'all' && b.status !== activeStatus.value) return false;
    if (!q) return true;
    return [
      b.reference_code,
      b.team_name,
      b.series_name,
      b.slot_label,
      b.game,
    ].some((v) => String(v || '').toLowerCase().includes(q));
  });
});

onMounted(() => {
  if (!focusBookingId.value) return;
  nextTick(() => {
    const el = document.getElementById(`booking-${focusBookingId.value}`);
    el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    const b = props.bookings.find((row) => row.id === focusBookingId.value);
    if (b?.has_published_room) openPanels[b.id] = 'rooms';
    else if (b?.has_standings) openPanels[b.id] = 'standings';
  });
});

function changeFilters(partial) {
  const next = {
    date: props.filters.date,
    series_id: props.filters.series_id || undefined,
    ...partial,
  };
  if (!next.series_id) delete next.series_id;
  router.get('/player/scrims', next, { preserveState: true, replace: true });
}

function book(sessionId) {
  if (!selectedTeamId.value) return;
  booking.value = true;
  router.post('/player/scrims/book', {
    session_id: sessionId,
    team_id: Number(selectedTeamId.value),
  }, {
    onFinish: () => { booking.value = false; },
  });
}

function cancel(bookingId) {
  router.post(`/player/scrims/bookings/${bookingId}/cancel`);
}

function togglePanel(bookingId, panel) {
  openPanels[bookingId] = openPanels[bookingId] === panel ? null : panel;
}

function resetFilters() {
  activeStatus.value = 'all';
  searchQuery.value = '';
}

async function copyCode(code) {
  try {
    await navigator.clipboard.writeText(code);
    copiedCode.value = code;
    setTimeout(() => { if (copiedCode.value === code) copiedCode.value = ''; }, 1500);
  } catch {
    // ignore
  }
}

function statusBadgeClass(status) {
  const map = {
    pending: 'bg-amber-500/10 border-amber-500/30 text-amber-300',
    confirmed: 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
    waitlisted: 'bg-sky-500/10 border-sky-500/30 text-sky-300',
    rejected: 'bg-rose-500/10 border-rose-500/30 text-rose-300',
    cancelled: 'bg-slate-800 border-slate-700 text-slate-400',
  };
  return map[status] || 'bg-slate-800 border-slate-700 text-slate-300';
}

function statusIcon(status) {
  const map = {
    pending: 'bi bi-hourglass-split',
    confirmed: 'bi bi-check-circle-fill',
    waitlisted: 'bi bi-list-ol',
    rejected: 'bi bi-x-circle-fill',
    cancelled: 'bi bi-slash-circle',
  };
  return map[status] || 'bi bi-circle';
}
</script>
