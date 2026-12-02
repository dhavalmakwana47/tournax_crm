<template>
  <!-- STAGE MODAL -->
  <div v-if="modalType === 'stage'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm">
    <div class="bg-surface border border-line rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b border-line pb-4">
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-diagram-3 text-zinc-300"></i>
          {{ mode === 'create' ? 'Add Tournament Stage' : 'Edit Stage' }}
        </h3>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-white"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitStage" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Stage Name <span class="text-red-400">*</span></label>
          <input v-model="stageForm.name" type="text" required class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent" />
          <p v-if="stageForm.errors.name" class="text-red-400 text-[11px]">{{ stageForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Stage Type</label>
            <select v-model="stageForm.stage_type" class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent">
              <option v-for="t in stageTypeOptions" :key="t.value" :value="t.value">{{ t.label }}</option>
            </select>
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Order</label>
            <input v-model.number="stageForm.order" type="number" min="1" required class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Status</label>
          <select v-model="stageForm.status" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent">
            <option v-for="s in stageStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-line">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl bg-elevated text-zinc-300 font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="stageForm.processing" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Stage' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ROUND MODAL -->
  <div v-else-if="modalType === 'round'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm">
    <div class="bg-surface border border-line rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b border-line pb-4">
        <div>
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-layers text-zinc-200"></i>
            {{ mode === 'create' ? 'Add Round' : 'Edit Round' }}
          </h3>
          <p class="text-[11px] text-zinc-400">Stage: <strong class="text-zinc-200">{{ context?.stage?.name }}</strong></p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-white"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitRound" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Round Name <span class="text-red-400">*</span></label>
          <input v-model="roundForm.name" type="text" required class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent" />
          <p v-if="roundForm.errors.name" class="text-red-400 text-[11px]">{{ roundForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Round #</label>
            <input v-model.number="roundForm.round_number" type="number" min="1" required class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent" />
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Lobby Groups Count</label>
            <input v-model.number="roundForm.number_of_groups" type="number" min="1" max="26" required class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Status</label>
          <select v-model="roundForm.status" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent">
            <option v-for="s in roundStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-line">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl bg-elevated text-zinc-300 font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="roundForm.processing" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Round' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- GROUP MODAL -->
  <div v-else-if="modalType === 'group'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm">
    <div class="bg-surface border border-line rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b border-line pb-4">
        <div>
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-collection text-zinc-200"></i>
            {{ mode === 'create' ? 'Add Lobby Group' : 'Edit Lobby Group' }}
          </h3>
          <p class="text-[11px] text-zinc-400">Round: <strong class="text-zinc-200">{{ context?.round?.name }}</strong></p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-white"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitGroup" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Group Name <span class="text-red-400">*</span></label>
          <input v-model="groupForm.name" type="text" required class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent" />
          <p v-if="groupForm.errors.name" class="text-red-400 text-[11px]">{{ groupForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Display Order</label>
            <input v-model.number="groupForm.display_order" type="number" min="1" required class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent" />
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Status</label>
            <select v-model="groupForm.status" class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent">
              <option v-for="s in groupStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-line">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl bg-elevated text-zinc-300 font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="groupForm.processing" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Group' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MATCH MODAL -->
  <div v-else-if="modalType === 'match'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm">
    <div class="bg-surface border border-line rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b border-line pb-4">
        <div>
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-controller text-zinc-200"></i>
            {{ mode === 'create' ? 'Schedule Match' : 'Edit Match' }}
          </h3>
          <p class="text-[11px] text-zinc-400">
            Lobby: <strong class="text-zinc-200">{{ selectedGroupOption?.label || context?.group?.name }}</strong>
          </p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-white"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitMatch" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">
            Lobby Group <span v-if="mode === 'create'" class="text-red-400">*</span>
          </label>
          <select
            v-if="mode === 'create'"
            v-model.number="matchForm.group_id"
            required
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent"
          >
            <option v-for="opt in allGroupOptions" :key="opt.id" :value="opt.id">
              {{ opt.label }}
            </option>
          </select>
          <div
            v-else
            class="w-full bg-canvas/70 border border-line rounded-xl px-3.5 py-2.5 text-zinc-400 cursor-not-allowed"
          >
            {{ selectedGroupOption?.label || context?.group?.name }}
          </div>
          <p v-if="matchForm.errors.group_id" class="text-red-400 text-[11px]">{{ matchForm.errors.group_id }}</p>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div class="space-y-1.5 col-span-1">
            <label class="block font-bold text-zinc-300">Match # <span class="text-red-400">*</span></label>
            <input v-model.number="matchForm.match_number" type="number" min="1" max="99" required class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-accent" />
            <p v-if="matchForm.errors.match_number" class="text-red-400 text-[11px]">{{ matchForm.errors.match_number }}</p>
          </div>
          <div class="space-y-1.5 col-span-2">
            <label class="block font-bold text-zinc-300">Match Name</label>
            <input v-model="matchForm.name" type="text" placeholder="e.g. Match 1" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Map / Arena</label>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 mb-1.5">
            <button
              v-for="mapName in popularMaps"
              :key="mapName"
              type="button"
              @click="matchForm.map = mapName"
              :class="[
                'py-1 px-1.5 text-[10px] font-bold rounded-lg border cursor-pointer',
                matchForm.map === mapName ? 'bg-accent border-accent text-white' : 'bg-canvas border-line text-zinc-400 hover:text-white'
              ]"
            >
              {{ mapName }}
            </button>
          </div>
          <input v-model="matchForm.map" type="text" placeholder="Custom map name" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2 text-white text-[11px]" />
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Scheduled Date & Time</label>
          <input v-model="matchForm.scheduled_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white cursor-pointer" />
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Match Status</label>
          <select v-model="matchForm.status" class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white">
            <option v-for="st in matchStatusOptions" :key="st.value" :value="st.value">{{ st.label }}</option>
          </select>
        </div>

        <div class="p-3.5 rounded-xl bg-canvas border border-line space-y-3">
          <div class="flex items-center justify-between gap-2">
            <span class="font-bold text-zinc-200 flex items-center gap-1.5">
              <i class="bi bi-key-fill text-amber-400"></i>
              Lobby Room Credentials
            </span>
            <span class="text-[10px] text-zinc-500">Shown only to slotted/checked-in squads when published</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label class="block text-[11px] font-semibold text-zinc-400">Custom Room ID</label>
              <input
                v-model="matchForm.room_id"
                type="text"
                maxlength="64"
                placeholder="e.g. 4829104"
                class="w-full bg-surface border border-line rounded-xl px-3 py-2 font-mono text-white placeholder-zinc-600 focus:outline-none focus:border-accent"
              />
            </div>

            <div class="space-y-1">
              <label class="block text-[11px] font-semibold text-zinc-400">Room Password</label>
              <input
                v-model="matchForm.room_password"
                type="text"
                maxlength="64"
                placeholder="e.g. TX99"
                class="w-full bg-surface border border-line rounded-xl px-3 py-2 font-mono text-white placeholder-zinc-600 focus:outline-none focus:border-accent"
              />
            </div>
          </div>

          <label class="inline-flex items-center gap-2 text-[11px] text-zinc-300 cursor-pointer">
            <input v-model="matchForm.publish_room" type="checkbox" class="rounded bg-surface border-line text-accent" />
            <span>Publish room ID &amp; password to eligible slotted squads</span>
          </label>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-line">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl bg-elevated text-zinc-300 font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="matchForm.processing" class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold cursor-pointer">
            {{ mode === 'create' ? 'Schedule Match' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
  defaultMatchStatuses,
  defaultStageTypes,
  defaultStatuses,
  getGroups,
  getMatches,
  getRounds,
  openPicker,
  popularMaps,
  toDatetimeLocal,
} from './tournamentHelpers';

const props = defineProps({
  modalType: { type: String, default: null }, // 'stage' | 'round' | 'group' | 'match' | null
  mode: { type: String, default: 'create' },
  context: { type: Object, default: () => ({}) },
  tournamentId: { type: Number, required: true },
  stages: { type: Array, default: () => [] },
  metadata: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['close']);

const stageTypeOptions = computed(() => props.metadata?.stage_types?.length ? props.metadata.stage_types : defaultStageTypes);
const stageStatusOptions = computed(() => props.metadata?.stage_statuses?.length ? props.metadata.stage_statuses : defaultStatuses);
const roundStatusOptions = computed(() => props.metadata?.round_statuses?.length ? props.metadata.round_statuses : defaultStatuses);
const groupStatusOptions = computed(() => props.metadata?.group_statuses?.length ? props.metadata.group_statuses : defaultStatuses);
const matchStatusOptions = computed(() => props.metadata?.match_statuses?.length ? props.metadata.match_statuses : defaultMatchStatuses);

const stageForm = useForm({ tournament_id: null, stage_id: null, name: '', stage_type: 'qualifier', order: 1, status: 'pending' });
const roundForm = useForm({ stage_id: null, round_id: null, name: '', round_number: 1, number_of_groups: 1, status: 'pending' });
const groupForm = useForm({ round_id: null, group_id: null, name: '', display_order: 1, status: 'pending' });
const matchForm = useForm({ group_id: null, match_id: null, match_number: 1, name: '', map: 'Erangel', scheduled_at: '', status: 'scheduled', room_id: '', room_password: '', publish_room: false });

const allGroupOptions = computed(() => {
  const options = [];
  for (const s of props.stages || []) {
    for (const r of getRounds(s)) {
      for (const g of getGroups(r)) {
        options.push({
          id: Number(g.id),
          label: `${s.name} → ${r.name} → ${g.name}`,
          group: g,
        });
      }
    }
  }
  return options;
});

const selectedGroupOption = computed(() =>
  allGroupOptions.value.find((opt) => opt.id === Number(matchForm.group_id)) || null,
);

const nextMatchNumberForGroup = (group) => {
  const matches = getMatches(group);
  return matches.length ? Math.max(...matches.map((m) => Number(m.match_number) || 0)) + 1 : 1;
};

watch(
  () => matchForm.group_id,
  (newGroupId, oldGroupId) => {
    if (props.modalType !== 'match' || props.mode !== 'create' || !newGroupId || newGroupId === oldGroupId) {
      return;
    }
    const targetOption = allGroupOptions.value.find((opt) => opt.id === Number(newGroupId));
    if (!targetOption) return;
    const nextNum = nextMatchNumberForGroup(targetOption.group);
    matchForm.match_number = nextNum;
    if (!matchForm.name || /^Match \d+$/.test(matchForm.name.trim())) {
      matchForm.name = `Match ${nextNum}`;
    }
  },
);

watch(
  () => [props.modalType, props.mode, props.context],
  ([type, mode, ctx]) => {
    if (!type) return;

    if (type === 'stage') {
      stageForm.clearErrors();
      if (mode === 'edit' && ctx?.stage) {
        Object.assign(stageForm, {
          tournament_id: props.tournamentId,
          stage_id: ctx.stage.id,
          name: ctx.stage.name,
          stage_type: ctx.stage.stage_type,
          order: ctx.stage.order,
          status: ctx.stage.status,
        });
      } else {
        const nextOrder = props.stages.length ? Math.max(...props.stages.map((s) => Number(s.order) || 0)) + 1 : 1;
        Object.assign(stageForm, {
          tournament_id: props.tournamentId,
          stage_id: null,
          name: `Stage ${nextOrder}`,
          stage_type: 'qualifier',
          order: nextOrder,
          status: 'pending',
        });
      }
    } else if (type === 'round') {
      roundForm.clearErrors();
      const stage = ctx?.stage;
      if (mode === 'edit' && ctx?.round) {
        Object.assign(roundForm, {
          stage_id: stage?.id,
          round_id: ctx.round.id,
          name: ctx.round.name,
          round_number: ctx.round.round_number,
          number_of_groups: ctx.round.number_of_groups,
          status: ctx.round.status,
        });
      } else {
        const rounds = getRounds(stage);
        const nextNum = rounds.length ? Math.max(...rounds.map((r) => Number(r.round_number) || 0)) + 1 : 1;
        Object.assign(roundForm, {
          stage_id: stage?.id,
          round_id: null,
          name: `Round ${nextNum}`,
          round_number: nextNum,
          number_of_groups: 2,
          status: 'pending',
        });
      }
    } else if (type === 'group') {
      groupForm.clearErrors();
      const round = ctx?.round;
      if (mode === 'edit' && ctx?.group) {
        Object.assign(groupForm, {
          round_id: round?.id,
          group_id: ctx.group.id,
          name: ctx.group.name,
          display_order: ctx.group.display_order,
          status: ctx.group.status,
        });
      } else {
        const groups = getGroups(round);
        const nextOrder = groups.length ? Math.max(...groups.map((g) => Number(g.display_order) || 0)) + 1 : 1;
        const letter = String.fromCharCode(64 + nextOrder);
        Object.assign(groupForm, {
          round_id: round?.id,
          group_id: null,
          name: `Group ${nextOrder <= 26 ? letter : nextOrder}`,
          display_order: nextOrder,
          status: 'pending',
        });
      }
    } else if (type === 'match') {
      matchForm.clearErrors();
      const fallbackGroup = allGroupOptions.value[0]?.group || null;
      const group = ctx?.group || fallbackGroup;
      if (mode === 'edit' && ctx?.match) {
        Object.assign(matchForm, {
          group_id: group?.id ? Number(group.id) : null,
          match_id: ctx.match.id,
          match_number: ctx.match.match_number,
          name: ctx.match.name || '',
          map: ctx.match.map || 'Erangel',
          scheduled_at: toDatetimeLocal(ctx.match.scheduled_at),
          status: ctx.match.status,
          room_id: ctx.match.room_id || '',
          room_password: ctx.match.room_password || '',
          publish_room: Boolean(ctx.match.room_published_at),
        });
      } else {
        const nextNum = nextMatchNumberForGroup(group);
        Object.assign(matchForm, {
          group_id: group?.id ? Number(group.id) : null,
          match_id: null,
          match_number: nextNum,
          name: `Match ${nextNum}`,
          map: 'Erangel',
          scheduled_at: '',
          status: 'scheduled',
          room_id: '',
          room_password: '',
          publish_room: false,
        });
      }
    }
  },
  { immediate: true }
);

const submitStage = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  if (props.mode === 'create') stageForm.post('/organizer/stages', opts);
  else stageForm.put('/organizer/stages', opts);
};

const submitRound = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  if (props.mode === 'create') roundForm.post('/organizer/rounds', opts);
  else roundForm.put('/organizer/rounds', opts);
};

const submitGroup = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  if (props.mode === 'create') groupForm.post('/organizer/groups', opts);
  else groupForm.put('/organizer/groups', opts);
};

const submitMatch = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  const runner = matchForm.transform((data) => ({
    ...data,
    name: data.name || null,
    map: data.map || null,
    room_id: data.room_id || null,
    room_password: data.room_password || null,
    publish_room: Boolean(data.publish_room),
    scheduled_at: data.scheduled_at || null,
  }));
  if (props.mode === 'create') runner.post('/organizer/matches', opts);
  else runner.put('/organizer/matches', opts);
};
</script>

