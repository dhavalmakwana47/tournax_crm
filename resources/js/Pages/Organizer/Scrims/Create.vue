<template>
  <OrganizerLayout>
    <template #title>Create Scrim</template>

    <div class="max-w-3xl mx-auto space-y-5">
      <div>
        <h2 class="text-xl font-bold text-zinc-100">New Scrim Series</h2>
        <p class="text-xs text-zinc-400 mt-1">Configure weekdays, time slots, matches, and point system once.</p>
      </div>

      <form @submit.prevent="submit" class="bg-surface border border-line rounded-2xl p-5 space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <label class="block sm:col-span-2">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Name</span>
            <input v-model="form.name" type="text" required class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block sm:col-span-2">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Description</span>
            <textarea
              v-model="form.description"
              rows="4"
              maxlength="2000"
              placeholder="Rules, entry notes, Discord link, map pool, prize info — shown on the public scrim page."
              class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100 placeholder:text-zinc-600 resize-y min-h-[96px]"
            />
            <span class="mt-1 block text-[10px] text-zinc-500">
              Players read this on the public scrim details page (max 2000 characters).
            </span>
            <p v-if="form.errors.description" class="text-[11px] text-red-400 mt-1">{{ form.errors.description }}</p>
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Game</span>
            <select v-model="form.game_id" required class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100">
              <option value="" disabled>Select game</option>
              <option v-for="g in games" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Mode</span>
            <select v-model="form.mode" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100">
              <option value="squad">Squad</option>
              <option value="duo">Duo</option>
              <option value="solo">Solo</option>
            </select>
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Matches / session</span>
            <input v-model.number="form.matches_per_session" type="number" min="1" max="8" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
            <span class="mt-1 block text-[10px] text-zinc-500">How many match rows are created when a session locks (usually 3–4).</span>
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Point system</span>
            <select v-model="form.points_system_id" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100">
              <option value="">Default global system</option>
              <option v-for="ps in pointSystems" :key="ps.id" :value="ps.id">
                {{ ps.name }}{{ ps.kill_point != null ? ` (${ps.kill_point} kill pt)` : '' }}
              </option>
            </select>
            <span class="mt-1 block text-[10px] text-zinc-500">Used for placement/kill scoring and instant session standings.</span>
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Max teams / slot</span>
            <input v-model.number="form.max_teams_per_slot" type="number" min="2" max="128" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Max players / team</span>
            <input v-model.number="form.max_players_per_team" type="number" min="1" max="10" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Start date</span>
            <input v-model="form.start_date" type="date" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">End date</span>
            <input v-model="form.end_date" type="date" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Booking opens (hours before)</span>
            <input v-model.number="form.booking_opens_hours_before" type="number" min="0" max="168" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>

          <label class="block">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Booking closes (minutes before)</span>
            <input v-model.number="form.booking_closes_minutes_before" type="number" min="0" max="1440" class="mt-1.5 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
          </label>
        </div>

        <div>
          <p class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide mb-2">Days of week</p>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="day in weekdays"
              :key="day.value"
              type="button"
              @click="toggleDay(day.value)"
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-semibold border cursor-pointer',
                form.days_of_week.includes(day.value)
                  ? 'bg-accent/20 border-accent/40 text-accent'
                  : 'bg-canvas border-line text-zinc-400',
              ]"
            >
              {{ day.label }}
            </button>
          </div>
        </div>

        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <p class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wide">Time slots</p>
            <button type="button" @click="addSlot" class="text-xs text-accent font-semibold cursor-pointer">+ Add slot</button>
          </div>
          <div v-for="(slot, idx) in form.slots" :key="idx" class="grid grid-cols-2 sm:grid-cols-4 gap-2 items-end">
            <label class="block">
              <span class="text-[10px] text-zinc-500">Label</span>
              <input v-model="slot.label" type="text" class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
            </label>
            <label class="block">
              <span class="text-[10px] text-zinc-500">Start</span>
              <input v-model="slot.start_time" type="time" required class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
            </label>
            <label class="block">
              <span class="text-[10px] text-zinc-500">End</span>
              <input v-model="slot.end_time" type="time" required class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
            </label>
            <button type="button" @click="removeSlot(idx)" class="text-xs text-red-400 py-2 cursor-pointer">Remove</button>
          </div>
        </div>

        <label class="flex items-center gap-2 text-xs text-zinc-300 cursor-pointer">
          <input v-model="form.auto_confirm_bookings" type="checkbox" class="rounded border-line" />
          Auto-confirm bookings when capacity allows
        </label>

        <label class="flex items-center gap-2 text-xs text-zinc-300 cursor-pointer">
          <input v-model="form.activate" type="checkbox" class="rounded border-line" />
          Activate immediately and generate upcoming sessions
        </label>

        <div class="flex items-center justify-end gap-2 pt-2">
          <Link href="/organizer/scrims" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-400 hover:text-zinc-200">Cancel</Link>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold disabled:opacity-50 cursor-pointer"
          >
            Create series
          </button>
        </div>
      </form>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';

defineProps({
  games: { type: Array, default: () => [] },
  pointSystems: { type: Array, default: () => [] },
});

const weekdays = [
  { value: 'mon', label: 'Mon' },
  { value: 'tue', label: 'Tue' },
  { value: 'wed', label: 'Wed' },
  { value: 'thu', label: 'Thu' },
  { value: 'fri', label: 'Fri' },
  { value: 'sat', label: 'Sat' },
  { value: 'sun', label: 'Sun' },
];

const form = useForm({
  name: '',
  description: '',
  game_id: '',
  mode: 'squad',
  start_date: '',
  end_date: '',
  days_of_week: ['mon', 'wed', 'fri'],
  matches_per_session: 3,
  max_teams_per_slot: 16,
  max_players_per_team: 4,
  points_system_id: '',
  auto_confirm_bookings: false,
  booking_opens_hours_before: 24,
  booking_closes_minutes_before: 30,
  activate: true,
  slots: [
    { label: 'Afternoon', start_time: '13:00', end_time: '15:00' },
    { label: 'Evening', start_time: '21:00', end_time: '22:00' },
  ],
});

function toggleDay(day) {
  if (form.days_of_week.includes(day)) {
    form.days_of_week = form.days_of_week.filter((d) => d !== day);
  } else {
    form.days_of_week = [...form.days_of_week, day];
  }
}

function addSlot() {
  form.slots.push({ label: '', start_time: '16:00', end_time: '17:00' });
}

function removeSlot(idx) {
  if (form.slots.length <= 1) return;
  form.slots.splice(idx, 1);
}

function submit() {
  form.transform((data) => ({
    ...data,
    points_system_id: data.points_system_id === '' || data.points_system_id == null
      ? null
      : Number(data.points_system_id),
  })).post('/organizer/scrims');
}
</script>
