<template>
  <div v-if="match" class="fixed inset-0 z-50 flex justify-end bg-black/60 backdrop-blur-sm">
    <div class="flex-1" @click="emit('close')"></div>

    <div class="w-full max-w-2xl tx-panel border-l tx-divider h-full flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl tx-elevated flex items-center justify-center font-mono font-bold text-xs tx-ink flex-shrink-0">
            M{{ match.match_number }}
          </div>
          <div class="min-w-0">
            <h3 class="text-base font-bold tx-ink truncate">
              {{ match.name || `Match ${match.match_number}` }} — Lineup & Slots
            </h3>
            <p class="text-[11px] tx-muted">
              Lobby: <strong class="tx-ink">{{ group?.name }}</strong>
              <template v-if="roundGroups.length > 1">
                · Pool: <strong class="tx-ink">{{ roundGroups.length }} groups</strong>
              </template>
              • {{ match.map || 'Erangel' }}
              • {{ matchTeams.length }} squad(s) in match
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

      <!-- Body -->
      <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 text-xs">
        <!-- 1-Click Import Lobby Squads Banner -->
        <div
          v-if="poolTeams.length === 0"
          class="p-4 rounded-xl tx-well flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div class="space-y-0.5">
            <div class="font-bold tx-ink">No squads in this round's lobby groups yet</div>
            <p class="text-[11px] tx-muted">Seed squads into the round's groups first before assigning match slots.</p>
          </div>
          <button
            type="button"
            @click="emit('open-seeding')"
            class="px-3.5 py-2 rounded-xl tx-gold-btn-flat font-semibold cursor-pointer flex-shrink-0"
          >
            Go to Seeding Board →
          </button>
        </div>

        <div
          v-else-if="availableGroupTeams.length > 0"
          class="p-4 rounded-xl tx-well flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div>
            <div class="font-bold tx-ink">
              {{ availableGroupTeams.length }} squad(s) ready to import
            </div>
            <p class="text-[11px] tx-muted">
              Auto-assign remaining squads from {{ poolLabel }} with sequential slot numbers.
            </p>
          </div>

          <div class="flex items-center gap-2.5 flex-shrink-0">
            <label class="flex items-center gap-1.5 text-[11px] tx-muted tx-panel px-2.5 py-1.5 rounded-lg cursor-pointer select-none">
              <input v-model="shuffleImport" type="checkbox" class="rounded tx-well tx-divider text-gold-light focus:ring-0" />
              <span>Randomize</span>
            </label>

            <button
              type="button"
              @click="importAllFromGroup"
              :disabled="isImporting"
              class="px-3.5 py-2 rounded-xl tx-gold-btn-flat disabled:opacity-50 font-semibold cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="isImporting" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-download"></i>
              <span>Import All ({{ availableGroupTeams.length }})</span>
            </button>
          </div>
        </div>

        <!-- Add Single Squad Form -->
        <div v-if="availableGroupTeams.length > 0" class="p-4 rounded-xl tx-well space-y-3">
          <h4 class="font-bold tx-ink flex items-center gap-1.5">
            <i class="bi bi-plus-circle text-gold-light"></i>
            Add Individual Squad
          </h4>

          <form @submit.prevent="submitAddTeam" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
            <div class="sm:col-span-5 space-y-1">
              <label class="block text-[10px] font-bold uppercase tx-muted">Round Squad *</label>
              <select
                v-model="addForm.team_id"
                required
                class="w-full tx-panel rounded-xl px-3 py-2 tx-ink focus:outline-none focus:border-gold"
              >
                <option v-for="t in availableGroupTeams" :key="t.id" :value="t.id">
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

        <!-- Assigned Teams & Editable Slots Table -->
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

          <div v-if="editableRows.length === 0" class="py-10 text-center rounded-xl border border-dashed tx-divider tx-subtle">
            No squads assigned to this match yet. Use <strong>Import All</strong> or add squads above.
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
                    : 'tx-well tx-divider hover:border-zinc-700'
              ]"
            >
              <!-- Drag Handle + Slot Input -->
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

              <!-- Team Name -->
              <div class="sm:col-span-3 min-w-0">
                <div class="font-bold tx-ink truncate">{{ row.name }}</div>
                <div v-if="row.short_name" class="text-[10px] font-mono tx-subtle">[{{ row.short_name }}]</div>
              </div>

              <!-- Lane Input -->
              <div class="sm:col-span-3">
                <input
                  v-model="row.lane"
                  @input="hasUnsavedChanges = true"
                  type="text"
                  placeholder="Lane / drop..."
                  class="w-full tx-panel rounded-lg px-2.5 py-1.5 text-xs tx-ink placeholder-zinc-500 focus:outline-none focus:border-gold"
                />
              </div>

              <!-- Status Select -->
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

              <!-- Remove -->
              <div class="sm:col-span-1 flex justify-end">
                <button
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

      <!-- Sticky Footer Save Slots -->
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
      :default-tournament-name="tournamentName || 'Tournament Slot List'"
      :default-group-name="posterGroupLabel"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { unwrapList } from './tournamentHelpers';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  match: { type: Object, default: null },
  group: { type: Object, default: null },
  roundGroups: { type: Array, default: () => [] },
  tournamentName: { type: String, default: '' },
});

