<template>
  <div class="space-y-3 sm:space-y-4">
    <div class="tx-panel rounded-xl sm:rounded-2xl px-2.5 py-2 sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-2.5">
      <ScrimDateNav :date="filters.date" label="Lobby date" @change="emit('change-date', $event)" />
      <span class="hidden sm:inline text-[11px] tx-subtle shrink-0">Select a lobby to view matches</span>
    </div>

    <div v-if="sessions.length === 0" class="tx-panel rounded-2xl p-5 text-center text-sm tx-muted">
      No lobbies for this date.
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
                {{ session.matches?.length || 0 }}
              </span>
            </div>
            <p class="hidden lg:flex items-center justify-between gap-2 text-[10px] tx-subtle mt-1">
              <span>{{ session.matches?.length || 0 }} match(es)</span>
              <span class="uppercase font-semibold">{{ session.status }}</span>
            </p>
          </button>
        </div>
      </div>

      <div class="lg:col-span-9 space-y-3 min-w-0">
        <div v-if="!selectedSession" class="tx-panel border-dashed rounded-2xl p-5 text-center text-xs tx-subtle">
          Select a lobby to load matches.
        </div>

        <template v-else>
          <div class="tx-panel rounded-xl sm:rounded-2xl p-3 sm:p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="min-w-0">
              <h3 class="text-sm font-extrabold tx-ink">{{ selectedSession.slot?.label || 'Lobby' }}</h3>
              <p class="text-[11px] tx-subtle mt-0.5">
                {{ selectedSession.matches?.length || 0 }} matches · {{ selectedSession.status }}
                · series target {{ series.matches_per_session }}
              </p>
            </div>

            <div
              v-if="canEditMatches"
              class="flex flex-wrap items-center gap-2 shrink-0"
            >
              <button
                type="button"
                class="px-3 py-2 rounded-xl tx-elevated tx-ink text-xs font-bold cursor-pointer hover:border-zinc-500"
                :disabled="busy"
                @click="generateMatches"
              >
                Create {{ series.matches_per_session }} shells
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold cursor-pointer"
                :disabled="busy"
                @click="showCreateForm = !showCreateForm"
              >
                <i class="bi bi-plus-lg mr-1"></i>
                {{ showCreateForm ? 'Close form' : 'Add Match' }}
              </button>
            </div>
          </div>

          <form
            v-if="showCreateForm && canEditMatches"
            class="tx-panel border border-blue-500/40 rounded-2xl p-4 space-y-3"
            @submit.prevent="createMatch"
          >
            <p class="text-[11px] font-bold tx-muted uppercase tracking-wider">Create custom match</p>
            <p class="text-[11px] tx-subtle">
              Adds one match manually without auto-generate / lock. Confirmed squads are attached automatically.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
              <label class="block sm:col-span-2">
                <span class="text-[10px] tx-subtle">Match #</span>
                <input
                  v-model.number="createForm.match_number"
                  type="number"
                  min="1"
                  max="99"
                  placeholder="Auto"
                  class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink"
                />
              </label>
              <label class="block sm:col-span-5">
                <span class="text-[10px] tx-subtle">Name</span>
                <input
                  v-model="createForm.name"
                  type="text"
                  maxlength="255"
                  placeholder="e.g. Custom Warmup"
                  class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink"
                />
              </label>
              <label class="block sm:col-span-5">
                <span class="text-[10px] tx-subtle">Map</span>
                <input
                  v-model="createForm.map"
                  type="text"
                  maxlength="255"
                  placeholder="Optional map"
                  class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink"
                />
              </label>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <button
                v-for="mapName in popularMaps"
                :key="mapName"
                type="button"
                class="px-2.5 py-1 rounded-lg text-[10px] font-bold border cursor-pointer"
                :class="createForm.map === mapName
                  ? 'bg-blue-600 border-blue-500 text-white'
                  : 'tx-well tx-divider tx-muted'"
                @click="createForm.map = mapName"
              >
                {{ mapName }}
              </button>
            </div>
            <div class="flex justify-end gap-2">
              <button
                type="button"
                class="px-3 py-2 rounded-xl tx-elevated text-xs font-bold tx-muted cursor-pointer"
                @click="showCreateForm = false"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="busy"
                class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold disabled:opacity-50 cursor-pointer"
              >
                {{ busy ? 'Creating...' : 'Create Match' }}
              </button>
            </div>
          </form>

          <div
            v-if="!(selectedSession.matches?.length)"
            class="tx-panel border-dashed rounded-2xl py-5 px-4 text-center space-y-2"
          >
            <p class="text-xs tx-muted">
              No matches yet. Create shells from series settings, or add a custom match.
            </p>
            <div v-if="canEditMatches" class="flex flex-wrap justify-center gap-2 pt-1">
              <button
                type="button"
                class="px-3 py-2 rounded-xl tx-elevated text-xs font-bold tx-ink cursor-pointer"
                :disabled="busy"
                @click="generateMatches"
              >
                Create {{ series.matches_per_session }} shells
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold cursor-pointer"
                @click="showCreateForm = true"
              >
                Add Match
              </button>
            </div>
          </div>

          <div
            v-for="match in selectedSession.matches"
            :key="match.id"
            class="tx-panel rounded-2xl overflow-hidden"
          >
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 lg:gap-3 px-3.5 py-3">
              <button
                type="button"
                class="min-w-0 w-full lg:flex-1 text-left cursor-pointer"
                @click="toggleMatchEditor(match.id)"
              >
                <div class="flex items-center justify-between gap-2">
                  <p class="text-sm font-bold tx-ink truncate">
                    #{{ match.match_number }} {{ match.name || `Match ${match.match_number}` }}
                  </p>
                  <span class="lg:hidden text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full tx-well tx-muted shrink-0">
                    {{ match.status }}
                  </span>
                </div>
                <p class="text-[11px] tx-subtle mt-0.5 uppercase tracking-wide truncate">
                  <span class="hidden lg:inline">{{ match.status }} · </span>{{ match.map || 'No map' }} · {{ match.teams_count || 0 }} teams
                  <span v-if="match.room_published_at" class="text-emerald-500 font-semibold"> · room live</span>
                </p>
              </button>

              <div class="flex flex-wrap items-center gap-1.5 w-full lg:w-auto lg:justify-end pt-2 lg:pt-0 border-t lg:border-t-0 tx-divider shrink-0">
                <Link
                  :href="`/organizer/matches/${match.id}/live`"
                  class="text-[11px] font-bold text-rose-500 px-2.5 py-1.5 rounded-lg border border-rose-500/30 bg-rose-500/5 hover:bg-rose-500/15 inline-flex items-center gap-1 whitespace-nowrap transition-colors"
                >
                  <i class="bi bi-broadcast"></i>
                  <span>Live Scorer</span>
                </Link>
                <Link
                  :href="`/organizer/matches/${match.id}/proofs`"
                  class="text-[11px] font-bold text-cyan-500 px-2.5 py-1.5 rounded-lg border border-cyan-500/30 bg-cyan-500/5 hover:bg-cyan-500/15 inline-flex items-center gap-1 whitespace-nowrap transition-colors"
                >
                  <i class="bi bi-images"></i>
                  <span>Proofs ({{ match.submissions_count || 0 }})</span>
                  <span
                    v-if="(match.pending_submissions_count || 0) > 0"
                    class="px-1 py-0.5 rounded bg-amber-500/20 text-amber-500 text-[9px] font-black leading-none"
                  >
                    {{ match.pending_submissions_count }}
                  </span>
                </Link>
                <button
                  type="button"
                  class="text-[11px] font-bold text-emerald-500 px-2.5 py-1.5 rounded-lg border border-emerald-500/30 bg-emerald-500/5 hover:bg-emerald-500/15 inline-flex items-center gap-1 whitespace-nowrap cursor-pointer transition-colors"
                  @click="emit('manage-results', { match, session: selectedSession })"
                >
                  <i class="bi bi-clipboard-data"></i>
                  <span>Results</span>
                </button>
                <button
                  type="button"
                  class="text-[11px] font-bold text-sky-500 px-2.5 py-1.5 rounded-lg border border-sky-500/30 bg-sky-500/5 hover:bg-sky-500/15 whitespace-nowrap cursor-pointer transition-colors"
                  @click="emit('manage-lineup', { match, session: selectedSession })"
                >
                  Lineup
                </button>
                <button
                  type="button"
                  class="text-[11px] font-bold text-blue-500 px-2.5 py-1.5 rounded-lg border tx-divider tx-well hover:border-blue-500/40 whitespace-nowrap cursor-pointer transition-colors"
                  @click="toggleMatchEditor(match.id)"
                >
                  {{ editingMatchId === match.id ? 'Close' : 'Configure' }}
                </button>
                <button
                  v-if="canEditMatches && match.status !== 'live'"
                  type="button"
                  class="text-[11px] font-bold text-rose-500 px-2.5 py-1.5 rounded-lg border border-rose-500/30 hover:bg-rose-500/15 inline-flex items-center gap-1 whitespace-nowrap cursor-pointer transition-colors"
                  :disabled="busy"
                  title="Delete match"
                  @click="deleteMatch(match.id)"
                >
                  <i class="bi bi-trash"></i>
                  <span class="hidden sm:inline">Delete</span>
                </button>
              </div>
            </div>

            <form
              v-if="editingMatchId === match.id && matchForms[match.id]"
              class="border-t tx-divider p-3.5 sm:p-4 space-y-3.5"
              @submit.prevent="saveMatch(match.id)"
            >
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="block">
                  <span class="text-[10px] tx-subtle">Match #</span>
                  <input v-model.number="matchForms[match.id].match_number" type="number" min="1" max="99" required class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink" />
                </label>
                <label class="block col-span-2">
                  <span class="text-[10px] tx-subtle">Name</span>
                  <input v-model="matchForms[match.id].name" type="text" class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink" />
                </label>
              </div>

              <div>
                <span class="text-[10px] tx-subtle">Map / Arena</span>
                <div class="mt-1 flex flex-wrap gap-1.5">
                  <button
                    v-for="mapName in popularMaps"
                    :key="mapName"
                    type="button"
                    :class="[
                      'px-2.5 py-1 rounded-lg text-[10px] font-bold border cursor-pointer',
                      matchForms[match.id].map === mapName
                        ? 'bg-blue-600 border-blue-500 text-white'
                        : 'tx-well tx-divider tx-muted',
                    ]"
                    @click="matchForms[match.id].map = mapName"
                  >
                    {{ mapName }}
                  </button>
                </div>
                <input v-model="matchForms[match.id].map" type="text" placeholder="Custom map" class="mt-1.5 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink" />
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <label class="block">
                  <span class="text-[10px] tx-subtle">Scheduled at</span>
                  <input v-model="matchForms[match.id].scheduled_at" type="datetime-local" style="color-scheme: dark;" class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink" />
                </label>
                <label class="block">
                  <span class="text-[10px] tx-subtle">Status</span>
                  <select v-model="matchForms[match.id].status" class="mt-1 w-full rounded-lg tx-well px-2.5 py-2 text-xs tx-ink">
                    <option v-for="st in matchStatuses" :key="st.value" :value="st.value">{{ st.label }}</option>
                  </select>
                </label>
              </div>

              <div class="rounded-xl border tx-divider tx-well p-3 space-y-2">
                <p class="text-[10px] font-bold tx-muted uppercase flex items-center gap-1.5">
                  <i class="bi bi-key-fill text-amber-400"></i> Lobby credentials
                </p>
                <div class="grid grid-cols-2 gap-2">
                  <input v-model="matchForms[match.id].room_id" type="text" maxlength="64" placeholder="Room ID" class="rounded-lg tx-panel px-2.5 py-2 text-xs font-mono tx-ink" />
                  <input v-model="matchForms[match.id].room_password" type="text" maxlength="64" placeholder="Password" class="rounded-lg tx-panel px-2.5 py-2 text-xs font-mono tx-ink" />
                </div>
                <label class="inline-flex items-center gap-2 text-[11px] tx-muted cursor-pointer">
                  <input v-model="matchForms[match.id].publish_room" type="checkbox" class="rounded tx-divider" />
                  Publish room to confirmed teams
                </label>
              </div>

              <div class="flex items-center justify-between gap-2 pt-1 border-t tx-divider">
                <button
                  v-if="canEditMatches && match.status !== 'live'"
                  type="button"
                  class="text-[10px] font-bold text-red-400 cursor-pointer"
                  @click="deleteMatch(match.id)"
                >
                  Delete match
                </button>
                <span v-else></span>
                <button
                  type="submit"
                  :disabled="savingMatchId === match.id"
                  class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold disabled:opacity-50 cursor-pointer"
                >
                  Save match
                </button>
              </div>
            </form>
          </div>
        </template>
      </div>
    </div>

    <DeleteConfirmModal
      :show="!!deleteTarget"
      :target="deleteTarget"
      :is-deleting="isDeleting"
      @close="closeDeleteModal"
      @confirm="confirmDeleteMatch"
    />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import DeleteConfirmModal from '@/Components/Organizer/Tournament/DeleteConfirmModal.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['change-date', 'lock-session', 'manage-results', 'manage-lineup']);

