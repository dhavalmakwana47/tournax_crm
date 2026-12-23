<template>
  <form @submit.prevent="save" class="space-y-4 sm:space-y-5">
    <!-- Global Validation Banner -->
    <div
      v-if="hasErrors"
      class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-3.5 flex items-start gap-2.5 text-xs text-rose-500"
    >
      <i class="bi bi-exclamation-octagon-fill text-sm shrink-0 mt-0.5"></i>
      <div class="space-y-0.5">
        <p class="font-bold">Please review the highlighted fields below.</p>
        <p class="text-[11px] opacity-90">{{ firstErrorMessage }}</p>
      </div>
    </div>

    <!-- SECTION 1: BASICS -->
    <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
      <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
          1
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-display font-bold tx-ink">Series Details</h3>
          <p class="text-[11px] tx-muted">Update series name, team mode, and public description shown to players.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label class="block sm:col-span-2">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Series Name *</span>
          <input
            v-model="form.name"
            type="text"
            maxlength="120"
            required
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-all"
          />
          <p v-if="form.errors.name" class="text-[11px] text-rose-500 mt-1">{{ form.errors.name }}</p>
        </label>

        <div>
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider block">Team Mode</span>
          <div class="mt-1.5 grid grid-cols-3 gap-1.5 p-1 rounded-xl tx-well h-10">
            <button
              v-for="m in modeOptions"
              :key="m.value"
              type="button"
              @click="form.mode = m.value"
              :class="[
                'rounded-lg text-xs font-semibold transition-all cursor-pointer',
                form.mode === m.value
                  ? 'bg-blue-600 text-white shadow-sm'
                  : 'tx-muted hover:tx-ink',
              ]"
            >
              {{ m.label }}
            </button>
          </div>
          <p v-if="form.errors.mode" class="text-[11px] text-rose-500 mt-1">{{ form.errors.mode }}</p>
        </div>

        <div class="rounded-xl tx-well p-3 flex items-center justify-between gap-3">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Point System</p>
            <p class="text-xs font-bold tx-ink truncate mt-0.5">
              {{ selectedPointSystem?.name || series.point_system?.name || 'Global default' }}
            </p>
          </div>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold cursor-pointer shrink-0 transition-colors"
            @click="emit('navigate-tab', 'points')"
          >
            Manage
          </button>
        </div>

        <label class="block sm:col-span-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Description &amp; Rules</span>
            <span class="text-[10px] font-mono tx-subtle tabular-nums">{{ (form.description || '').length }}/2000</span>
          </div>
          <textarea
            v-model="form.description"
            rows="4"
            maxlength="2000"
            placeholder="Rules, entry notes, Discord link, map pool — shown on the public scrim page."
            class="mt-1.5 w-full rounded-xl tx-well px-3.5 py-2.5 text-sm tx-ink placeholder:text-[var(--tx-ink-subtle)] resize-y min-h-[96px] focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-all"
          />
          <p v-if="form.errors.description" class="text-[11px] text-rose-500 mt-1">{{ form.errors.description }}</p>
        </label>

        <div class="sm:col-span-2">
          <WhatsAppPhoneInput
            v-model="form.whatsapp_number"
            input-id="scrim_settings_whatsapp_number"
            variant="portal"
            :error="form.errors.whatsapp_number"
            @change="form.clearErrors('whatsapp_number')"
          />
        </div>
      </div>
    </section>

    <!-- SECTION 2: CAPACITY & BOOKING WINDOW -->
    <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
      <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
          2
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-display font-bold tx-ink">Capacity &amp; Booking Window</h3>
          <p class="text-[11px] tx-muted">Set match count, squad capacity, date range, and auto-approval rules.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Matches / Lobby</span>
          <input
            v-model.number="form.matches_per_session"
            type="number"
            min="1"
            max="8"
            required
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Max Teams / Lobby</span>
          <input
            v-model.number="form.max_teams_per_slot"
            type="number"
            min="2"
            max="128"
            required
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Max Players / Team</span>
          <input
            v-model.number="form.max_players_per_team"
            type="number"
            min="1"
            max="10"
            required
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Start Date</span>
          <input
            v-model="form.start_date"
            type="date"
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">End Date</span>
          <input
            v-model="form.end_date"
            type="date"
            :min="form.start_date || undefined"
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
          <p v-if="form.errors.end_date" class="text-[11px] text-rose-500 mt-1">{{ form.errors.end_date }}</p>
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Booking Opens (hrs)</span>
          <input
            v-model.number="form.booking_opens_hours_before"
            type="number"
            min="0"
            max="168"
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
          <p v-if="form.errors.booking_opens_hours_before" class="text-[11px] text-rose-500 mt-1">{{ form.errors.booking_opens_hours_before }}</p>
        </label>

        <label class="block">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Booking Closes (min)</span>
          <input
            v-model.number="form.booking_closes_minutes_before"
            type="number"
            min="0"
            max="1440"
            class="mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
          />
          <p v-if="form.errors.booking_closes_minutes_before" class="text-[11px] text-rose-500 mt-1">{{ form.errors.booking_closes_minutes_before }}</p>
        </label>

        <label
          :class="[
            'sm:col-span-2 flex items-start gap-3 p-3 rounded-xl border transition-all cursor-pointer',
            form.auto_confirm_bookings ? 'bg-emerald-500/10 border-emerald-500/35' : 'tx-well',
          ]"
        >
          <input
            v-model="form.auto_confirm_bookings"
            type="checkbox"
            class="mt-0.5 w-4 h-4 rounded accent-blue-600 cursor-pointer shrink-0"
          />
          <div class="min-w-0">
            <p class="text-xs font-bold tx-ink">Auto-confirm bookings when capacity allows</p>
            <p class="text-[10px] tx-muted mt-0.5">Existing lobbies keep their saved window until you edit or reopen them.</p>
          </div>
        </label>
      </div>
    </section>

    <!-- SECTION 3: SCHEDULE & LOBBIES -->
    <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
      <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
        <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
          3
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-display font-bold tx-ink">Weekly Schedule &amp; Lobbies</h3>
          <p class="text-[11px] tx-muted">Select active weekdays and customize daily lobby timings and capacities.</p>
        </div>
      </div>

      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Active Weekdays</span>
          <div class="flex items-center gap-1.5 text-[10px] font-semibold">
            <button type="button" @click="form.days_of_week = ['mon','tue','wed','thu','fri']" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Weekdays</button>
            <button type="button" @click="form.days_of_week = ['sat','sun']" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Weekends</button>
            <button type="button" @click="form.days_of_week = ['mon','tue','wed','thu','fri','sat','sun']" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Every Day</button>
          </div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
          <button
            v-for="day in weekdays"
            :key="day.value"
            type="button"
            @click="toggleDay(day.value)"
            :class="[
              'h-9 sm:h-10 rounded-xl text-[11px] sm:text-xs font-bold border transition-all cursor-pointer uppercase',
              form.days_of_week.includes(day.value)
                ? 'bg-blue-600 border-blue-500 text-white shadow-sm'
                : 'tx-well tx-muted hover:tx-ink',
            ]"
          >
            {{ day.label }}
          </button>
        </div>
        <p v-if="form.errors.days_of_week" class="text-[11px] text-rose-500">{{ form.errors.days_of_week }}</p>
      </div>

      <div class="space-y-2.5 pt-2 border-t tx-divider">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">
            Lobbies ({{ form.slots.length }})
          </span>
          <button
            type="button"
            @click="addSlot"
            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600/15 hover:bg-blue-600/25 border border-blue-500/30 text-blue-500 text-xs font-bold transition-colors cursor-pointer"
          >
            <i class="bi bi-plus-lg text-[10px]"></i>
            <span>Add Lobby</span>
          </button>
        </div>

        <div class="space-y-2">
          <div
            v-for="(slot, idx) in form.slots"
            :key="idx"
            :class="[
              'p-3 rounded-xl tx-well space-y-2',
              hasSlotError(idx) ? 'border-rose-500/50' : '',
            ]"
          >
            <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
              <label class="block col-span-2 sm:col-span-4">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">
                  Label
                  <span v-if="slot.is_active === false" class="text-amber-500">(one-off)</span>
                </span>
                <input
                  v-model="slot.label"
                  type="text"
                  maxlength="80"
                  class="mt-1 w-full h-9 rounded-lg tx-panel px-2.5 text-xs tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
              <label class="block col-span-1 sm:col-span-2">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Start</span>
                <input
                  v-model="slot.start_time"
                  type="time"
                  required
                  class="mt-1 w-full h-9 rounded-lg tx-panel px-2 text-xs font-mono tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
              <label class="block col-span-1 sm:col-span-2">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">End</span>
                <input
                  v-model="slot.end_time"
                  type="time"
                  required
                  class="mt-1 w-full h-9 rounded-lg tx-panel px-2 text-xs font-mono tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
              <label class="block col-span-1 sm:col-span-2">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Capacity</span>
                <input
                  v-model="slot.capacity"
                  type="number"
                  min="2"
                  max="128"
                  placeholder="Default"
                  class="mt-1 w-full h-9 rounded-lg tx-panel px-2.5 text-xs font-mono tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
              <div class="col-span-1 sm:col-span-2 flex justify-end">
                <button
                  type="button"
                  @click="removeSlot(idx)"
                  :disabled="form.slots.length <= 1"
                  class="inline-flex items-center justify-center gap-1 h-9 px-3 rounded-lg border border-rose-500/25 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 text-[11px] font-semibold disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer w-full sm:w-auto"
                  :title="slot.is_active === false ? 'One-off lobbies with scheduled matches are kept (deactivated) if removed here' : 'Remove lobby'"
                >
                  <i class="bi bi-trash3 text-[11px]"></i>
                  <span class="sm:hidden">Remove</span>
                </button>
              </div>
            </div>

            <p v-if="slotErrorMessage(idx)" class="text-[11px] text-rose-500 flex items-center gap-1">
              <i class="bi bi-exclamation-circle text-[10px]"></i>
              <span>{{ slotErrorMessage(idx) }}</span>
            </p>
          </div>
        </div>
        <p v-if="form.errors.slots" class="text-[11px] text-rose-500">{{ form.errors.slots }}</p>
      </div>

      <div class="flex justify-end pt-3 border-t tx-divider">
        <button
          type="submit"
          :disabled="form.processing"
          class="inline-flex items-center justify-center gap-1.5 h-10 px-5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition-colors disabled:opacity-50 cursor-pointer w-full sm:w-auto"
        >
          <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <i v-else class="bi bi-check2-circle"></i>
          <span>{{ form.processing ? 'Saving...' : 'Save Changes' }}</span>
        </button>
      </div>
    </section>
  </form>
