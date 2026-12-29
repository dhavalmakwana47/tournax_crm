<template>
  <div v-if="open" class="fixed inset-0 z-50 flex justify-end bg-black/60 backdrop-blur-sm">
    <div class="flex-1" @click="emit('close')"></div>

    <div class="w-full max-w-2xl tx-panel border-l tx-divider h-full flex flex-col shadow-lg">
      <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl tx-elevated flex items-center justify-center font-mono font-bold text-xs tx-ink flex-shrink-0">
            {{ match ? `M${match.match_number}` : 'SL' }}
          </div>
          <div class="min-w-0">
            <h3 class="text-base font-bold tx-ink truncate">
              <template v-if="match">
                {{ match.name || `Match ${match.match_number}` }} — Lineup & Slots
              </template>
              <template v-else>
                {{ session?.slot?.label || 'Lobby' }} — Lineup & Slots
              </template>
            </h3>
            <p class="text-[11px] tx-muted">
              Scrim lobby
              <template v-if="match"> • {{ match.map || 'No map' }}</template>
              • {{ editableRows.length }} squad(s) in lineup
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <button
            v-if="editableRows.length > 0"
            type="button"
            @click="showPosterModal = true"
            class="px-3 py-1.5 rounded-lg tx-gold-btn-flat text-[11px] font-semibold cursor-pointer flex items-center gap-1.5"
            title="Download slot list poster PNG"
          >
            <i class="bi bi-image"></i>
            <span class="hidden sm:inline">Slot Poster</span>
          </button>
          <button
            type="button"
            @click="emit('close')"
            class="p-2 rounded-lg tx-muted hover:tx-ink hover:tx-elevated cursor-pointer"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 text-xs">
        <div
          v-if="confirmedTeams.length === 0"
          class="p-4 rounded-xl tx-well flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div class="space-y-0.5">
            <div class="font-bold tx-ink">No confirmed squads yet</div>
            <p class="text-[11px] tx-muted">Register or approve squads for this lobby before assigning team slots.</p>
          </div>
          <button
            type="button"
            @click="emit('open-squads')"
            class="px-3.5 py-2 rounded-xl tx-gold-btn-flat font-semibold cursor-pointer flex-shrink-0"
          >
            Go to Squads →
          </button>
        </div>

        <div
          v-else-if="match && availableTeams.length > 0"
          class="p-4 rounded-xl tx-well flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div>
            <div class="font-bold tx-ink">
              {{ availableTeams.length }} confirmed squad(s) ready to import
            </div>
            <p class="text-[11px] tx-muted">
              Auto-assign remaining confirmed lobby squads with sequential slot numbers.
            </p>
          </div>

          <div class="flex items-center gap-2.5 flex-shrink-0">
            <label class="flex items-center gap-1.5 text-[11px] tx-muted tx-panel px-2.5 py-1.5 rounded-lg cursor-pointer select-none">
              <input v-model="shuffleImport" type="checkbox" class="rounded tx-well tx-divider text-gold-light focus:ring-0" />
              <span>Randomize</span>
            </label>

            <button
              type="button"
              @click="importAllConfirmed"
              :disabled="isImporting"
              class="px-3.5 py-2 rounded-xl tx-gold-btn-flat disabled:opacity-50 font-semibold cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="isImporting" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-download"></i>
              <span>Import All ({{ availableTeams.length }})</span>
            </button>
          </div>
        </div>

        <div v-if="match && availableTeams.length > 0" class="p-4 rounded-xl tx-well space-y-3">
          <h4 class="font-bold tx-ink flex items-center gap-1.5">
            <i class="bi bi-plus-circle text-gold-light"></i>
            Add Individual Squad
          </h4>

          <form @submit.prevent="submitAddTeam" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
            <div class="sm:col-span-5 space-y-1">
              <label class="block text-[10px] font-bold uppercase tx-muted">Confirmed Squad *</label>
              <select
                v-model="addForm.team_id"
                required
                class="w-full tx-panel rounded-xl px-3 py-2 tx-ink focus:outline-none focus:border-gold"
              >
                <option v-for="t in availableTeams" :key="t.id" :value="t.id">
                  {{ t.name }} {{ t.short_name ? `[${t.short_name}]` : '' }}
                </option>
              </select>
            </div>

            <div class="sm:col-span-2 space-y-1">
              <label class="block text-[10px] font-bold uppercase tx-muted">Slot # *</label>
              <input
                v-model.number="addForm.slot"
                type="number"
                min="1"
                max="100"
                required
                class="w-full tx-panel rounded-xl px-3 py-2 tx-ink focus:outline-none focus:border-gold"
              />
            </div>

            <div class="sm:col-span-3 space-y-1">
              <label class="block text-[10px] font-bold uppercase tx-muted">Lane / Note</label>
              <input
                v-model="addForm.lane"
                type="text"
                placeholder="Optional"
                class="w-full tx-panel rounded-xl px-3 py-2 tx-ink placeholder-zinc-500 focus:outline-none focus:border-gold"
              />
            </div>

            <div class="sm:col-span-2">
              <button
                type="submit"
                :disabled="addForm.processing"
                class="w-full py-2 px-3 rounded-xl tx-elevated hover:opacity-90 border tx-divider tx-ink font-semibold cursor-pointer"
              >
                + Add
              </button>
            </div>
          </form>
          <p v-if="addForm.errors.slot" class="text-red-400 text-[11px]">{{ addForm.errors.slot }}</p>
          <p v-if="addForm.errors.team_id" class="text-red-400 text-[11px]">{{ addForm.errors.team_id }}</p>
        </div>

        <div class="space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="text-xs font-bold uppercase tracking-wider tx-muted">
                Match Lineup & Drop Slots ({{ editableRows.length }})
              </h4>
              <p class="text-[11px] tx-subtle">
                Drag rows (or use arrows) to reorder — slot numbers adjust automatically.
              </p>
            </div>

            <div v-if="editableRows.length > 1" class="flex items-center gap-1.5">
              <button
                type="button"
                @click="resequenceSlots"
                class="px-2.5 py-1 rounded-lg tx-elevated hover:opacity-90 border tx-divider text-[11px] font-semibold tx-muted cursor-pointer"
                title="Reset slots sequentially 1..N"
              >
                <i class="bi bi-sort-numeric-down mr-1"></i>1..{{ editableRows.length }}
              </button>
              <button
                type="button"
                @click="shuffleRows"
                class="px-2.5 py-1 rounded-lg tx-elevated hover:opacity-90 border tx-divider text-[11px] font-semibold tx-muted cursor-pointer"
                title="Randomize slot order"
              >
                <i class="bi bi-shuffle mr-1"></i>Shuffle
              </button>
            </div>
          </div>

          <p v-if="slotsError" class="text-red-400 text-[11px]">{{ slotsError }}</p>

          <div v-if="editableRows.length === 0" class="py-6 text-center rounded-xl border border-dashed tx-divider tx-subtle">
            <template v-if="match">
              No squads assigned to this match yet. Use <strong>Import All</strong> or add squads above.
            </template>
            <template v-else>
              Confirm or register squads first, then assign lobby slots here.
            </template>
          </div>

          <div v-else class="space-y-2">
            <div
              v-for="(row, idx) in editableRows"
              :key="row.team_id"
              draggable="true"
              @dragstart="onDragStart($event, idx)"
              @dragover.prevent="onDragOver(idx)"
              @drop.prevent="onDrop(idx)"
              @dragend="onDragEnd"
              :class="[
                'p-3 rounded-xl border grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center transition-all',
                draggingIndex === idx
                  ? 'opacity-45 tx-elevated tx-divider'
                  : dragOverIndex === idx
                    ? 'bg-gold/10 border-gold'
                    : 'tx-well tx-divider hover:border-zinc-700',
              ]"
            >
              <div class="sm:col-span-3 flex items-center gap-1.5">
                <span
                  class="tx-subtle hover:tx-ink cursor-grab active:cursor-grabbing px-1 py-1"
                  title="Drag to reorder slot"
                >
                  <i class="bi bi-grip-vertical text-sm"></i>
                </span>
                <span class="text-[10px] font-mono tx-subtle">#</span>
                <input
                  v-model.number="row.slot"
                  @change="onManualSlotChange"
                  type="number"
                  min="1"
                  max="100"
                  class="w-14 tx-panel rounded-lg px-2 py-1.5 text-xs font-mono font-bold tx-ink focus:outline-none focus:border-gold"
                  title="Slot Number"
                />
                <div class="flex flex-col">
                  <button
                    type="button"
                    :disabled="idx === 0"
                    @click="moveRow(idx, idx - 1)"
                    class="tx-subtle hover:tx-ink disabled:opacity-25 leading-none cursor-pointer"
                    title="Move up"
                  >
                    <i class="bi bi-chevron-up text-[10px]"></i>
                  </button>
                  <button
                    type="button"
                    :disabled="idx === editableRows.length - 1"
                    @click="moveRow(idx, idx + 1)"
                    class="tx-subtle hover:tx-ink disabled:opacity-25 leading-none cursor-pointer"
                    title="Move down"
                  >
                    <i class="bi bi-chevron-down text-[10px]"></i>
                  </button>
                </div>
              </div>

              <div class="sm:col-span-3 min-w-0">
                <div class="font-bold tx-ink truncate">{{ row.name }}</div>
                <div v-if="row.short_name" class="text-[10px] font-mono tx-subtle">[{{ row.short_name }}]</div>
              </div>

              <div class="sm:col-span-3">
                <input
                  v-model="row.lane"
                  @input="hasUnsavedChanges = true"
                  type="text"
                  placeholder="Lane / drop..."
                  class="w-full tx-panel rounded-lg px-2.5 py-1.5 text-xs tx-ink placeholder-zinc-500 focus:outline-none focus:border-gold"
                />
              </div>

              <div class="sm:col-span-2">
                <select
                  v-model="row.status"
                  @change="hasUnsavedChanges = true"
                  class="w-full tx-panel rounded-lg px-2 py-1.5 text-[11px] tx-ink focus:outline-none focus:border-gold"
                >
                  <option value="confirmed">Confirmed</option>
                  <option value="no_show">No Show</option>
                  <option value="disqualified">Disqualified</option>
                </select>
              </div>

              <div class="sm:col-span-1 flex justify-end">
                <button
                  v-if="match"
                  type="button"
                  @click="removeTeam(row.team_id)"
                  class="p-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 cursor-pointer"
                  title="Remove squad from match"
                >
                  <i class="bi bi-trash text-[11px]"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="editableRows.length > 0" class="p-4 border-t tx-divider tx-panel flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <span :class="['text-[11px]', hasUnsavedChanges ? 'tx-ink font-semibold' : 'tx-muted']">
          {{ hasUnsavedChanges ? 'Unsaved slot adjustments — click Save to apply.' : 'Drag rows or edit slots above, then save.' }}
        </span>
        <button
          type="button"
          @click="saveAllSlots"
          :disabled="isSavingSlots"
          class="w-full sm:w-auto justify-center px-5 py-2.5 rounded-xl tx-gold-btn-flat disabled:opacity-50 text-xs font-semibold cursor-pointer flex items-center gap-1.5"
        >
          <span v-if="isSavingSlots" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <span>Save Slots & Lineup</span>
        </button>
      </div>
    </div>

    <TemplatePosterModal
      :show="showPosterModal"
      category-type="slot_list"
      :rows="posterRows"
      :default-tournament-name="seriesName || 'Scrim Slot List'"
      :default-group-name="posterGroupLabel"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  session: { type: Object, default: null },
  match: { type: Object, default: null },
  seriesName: { type: String, default: '' },
});