const popularMaps = ['Erangel', 'Miramar', 'Sanhok', 'Vikendi'];
const matchStatuses = [
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'live', label: 'Live' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' },
];

const selectedSessionId = ref(props.sessions[0]?.id || null);
const editingMatchId = ref(null);
const savingMatchId = ref(null);
const matchForms = reactive({});
const showCreateForm = ref(false);
const busy = ref(false);
const createForm = reactive({
  match_number: null,
  name: '',
  map: '',
});

const selectedSession = computed(() =>
  props.sessions.find((s) => s.id === selectedSessionId.value) || null,
);

const canEditMatches = computed(() => {
  const status = selectedSession.value?.status;
  return status && !['completed', 'cancelled'].includes(status);
});

function selectSession(sessionId) {
  selectedSessionId.value = sessionId;
  editingMatchId.value = null;
  showCreateForm.value = false;
  resetCreateForm();
}

function resetCreateForm() {
  createForm.match_number = null;
  createForm.name = '';
  createForm.map = '';
}

function seedMatchForm(match) {
  matchForms[match.id] = {
    match_id: match.id,
    match_number: match.match_number,
    name: match.name || '',
    map: match.map || '',
    scheduled_at: match.scheduled_at || '',
    status: match.status || 'scheduled',
    room_id: match.room_id || '',
    room_password: match.room_password || '',
    publish_room: !!match.room_published_at,
  };
}

