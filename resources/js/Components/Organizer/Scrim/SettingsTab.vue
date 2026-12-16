<template>
  <form class="bg-surface border border-line rounded-2xl p-4 space-y-4" @submit.prevent="save">
    <div>
      <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
        <i class="bi bi-sliders text-zinc-300"></i>
        Series settings
      </h3>
      <p class="text-[11px] text-zinc-500 mt-1">
        Schedule, capacity, and slots. Scoring rules live in the Point Systems tab.
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <label class="block sm:col-span-2 lg:col-span-3">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Name</span>
        <input v-model="form.name" type="text" required class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-accent" />
      </label>
      <label class="block sm:col-span-2 lg:col-span-3">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Description</span>
        <textarea
          v-model="form.description"
          rows="4"
          maxlength="2000"
          placeholder="Rules, entry notes, Discord link, map pool — shown on the public scrim page."
          class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100 placeholder:text-zinc-600 resize-y min-h-[96px] focus:outline-none focus:border-accent"
        />
        <span class="mt-1 block text-[10px] text-zinc-500">
          Visible to players on the public scrim details page (max 2000 characters).
        </span>
        <p v-if="form.errors.description" class="text-[11px] text-red-400 mt-1">{{ form.errors.description }}</p>
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Mode</span>
        <select v-model="form.mode" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100">
          <option value="squad">Squad</option>
          <option value="duo">Duo</option>
          <option value="solo">Solo</option>
        </select>
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Matches / session</span>
        <input v-model.number="form.matches_per_session" type="number" min="1" max="8" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <div class="block sm:col-span-2 lg:col-span-3 rounded-xl border border-line bg-canvas p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <p class="text-[10px] font-semibold text-zinc-400 uppercase">Point system</p>
          <p class="text-sm font-bold text-zinc-100 mt-0.5">
            {{ selectedPointSystem?.name || series.point_system?.name || 'Global default' }}
          </p>
          <p class="text-[11px] text-zinc-500 mt-0.5">
            Configure templates, custom rules, and session overrides in the Point Systems tab.
          </p>
        </div>
        <button
          type="button"
          class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer shrink-0"
          @click="emit('navigate-tab', 'points')"
        >
          Open Point Systems
        </button>
      </div>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Max teams / slot</span>
        <input v-model.number="form.max_teams_per_slot" type="number" min="2" max="128" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Max players / team</span>
        <input v-model.number="form.max_players_per_team" type="number" min="1" max="10" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Start date</span>
        <input v-model="form.start_date" type="date" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">End date</span>
        <input v-model="form.end_date" type="date" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Booking opens (hours before start)</span>
        <input v-model.number="form.booking_opens_hours_before" type="number" min="0" max="168" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block">
        <span class="text-[10px] font-semibold text-zinc-400 uppercase">Booking closes (minutes before start)</span>
        <input v-model.number="form.booking_closes_minutes_before" type="number" min="0" max="1440" class="mt-1 w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-sm text-zinc-100" />
      </label>
      <label class="block sm:col-span-2 lg:col-span-3 flex items-center gap-2 pt-1">
        <input v-model="form.auto_confirm_bookings" type="checkbox" class="rounded border-line" />
        <span class="text-xs text-zinc-300">Auto-confirm bookings when capacity allows</span>
      </label>
      <p class="sm:col-span-2 lg:col-span-3 text-[11px] text-zinc-500">
        Example: opens 24h before start, closes 30 min before start. Existing slots keep their saved window until you edit/reopen them.
      </p>
    </div>

    <div>
      <p class="text-[10px] font-semibold text-zinc-400 uppercase mb-2">Days of week</p>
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
        <p class="text-[10px] font-semibold text-zinc-400 uppercase">Time slots</p>
        <button type="button" @click="addSlot" class="text-xs text-accent font-semibold cursor-pointer">+ Add slot</button>
      </div>
      <div v-for="(slot, idx) in form.slots" :key="idx" class="grid grid-cols-2 sm:grid-cols-5 gap-2 items-end">
        <label class="block">
          <span class="text-[10px] text-zinc-500">
            Label
            <span v-if="slot.is_active === false" class="text-amber-400">(one-off)</span>
          </span>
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
        <label class="block">
          <span class="text-[10px] text-zinc-500">Capacity</span>
          <input v-model="slot.capacity" type="number" min="2" placeholder="Default" class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
        </label>
        <button
          type="button"
          @click="removeSlot(idx)"
          class="text-xs text-red-400 py-2 cursor-pointer"
          :title="slot.is_active === false ? 'One-off slots with sessions are kept (deactivated) if removed here' : 'Remove slot'"
        >
          Remove
        </button>
      </div>
    </div>

    <div class="flex justify-end pt-2 border-t border-line">
      <button type="submit" :disabled="form.processing" class="px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold disabled:opacity-50 cursor-pointer">
        Save changes
      </button>
    </div>
  </form>