const emit = defineEmits(['close', 'open-seeding']);

const shuffleImport = ref(false);
const isImporting = ref(false);
const isSavingSlots = ref(false);
const slotsError = ref('');
const showPosterModal = ref(false);

const roundGroups = computed(() => {
  if (Array.isArray(props.roundGroups) && props.roundGroups.length > 0) {
    return props.roundGroups;
  }
  return props.group ? [props.group] : [];
});

const poolTeams = computed(() => {
  const seen = new Set();
  const teams = [];
  for (const g of roundGroups.value) {
    for (const t of unwrapList(g?.teams)) {
      const id = Number(t.id);
      if (seen.has(id)) continue;
      seen.add(id);
      teams.push(t);
    }
  }
  return teams;
});

const poolLabel = computed(() => {
  if (roundGroups.value.length <= 1) {
    return props.group?.name || 'this lobby';
  }
  return `${roundGroups.value.length} lobby groups in this round`;
});

const matchTeams = computed(() => unwrapList(props.match?.teams));

const availableGroupTeams = computed(() => {
  const assignedIds = new Set(matchTeams.value.map((t) => Number(t.id)));
  return poolTeams.value.filter((t) => !assignedIds.has(Number(t.id)));
});

const nextFreeSlot = computed(() => {
  const used = new Set(matchTeams.value.map((t) => Number(t.slot)).filter((s) => s > 0));
  let slot = 1;
  while (used.has(slot)) slot++;
  return slot;
});

const editableRows = ref([]);
const draggingIndex = ref(null);
const dragOverIndex = ref(null);
const hasUnsavedChanges = ref(false);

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
  if (props.group?.name) parts.push(props.group.name);
  if (props.match?.match_number) parts.push(`Match ${String(props.match.match_number).padStart(2, '0')}`);
  return parts.join(' - ') || 'Slot List';
});

const posterFilenamePrefix = computed(() =>
  `${props.tournamentName || 'tournament'}-${posterGroupLabel.value}-slot-list`,
);

const addForm = useForm({
  match_id: null,
  team_id: null,
  slot: 1,
  lane: '',
});

watch(
  () => [props.match, props.group],
  ([m]) => {
    slotsError.value = '';
    hasUnsavedChanges.value = false;
    draggingIndex.value = null;
    dragOverIndex.value = null;
    if (!m) {
      editableRows.value = [];
      return;
    }

    editableRows.value = matchTeams.value.map((t, idx) => ({
      team_id: t.id,
      name: t.name,
      short_name: t.short_name,
      slot: t.slot ?? idx + 1,
      lane: t.lane || '',
      status: t.status || 'confirmed',
    }));

    addForm.clearErrors();
    addForm.match_id = m.id;
    addForm.team_id = availableGroupTeams.value[0]?.id || null;
    addForm.slot = nextFreeSlot.value;
    addForm.lane = '';
  },
  { immediate: true, deep: true }
);