watch(() => props.sessions, (sessions) => {
  for (const session of sessions) {
    for (const match of session.matches || []) {
      if (!matchForms[match.id] || editingMatchId.value !== match.id) {
        seedMatchForm(match);
      }
    }
  }
  if (!selectedSessionId.value || !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = sessions[0]?.id || null;
  }
}, { immediate: true, deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = props.sessions[0]?.id || null;
  editingMatchId.value = null;
  showCreateForm.value = false;
});

function toggleMatchEditor(matchId) {
  editingMatchId.value = editingMatchId.value === matchId ? null : matchId;
}

function createMatch() {
  if (!selectedSession.value) return;
  busy.value = true;
  router.post(`/organizer/scrims/sessions/${selectedSession.value.id}/matches`, {
    match_number: createForm.match_number || null,
    name: createForm.name?.trim() || null,
    map: createForm.map?.trim() || null,
  }, {
    preserveScroll: true,
    onFinish: () => { busy.value = false; },
    onSuccess: () => {
      resetCreateForm();
      showCreateForm.value = false;
    },
  });
}

function generateMatches() {
  if (!selectedSession.value) return;
  busy.value = true;
  router.post(`/organizer/scrims/sessions/${selectedSession.value.id}/matches/generate`, {}, {
    preserveScroll: true,
    onFinish: () => { busy.value = false; },
  });
}

