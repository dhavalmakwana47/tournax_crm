<template>
  <div class="space-y-6">
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1">
        <h3 class="text-base font-bold text-zinc-100 flex items-center gap-2">
          <i class="bi bi-award text-accent"></i>
          Scoring & Point Systems
        </h3>
        <p class="text-xs text-zinc-400 max-w-2xl leading-relaxed">
          Configure kill points and placement rules for this scrim series. Set a series default, create custom systems, and override per session when needed.
        </p>
      </div>

      <button
        type="button"
        @click="emit('create-point-system', { assignTo: 'series' })"
        class="bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer self-start md:self-auto"
      >
        <i class="bi bi-plus-lg"></i>
        <span>Create Custom System</span>
      </button>
    </div>

    <!-- Templates -->
    <div class="bg-surface border border-line rounded-2xl p-5 space-y-3">
      <div class="flex items-center justify-between gap-3">
        <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-2">
          <i class="bi bi-globe"></i>
          Templates
        </h4>
        <span class="text-[11px] text-zinc-500">Use as starting point — customize to edit</span>
      </div>

      <div v-if="templates.length === 0" class="p-3.5 rounded-xl bg-canvas border border-line text-xs text-zinc-400">
        No global templates yet. Create a custom system above.
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div
          v-for="ps in templates"
          :key="ps.id"
          class="p-4 rounded-xl bg-canvas border border-line space-y-2.5"
        >
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-zinc-100">{{ ps.name }}</span>
                <span
                  v-if="ps.is_default"
                  class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300"
                >
                  Global default
                </span>
                <span
                  v-if="isSeriesDefault(ps)"
                  class="text-[10px] font-semibold px-2 py-0.5 rounded bg-accent/15 border border-accent/40 text-accent"
                >
                  Series default
                </span>
              </div>
              <p class="text-[11px] text-zinc-400 mt-0.5">
                {{ ps.kill_point }} pt / kill · {{ rulesOf(ps).length }} ranks
              </p>
            </div>
            <div class="flex gap-1.5 shrink-0">
              <button
                v-if="!isSeriesDefault(ps)"
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
                @click="emit('set-series-default', ps.id)"
              >
                Use as default
              </button>
              <button
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
                @click="emit('create-point-system', { pointSystem: ps, assignTo: 'series' })"
              >
                Customize
              </button>
            </div>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="r in rulesOf(ps).slice(0, 8)"
              :key="r.id || r.placement"
              class="text-[10px] px-2 py-0.5 rounded bg-surface border border-line text-zinc-300 font-mono"
            >
              #{{ r.placement }}: {{ r.placement_points }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Series default -->
    <div class="bg-surface border border-line rounded-2xl p-5 space-y-3">
      <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-2">
        <i class="bi bi-star"></i>
        Series default
      </h4>
      <p class="text-xs text-zinc-500">
        Used by all sessions unless a session override is set.
      </p>

      <div
        v-if="seriesDefault"
        class="p-4 rounded-xl bg-canvas border border-line space-y-3"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-sm font-bold text-zinc-100">{{ seriesDefault.name }}</span>
              <span
                v-if="seriesDefault.is_custom"
                class="text-[10px] font-semibold px-2 py-0.5 rounded bg-accent/15 border border-accent/40 text-accent"
              >
                Custom
              </span>
            </div>
            <p class="text-[11px] text-zinc-400 mt-0.5">
              <strong class="text-zinc-200">{{ seriesDefault.kill_point }}</strong> pt / kill
              <span v-if="seriesDefault.description"> · {{ seriesDefault.description }}</span>
            </p>
          </div>
          <div class="flex gap-1.5 shrink-0">
            <button
              v-if="seriesDefault.is_custom"
              type="button"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer flex items-center gap-1.5"
              @click="emit('edit-point-system', seriesDefault)"
            >
              <i class="bi bi-pencil text-[10px]"></i>
              Modify
            </button>
            <button
              v-else
              type="button"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
              @click="emit('create-point-system', { pointSystem: seriesDefault, assignTo: 'series' })"
            >
              Customize copy
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-400 text-[11px] font-semibold cursor-pointer"
              @click="emit('set-series-default', null)"
            >
              Clear
            </button>
          </div>
        </div>
        <div class="flex flex-wrap gap-1.5">
          <span
            v-for="r in rulesOf(seriesDefault)"
            :key="r.id || r.placement"
            class="text-[10px] px-2 py-0.5 rounded bg-surface border border-line text-zinc-300 font-mono"
          >
            #{{ r.placement }}: {{ r.placement_points }}
          </span>
        </div>
      </div>

      <div v-else class="p-4 rounded-xl bg-canvas border border-dashed border-line text-xs text-zinc-400 flex flex-wrap items-center justify-between gap-3">
        <span>No series default — sessions use the global default template.</span>
        <button
          type="button"
          class="text-accent hover:underline font-semibold cursor-pointer"
          @click="emit('create-point-system', { assignTo: 'series' })"
        >
          Configure now →
        </button>
      </div>
    </div>

    <!-- Custom systems -->
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
        <div>
          <h4 class="text-sm font-bold text-zinc-100">Custom systems for this series</h4>
          <p class="text-xs text-zinc-400">Editable scoring rules owned by this scrim series.</p>
        </div>
        <button
          type="button"
          class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-200 text-xs font-semibold cursor-pointer"
          @click="emit('create-point-system', { assignTo: 'series' })"
        >
          + New custom
        </button>
      </div>

      <div v-if="customSystems.length === 0" class="p-8 text-center text-xs text-zinc-500">
        No custom systems yet. Create one or customize a template.
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div
          v-for="ps in customSystems"
          :key="ps.id"
          class="p-4 rounded-2xl bg-canvas border border-line space-y-3"
        >
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-bold text-zinc-100">{{ ps.name }}</span>
                <span
                  v-if="isSeriesDefault(ps)"
                  class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300"
                >
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                  Series default
                </span>
              </div>
              <p class="text-[11px] text-zinc-400 mt-0.5">
                <strong class="text-zinc-200">{{ ps.kill_point }}</strong> pt / kill
                <span v-if="ps.description"> · {{ ps.description }}</span>
              </p>
            </div>
            <div class="flex gap-1.5 shrink-0">
              <button
                v-if="!isSeriesDefault(ps)"
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
                @click="emit('set-series-default', ps.id)"
              >
                Set default
              </button>
              <button
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer flex items-center gap-1.5"
                @click="emit('edit-point-system', ps)"
              >
                <i class="bi bi-pencil text-[10px]"></i>
                Modify
              </button>
            </div>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="r in rulesOf(ps)"
              :key="r.id || r.placement"
              class="text-[10px] px-2 py-0.5 rounded bg-surface border border-line text-zinc-300 font-mono"
            >
              #{{ r.placement }}: {{ r.placement_points }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Session overrides (current date) -->
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
        <div>
          <h4 class="text-sm font-bold text-zinc-100">Session overrides</h4>
          <p class="text-xs text-zinc-400">
            Slots for {{ filters.date || 'selected date' }} — override series default when needed.
          </p>
        </div>
        <button
          type="button"
          class="text-xs text-accent font-semibold cursor-pointer"
          @click="emit('navigate-tab', 'sessions')"
        >
          Manage slots →
        </button>
      </div>

      <div v-if="sessions.length === 0" class="p-8 text-center text-xs text-zinc-500">
        No slots on this date. Generate or pick another date in Sessions.
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div
          v-for="session in sessions"
          :key="session.id"
          class="p-4 rounded-2xl bg-canvas border border-line space-y-3"
        >
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="text-[10px] font-semibold text-zinc-500 uppercase tracking-wider">
                {{ session.status }}
              </div>
              <h5 class="text-sm font-bold text-zinc-100 mt-0.5">
                {{ session.slot?.label || 'Slot' }}
              </h5>
              <p class="text-[11px] text-zinc-400 mt-0.5">
                Active:
                <strong class="text-zinc-200">
                  {{ session.effective_point_system?.name || seriesDefault?.name || 'Global default' }}
                </strong>
                <span class="text-zinc-600">
                  ({{ sourceLabel(session.point_system_source) }})
                </span>
              </p>
            </div>
            <div class="flex flex-col gap-1.5 shrink-0">
              <button
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
                @click="emit('create-point-system', {
                  pointSystem: session.effective_point_system || seriesDefault,
                  assignTo: 'session',
                  sessionId: session.id,
                })"
              >
                Customize
              </button>
              <button
                v-if="session.point_system?.is_custom"
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-[11px] font-semibold cursor-pointer"
                @click="emit('edit-point-system', session.point_system)"
              >
                Modify
              </button>
              <button
                v-if="session.points_system_id"
                type="button"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-400 text-[11px] font-semibold cursor-pointer"
                @click="emit('clear-session-override', session.id)"
              >
                Clear override
              </button>
            </div>
          </div>

          <div v-if="session.effective_point_system" class="flex flex-wrap gap-1.5">
            <span
              v-for="r in rulesOf(session.effective_point_system).slice(0, 8)"
              :key="r.id || r.placement"
              class="text-[10px] px-2 py-0.5 rounded bg-surface border border-line text-zinc-300 font-mono"
            >
              #{{ r.placement }}: {{ r.placement_points }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  pointSystems: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits([
  'create-point-system',
  'edit-point-system',
  'set-series-default',
  'clear-session-override',
  'navigate-tab',
]);

const templates = computed(() =>
  props.pointSystems.filter((ps) => !ps.is_custom && !ps.scrim_series_id),
);

const customSystems = computed(() =>
  props.pointSystems.filter((ps) => ps.is_custom || Number(ps.scrim_series_id) === Number(props.series.id)),
);

const seriesDefault = computed(() => {
  if (props.series.point_system) return props.series.point_system;
  if (!props.series.points_system_id) return null;
  return props.pointSystems.find((ps) => Number(ps.id) === Number(props.series.points_system_id)) || null;
});

function isSeriesDefault(ps) {
  return Number(props.series.points_system_id) === Number(ps.id);
}

function rulesOf(ps) {
  const rules = ps?.rules;
  if (!rules) return [];
  if (Array.isArray(rules)) return [...rules].sort((a, b) => Number(a.placement) - Number(b.placement));
  if (Array.isArray(rules.data)) return [...rules.data].sort((a, b) => Number(a.placement) - Number(b.placement));
  return Object.values(rules).sort((a, b) => Number(a.placement) - Number(b.placement));
}

function sourceLabel(source) {
  if (source === 'session') return 'session override';
  if (source === 'series') return 'series default';
  return 'global default';
}
</script>
