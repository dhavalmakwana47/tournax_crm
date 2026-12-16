<template>
  <div class="space-y-4">
    <div class="bg-surface border border-line rounded-2xl p-4 flex flex-wrap items-center gap-3">
      <ScrimDateNav :date="filters.date" label="Slot date" @change="emit('change-date', $event)" />
      <span class="text-[11px] text-zinc-500">{{ sessions.length }} slot(s) — click one to manage</span>
      <div class="ml-auto flex flex-wrap gap-2">
        <button
          v-if="canAddSession"
          type="button"
          class="px-3 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer"
          @click="openAddModal()"
        >
          + Add slot
        </button>
        <button
          v-if="series.status === 'active'"
          type="button"
          class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-bold cursor-pointer"
          @click="emit('generate-sessions')"
        >
          Generate slots
        </button>
      </div>
    </div>

    <div v-if="sessions.length === 0" class="bg-surface border border-line rounded-2xl p-6 text-center space-y-3">
      <p class="text-sm text-zinc-400">No slots for this date.</p>
      <p class="text-[11px] text-zinc-500">
        Add a session from an existing template, create a custom time slot, or generate from the weekly schedule.
      </p>
      <button
        v-if="canAddSession"
        type="button"
        class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer"
        @click="openAddModal()"
      >
        + Add slot for {{ filters.date }}
      </button>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
      <div class="lg:col-span-4 space-y-2">
        <p class="text-[10px] font-bold text-zinc-400 uppercase px-1">Slots</p>
        <button
          v-for="session in sessions"
          :key="session.id"
          type="button"
          class="w-full text-left rounded-2xl border p-3.5 transition-all cursor-pointer"
          :class="selectedSessionId === session.id
            ? 'bg-elevated border-accent'
            : 'bg-surface border-line hover:border-zinc-600'"
          @click="selectSession(session.id)"
        >
          <div class="flex items-center justify-between gap-2">
            <h3 class="text-sm font-extrabold text-white truncate">{{ session.slot?.label || 'Slot' }}</h3>
            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-lg border border-line text-zinc-400 shrink-0">
              {{ session.status }}
            </span>
          </div>
          <p class="text-[11px] text-zinc-500 mt-1">
            {{ session.confirmed_count }}/{{ session.slot?.capacity || '—' }} confirmed
            · {{ session.matches?.length || 0 }} matches
          </p>
          <p class="text-[10px] mt-1" :class="session.is_bookable ? 'text-emerald-400/90' : 'text-amber-400/90'">
            {{ session.is_bookable ? 'Bookable' : 'Not bookable' }}
          </p>
        </button>
      </div>

      <div class="lg:col-span-8">
        <div v-if="!selectedSession" class="bg-surface border border-dashed border-line rounded-2xl p-6 text-center text-sm text-zinc-500">
          Select a slot to load details.
        </div>

        <div v-else class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0 space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-extrabold text-white">{{ selectedSession.slot?.label || 'Slot' }}</h3>
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-lg border border-line text-zinc-400">
                  {{ selectedSession.status }}
                </span>
              </div>
              <p class="text-[11px] text-zinc-500">
                <span v-if="selectedSession.slot?.start_time">
                  {{ formatClockAmPm(selectedSession.slot.start_time) }}–{{ formatClockAmPm(selectedSession.slot.end_time) }} ·
                </span>
                Confirmed {{ selectedSession.confirmed_count }}/{{ selectedSession.slot?.capacity || '—' }}
                · pending {{ selectedSession.pending_count }}
                · {{ selectedSession.matches?.length || 0 }} matches
              </p>
              <p class="text-[11px] mt-1" :class="selectedSession.is_bookable ? 'text-emerald-400' : 'text-amber-400'">
                <i :class="selectedSession.is_bookable ? 'bi bi-unlock-fill' : 'bi bi-lock-fill'" class="mr-1"></i>
                {{ bookingStatusLabel(selectedSession) }}
              </p>
            </div>
            <div class="flex flex-wrap gap-2">
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-bold cursor-pointer"
                @click="emit('navigate-tab', 'squads')"
              >
                Squads
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-bold cursor-pointer"
                @click="emit('navigate-tab', 'matches')"
              >
                Matches
              </button>
              <button
                v-if="canEditSession(selectedSession)"
                type="button"
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
                @click="openEditModal(selectedSession)"
              >
                <i class="bi bi-pencil"></i>
                Edit slot
              </button>
              <button
                v-if="canReopenBooking(selectedSession)"
                type="button"
                class="px-3 py-2 rounded-xl bg-emerald-600/80 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
                :disabled="reopeningBooking"
                @click="reopenBooking(selectedSession)"
              >
                <i class="bi bi-door-open"></i>
                {{ reopeningBooking ? 'Reopening…' : 'Reopen booking' }}
              </button>
              <button
                v-if="selectedSession.status === 'locked'"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-amber-600/80 hover:bg-amber-500 text-white text-xs font-bold cursor-pointer"
                @click="emit('unlock-session', selectedSession.id)"
              >
                Unlock session
              </button>
              <button
                v-if="['open', 'locked'].includes(selectedSession.status)"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer"
                @click="emit('lock-session', selectedSession.id)"
              >
                {{ selectedSession.status === 'locked'
                  ? (selectedSession.matches?.length ? 'Sync matches' : `Create ${series.matches_per_session} matches`)
                  : (selectedSession.matches?.length ? 'Lock session' : `Create ${series.matches_per_session} matches & lock`) }}
              </button>
              <button
                v-if="canDeleteSession(selectedSession)"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-red-500/15 hover:bg-red-500/25 border border-red-500/40 text-red-300 text-xs font-bold cursor-pointer"
                @click="deleteSession(selectedSession)"
              >
                Delete slot
              </button>
            </div>
          </div>

          <div class="rounded-xl border border-line bg-canvas p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-zinc-100 flex items-center gap-1.5">
                  <i class="bi bi-trophy text-accent"></i>
                  Point system
                </p>
                <p class="text-[11px] text-zinc-500 mt-0.5">
                  Override for this session, or leave blank to use series / global default.
                </p>
                <p class="text-[10px] text-zinc-500 mt-1">
                  Active:
                  <span class="text-zinc-300 font-semibold">
                    {{ selectedSession.effective_point_system?.name || 'Default global system' }}
                  </span>
                  <span class="text-zinc-600">
                    ({{ pointSystemSourceLabel(selectedSession.point_system_source) }})
                  </span>
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2 shrink-0">
                <select
                  v-model="sessionPointSystemId"
                  class="rounded-xl bg-elevated border border-line px-3 py-2 text-xs text-zinc-100 min-w-[14rem]"
                  :disabled="!canEditPointSystem(selectedSession) || savingPointSystem || pointSystems.length === 0"
                  @change="saveSessionPointSystem"
                >
                  <option value="">Use series / default</option>
                  <option v-for="ps in pointSystems" :key="ps.id" :value="String(ps.id)">
                    {{ ps.name }}{{ ps.is_custom ? ' · custom' : '' }}{{ ps.kill_point != null ? ` (${ps.kill_point} kill pt)` : '' }}
                  </option>
                </select>
                <button
                  type="button"
                  class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-bold cursor-pointer"
                  @click="emit('navigate-tab', 'points')"
                >
                  Point Systems
                </button>
                <span v-if="savingPointSystem" class="text-[10px] text-zinc-500">Saving…</span>
              </div>
            </div>
          </div>

          <div class="rounded-xl border border-line bg-canvas p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <p class="text-xs font-bold text-zinc-100 flex items-center gap-1.5">
                <i class="bi bi-grid-3x3-gap text-accent"></i>
                Lineup & Slots
              </p>
              <p class="text-[11px] text-zinc-500 mt-0.5">
                {{ (selectedSession.confirmed_teams || []).length }} confirmed squad(s) — drag-reorder lobby slots.
              </p>
            </div>
            <button
              type="button"
              class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer flex items-center gap-1.5 shrink-0"
              @click="openLineup(selectedSession)"
            >
              <i class="bi bi-sliders"></i>
              Configure Lineup & Slots
            </button>
          </div>

          <div v-if="(selectedSession.confirmed_teams || []).length" class="space-y-1.5">
            <p class="text-[10px] font-bold text-zinc-400 uppercase">Confirmed squads</p>
            <div
              v-for="team in selectedSession.confirmed_teams"
              :key="team.id"
              class="flex items-center justify-between gap-2 rounded-xl bg-canvas border border-line px-3.5 py-2"
            >
              <span class="text-xs font-semibold text-zinc-200 truncate">
                <span v-if="team.slot" class="text-accent font-black tabular-nums mr-1.5">#{{ team.slot }}</span>
                {{ team.name }}
              </span>
              <span v-if="team.short_name" class="text-[10px] font-mono text-zinc-500">[{{ team.short_name }}]</span>
            </div>
          </div>
          <p v-else class="text-xs text-zinc-500">No confirmed squads in this slot yet.</p>
        </div>
      </div>
    </div>

    <!-- Add session / custom slot modal -->
    <div
      v-if="showAddModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm"
    >
      <div class="bg-surface border border-line rounded-2xl w-full max-w-md shadow-lg">
        <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-zinc-100">Add slot</h3>
            <p class="text-[11px] text-zinc-500 mt-0.5">
              Use an existing series time slot, or create a custom one for this date.
            </p>
          </div>
          <button type="button" class="text-zinc-400 hover:text-zinc-100 cursor-pointer" @click="closeAddModal">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form class="p-4 sm:p-5 space-y-4 text-xs" @submit.prevent="submitAddSession">
          <div class="flex gap-2 p-1 rounded-xl bg-canvas border border-line">
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-lg font-semibold cursor-pointer transition-colors"
              :class="addMode === 'template' ? 'bg-elevated text-zinc-100 border border-line' : 'text-zinc-500'"
              @click="addMode = 'template'"
            >
              From template
            </button>
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-lg font-semibold cursor-pointer transition-colors"
              :class="addMode === 'custom' ? 'bg-elevated text-zinc-100 border border-line' : 'text-zinc-500'"
              @click="addMode = 'custom'"
            >
              Custom slot
            </button>
          </div>

          <label class="block space-y-1.5">
            <span class="font-semibold text-zinc-300">Date *</span>
            <input
              v-model="addForm.session_date"
              type="date"
              required
              class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
            />
          </label>

          <template v-if="addMode === 'template'">
            <label class="block space-y-1.5">
              <span class="font-semibold text-zinc-300">Time slot template *</span>
              <select
                v-model="addForm.slot_template_id"
                required
                class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
              >
                <option value="" disabled>Select a slot</option>
                <option v-for="slot in slotTemplates" :key="slot.id" :value="String(slot.id)">
                  {{ slot.label || `${formatClockAmPm(slot.start_time)} – ${formatClockAmPm(slot.end_time)}` }}
                  <template v-if="slot.capacity"> (cap {{ slot.capacity }})</template>
                  <template v-if="slot.is_active === false"> · one-off</template>
                </option>
              </select>
              <p v-if="slotTemplates.length === 0" class="text-amber-400 text-[11px]">
                No templates yet — use Custom slot, or add slots in Settings.
              </p>
            </label>
          </template>

          <template v-else>
            <label class="block space-y-1.5">
              <span class="font-semibold text-zinc-300">Label</span>
              <input
                v-model="addForm.label"
                type="text"
                maxlength="80"
                placeholder="e.g. Extra Evening"
                class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
              />
            </label>
            <div class="grid grid-cols-2 gap-3">
              <label class="block space-y-1.5">
                <span class="font-semibold text-zinc-300">Start *</span>
                <input
                  v-model="addForm.start_time"
                  type="time"
                  required
                  class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
                />
              </label>
              <label class="block space-y-1.5">
                <span class="font-semibold text-zinc-300">End *</span>
                <input
                  v-model="addForm.end_time"
                  type="time"
                  required
                  class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
                />
              </label>
            </div>
            <label class="block space-y-1.5">
              <span class="font-semibold text-zinc-300">Capacity</span>
              <input
                v-model="addForm.capacity"
                type="number"
                min="2"
                max="128"
                :placeholder="String(series.max_teams_per_slot || 16)"
                class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
              />
            </label>
          </template>

          <div class="flex justify-end gap-2 pt-2 border-t border-line">
            <button
              type="button"
              class="px-4 py-2 rounded-xl bg-elevated border border-line text-zinc-300 font-semibold cursor-pointer"
              @click="closeAddModal"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="addingSession || (addMode === 'template' && slotTemplates.length === 0)"
              class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-semibold cursor-pointer"
            >
              {{ addingSession ? 'Adding…' : (addMode === 'custom' ? 'Add custom slot' : 'Add session') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Edit session modal -->
    <div
      v-if="showEditModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm"
    >
      <div class="bg-surface border border-line rounded-2xl w-full max-w-md shadow-lg">
        <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-zinc-100">Edit slot</h3>
            <p class="text-[11px] text-zinc-500 mt-0.5">
              Update date, time, label, and capacity for this session.
            </p>
          </div>
          <button type="button" class="text-zinc-400 hover:text-zinc-100 cursor-pointer" @click="closeEditModal">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form class="p-4 sm:p-5 space-y-4 text-xs" @submit.prevent="submitEditSession">
          <label class="block space-y-1.5">
            <span class="font-semibold text-zinc-300">Date *</span>
            <input
              v-model="editForm.session_date"
              type="date"
              required
              class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
            />
          </label>

          <label class="block space-y-1.5">
            <span class="font-semibold text-zinc-300">Label</span>
            <input
              v-model="editForm.label"
              type="text"
              maxlength="80"
              placeholder="e.g. Evening Slot"
              class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
          </label>

          <div class="grid grid-cols-2 gap-3">
            <label class="block space-y-1.5">
              <span class="font-semibold text-zinc-300">Start *</span>
              <input
                v-model="editForm.start_time"
                type="time"
                required
                class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
              />
            </label>
            <label class="block space-y-1.5">
              <span class="font-semibold text-zinc-300">End *</span>
              <input
                v-model="editForm.end_time"
                type="time"
                required
                class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
              />
            </label>
          </div>

          <label class="block space-y-1.5">
            <span class="font-semibold text-zinc-300">Capacity</span>
            <input
              v-model="editForm.capacity"
              type="number"
              min="2"
              max="128"
              :placeholder="String(series.max_teams_per_slot || 16)"
              class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
          </label>

          <label class="flex items-start gap-2 rounded-xl border border-line bg-canvas px-3 py-2.5 cursor-pointer">
            <input v-model="editForm.reopen_booking" type="checkbox" class="mt-0.5 rounded border-line" />
            <span>
              <span class="font-semibold text-zinc-200 block">Reopen booking until start</span>
              <span class="text-[11px] text-zinc-500">
                Sets booking close to session start (overrides series close-before-start rule).
              </span>
            </span>
          </label>

          <p
            v-if="editingSession?.slot?.is_active"
            class="text-[11px] text-amber-300/90 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2"
          >
            This slot uses a shared series template. Saving updates the template label/time/capacity used by this session.
          </p>

          <div class="flex justify-end gap-2 pt-2 border-t border-line">
            <button
              type="button"
              class="px-4 py-2 rounded-xl bg-elevated border border-line text-zinc-300 font-semibold cursor-pointer"
              @click="closeEditModal"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="savingSession || !editingSessionId"
              class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-semibold cursor-pointer"
            >
              {{ savingSession ? 'Saving…' : 'Save changes' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <ScrimLineupDrawer
      :open="!!lineupSession"
      :session="lineupSession"
      :match="null"
      @close="lineupSession = null"
      @open-squads="lineupSession = null; emit('navigate-tab', 'squads')"
    />

    <DeleteConfirmModal
      :show="!!deleteTarget"
      :target="deleteTarget"
      :is-deleting="isDeleting"
      @close="closeDeleteModal"
      @confirm="confirmDeleteSession"
    />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import ScrimLineupDrawer from '@/Components/Organizer/Scrim/ScrimLineupDrawer.vue';
import DeleteConfirmModal from '@/Components/Organizer/Tournament/DeleteConfirmModal.vue';
import { formatClockAmPm } from '@/Utils/timeFormat';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  pointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['change-date', 'generate-sessions', 'lock-session', 'unlock-session', 'navigate-tab', 'customize-point-system']);

const selectedSessionId = ref(null);
const lineupSession = ref(null);
const sessionPointSystemId = ref('');
const savingPointSystem = ref(false);
const showAddModal = ref(false);
const addMode = ref('template');
const addingSession = ref(false);
const showEditModal = ref(false);
const editingSessionId = ref(null);
const savingSession = ref(false);
const reopeningBooking = ref(false);
const deleteTarget = ref(null);
const isDeleting = ref(false);

const selectedSession = computed(() =>
  props.sessions.find((s) => s.id === selectedSessionId.value) || null,
);

const canAddSession = computed(() => props.series.status !== 'closed');

const slotTemplates = computed(() => {
  // Include inactive one-off templates so organizers can re-add them on another date.
  return props.series.slots || [];
});

const addForm = reactive({
  session_date: props.filters?.date || '',
  slot_template_id: '',
  label: '',
  start_time: '20:00',
  end_time: '22:00',
  capacity: '',
});

const editForm = reactive({
  session_date: '',
  label: '',
  start_time: '20:00',
  end_time: '22:00',
  capacity: '',
  reopen_booking: false,
});

const editingSession = computed(() =>
  props.sessions.find((s) => s.id === editingSessionId.value) || null,
);

function timeFromIso(iso) {
  if (!iso) return '20:00';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '20:00';
  return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
}

function openAddModal() {
  // Prefer existing template when available; otherwise open custom create.
  addMode.value = slotTemplates.value.length > 0 ? 'template' : 'custom';
  addForm.session_date = props.filters?.date || '';
  addForm.slot_template_id = slotTemplates.value[0] ? String(slotTemplates.value[0].id) : '';
  addForm.label = '';
  addForm.start_time = '20:00';
  addForm.end_time = '22:00';
  addForm.capacity = '';
  showAddModal.value = true;
}

function closeAddModal() {
  showAddModal.value = false;
}

function submitAddSession() {
  if (addingSession.value) return;

  const opts = {
    preserveScroll: true,
    onStart: () => { addingSession.value = true; },
    onFinish: () => { addingSession.value = false; },
    onSuccess: () => { showAddModal.value = false; },
  };

  if (addMode.value === 'custom') {
    router.post(`/organizer/scrims/${props.series.id}/sessions/custom`, {
      session_date: addForm.session_date,
      label: addForm.label || null,
      start_time: addForm.start_time,
      end_time: addForm.end_time,
      capacity: addForm.capacity === '' || addForm.capacity == null ? null : Number(addForm.capacity),
    }, opts);
    return;
  }

  if (!addForm.slot_template_id) return;

  router.post(`/organizer/scrims/${props.series.id}/sessions`, {
    session_date: addForm.session_date,
    slot_template_id: Number(addForm.slot_template_id),
  }, opts);
}

function selectSession(sessionId) {
  selectedSessionId.value = sessionId;
}

function openLineup(session) {
  lineupSession.value = session;
}

function canEditSession(session) {
  return session && !['completed', 'cancelled'].includes(session.status);
}

function bookingStatusLabel(session) {
  if (!session) return '';
  if (session.is_full) {
    return `Slot full · ${session.confirmed_count || 0}/${session.slot?.capacity || '—'} confirmed`;
  }
  if (session.is_bookable) {
    return `Open for booking · closes ${session.booking_closes_label || 'at start'}`;
  }
  if (session.status === 'locked') return 'Locked — booking closed';
  if (session.status === 'live') return 'Live — booking closed';
  if (session.status === 'completed') return 'Completed';
  if (session.booking_opens_at && new Date(session.booking_opens_at) > new Date()) {
    return `Booking opens ${session.booking_opens_label || ''}`;
  }
  if (session.booking_closes_at && new Date(session.booking_closes_at) < new Date()) {
    return `Booking closed ${session.booking_closes_label || ''} (closes before start)`;
  }
  return 'Not open for booking';
}

function canReopenBooking(session) {
  return session
    && !['completed', 'cancelled', 'live'].includes(session.status)
    && session.is_bookable === false;
}

function reopenBooking(session) {
  if (!canReopenBooking(session) || reopeningBooking.value) return;
  reopeningBooking.value = true;
  router.put(`/organizer/scrims/sessions/${session.id}`, {
    session_date: session.session_date,
    label: session.slot?.label_raw || session.slot?.label || null,
    start_time: session.slot?.start_time || timeFromIso(session.starts_at),
    end_time: session.slot?.end_time || timeFromIso(session.ends_at),
    capacity: session.slot?.capacity_raw != null ? Number(session.slot.capacity_raw) : (session.slot?.capacity ?? null),
    reopen_booking: true,
  }, {
    preserveScroll: true,
    onFinish: () => { reopeningBooking.value = false; },
  });
}

function openEditModal(session) {
  if (!canEditSession(session)) return;
  editingSessionId.value = session.id;
  editForm.session_date = session.session_date || props.filters?.date || '';
  editForm.label = session.slot?.label_raw || session.slot?.label || '';
  editForm.start_time = session.slot?.start_time || timeFromIso(session.starts_at);
  editForm.end_time = session.slot?.end_time || timeFromIso(session.ends_at);
  editForm.capacity = session.slot?.capacity_raw != null && session.slot?.capacity_raw !== ''
    ? String(session.slot.capacity_raw)
    : (session.slot?.capacity != null ? String(session.slot.capacity) : '');
  editForm.reopen_booking = session.is_bookable === false;
  showEditModal.value = true;
}

function closeEditModal() {
  if (savingSession.value) return;
  showEditModal.value = false;
  editingSessionId.value = null;
}

function submitEditSession() {
  if (savingSession.value || !editingSessionId.value) return;
  savingSession.value = true;
  router.put(`/organizer/scrims/sessions/${editingSessionId.value}`, {
    session_date: editForm.session_date,
    label: editForm.label || null,
    start_time: editForm.start_time,
    end_time: editForm.end_time,
    capacity: editForm.capacity === '' || editForm.capacity == null ? null : Number(editForm.capacity),
    reopen_booking: !!editForm.reopen_booking,
  }, {
    preserveScroll: true,
    onFinish: () => { savingSession.value = false; },
    onSuccess: () => {
      showEditModal.value = false;
      editingSessionId.value = null;
    },
  });
}

function canDeleteSession(session) {
  return session && !['completed', 'live'].includes(session.status);
}

function deleteSession(session) {
  if (!session?.id || !canDeleteSession(session)) return;

  const bookings = session.bookings || [];
  const registered = bookings.filter((b) =>
    ['confirmed', 'pending', 'waitlisted'].includes(
      typeof b.status === 'string' ? b.status : b.status,
    ),
  );
  const confirmedTeams = session.confirmed_teams || [];
  const teamNames = [
    ...confirmedTeams.map((t) => t.name).filter(Boolean),
    ...registered
      .filter((b) => b.status !== 'confirmed')
      .map((b) => b.team?.name)
      .filter(Boolean),
  ];
  const uniqueNames = [...new Set(teamNames)];
  const teamCount = Math.max(
    registered.length,
    Number(session.confirmed_count || 0) + Number(session.pending_count || 0) + Number(session.waitlisted_count || 0),
    uniqueNames.length,
  );

  deleteTarget.value = {
    type: 'slot',
    id: session.id,
    name: session.slot?.label || 'Slot',
    teamCount,
    teamNames: uniqueNames,
    requireTypeConfirm: teamCount > 0,
  };
}

function closeDeleteModal() {
  if (isDeleting.value) return;
  deleteTarget.value = null;
}

function confirmDeleteSession() {
  if (!deleteTarget.value?.id || isDeleting.value) return;
  isDeleting.value = true;
  router.delete(`/organizer/scrims/sessions/${deleteTarget.value.id}`, {
    preserveScroll: true,
    onFinish: () => {
      isDeleting.value = false;
      deleteTarget.value = null;
    },
  });
}

function canEditPointSystem(session) {
  return session && !['completed', 'cancelled'].includes(session.status);
}

function pointSystemSourceLabel(source) {
  if (source === 'session') return 'session override';
  if (source === 'series') return 'series setting';
  return 'global default';
}

function syncPointSystemField(session) {
  if (savingPointSystem.value) return;
  sessionPointSystemId.value = session?.points_system_id ? String(session.points_system_id) : '';
}

function saveSessionPointSystem() {
  if (!selectedSession.value || !canEditPointSystem(selectedSession.value)) return;

  const current = selectedSession.value.points_system_id || null;
  const selected = sessionPointSystemId.value ? Number(sessionPointSystemId.value) : null;
  if (current === selected) return;

  savingPointSystem.value = true;
  router.put(
    `/organizer/scrims/sessions/${selectedSession.value.id}/point-system`,
    { points_system_id: selected },
    {
      preserveScroll: true,
      onFinish: () => {
        savingPointSystem.value = false;
      },
    },
  );
}

watch(selectedSession, (session) => {
  syncPointSystemField(session);
}, { immediate: true });

watch(() => props.sessions, (sessions) => {
  if (selectedSessionId.value && !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = null;
  }
  if (lineupSession.value) {
    const fresh = sessions.find((s) => s.id === lineupSession.value.id);
    lineupSession.value = fresh || null;
  }
  if (selectedSession.value) {
    syncPointSystemField(selectedSession.value);
  }
}, { deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = null;
});
</script>