function saveMatch(matchId) {
  const form = matchForms[matchId];
  if (!form) return;
  savingMatchId.value = matchId;
  router.put('/organizer/matches', { ...form }, {
    preserveScroll: true,
    onFinish: () => { savingMatchId.value = null; },
    onSuccess: () => { editingMatchId.value = null; },
  });
}

const deleteTarget = ref(null);
const isDeleting = ref(false);

function deleteMatch(matchId) {
  if (!selectedSession.value) return;
  const match = (selectedSession.value.matches || []).find((m) => Number(m.id) === Number(matchId));
  deleteTarget.value = {
    type: 'scrim_match',
    id: matchId,
    name: match?.name || `Match ${match?.match_number || matchId}`,
    sessionId: selectedSession.value.id,
  };
}

function closeDeleteModal() {
  if (isDeleting.value) return;
  deleteTarget.value = null;
}

function confirmDeleteMatch() {
  if (!deleteTarget.value?.id || !deleteTarget.value?.sessionId || isDeleting.value) return;
  isDeleting.value = true;
  busy.value = true;
  router.delete(`/organizer/scrims/sessions/${deleteTarget.value.sessionId}/matches`, {
    data: { match_id: deleteTarget.value.id },
    preserveScroll: true,
    onFinish: () => {
      isDeleting.value = false;
      busy.value = false;
      if (editingMatchId.value === deleteTarget.value?.id) editingMatchId.value = null;
      deleteTarget.value = null;
    },
  });
}
</script>