</template>

<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import WhatsAppPhoneInput from '@/Components/Form/WhatsAppPhoneInput.vue';

const props = defineProps({
  series: { type: Object, required: true },
  pointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['navigate-tab']);

const modeOptions = [
  { value: 'squad', label: 'Squad' },
  { value: 'duo', label: 'Duo' },
  { value: 'solo', label: 'Solo' },
];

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
  whatsapp_number: props.series.whatsapp_number || '',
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
  form.whatsapp_number = series.whatsapp_number || '';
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

const hasErrors = computed(() => Object.keys(form.errors || {}).length > 0);
const firstErrorMessage = computed(() => Object.values(form.errors || {})[0] || '');

function slotErrorMessage(idx) {
  const err = form.errors[`slots.${idx}.label`]
    || form.errors[`slots.${idx}.start_time`]
    || form.errors[`slots.${idx}.end_time`]
    || form.errors[`slots.${idx}.capacity`];
  if (err) return err;
  const slot = form.slots[idx];
  if (slot?.start_time && slot?.end_time && slot.end_time <= slot.start_time) {
    return 'End time must be after the start time.';
  }
  return '';
}

function hasSlotError(idx) {
  return Boolean(slotErrorMessage(idx));
}

function validateClient() {
  form.clearErrors();
  let valid = true;

  if (!form.days_of_week.length) {
    form.setError('days_of_week', 'Select at least one active weekday.');
    valid = false;
  }

  if (form.start_date && form.end_date && form.end_date < form.start_date) {
    form.setError('end_date', 'End date must be on or after the start date.');
    valid = false;
  }

  if (
    Number(form.booking_closes_minutes_before) > 0 &&
    Number(form.booking_opens_hours_before) * 60 <= Number(form.booking_closes_minutes_before)
  ) {
    form.setError(
      'booking_closes_minutes_before',
      'Booking must close after it opens (increase opening hours or reduce closing minutes).',
    );
    valid = false;
  }

  form.slots.forEach((slot, idx) => {
    if (slot.start_time && slot.end_time && slot.end_time <= slot.start_time) {
      form.setError(`slots.${idx}.end_time`, 'End time must be after the start time.');
      valid = false;
    }
  });

  return valid;
}

function save() {
  if (!validateClient()) return;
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