const emit = defineEmits(['close', 'open-squads']);

const shuffleImport = ref(false);
const isImporting = ref(false);
const isSavingSlots = ref(false);
const slotsError = ref('');
const editableRows = ref([]);
const draggingIndex = ref(null);
const dragOverIndex = ref(null);
const hasUnsavedChanges = ref(false);
const showPosterModal = ref(false);

const posterRows = computed(() =>
  [...editableRows.value]
    .sort((a, b) => Number(a.slot || 0) - Number(b.slot || 0))
    .map((r, idx) => ({
      slot: Number(r.slot) > 0 ? Number(r.slot) : idx + 1,
      team_name: r.name || '',
    })),
);

const posterGroupLabel = computed(() => {
  const parts = [];
  if (props.session?.slot?.label) parts.push(props.session.slot.label);
  if (props.match?.match_number) parts.push(`Match ${String(props.match.match_number).padStart(2, '0')}`);
  return parts.join(' - ') || 'Scrim Lobby';
});

const posterFilenamePrefix = computed(() =>
  `${props.seriesName || 'scrim'}-${posterGroupLabel.value}-slot-list`,
);

const confirmedTeams = computed(() => props.session?.confirmed_teams || []);
const matchTeams = computed(() => props.match?.teams || []);

const availableTeams = computed(() => {
  if (!props.match) return [];
  const assignedIds = new Set(matchTeams.value.map((t) => Number(t.id)));
  return confirmedTeams.value.filter((t) => t.id && !assignedIds.has(Number(t.id)));
});

