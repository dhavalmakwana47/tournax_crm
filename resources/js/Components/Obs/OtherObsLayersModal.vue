<template>
  <Teleport to="body">
    <Transition name="tx-modal-fade">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/75 backdrop-blur-sm"
        @click.self="$emit('close')"
      >
        <div
          class="w-full max-w-3xl max-h-[90vh] flex flex-col rounded-2xl border border-line bg-[#0b1220] shadow-2xl overflow-hidden text-zinc-100"
        >
          <!-- Modal Header -->
          <div class="px-4 sm:px-6 py-4 border-b border-line bg-gradient-to-r from-[#101a2e] via-[#0c1424] to-[#1a1514] flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-amber-500/15 border border-amber-400/35 text-amber-300 shrink-0">
                  <i class="bi bi-layers-fill text-sm"></i>
                </span>
                <h3 class="text-base font-bold text-white">Other OBS Broadcast Layers</h3>
                <span class="rounded-md bg-sky-500/15 border border-sky-400/30 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-300">
                  {{ OBS_EXTRA_LAYERS.length }} {{ OBS_EXTRA_LAYERS.length === 1 ? 'Layer' : 'Layers' }}
                </span>
              </div>
              <p class="mt-1 text-xs text-zinc-400">
                Add standalone transparent Browser Sources (`1920×1080`) on top of your gameplay scene. Future broadcast layers will appear automatically here.
              </p>
            </div>

            <button
              type="button"
              @click="$emit('close')"
              class="h-8 w-8 rounded-lg border border-line bg-elevated hover:bg-line text-zinc-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer shrink-0"
              aria-label="Close"
            >
              <i class="bi bi-x-lg text-xs"></i>
            </button>
          </div>

          <!-- Scrollable Layer List -->
          <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
            <!-- Lock warning if match isn't live -->
            <div
              v-if="!isMatchLive"
              class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-200 flex items-center gap-2"
            >
              <i class="bi bi-shield-lock shrink-0 text-amber-400"></i>
              <span>
                Layer URLs are locked while match status is <strong class="uppercase">{{ matchStatus }}</strong>. Click <strong>Go Live Now</strong> to activate live URLs.
              </span>
            </div>

            <!-- Layer Cards -->
            <div
              v-for="layer in OBS_EXTRA_LAYERS"
              :key="layer.key"
              class="rounded-2xl border border-line bg-[#080d18] overflow-hidden"
            >
              <!-- Card Top -->
              <div class="px-4 py-3.5 border-b border-line/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <i :class="['bi text-sm shrink-0', layer.fallbackIcon, layer.accentClass]"></i>
                    <h4 class="text-sm font-bold text-white">{{ layer.name }}</h4>
                    <span :class="['rounded border px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider', layer.badgeClass]">
                      {{ layer.badge }}
                    </span>
                    <span class="rounded bg-white/[0.06] px-1.5 py-0.5 text-[9px] font-mono text-zinc-300">
                      {{ layer.resolution }} · Transparent
                    </span>
                  </div>
                  <p class="mt-1 text-xs text-zinc-400">{{ layer.description }}</p>
                </div>

                <button
                  type="button"
                  @click="triggerTestAlert(layer.key)"
                  class="px-3 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/35 text-rose-200 text-[11px] font-bold transition-colors cursor-pointer flex items-center justify-center gap-1.5 shrink-0"
                >
                  <i class="bi bi-play-fill text-xs"></i>
                  <span>Trigger Test Alert</span>
                </button>
              </div>

              <!-- Live Interactive Preview Stage -->
              <div
                class="relative min-h-[180px] px-3 py-3 flex items-center justify-center overflow-hidden border-b border-line/80"
                style="background-color: #05080f; background-image: linear-gradient(45deg, rgba(255,255,255,0.035) 25%, transparent 25%), linear-gradient(-45deg, rgba(255,255,255,0.035) 25%, transparent 25%), linear-gradient(45deg, transparent 75%, rgba(255,255,255,0.035) 75%), linear-gradient(-45deg, transparent 75%, rgba(255,255,255,0.035) 75%); background-size: 18px 18px; background-position: 0 0, 0 9px, 9px -9px, -9px 0;"
              >
                <WinterEliminatedAlert
                  v-if="layer.key === 'elimination' && layerSettings[layer.key].style === 'winter'"
                  :alert="previewAlerts[layer.key]"
                  :duration="layerSettings[layer.key].duration"
                  :preview="true"
                />
                <TeamEliminatedAlert
                  v-else-if="layer.key === 'elimination'"
                  :alert="previewAlerts[layer.key]"
                  :alert-style="layerSettings[layer.key].style"
                  :duration="layerSettings[layer.key].duration"
                  :preview="true"
                />
                <p v-if="!previewAlerts[layer.key]" class="text-[11px] font-semibold uppercase tracking-widest text-zinc-500">
                  Idle (Transparent) — Click Trigger Test Alert
                </p>
              </div>

              <!-- Configuration & Copy Controls -->
              <div class="p-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-12 gap-2.5 items-end">
                  <div v-if="layer.supportsStyle" class="lg:col-span-3 space-y-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-zinc-400">Alert Design</label>
                    <select
                      v-model="layerSettings[layer.key].style"
                      @change="triggerTestAlert(layer.key)"
                      class="w-full bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
                    >
                      <option v-for="s in layer.styles" :key="s.value" :value="s.value">
                        {{ s.label }}
                      </option>
                    </select>
                  </div>

                  <div v-if="layer.supportsPosition" class="lg:col-span-2 space-y-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-zinc-400">Position</label>
                    <select
                      v-model="layerSettings[layer.key].position"
                      class="w-full bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
                    >
                      <option v-for="pos in OBS_LAYER_POSITIONS" :key="pos.value" :value="pos.value">
                        {{ pos.label }}
                      </option>
                    </select>
                  </div>

                  <div v-if="layer.supportsDuration" class="lg:col-span-2 space-y-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-zinc-400">Duration</label>
                    <select
                      v-model.number="layerSettings[layer.key].duration"
                      class="w-full bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
                    >
                      <option v-for="d in OBS_LAYER_DURATIONS" :key="d.value" :value="d.value">
                        {{ d.label }}
                      </option>
                    </select>
                  </div>

                  <div class="sm:col-span-3 lg:col-span-5 flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      @click="copyUrl(layer.key, false)"
                      :disabled="!isMatchLive"
                      class="flex-1 min-w-[130px] px-3 py-2 rounded-xl tx-gold-btn-flat text-xs font-bold transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed flex items-center justify-center gap-1.5"
                    >
                      <i :class="['bi', copiedKey === `${layer.key}:live` ? 'bi-check2' : 'bi-clipboard']"></i>
                      <span>{{ copiedKey === `${layer.key}:live` ? 'Copied URL' : 'Copy Layer URL' }}</span>
                    </button>

                    <button
                      type="button"
                      @click="copyUrl(layer.key, true)"
                      :disabled="!isMatchLive"
                      class="px-3 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed flex items-center gap-1.5"
                      title="Copy URL with looping demo alert for positioning in OBS"
                    >
                      <i :class="['bi', copiedKey === `${layer.key}:demo` ? 'bi-check2 text-emerald-400' : 'bi-broadcast-pin']"></i>
                      <span>{{ copiedKey === `${layer.key}:demo` ? 'Copied!' : 'Copy Test URL' }}</span>
                    </button>

                    <a
                      v-if="isMatchLive"
                      :href="getLayerUrl(layer.key, true)"
                      target="_blank"
                      rel="noopener"
                      class="px-3 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors flex items-center gap-1"
                    >
                      <i class="bi bi-box-arrow-up-right"></i>
                      <span>Preview</span>
                    </a>
                  </div>
                </div>

                <!-- Read-only URL Bar -->
                <div
                  :class="[
                    'rounded-lg bg-canvas border border-line px-3 py-2 font-mono text-[11px] break-all',
                    isMatchLive ? 'text-zinc-300' : 'text-zinc-600 select-none'
                  ]"
                >
                  {{ isMatchLive ? getLayerUrl(layer.key, false) : 'Locked until match status is live' }}
                </div>
              </div>
            </div>
          </div>

          <!-- Footer -->
          <div class="px-4 sm:px-6 py-3 border-t border-line bg-[#080d17] flex items-center justify-between gap-3 text-[11px] text-zinc-400">
            <span>Tip: In OBS, add a <strong>Browser Source</strong> at <strong>1920×1080</strong> above your gameplay capture.</span>
            <button
              type="button"
              @click="$emit('close')"
              class="px-3.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold cursor-pointer"
            >
              Done
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onUnmounted, reactive, ref, watch } from 'vue';
import TeamEliminatedAlert from './TeamEliminatedAlert.vue';
import WinterEliminatedAlert from './WinterEliminatedAlert.vue';
import {
  OBS_EXTRA_LAYERS,
  OBS_LAYER_DURATIONS,
  OBS_LAYER_POSITIONS,
  buildObsLayerUrl,
  createDemoEliminationPayload,
} from './obsLayers';