</template>

<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
  series: { type: Object, required: true },
  pointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['navigate-tab']);

const selectedPointSystem = computed(() => {
  const id = props.series.points_system_id;
  if (!id) return props.series.point_system || null;
  return props.pointSystems.find((ps) => String(ps.id) === String(id)) || props.series.point_system || null;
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

function mapSlots(slots) {
  return (slots || []).map((s) => ({
    id: s.id || null,
    label: s.label || '',
    start_time: s.start_time || '13:00',
    end_time: s.end_time || '15:00',
    capacity: s.capacity ?? '',
    is_active: s.is_active !== false,
  }));
}

const form = useForm({
  name: props.series.name || '',
  description: props.series.description || '',
  mode: props.series.mode || 'squad',
  matches_per_session: props.series.matches_per_session ?? 3,
  points_system_id: props.series.points_system_id ? String(props.series.points_system_id) : '',
  max_teams_per_slot: props.series.max_teams_per_slot ?? 16,
  max_players_per_team: props.series.max_players_per_team ?? 4,
  start_date: props.series.start_date || '',
  end_date: props.series.end_date || '',
  days_of_week: [...(props.series.days_of_week || [])],
  auto_confirm_bookings: !!props.series.auto_confirm_bookings,
  booking_opens_hours_before: props.series.booking_opens_hours_before ?? 24,
  booking_closes_minutes_before: props.series.booking_closes_minutes_before ?? 30,
  slots: mapSlots(props.series.slots),
});

watch(() => props.series, (series) => {
  form.name = series.name || '';
  form.description = series.description || '';
  form.mode = series.mode || 'squad';
  form.matches_per_session = series.matches_per_session ?? 3;
  form.points_system_id = series.points_system_id ? String(series.points_system_id) : '';
  form.max_teams_per_slot = series.max_teams_per_slot ?? 16;
  form.max_players_per_team = series.max_players_per_team ?? 4;
  form.start_date = series.start_date || '';
  form.end_date = series.end_date || '';
  form.days_of_week = [...(series.days_of_week || [])];
  form.auto_confirm_bookings = !!series.auto_confirm_bookings;
  form.booking_opens_hours_before = series.booking_opens_hours_before ?? 24;
  form.booking_closes_minutes_before = series.booking_closes_minutes_before ?? 30;
  form.slots = mapSlots(series.slots);
}, { deep: true });

function toggleDay(day) {
  if (form.days_of_week.includes(day)) {
    form.days_of_week = form.days_of_week.filter((d) => d !== day);
  } else {
    form.days_of_week = [...form.days_of_week, day];
  }
}

function addSlot() {
  form.slots.push({ id: null, label: '', start_time: '16:00', end_time: '17:00', capacity: '', is_active: true });
}

function removeSlot(idx) {
  if (form.slots.length <= 1) return;
  form.slots.splice(idx, 1);
}

function save() {
  form.transform((data) => ({
    ...data,
    points_system_id: data.points_system_id === '' || data.points_system_id == null
      ? null
      : Number(data.points_system_id),
    slots: (data.slots || []).map((slot, index) => ({
      id: slot.id || undefined,
      label: slot.label || null,
      start_time: slot.start_time,
      end_time: slot.end_time,
      capacity: slot.capacity === '' || slot.capacity == null ? null : Number(slot.capacity),
      sort_order: index,
      is_active: slot.is_active !== false,
    })),
  })).put(`/organizer/scrims/${props.series.id}`, { preserveScroll: true });
}
</script>
