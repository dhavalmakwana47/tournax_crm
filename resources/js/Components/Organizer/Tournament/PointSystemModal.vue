<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm"
  >
    <div class="bg-surface border border-line rounded-2xl w-full max-w-2xl max-h-[92vh] flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-zinc-100 flex items-center gap-2">
            <i class="bi bi-award text-accent"></i>
            {{ mode === 'edit' ? 'Edit Point System' : 'Configure Point System' }}
          </h3>
          <p class="text-[11px] text-zinc-400 mt-0.5">
            Define kill multipliers and rank placement points used for match results & leaderboards.
          </p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-zinc-100 cursor-pointer">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Body -->
      <form @submit.prevent="submit" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 text-xs">
        <!-- Quick Presets (when creating or resetting) -->
        <div class="bg-canvas border border-line rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">
              Quick Esports Presets (1-Click Fill)
            </span>
            <span class="text-[10px] text-zinc-500">Click to auto-fill ranks</span>
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              v-for="preset in pointSystemPresets"
              :key="preset.key"
              type="button"
              @click="applyPreset(preset)"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer transition-colors"
            >
              {{ preset.label }}
            </button>

            <button
              v-for="def in defaultPointSystems"
              :key="`def-${def.id}`"
              type="button"
              @click="applyPreset(def)"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-accent/40 text-zinc-200 text-[11px] font-semibold cursor-pointer transition-colors"
            >
              Default: {{ def.name }}
            </button>
          </div>
        </div>

        <!-- Target Group or Round (Create mode only) -->
        <div v-if="mode === 'create'" class="space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <button
              type="button"
              @click="scope = 'group'"
              :class="[
                'p-3 rounded-xl border text-left cursor-pointer transition-colors',
                scope === 'group'
                  ? 'border-accent bg-accent/10 text-zinc-100'
                  : 'border-line bg-canvas text-zinc-400 hover:text-zinc-200'
              ]"
            >
              <div class="font-bold">Single Lobby Group</div>
              <div class="text-[10px] text-zinc-400">Apply to one specific group</div>
            </button>

            <button
              type="button"
              @click="scope = 'round'"
              :class="[
                'p-3 rounded-xl border text-left cursor-pointer transition-colors',
                scope === 'round'
                  ? 'border-accent bg-accent/10 text-zinc-100'
                  : 'border-line bg-canvas text-zinc-400 hover:text-zinc-200'
              ]"
            >
              <div class="font-bold">All Lobbies in Round</div>
              <div class="text-[10px] text-zinc-400">Apply to every group in a round</div>
            </button>
          </div>

          <div v-if="scope === 'group'" class="space-y-1.5">
            <label class="block font-semibold text-zinc-300">Target Lobby Group *</label>
            <select
              v-model="form.group_id"
              required
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
            >
              <option v-for="g in groupsList" :key="g.id" :value="g.id">{{ g.label }}</option>
            </select>
            <p v-if="form.errors.group_id" class="text-red-400 text-[11px]">{{ form.errors.group_id }}</p>
          </div>

          <div v-else class="space-y-1.5">
            <label class="block font-semibold text-zinc-300">Target Round *</label>
            <select
              v-model="form.round_id"
              required
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
            >
              <option v-for="r in roundsList" :key="r.id" :value="r.id">{{ r.label }}</option>
            </select>
            <p v-if="form.errors.round_id" class="text-red-400 text-[11px]">{{ form.errors.round_id }}</p>
          </div>
        </div>

        <!-- Name & Kill Point -->
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
          <div class="sm:col-span-8 space-y-1.5">
            <label class="block font-semibold text-zinc-300">Scoring Rule Name *</label>
            <input
              v-model="form.name"
              type="text"
              required
              placeholder="e.g. BGMI 10-Point System"
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
            <p v-if="form.errors.name" class="text-red-400 text-[11px]">{{ form.errors.name }}</p>
          </div>

          <div class="sm:col-span-4 space-y-1.5">
            <label class="block font-semibold text-zinc-300">Points / Kill *</label>
            <input
              v-model.number="form.kill_point"
              type="number"
              step="1"
              min="0"
              max="100"
              required
              @input="form.kill_point = toWholeNumber($event.target.value)"
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-zinc-100 focus:outline-none focus:border-accent"
            />
            <p v-if="form.errors.kill_point" class="text-red-400 text-[11px]">{{ form.errors.kill_point }}</p>
          </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
          <label class="block font-semibold text-zinc-300">Description (optional)</label>
          <input
            v-model="form.description"
            type="text"
            placeholder="e.g. Standard qualifier scoring with 1 pt per elimination"
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
          />
        </div>

        <!-- Placement Points Grid -->
        <div class="bg-canvas border border-line rounded-xl p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="text-xs font-bold text-zinc-200">Placement Points Table</h4>
              <p class="text-[11px] text-zinc-500">Set points awarded for each finishing rank (#1, #2, #3...).</p>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                type="button"
                @click="addRank(1)"
                class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              >
                + Add Rank
              </button>
              <button
                type="button"
                @click="addRank(4)"
                class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              >
                + 4 Ranks
              </button>
            </div>
          </div>

          <p v-if="form.errors.rules" class="text-red-400 text-[11px]">{{ form.errors.rules }}</p>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div
              v-for="(rule, idx) in form.rules"
              :key="idx"
              class="p-2.5 rounded-xl bg-surface border border-line flex items-center justify-between gap-2"
            >
              <div class="flex items-center gap-2 min-w-0 flex-1">
                <span class="w-7 h-7 rounded-lg bg-elevated border border-line text-[11px] font-mono font-bold text-zinc-300 flex items-center justify-center flex-shrink-0">
                  #{{ rule.placement }}
                </span>
                <input
                  v-model.number="rule.placement_points"
                  type="number"
                  step="1"
                  min="0"
                  max="1000"
                  required
                  @input="rule.placement_points = toWholeNumber($event.target.value)"
                  class="w-full bg-canvas border border-line rounded-lg px-2 py-1 text-xs font-semibold text-zinc-100 focus:outline-none focus:border-accent"
                  aria-label="Placement points"
                />
              </div>

              <button
                v-if="form.rules.length > 1"
                type="button"
                @click="removeRank(idx)"
                class="text-zinc-500 hover:text-red-400 p-0.5 cursor-pointer"
                title="Remove rank"
              >
                <i class="bi bi-x text-sm"></i>
              </button>
            </div>
          </div>

          <!-- Live Example Preview -->
          <div class="pt-2 border-t border-line flex flex-wrap items-center justify-between gap-2 text-[11px] text-zinc-400">
            <span>
              Example (#1 + 5 kills):
              <strong class="text-zinc-100">
                {{ exampleScore }} pts
              </strong>
              ({{ firstPlacePoints }} placement + {{ 5 * (Number(form.kill_point) || 0) }} kills)
            </span>
            <span class="font-mono text-zinc-500">Code: {{ generatedCode }}</span>
          </div>
        </div>

        <!-- Footer Actions -->
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-line">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-300 font-semibold cursor-pointer"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="form.processing"
            class="px-5 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-semibold cursor-pointer flex items-center gap-1.5"
          >
            <span v-if="form.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>{{ mode === 'edit' ? 'Save Changes' : 'Save Point System' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { getGroups, getRounds, pointSystemPresets, unwrapList } from './tournamentHelpers';

const props = defineProps({
  show: { type: Boolean, default: false },
  mode: { type: String, default: 'create' }, // 'create' | 'edit'
  stages: { type: Array, default: () => [] },
  defaultPointSystems: { type: Array, default: () => [] },
  initialGroup: { type: Object, default: null },
  initialRound: { type: Object, default: null },
  pointSystem: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const scope = ref('group');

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
  point_system_id: null,
  group_id: null,
  round_id: null,
  name: '',
  code: '',
  kill_point: 1,
  description: '',
  status: true,
  rules: [],
});

const applyPreset = (preset) => {
  form.name = preset.name || form.name;
  form.kill_point = Number(preset.kill_point ?? 1);
  form.description = preset.description || form.description;
  const presetRules = unwrapList(preset.rules);
  if (presetRules.length > 0) {
    form.rules = presetRules
      .map((r) => ({
        placement: Number(r.placement),
        placement_points: Number(r.placement_points),
      }))
      .sort((a, b) => a.placement - b.placement);
  }
};

watch(
  () => [props.show, props.mode, props.pointSystem, props.initialGroup, props.initialRound],
  ([isOpen]) => {
    if (!isOpen) return;
    form.clearErrors();

    if (props.mode === 'edit' && props.pointSystem) {
      scope.value = 'group';
      const existingRules = unwrapList(props.pointSystem.rules)
        .map((r) => ({
          placement: Number(r.placement),
          placement_points: Number(r.placement_points),
        }))
        .sort((a, b) => a.placement - b.placement);

      form.point_system_id = props.pointSystem.id;
      form.group_id = props.pointSystem.group_id;
      form.round_id = null;
      form.name = props.pointSystem.name || '';
      form.code = props.pointSystem.code || '';
      form.kill_point = Number(props.pointSystem.kill_point ?? 1);
      form.description = props.pointSystem.description || '';
      form.status = true;
      form.rules = existingRules.length > 0 ? existingRules : [{ placement: 1, placement_points: 10 }];
      return;
    }

    scope.value = props.initialGroup ? 'group' : props.initialRound ? 'round' : 'group';
    form.point_system_id = null;
    form.group_id = props.initialGroup?.id || groupsList.value[0]?.id || null;
    form.round_id = props.initialRound?.id || roundsList.value[0]?.id || null;
    form.status = true;
    form.description = '';
    applyPreset(pointSystemPresets[0]);
  },
  { immediate: true }
);

const generatedCode = computed(() => {
  if (props.mode === 'edit' && form.code) return form.code;
  return (form.name || 'custom_points')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '')
    .slice(0, 50) || 'custom_points';
});

const firstPlacePoints = computed(() => {
  const first = form.rules.find((r) => Number(r.placement) === 1);
  return Number(first?.placement_points || 0);
});

const exampleScore = computed(() => firstPlacePoints.value + 5 * (Number(form.kill_point) || 0));

const addRank = (count = 1) => {
  for (let i = 0; i < count; i++) {
    const nextPlacement = form.rules.length
      ? Math.max(...form.rules.map((r) => Number(r.placement) || 0)) + 1
      : 1;
    form.rules.push({ placement: nextPlacement, placement_points: 0 });
  }
};

const removeRank = (idx) => {
  form.rules.splice(idx, 1);
};

const toWholeNumber = (val) => {
  const n = parseInt(val, 10);
  return isNaN(n) ? 0 : Math.max(0, n);
};

const submit = () => {
  form.code = generatedCode.value;

  const opts = {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => emit('close'),
  };

  if (props.mode === 'edit') {
    form.put('/organizer/point-systems', opts);
    return;
  }

  if (scope.value === 'group') {
    form.round_id = null;
  } else {
    form.group_id = null;
  }

  form.post('/organizer/point-systems', opts);
};
</script>