const nextFreeSlot = computed(() => {
  const source = props.match ? matchTeams.value : editableRows.value;
  const used = new Set(source.map((t) => Number(t.slot)).filter((s) => s > 0));
  let slot = 1;
  while (used.has(slot)) slot += 1;
  return slot;
});

const addForm = useForm({
  match_id: null,
  team_id: null,
  slot: 1,
  lane: '',
});

function seedRows() {
  slotsError.value = '';
  hasUnsavedChanges.value = false;
  draggingIndex.value = null;
  dragOverIndex.value = null;

  if (props.match) {
    editableRows.value = [...matchTeams.value]
      .sort((a, b) => Number(a.slot || 0) - Number(b.slot || 0))
      .map((t, idx) => ({
        team_id: t.id,
        name: t.name,
        short_name: t.short_name,
        slot: Number(t.slot) > 0 ? Number(t.slot) : idx + 1,
        lane: t.lane || '',
        status: t.status || 'confirmed',
      }));
  } else {
    editableRows.value = [...confirmedTeams.value]
      .sort((a, b) => Number(a.slot || 999) - Number(b.slot || 999))
      .map((t, idx) => ({
        team_id: t.id,
        name: t.name,
        short_name: t.short_name,
        slot: Number(t.slot) > 0 ? Number(t.slot) : idx + 1,
        lane: '',
        status: 'confirmed',
      }));
  }

  addForm.clearErrors();
  addForm.match_id = props.match?.id || null;
  addForm.team_id = availableTeams.value[0]?.id || null;
  addForm.slot = nextFreeSlot.value;
  addForm.lane = '';
}

