<template>
  <div class="space-y-3 sm:space-y-4">
    <div class="tx-panel rounded-xl sm:rounded-2xl px-2.5 py-2 sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <ScrimDateNav :date="filters.date" label="Lobby date" @change="emit('change-date', $event)" />
        <span class="hidden md:inline text-[11px] tx-subtle shrink-0">{{ sessions.length }} lobby(ies)</span>
      </div>
      <div class="flex items-center gap-1.5 sm:ml-auto">
        <span
          v-if="maxSlotDaysAhead !== null"
          class="hidden sm:inline-flex items-center h-8 px-2.5 rounded-lg tx-well text-[10px] font-bold tx-muted whitespace-nowrap"
          :title="maxSlotDate ? `Plan allows scheduling up to ${maxSlotDate}` : undefined"
        >
          Max {{ maxSlotDaysAhead }}d ahead
        </span>
        <button
          v-if="canAddSession"
          type="button"
          class="flex-1 sm:flex-initial h-8 px-3 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer whitespace-nowrap"
          @click="openAddModal()"
        >
          + Add lobby
        </button>
        <button
          v-if="series.status === 'active'"
          type="button"
          class="flex-1 sm:flex-initial h-8 px-3 rounded-lg tx-elevated tx-muted hover:tx-ink text-xs font-bold cursor-pointer whitespace-nowrap"
          @click="emit('generate-sessions')"
        >
          Generate lobbies
        </button>
      </div>
    </div>

    <div v-if="sessions.length === 0" class="tx-panel rounded-2xl p-6 text-center space-y-3">
      <p class="text-sm tx-muted">No lobbies for this date.</p>
      <p class="text-[11px] tx-subtle">
        Add a lobby from an existing template, create a custom lobby, or generate from the weekly schedule.
      </p>
      <button
        v-if="canAddSession"
        type="button"
        class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer"
        @click="openAddModal()"
      >
        + Add lobby for {{ filters.date }}
      </button>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 items-start">
      <!-- Mobile: compact horizontal scrollable lobby strip | Desktop: tight vertical sidebar -->
      <div class="lg:col-span-3 space-y-1.5 min-w-0">
        <p class="hidden lg:block text-[10px] font-bold tx-subtle uppercase tracking-wider px-1">Lobbies ({{ sessions.length }})</p>
        <div class="flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0">
          <button
            v-for="session in sessions"
            :key="session.id"
            type="button"
            class="shrink-0 lg:shrink lg:w-full text-left rounded-xl border px-3 py-2 lg:py-2.5 transition-all cursor-pointer"
            :class="selectedSessionId === session.id
              ? 'bg-blue-600/12 border-blue-500/60 shadow-sm'
              : 'tx-panel hover:border-blue-500/35'"
            @click="selectSession(session.id)"
          >
            <div class="flex items-center justify-between gap-2">
              <h3 class="text-xs font-bold tx-ink whitespace-nowrap lg:truncate">{{ session.slot?.label || 'Lobby' }}</h3>
              <span
                class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded-full shrink-0"
                :class="selectedSessionId === session.id
                  ? 'bg-blue-600 text-white'
                  : 'tx-well tx-muted'"
              >
                {{ session.confirmed_count }}/{{ session.slot?.capacity || '—' }}
              </span>
            </div>
            <div class="hidden lg:flex items-center justify-between gap-2 text-[10px] mt-1">
              <span class="tx-subtle">{{ session.matches?.length || 0 }} matches</span>
              <span :class="session.is_bookable ? 'text-emerald-500 font-semibold' : 'text-amber-500 font-semibold'">
                {{ session.is_bookable ? 'Bookable' : 'Closed' }}
              </span>
            </div>
          </button>
        </div>
      </div>

      <div class="lg:col-span-9 min-w-0">
        <div v-if="!selectedSession" class="tx-panel border-dashed rounded-2xl p-5 text-center text-xs tx-subtle">
          Select a lobby to load details.
        </div>

        <div v-else class="tx-panel rounded-xl sm:rounded-2xl p-3.5 sm:p-5 space-y-3.5 sm:space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0 space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-extrabold tx-ink">{{ selectedSession.slot?.label || 'Lobby' }}</h3>
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-lg border tx-divider tx-muted">
                  {{ selectedSession.status }}
                </span>
              </div>
              <p class="text-[11px] tx-subtle">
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
                class="px-3 py-2 rounded-xl tx-elevated tx-muted text-xs font-bold cursor-pointer"
                @click="emit('navigate-tab', 'squads')"
              >
                Squads
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl tx-elevated tx-muted text-xs font-bold cursor-pointer"
                @click="emit('navigate-tab', 'matches')"
              >
                Matches
              </button>
              <button
                v-if="canEditSession(selectedSession)"
                type="button"
                class="px-3 py-2 rounded-xl tx-elevated tx-muted text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
                @click="openEditModal(selectedSession)"
              >
                <i class="bi bi-pencil"></i>
                Edit lobby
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
                Unlock lobby
              </button>
              <button
                v-if="['open', 'locked'].includes(selectedSession.status)"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer"
                @click="emit('lock-session', selectedSession.id)"
              >
                {{ selectedSession.status === 'locked'
                  ? (selectedSession.matches?.length ? 'Sync matches' : `Create ${series.matches_per_session} matches`)
                  : (selectedSession.matches?.length ? 'Lock lobby' : `Create ${series.matches_per_session} matches & lock`) }}
              </button>
              <button
                v-if="canDeleteSession(selectedSession)"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-red-500/15 hover:bg-red-500/25 border border-red-500/40 text-rose-500 text-xs font-bold cursor-pointer"
                @click="deleteSession(selectedSession)"
              >
                Delete lobby
              </button>
            </div>
          </div>

          <div class="rounded-xl border tx-divider tx-well p-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
              <div class="min-w-0">
                <p class="text-xs font-bold tx-ink flex items-center gap-1.5">
                  <i class="bi bi-trophy text-blue-500"></i>
                  Point system
                </p>
                <p class="text-[11px] tx-subtle mt-0.5">
                  Override for this lobby, or leave blank to use series / global default.
                </p>
                <p class="text-[10px] tx-subtle mt-1">
                  Active:
                  <span class="tx-muted font-semibold">
                    {{ selectedSession.effective_point_system?.name || 'Default global system' }}
                  </span>
                  <span class="tx-subtle">
                    ({{ pointSystemSourceLabel(selectedSession.point_system_source) }})
                  </span>
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2 shrink-0">
                <select
                  v-model="sessionPointSystemId"
                  class="rounded-xl tx-elevated px-3 py-2 text-xs tx-ink w-full sm:w-auto sm:min-w-[14rem]"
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
                  class="px-3 py-2 rounded-xl tx-elevated tx-muted text-xs font-bold cursor-pointer"
                  @click="emit('navigate-tab', 'points')"
                >
                  Point Systems
                </button>
                <span v-if="savingPointSystem" class="text-[10px] tx-subtle">Saving…</span>
              </div>
            </div>
          </div>

          <div class="rounded-xl border tx-divider tx-well p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <p class="text-xs font-bold tx-ink flex items-center gap-1.5">
                <i class="bi bi-grid-3x3-gap text-blue-500"></i>
                Lineup & Slots
              </p>
              <p class="text-[11px] tx-subtle mt-0.5">
                {{ (selectedSession.confirmed_teams || []).length }} confirmed squad(s) — drag-reorder lobby slots.
              </p>
            </div>
            <button
              type="button"
              class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer flex items-center gap-1.5 shrink-0"
              @click="openLineup(selectedSession)"
            >
              <i class="bi bi-sliders"></i>
              Configure Lineup & Slots
            </button>
          </div>

          <div v-if="(selectedSession.confirmed_teams || []).length" class="space-y-1.5">
            <p class="text-[10px] font-bold tx-muted uppercase">Confirmed squads</p>
            <div
              v-for="team in selectedSession.confirmed_teams"
              :key="team.id"
              class="flex items-center justify-between gap-2 rounded-xl tx-well px-3.5 py-2"
            >
              <span class="text-xs font-semibold tx-ink truncate">
                <span v-if="team.slot" class="text-blue-500 font-black tabular-nums mr-1.5">#{{ team.slot }}</span>
                {{ team.name }}
              </span>
              <span v-if="team.short_name" class="text-[10px] font-mono tx-subtle">[{{ team.short_name }}]</span>
            </div>
          </div>
          <p v-else class="text-xs tx-subtle">No confirmed squads in this lobby yet.</p>
        </div>
      </div>
    </div>

    <!-- Add session / custom slot modal -->
    <div
      v-if="showAddModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm"
    >
      <div class="tx-panel rounded-2xl w-full max-w-md shadow-lg">
        <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold tx-ink">Add lobby</h3>
            <p class="text-[11px] tx-subtle mt-0.5">
              Use an existing series lobby template, or create a custom one for this date.
            </p>
          </div>
          <button type="button" class="tx-muted hover:tx-ink cursor-pointer" @click="closeAddModal">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form class="p-4 sm:p-5 space-y-4 text-xs" @submit.prevent="submitAddSession">
          <div class="flex gap-2 p-1 rounded-xl tx-well">
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-lg font-semibold cursor-pointer transition-colors"
              :class="addMode === 'template' ? 'tx-elevated tx-ink border tx-divider' : 'tx-subtle'"
              @click="addMode = 'template'"
            >
              From template
            </button>
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-lg font-semibold cursor-pointer transition-colors"
              :class="addMode === 'custom' ? 'tx-elevated tx-ink border tx-divider' : 'tx-subtle'"
              @click="addMode = 'custom'"
            >
              Custom lobby
            </button>
          </div>

          <label class="block space-y-1.5">
            <span class="font-semibold tx-muted">Date *</span>
            <input
              v-model="addForm.session_date"
              type="date"
              :max="maxSlotDate || undefined"
              required
              class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
            />
            <p v-if="maxSlotDaysAhead !== null && maxSlotDate" class="text-[11px] tx-subtle">
              Plan limit: up to {{ maxSlotDaysAhead }} day(s) ahead (through {{ maxSlotDate }}).
            </p>
          </label>

          <template v-if="addMode === 'template'">
            <label class="block space-y-1.5">
              <span class="font-semibold tx-muted">Lobby template *</span>
              <select
                v-model="addForm.slot_template_id"
                required
                class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
              >
                <option value="" disabled>Select a lobby</option>
                <option v-for="slot in slotTemplates" :key="slot.id" :value="String(slot.id)">
                  {{ slot.label || `${formatClockAmPm(slot.start_time)} – ${formatClockAmPm(slot.end_time)}` }}
                  <template v-if="slot.capacity"> (cap {{ slot.capacity }})</template>
                  <template v-if="slot.is_active === false"> · one-off</template>
                </option>
              </select>
              <p v-if="slotTemplates.length === 0" class="text-amber-400 text-[11px]">
                No templates yet — use Custom lobby, or add lobbies in Settings.
              </p>
            </label>
          </template>

          <template v-else>
            <label class="block space-y-1.5">
              <span class="font-semibold tx-muted">Label</span>
              <input
                v-model="addForm.label"
                type="text"
                maxlength="80"
                placeholder="e.g. Extra Evening"
                class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink placeholder-zinc-500 focus:outline-none focus:border-blue-500"
              />
            </label>
            <div class="grid grid-cols-2 gap-3">
              <label class="block space-y-1.5">
                <span class="font-semibold tx-muted">Start *</span>
                <input
                  v-model="addForm.start_time"
                  type="time"
                  required
                  class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
              <label class="block space-y-1.5">
                <span class="font-semibold tx-muted">End *</span>
                <input
                  v-model="addForm.end_time"
                  type="time"
                  required
                  class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
                />
              </label>
            </div>
            <label class="block space-y-1.5">
              <span class="font-semibold tx-muted">Capacity</span>
              <input
                v-model="addForm.capacity"
                type="number"
                min="2"
                max="128"
                :placeholder="String(series.max_teams_per_slot || 16)"
                class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink placeholder-zinc-500 focus:outline-none focus:border-blue-500"
              />
            </label>
          </template>

          <div class="flex justify-end gap-2 pt-2 border-t tx-divider">
            <button
              type="button"
              class="px-4 py-2 rounded-xl tx-elevated tx-muted font-semibold cursor-pointer"
              @click="closeAddModal"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="addingSession || (addMode === 'template' && slotTemplates.length === 0)"
              class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white font-semibold cursor-pointer"
            >
              {{ addingSession ? 'Adding…' : (addMode === 'custom' ? 'Add custom lobby' : 'Add lobby') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Edit session modal -->
    <div
      v-if="showEditModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm"
    >
      <div class="tx-panel rounded-2xl w-full max-w-md shadow-lg">
        <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold tx-ink">Edit lobby</h3>
            <p class="text-[11px] tx-subtle mt-0.5">
              Update date, time, label, and capacity for this lobby.
            </p>
          </div>
          <button type="button" class="tx-muted hover:tx-ink cursor-pointer" @click="closeEditModal">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form class="p-4 sm:p-5 space-y-4 text-xs" @submit.prevent="submitEditSession">
          <label class="block space-y-1.5">
            <span class="font-semibold tx-muted">Date *</span>
            <input
              v-model="editForm.session_date"
              type="date"
              :max="maxSlotDate && (!editingOriginalDate || editingOriginalDate <= maxSlotDate) ? maxSlotDate : undefined"
              required
              class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
            />
            <p v-if="maxSlotDaysAhead !== null && maxSlotDate" class="text-[11px] tx-subtle">
              Plan limit: up to {{ maxSlotDaysAhead }} day(s) ahead (through {{ maxSlotDate }}).
            </p>
          </label>

          <label class="block space-y-1.5">
            <span class="font-semibold tx-muted">Label</span>
            <input
              v-model="editForm.label"
              type="text"
              maxlength="80"
              placeholder="e.g. Evening Lobby"
              class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink placeholder-zinc-500 focus:outline-none focus:border-blue-500"
            />
          </label>

          <div class="grid grid-cols-2 gap-3">
            <label class="block space-y-1.5">
              <span class="font-semibold tx-muted">Start *</span>
              <input
                v-model="editForm.start_time"
                type="time"
                required
                class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
              />
            </label>
            <label class="block space-y-1.5">
              <span class="font-semibold tx-muted">End *</span>
              <input
                v-model="editForm.end_time"
                type="time"
                required
                class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink focus:outline-none focus:border-blue-500"
              />
            </label>
          </div>

          <label class="block space-y-1.5">
            <span class="font-semibold tx-muted">Capacity</span>
            <input
              v-model="editForm.capacity"
              type="number"
              min="2"
              max="128"
              :placeholder="String(series.max_teams_per_slot || 16)"
              class="w-full rounded-xl tx-well px-3 py-2.5 tx-ink placeholder-zinc-500 focus:outline-none focus:border-blue-500"
            />
          </label>

          <label class="flex items-start gap-2 rounded-xl border tx-divider tx-well px-3 py-2.5 cursor-pointer">
            <input v-model="editForm.reopen_booking" type="checkbox" class="mt-0.5 rounded tx-divider" />
            <span>
              <span class="font-semibold tx-ink block">Reopen booking until start</span>
              <span class="text-[11px] tx-subtle">
                Sets booking close to lobby start (overrides series close-before-start rule).
              </span>
            </span>
          </label>

          <p
            v-if="editingSession?.slot?.is_active"
            class="text-[11px] text-amber-500/90 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2"
          >
            This lobby uses a shared series template. Saving updates the template label/time/capacity used by this lobby.
          </p>

          <div class="flex justify-end gap-2 pt-2 border-t tx-divider">
            <button
              type="button"
              class="px-4 py-2 rounded-xl tx-elevated tx-muted font-semibold cursor-pointer"
              @click="closeEditModal"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="savingSession || !editingSessionId"
              class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white font-semibold cursor-pointer"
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
  maxSlotDaysAhead: { type: Number, default: null },
  maxSlotDate: { type: String, default: null },
});