const props = defineProps({
  open: { type: Boolean, default: false },
  obsToken: { type: String, required: true },
  matchId: { type: [Number, String], required: true },
  matchStatus: { type: String, default: 'scheduled' },
  isMatchLive: { type: Boolean, default: false },
  eventData: { type: Object, default: null },
});

defineEmits(['close']);

const layerSettings = reactive(
  Object.fromEntries(
    OBS_EXTRA_LAYERS.map((layer) => [
      layer.key,
      {
        position: layer.defaultPosition || 'top',
        duration: layer.defaultDuration || 5,
        style: layer.defaultStyle || 'crest',
      },
    ]),
  ),
);

const previewAlerts = reactive({});
const copiedKey = ref('');
const previewTimers = new Map();
let copyResetTimer = null;

const getLayerUrl = (layerKey, demo = false) => {
  const origin = typeof window !== 'undefined' ? window.location.origin : '';
  const cfg = layerSettings[layerKey] || { position: 'top', duration: 5, style: 'crest' };
  return buildObsLayerUrl({
    origin,
    token: props.obsToken,
    layerKey,
    matchId: props.matchId,
    position: cfg.position,
    duration: cfg.duration,
    style: cfg.style,
    demo,
  });
};

const triggerTestAlert = (layerKey) => {
  if (previewTimers.has(layerKey)) {
    clearTimeout(previewTimers.get(layerKey));
  }
  const cfg = layerSettings[layerKey] || { duration: 5 };
  previewAlerts[layerKey] = null;
  setTimeout(() => {
    if (layerKey === 'elimination') {
      previewAlerts[layerKey] = createDemoEliminationPayload(props.eventData);
    }
    const timer = setTimeout(() => {
      previewAlerts[layerKey] = null;
    }, Math.max(2, Number(cfg.duration || 5)) * 1000);
    previewTimers.set(layerKey, timer);
  }, 40);
};

const copyUrl = async (layerKey, demo = false) => {
  if (!props.isMatchLive) return;
  try {
    await navigator.clipboard.writeText(getLayerUrl(layerKey, demo));
    copiedKey.value = `${layerKey}:${demo ? 'demo' : 'live'}`;
    if (copyResetTimer) clearTimeout(copyResetTimer);
    copyResetTimer = setTimeout(() => {
      copiedKey.value = '';
    }, 2000);
  } catch {
    copiedKey.value = '';
  }
};

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen && !previewAlerts.elimination) {
      triggerTestAlert('elimination');
    }
  },
);

onUnmounted(() => {
  for (const timer of previewTimers.values()) clearTimeout(timer);
  previewTimers.clear();
  if (copyResetTimer) clearTimeout(copyResetTimer);
});
</script>

<style scoped>
.tx-modal-fade-enter-active,
.tx-modal-fade-leave-active {
  transition: opacity 0.18s ease;
}
.tx-modal-fade-enter-from,
.tx-modal-fade-leave-to {
  opacity: 0;
}
</style>

