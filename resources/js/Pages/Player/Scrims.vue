<template>
  <Head title="Scrims" />

  <PlayerLayout>
    <template #title>Scrims</template>
    <template #subtitle>Book your squad into open daily slots. Confirmation is per session.</template>

    <div class="space-y-6">
      <div class="flex flex-wrap items-center gap-3">
        <label class="text-xs text-slate-400">
          Date
          <input
            :value="filters.date"
            type="date"
            class="ml-2 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100"
            @change="changeDate($event.target.value)"
          />
        </label>
        <select v-model="selectedTeamId" class="rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100">
          <option disabled value="">Select team to book</option>
          <option v-for="team in teams" :key="team.id" :value="String(team.id)">{{ team.name }}</option>
        </select>
      </div>

      <section class="space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Open sessions</h3>
        <div v-if="sessions.length === 0" class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-sm text-slate-400">
          No open sessions for this date.
        </div>
        <div
          v-for="session in sessions"
          :key="session.id"
          class="rounded-2xl border border-slate-800 bg-slate-900/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div>
            <p class="text-sm font-bold text-white">{{ session.series_name }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">
              {{ session.game }} · {{ session.slot_label }} · {{ session.starts_at }}
              · {{ session.confirmed_count }}/{{ session.capacity }} booked
            </p>
          </div>
          <button
            type="button"
            :disabled="!selectedTeamId || session.spots_left <= 0 || booking"
            class="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 disabled:opacity-40 text-xs font-bold text-white cursor-pointer"
            @click="book(session.id)"
          >
            Book team
          </button>
        </div>
      </section>

      <section class="space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">My bookings</h3>
        <div
          v-for="booking in bookings"
          :key="booking.id"
          class="rounded-2xl border border-slate-800 bg-slate-900/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div>
            <p class="text-sm font-semibold text-white">{{ booking.series_name }} · {{ booking.team_name }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">
              {{ booking.session_date }} · {{ booking.slot_label }} · {{ booking.status }}
              <span v-if="booking.has_standings" class="text-emerald-400"> · standings ready</span>
            </p>
          </div>
          <button
            v-if="['pending', 'confirmed', 'waitlisted'].includes(booking.status)"
            type="button"
            class="px-3 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 cursor-pointer"
            @click="cancel(booking.id)"
          >
            Cancel
          </button>
        </div>
      </section>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PlayerLayout from '@/Layouts/PlayerLayout.vue';

const props = defineProps({
  series: { type: Array, default: () => [] },
  sessions: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  bookings: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ date: '' }) },
});

const selectedTeamId = ref(props.teams[0] ? String(props.teams[0].id) : '');
const booking = ref(false);

function changeDate(date) {
  router.get('/player/scrims', { date }, { preserveState: true, replace: true });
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
</script>