const emit = defineEmits(['change-date', 'generate-sessions', 'lock-session', 'unlock-session', 'navigate-tab', 'customize-point-system']);

const selectedSessionId = ref(props.sessions[0]?.id || null);
const lineupSession = ref(null);
const sessionPointSystemId = ref('');
const savingPointSystem = ref(false);
const showAddModal = ref(false);
const addMode = ref('template');
const addingSession = ref(false);
const showEditModal = ref(false);
const editingSessionId = ref(null);
const editingOriginalDate = ref('');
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
  return session && session.status !== 'cancelled';
}

function bookingStatusLabel(session) {
  if (!session) return '';
  if (session.is_full) {
    return `Lobby full · ${session.confirmed_count || 0}/${session.slot?.capacity || '—'} confirmed`;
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
  editingOriginalDate.value = session.session_date || props.filters?.date || '';
  editForm.session_date = editingOriginalDate.value;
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
  editingOriginalDate.value = '';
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
    name: session.slot?.label || 'Lobby',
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
  return session && session.status !== 'cancelled';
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
  if (!selectedSessionId.value || !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = sessions[0]?.id || null;
  }
  if (lineupSession.value) {
    const fresh = sessions.find((s) => s.id === lineupSession.value.id);
    lineupSession.value = fresh || null;
  }
  if (selectedSession.value) {
    syncPointSystemField(selectedSession.value);
  }
}, { immediate: true, deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = props.sessions[0]?.id || null;
});
</script>