const resequenceSlots = () => {
  editableRows.value = editableRows.value.map((row, idx) => ({
    ...row,
    slot: idx + 1,
  }));
  hasUnsavedChanges.value = true;
};

const moveRow = (fromIndex, toIndex) => {
  if (
    fromIndex === null ||
    toIndex === null ||
    fromIndex === toIndex ||
    toIndex < 0 ||
    toIndex >= editableRows.value.length
  ) {
    return;
  }

  const copy = [...editableRows.value];
  const [moved] = copy.splice(fromIndex, 1);
  copy.splice(toIndex, 0, moved);
  editableRows.value = copy.map((row, idx) => ({
    ...row,
    slot: idx + 1,
  }));
  hasUnsavedChanges.value = true;
  slotsError.value = '';
};

const shuffleRows = () => {
  const copy = [...editableRows.value];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  editableRows.value = copy.map((row, idx) => ({
    ...row,
    slot: idx + 1,
  }));
  hasUnsavedChanges.value = true;
  slotsError.value = '';
};

const onManualSlotChange = () => {
  hasUnsavedChanges.value = true;
  editableRows.value = [...editableRows.value].sort((a, b) => Number(a.slot) - Number(b.slot));
};

const onDragStart = (event, idx) => {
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
};

const onDragOver = (idx) => {
  if (draggingIndex.value === null) return;
  dragOverIndex.value = idx;
};

const onDrop = (toIndex) => {
  if (draggingIndex.value === null) return;
  moveRow(draggingIndex.value, toIndex);
  draggingIndex.value = null;
  dragOverIndex.value = null;
};

const onDragEnd = () => {
  draggingIndex.value = null;
  dragOverIndex.value = null;
};

const importAllFromGroup = () => {
  if (!props.match) return;
  isImporting.value = true;
  router.post(
    '/organizer/matches/import-group-teams',
    { match_id: props.match.id, shuffle: shuffleImport.value },
    {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => {
        isImporting.value = false;
      },
    }
  );
};

const submitAddTeam = () => {
  addForm
    .transform((data) => ({
      ...data,
      lane: data.lane || null,
    }))
    .post('/organizer/matches/add-team', {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        addForm.lane = '';
      },
    });
};

const removeTeam = (teamId) => {
  if (!props.match) return;
  slotsError.value = '';
  router.post(
    '/organizer/matches/remove-team',
    { match_id: props.match.id, team_id: teamId },
    {
      preserveState: true,
      preserveScroll: true,
      onError: (errors) => {
        slotsError.value = Object.values(errors)[0] || 'Failed to remove squad from match.';
      },
    }
  );
};

const saveAllSlots = () => {
  if (!props.match || editableRows.value.length === 0) return;

  const slots = editableRows.value.map((r) => Number(r.slot));
  if (new Set(slots).size !== slots.length) {
    slotsError.value = 'Each squad must have a unique slot number.';
    return;
  }

  slotsError.value = '';
  isSavingSlots.value = true;

  router.post(
    '/organizer/matches/update-slots',
    {
      match_id: props.match.id,
      slots: editableRows.value.map((r) => ({
        team_id: r.team_id,
        slot: Number(r.slot),
        lane: r.lane || null,
        status: r.status || 'confirmed',
      })),
    },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        hasUnsavedChanges.value = false;
        emit('close');
      },
      onError: (errors) => {
        slotsError.value = Object.values(errors)[0] || 'Failed to update slots.';
      },
      onFinish: () => {
        isSavingSlots.value = false;
      },
    }
  );
};
</script>

