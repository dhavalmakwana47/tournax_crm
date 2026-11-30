<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm"
  >
    <div class="bg-surface border border-line rounded-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b border-line pb-4">
        <div>
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-lightning-charge-fill text-zinc-200"></i>
            Quick Generate Matches
          </h3>
          <p class="text-[11px] text-zinc-400 mt-0.5">
            Schedule multiple matches at once with rotating maps and automatic intervals.
          </p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-white">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <form @submit.prevent="submit" class="space-y-4 text-xs">
        <!-- Target Scope -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <button
            type="button"
            @click="scope = 'round'"
            :class="[
              'p-3 rounded-xl border text-left cursor-pointer transition-all',
              scope === 'round'
                ? 'border-accent bg-accent/10 text-zinc-100'
                : 'border-line bg-canvas text-zinc-400'
            ]"
          >
            <div class="font-bold">Entire Round</div>
            <div class="text-[10px] text-zinc-400">All lobbies in the selected round</div>
          </button>

          <button
            type="button"
            @click="scope = 'group'"
            :class="[
              'p-3 rounded-xl border text-left cursor-pointer transition-all',
              scope === 'group'
                ? 'border-accent bg-accent/10 text-zinc-100'
                : 'border-line bg-canvas text-zinc-400'
            ]"
          >
            <div class="font-bold">Single Lobby Group</div>
            <div class="text-[10px] text-zinc-400">Only one specific group</div>
          </button>
        </div>

        <!-- Round / Group Select -->
        <div v-if="scope === 'round'" class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Target Round</label>
          <select
            v-model="form.round_id"
            required
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent"
          >
            <option v-for="r in roundsList" :key="r.id" :value="r.id">{{ r.label }}</option>
          </select>
          <p v-if="form.errors.round_id" class="text-red-400 text-[11px]">{{ form.errors.round_id }}</p>
        </div>

        <div v-else class="space-y-1.5">
          <label class="block font-bold text-zinc-300">Target Lobby Group</label>
          <select
            v-model="form.group_id"
            required
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent"
          >
            <option v-for="g in groupsList" :key="g.id" :value="g.id">{{ g.label }}</option>
          </select>
          <p v-if="form.errors.group_id" class="text-red-400 text-[11px]">{{ form.errors.group_id }}</p>
        </div>

        <!-- Count & Interval -->
        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Matches per Lobby</label>
            <input
              v-model.number="form.count"
              type="number"
              min="1"
              max="12"
              required
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent"
            />
          </div>

          <div class="space-y-1.5">
            <label class="block font-bold text-zinc-300">Time Interval (mins)</label>
            <input
              v-model.number="form.interval_minutes"
              type="number"
              min="5"
              max="1440"
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent"
            />
          </div>
        </div>

        <!-- Start Date/Time -->
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-300">First Match Start Time (optional)</label>
          <input
            v-model="form.start_at"
            type="datetime-local"
            style="color-scheme: dark;"
            @click="openPicker($event)"
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-accent cursor-pointer"
          />
        </div>

        <!-- Map Rotation -->
        <div class="space-y-2">
          <label class="block font-bold text-zinc-300">Map Rotation (click to toggle)</label>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="m in popularMaps"
              :key="m"
              type="button"
              @click="toggleMap(m)"
              :class="[
                'px-3 py-1.5 rounded-lg border text-[11px] font-bold transition-all cursor-pointer',
                selectedMaps.includes(m)
                  ? 'bg-accent border-accent text-white'
                  : 'bg-canvas border-line text-zinc-400 hover:text-white'
              ]"
            >
              {{ m }}
            </button>
          </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-line">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 rounded-xl bg-elevated hover:bg-line text-zinc-300 font-bold cursor-pointer"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-bold cursor-pointer flex items-center gap-1.5"
          >
            <span v-if="form.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>Generate Matches</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { getGroups, getRounds, openPicker, popularMaps } from './tournamentHelpers';

const props = defineProps({
  show: { type: Boolean, default: false },
  stages: { type: Array, default: () => [] },
  initialRound: { type: Object, default: null },
  initialGroup: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const scope = ref('round');
const selectedMaps = ref(['Erangel', 'Miramar', 'Sanhok', 'Vikendi']);

const roundsList = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      list.push({ id: r.id, label: `${s.name} → ${r.name}` });
    });
  });
  return list;
});

const groupsList = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        list.push({ id: g.id, label: `${s.name} → ${r.name} → ${g.name}` });
      });
    });
  });
  return list;
});

const form = useForm({
  round_id: null,
  group_id: null,
  count: 4,
  maps: ['Erangel', 'Miramar', 'Sanhok', 'Vikendi'],
  start_at: '',
  interval_minutes: 45,
});

watch(
  () => props.show,
  (isOpen) => {
    if (!isOpen) return;
    form.clearErrors();
    scope.value = props.initialGroup ? 'group' : 'round';
    form.round_id = props.initialRound?.id || roundsList.value[0]?.id || null;
    form.group_id = props.initialGroup?.id || groupsList.value[0]?.id || null;
  }
);

const toggleMap = (mapName) => {
  if (selectedMaps.value.includes(mapName)) {
    if (selectedMaps.value.length > 1) {
      selectedMaps.value = selectedMaps.value.filter((m) => m !== mapName);
    }
  } else {
    selectedMaps.value = [...selectedMaps.value, mapName];
  }
};

const submit = () => {
  form.maps = selectedMaps.value;
  if (scope.value === 'round') {
    form.group_id = null;
  } else {
    form.round_id = null;
  }

  form
    .transform((data) => ({
      ...data,
      start_at: data.start_at || null,
    }))
    .post('/organizer/matches/generate', {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => emit('close'),
  });
};
</script>

