<template>
  <div class="space-y-4">
    <div class="bg-surface border border-line rounded-2xl p-4 flex flex-wrap items-center gap-3">
      <ScrimDateNav :date="filters.date" label="Slot date" @change="emit('change-date', $event)" />
      <span class="text-[11px] text-zinc-500">Click a slot to load its matches</span>
    </div>

    <div v-if="sessions.length === 0" class="bg-surface border border-line rounded-2xl p-6 text-center text-sm text-zinc-400">
      No slots for this date.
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
            {{ session.matches?.length || 0 }} match(es)
          </p>
        </button>
      </div>

      <div class="lg:col-span-8 space-y-3">
        <div v-if="!selectedSession" class="bg-surface border border-dashed border-line rounded-2xl p-6 text-center text-sm text-zinc-500">
          Select a slot to load matches.
        </div>

        <template v-else>
          <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
              <h3 class="text-sm font-extrabold text-white">{{ selectedSession.slot?.label || 'Slot' }}</h3>
              <p class="text-[11px] text-zinc-500 mt-0.5">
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
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-200 text-xs font-bold cursor-pointer hover:border-zinc-500"
                :disabled="busy"
                @click="generateMatches"
              >
                Create {{ series.matches_per_session }} shells
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer"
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
            class="bg-surface border border-accent/40 rounded-2xl p-4 space-y-3"
            @submit.prevent="createMatch"
          >
            <p class="text-[11px] font-bold text-zinc-300 uppercase tracking-wider">Create custom match</p>
            <p class="text-[11px] text-zinc-500">
              Adds one match manually without auto-generate / lock. Confirmed squads are attached automatically.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
              <label class="block sm:col-span-2">
                <span class="text-[10px] text-zinc-500">Match #</span>
                <input
                  v-model.number="createForm.match_number"
                  type="number"
                  min="1"
                  max="99"
                  placeholder="Auto"
                  class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100"
                />
              </label>
              <label class="block sm:col-span-5">
                <span class="text-[10px] text-zinc-500">Name</span>
                <input
                  v-model="createForm.name"
                  type="text"
                  maxlength="255"
                  placeholder="e.g. Custom Warmup"
                  class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100"
                />
              </label>
              <label class="block sm:col-span-5">
                <span class="text-[10px] text-zinc-500">Map</span>
                <input
                  v-model="createForm.map"
                  type="text"
                  maxlength="255"
                  placeholder="Optional map"
                  class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100"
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
                  ? 'bg-accent border-accent text-white'
                  : 'bg-canvas border-line text-zinc-400'"
                @click="createForm.map = mapName"
              >
                {{ mapName }}
              </button>
            </div>
            <div class="flex justify-end gap-2">
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-xs font-bold text-zinc-300 cursor-pointer"
                @click="showCreateForm = false"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="busy"
                class="px-3.5 py-2 rounded-xl bg-accent text-white text-xs font-bold disabled:opacity-50 cursor-pointer"
              >
                {{ busy ? 'Creating...' : 'Create Match' }}
              </button>
            </div>
          </form>

          <div
            v-if="!(selectedSession.matches?.length)"
            class="bg-surface border border-dashed border-line rounded-2xl py-5 px-4 text-center space-y-2"
          >
            <p class="text-xs text-zinc-400">
              No matches yet. Create shells from series settings, or add a custom match.
            </p>
            <div v-if="canEditMatches" class="flex flex-wrap justify-center gap-2 pt-1">
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-elevated border border-line text-xs font-bold text-zinc-200 cursor-pointer"
                :disabled="busy"
                @click="generateMatches"
              >
                Create {{ series.matches_per_session }} shells
              </button>
              <button
                type="button"
                class="px-3 py-2 rounded-xl bg-accent text-white text-xs font-bold cursor-pointer"
                @click="showCreateForm = true"
              >
                Add Match
              </button>
            </div>
          </div>

          <div
            v-for="match in selectedSession.matches"
            :key="match.id"
            class="bg-surface border border-line rounded-2xl overflow-hidden"
          >
            <div class="flex items-center justify-between gap-3 px-4 py-3.5">
              <button
                type="button"
                class="min-w-0 flex-1 text-left cursor-pointer"
                @click="toggleMatchEditor(match.id)"
              >
                <p class="text-sm font-bold text-zinc-100 truncate">
                  #{{ match.match_number }} {{ match.name || `Match ${match.match_number}` }}
                </p>
                <p class="text-[10px] text-zinc-500 mt-0.5 uppercase">
                  {{ match.status }} · {{ match.map || 'No map' }} · {{ match.teams_count || 0 }} teams
                  <span v-if="match.room_published_at" class="text-emerald-400"> · room live</span>
                </p>
              </button>

              <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                <Link
                  :href="`/organizer/matches/${match.id}/live`"
                  class="text-[10px] font-bold text-rose-300 px-2.5 py-1 rounded-lg border border-rose-500/30 hover:bg-rose-500/10 inline-flex items-center gap-1"
                >
                  <i class="bi bi-broadcast"></i>
                  <span>Live Scorer</span>
                </Link>
                <Link
                  :href="`/organizer/matches/${match.id}/proofs`"
                  class="text-[10px] font-bold text-cyan-300 px-2.5 py-1 rounded-lg border border-cyan-500/30 hover:bg-cyan-500/10 inline-flex items-center gap-1"
                >
                  <i class="bi bi-images"></i>
                  <span>Proofs ({{ match.submissions_count || 0 }})</span>
                  <span
                    v-if="(match.pending_submissions_count || 0) > 0"
                    class="px-1 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[9px] font-black leading-none"
                  >
                    {{ match.pending_submissions_count }}
                  </span>
                </Link>
                <button
                  type="button"
                  class="text-[10px] font-bold text-emerald-300 px-2.5 py-1 rounded-lg border border-emerald-500/30 cursor-pointer"
                  @click="emit('manage-results', { match, session: selectedSession })"
                >
                  <i class="bi bi-clipboard-data mr-0.5"></i>
                  Results
                </button>
                <button
                  type="button"
                  class="text-[10px] font-bold text-sky-300 px-2.5 py-1 rounded-lg border border-sky-500/30 cursor-pointer"
                  @click="emit('manage-lineup', { match, session: selectedSession })"
                >
                  Lineup
                </button>
                <button
                  type="button"
                  class="text-[10px] font-bold text-accent px-2.5 py-1 rounded-lg border border-line cursor-pointer"
                  @click="toggleMatchEditor(match.id)"
                >
                  {{ editingMatchId === match.id ? 'Close' : 'Configure' }}
                </button>
                <button
                  v-if="canEditMatches && match.status !== 'live'"
                  type="button"
                  class="text-[10px] font-bold text-red-400 px-2.5 py-1 rounded-lg border border-red-500/30 hover:bg-red-500/10 cursor-pointer"
                  :disabled="busy"
                  title="Delete match"
                  @click="deleteMatch(match.id)"
                >
                  <i class="bi bi-trash"></i>
                  Delete
                </button>
              </div>
            </div>

            <form
              v-if="editingMatchId === match.id && matchForms[match.id]"
              class="border-t border-line p-4 space-y-4"
              @submit.prevent="saveMatch(match.id)"
            >
              <div class="grid grid-cols-3 gap-2">
                <label class="block">
                  <span class="text-[10px] text-zinc-500">Match #</span>
                  <input v-model.number="matchForms[match.id].match_number" type="number" min="1" max="99" required class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
                </label>
                <label class="block col-span-2">
                  <span class="text-[10px] text-zinc-500">Name</span>
                  <input v-model="matchForms[match.id].name" type="text" class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
                </label>
              </div>

              <div>
                <span class="text-[10px] text-zinc-500">Map / Arena</span>
                <div class="mt-1 flex flex-wrap gap-1.5">
                  <button
                    v-for="mapName in popularMaps"
                    :key="mapName"
                    type="button"
                    :class="[
                      'px-2.5 py-1 rounded-lg text-[10px] font-bold border cursor-pointer',
                      matchForms[match.id].map === mapName
                        ? 'bg-accent border-accent text-white'
                        : 'bg-canvas border-line text-zinc-400',
                    ]"
                    @click="matchForms[match.id].map = mapName"
                  >
                    {{ mapName }}
                  </button>
                </div>
                <input v-model="matchForms[match.id].map" type="text" placeholder="Custom map" class="mt-1.5 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <label class="block">
                  <span class="text-[10px] text-zinc-500">Scheduled at</span>
                  <input v-model="matchForms[match.id].scheduled_at" type="datetime-local" style="color-scheme: dark;" class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100" />
                </label>
                <label class="block">
                  <span class="text-[10px] text-zinc-500">Status</span>
                  <select v-model="matchForms[match.id].status" class="mt-1 w-full rounded-lg bg-canvas border border-line px-2.5 py-2 text-xs text-zinc-100">
                    <option v-for="st in matchStatuses" :key="st.value" :value="st.value">{{ st.label }}</option>
                  </select>
                </label>
              </div>

              <div class="rounded-xl border border-line bg-canvas p-3 space-y-2">
                <p class="text-[10px] font-bold text-zinc-400 uppercase flex items-center gap-1.5">
                  <i class="bi bi-key-fill text-amber-400"></i> Lobby credentials
                </p>
                <div class="grid grid-cols-2 gap-2">
                  <input v-model="matchForms[match.id].room_id" type="text" maxlength="64" placeholder="Room ID" class="rounded-lg bg-surface border border-line px-2.5 py-2 text-xs font-mono text-zinc-100" />
                  <input v-model="matchForms[match.id].room_password" type="text" maxlength="64" placeholder="Password" class="rounded-lg bg-surface border border-line px-2.5 py-2 text-xs font-mono text-zinc-100" />
                </div>
                <label class="inline-flex items-center gap-2 text-[11px] text-zinc-300 cursor-pointer">
                  <input v-model="matchForms[match.id].publish_room" type="checkbox" class="rounded border-line" />
                  Publish room to confirmed teams
                </label>
              </div>

              <div class="flex items-center justify-between gap-2 pt-1 border-t border-line">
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
                  class="px-3.5 py-2 rounded-xl bg-accent text-white text-xs font-bold disabled:opacity-50 cursor-pointer"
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

const selectedSessionId = ref(null);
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
  if (selectedSessionId.value && !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = null;
  }
}, { immediate: true, deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = null;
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
