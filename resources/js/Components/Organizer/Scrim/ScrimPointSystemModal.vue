<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-canvas/80 backdrop-blur-sm"
  >
    <div class="bg-surface border border-line rounded-2xl w-full max-w-2xl max-h-[92vh] flex flex-col shadow-lg">
      <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-zinc-100 flex items-center gap-2">
            <i class="bi bi-award text-accent"></i>
            {{ mode === 'edit' ? 'Edit Point System' : 'Customize Point System' }}
          </h3>
          <p class="text-[11px] text-zinc-400 mt-0.5">
            Set kill points and placement scores for this scrim{{ assignTo === 'session' ? ' session' : ' series' }}.
          </p>
        </div>
        <button type="button" @click="emit('close')" class="text-zinc-400 hover:text-zinc-100 cursor-pointer">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <form @submit.prevent="submit" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 text-xs">
        <div class="bg-canvas border border-line rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">
              Quick presets
            </span>
            <span class="text-[10px] text-zinc-500">Click to auto-fill</span>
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
              {{ def.name }}
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
          <div class="sm:col-span-8 space-y-1.5">
            <label class="block font-semibold text-zinc-300">Scoring rule name *</label>
            <input
              v-model="form.name"
              type="text"
              required
              placeholder="e.g. Evening Scrim Custom"
              class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
            <p v-if="form.errors.name" class="text-red-400 text-[11px]">{{ form.errors.name }}</p>
          </div>
          <div class="sm:col-span-4 space-y-1.5">
            <label class="block font-semibold text-zinc-300">Points / kill *</label>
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

        <div class="space-y-1.5">
          <label class="block font-semibold text-zinc-300">Description (optional)</label>
          <input
            v-model="form.description"
            type="text"
            placeholder="e.g. Custom evening lobby scoring"
            class="w-full bg-canvas border border-line rounded-xl px-3.5 py-2 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
          />
        </div>

        <div class="bg-canvas border border-line rounded-xl p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="text-xs font-bold text-zinc-200">Placement points</h4>
              <p class="text-[11px] text-zinc-500">Points for each finishing rank.</p>
            </div>
            <div class="flex items-center gap-1.5">
              <button
                type="button"
                @click="addRank(1)"
                class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              >
                + Add rank
              </button>
              <button
                type="button"
                @click="addRank(4)"
                class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              >
                + 4 ranks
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
                />
              </div>
              <button
                v-if="form.rules.length > 1"
                type="button"
                @click="removeRank(idx)"
                class="text-zinc-500 hover:text-red-400 p-0.5 cursor-pointer"
              >
                <i class="bi bi-x text-sm"></i>
              </button>
            </div>
          </div>

          <div class="pt-2 border-t border-line text-[11px] text-zinc-400">
            Example (#1 + 5 kills):
            <strong class="text-zinc-100">{{ exampleScore }} pts</strong>
            ({{ firstPlacePoints }} placement + {{ 5 * (Number(form.kill_point) || 0) }} kills)
          </div>
        </div>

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
            <span>{{ mode === 'edit' ? 'Save changes' : 'Save custom system' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { pointSystemPresets } from '@/Components/Organizer/Tournament/tournamentHelpers';

const props = defineProps({
  show: { type: Boolean, default: false },
  mode: { type: String, default: 'create' },
  seriesId: { type: [Number, String], required: true },
  assignTo: { type: String, default: 'series' },
  sessionId: { type: [Number, String], default: null },
  pointSystem: { type: Object, default: null },
  defaultPointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({
  point_system_id: null,
  name: '',
  code: '',
  kill_point: 1,
  description: '',
  rules: [],
  assign_to: 'series',
  session_id: null,
});

function unwrapRules(rules) {
  if (!rules) return [];
  if (Array.isArray(rules)) return rules;
  if (Array.isArray(rules.data)) return rules.data;
  return Object.values(rules);
}

function applyPreset(preset) {
  form.name = preset.name || form.name;
  form.kill_point = Number(preset.kill_point ?? 1);
  form.description = preset.description || form.description || '';
  const presetRules = unwrapRules(preset.rules);
  if (presetRules.length > 0) {
    form.rules = presetRules
      .map((r) => ({
        placement: Number(r.placement),
        placement_points: Number(r.placement_points),
      }))
      .sort((a, b) => a.placement - b.placement);
  }
}

watch(
  () => [props.show, props.mode, props.pointSystem, props.assignTo, props.sessionId],
  ([isOpen]) => {
    if (!isOpen) return;
    form.clearErrors();
    form.assign_to = props.assignTo || 'series';
    form.session_id = props.sessionId || null;

    if (props.mode === 'edit' && props.pointSystem) {
      const existingRules = unwrapRules(props.pointSystem.rules)
        .map((r) => ({
          placement: Number(r.placement),
          placement_points: Number(r.placement_points),
        }))
        .sort((a, b) => a.placement - b.placement);

      form.point_system_id = props.pointSystem.id;
      form.name = props.pointSystem.name || '';
      form.code = props.pointSystem.code || '';
      form.kill_point = Number(props.pointSystem.kill_point ?? 1);
      form.description = props.pointSystem.description || '';
      form.rules = existingRules.length > 0 ? existingRules : [{ placement: 1, placement_points: 10 }];
      return;
    }

    form.point_system_id = null;
    form.code = '';
    if (props.pointSystem) {
      applyPreset(props.pointSystem);
      if (props.pointSystem.name && !String(props.pointSystem.name).includes('(Custom)')) {
        form.name = `${props.pointSystem.name} (Custom)`;
      }
    } else {
      applyPreset(pointSystemPresets[0]);
    }
  },
  { immediate: true },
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

function addRank(count = 1) {
  for (let i = 0; i < count; i++) {
    const nextPlacement = form.rules.length
      ? Math.max(...form.rules.map((r) => Number(r.placement) || 0)) + 1
      : 1;
    form.rules.push({ placement: nextPlacement, placement_points: 0 });
  }
}

function removeRank(idx) {
  form.rules.splice(idx, 1);
}

function toWholeNumber(val) {
  const n = parseInt(val, 10);
  return Number.isNaN(n) ? 0 : Math.max(0, n);
}

function submit() {
  form.code = generatedCode.value;
  const opts = {
    preserveScroll: true,
    onSuccess: () => emit('close'),
  };

  if (props.mode === 'edit') {
    form.put(`/organizer/scrims/${props.seriesId}/point-systems`, opts);
    return;
  }

  form.post(`/organizer/scrims/${props.seriesId}/point-systems`, opts);
}
</script>