watch(
  () => [props.open, props.session, props.match],
  ([isOpen]) => {
    if (isOpen) seedRows();
  },
  { immediate: true, deep: true },
);

function resequenceSlots() {
  editableRows.value = editableRows.value.map((row, idx) => ({ ...row, slot: idx + 1 }));
  hasUnsavedChanges.value = true;
}

function moveRow(fromIndex, toIndex) {
  if (
    fromIndex === null
    || toIndex === null
    || fromIndex === toIndex
    || toIndex < 0
    || toIndex >= editableRows.value.length
  ) {
    return;
  }
  const copy = [...editableRows.value];
  const [moved] = copy.splice(fromIndex, 1);
  copy.splice(toIndex, 0, moved);
  editableRows.value = copy.map((row, idx) => ({ ...row, slot: idx + 1 }));
  hasUnsavedChanges.value = true;
  slotsError.value = '';
}

function shuffleRows() {
  const copy = [...editableRows.value];
  for (let i = copy.length - 1; i > 0; i -= 1) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  editableRows.value = copy.map((row, idx) => ({ ...row, slot: idx + 1 }));
  hasUnsavedChanges.value = true;
  slotsError.value = '';
}

function onManualSlotChange() {
  hasUnsavedChanges.value = true;
  editableRows.value = [...editableRows.value].sort((a, b) => Number(a.slot) - Number(b.slot));
}

function onDragStart(event, idx) {
  const tag = event?.target?.tagName;
  if (tag && ['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON'].includes(tag)) {
    event.preventDefault();
    return;
  }
  draggingIndex.value = idx;
  dragOverIndex.value = idx;
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(idx));
  }
}

function onDragOver(idx) {
  if (draggingIndex.value === null) return;
  dragOverIndex.value = idx;
}

function onDrop(toIndex) {
  if (draggingIndex.value === null) return;
  moveRow(draggingIndex.value, toIndex);
  draggingIndex.value = null;
  dragOverIndex.value = null;
}

function onDragEnd() {
  draggingIndex.value = null;
  dragOverIndex.value = null;
}

function importAllConfirmed() {
  if (!props.match || !props.session) return;
  isImporting.value = true;
  router.post(`/organizer/scrims/sessions/${props.session.id}/import-match-teams`, {
    match_id: props.match.id,
    shuffle: shuffleImport.value,
  }, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { isImporting.value = false; },
  });
}

function submitAddTeam() {
  addForm
    .transform((data) => ({
      ...data,
      lane: data.lane || null,
    }))
    .post('/organizer/matches/add-team', {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => { addForm.lane = ''; },
    });
}

function removeTeam(teamId) {
  if (!props.match) return;
  slotsError.value = '';
  router.post('/organizer/matches/remove-team', {
    match_id: props.match.id,
    team_id: teamId,
  }, {
    preserveState: true,
    preserveScroll: true,
    onError: (errors) => {
      slotsError.value = Object.values(errors)[0] || 'Failed to remove squad from match.';
    },
  });
}

function saveAllSlots() {
  if (editableRows.value.length === 0) return;

  const slots = editableRows.value.map((r) => Number(r.slot));
  if (new Set(slots).size !== slots.length) {
    slotsError.value = 'Each squad must have a unique slot number.';
    return;
  }

  slotsError.value = '';
  isSavingSlots.value = true;

  const payload = {
    slots: editableRows.value.map((r) => ({
      team_id: r.team_id,
      slot: Number(r.slot),
      lane: r.lane || null,
      status: r.status || 'confirmed',
    })),
  };

  const onDone = {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => {
      hasUnsavedChanges.value = false;
      emit('close');
    },
    onError: (errors) => {
      slotsError.value = Object.values(errors)[0] || 'Failed to update slots.';
    },
    onFinish: () => { isSavingSlots.value = false; },
  };

  if (props.match) {
    router.post('/organizer/matches/update-slots', {
      match_id: props.match.id,
      ...payload,
    }, onDone);
  } else if (props.session) {
    router.post(`/organizer/scrims/sessions/${props.session.id}/update-slots`, {
      slots: payload.slots.map((r) => ({ team_id: r.team_id, slot: r.slot })),
    }, onDone);
  }
}
</script>
