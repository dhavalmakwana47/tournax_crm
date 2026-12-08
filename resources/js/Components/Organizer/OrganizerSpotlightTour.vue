<template>
  <Teleport to="body">
    <div
      v-if="active"
      class="fixed inset-0 z-[120] pointer-events-none"
      role="dialog"
      aria-modal="true"
      aria-label="Interactive Product Tour"
    >
      <!-- Fallback dimmed backdrop if target element is not rendered -->
      <div
        v-if="!spotlightRect"
        class="fixed inset-0 bg-canvas/80 backdrop-blur-[2px] pointer-events-auto"
      ></div>

      <!-- 4-Piece Backdrop Around Cutout (keeps highlighted element 100% interactive!) -->
      <template v-else>
        <div
          class="fixed left-0 right-0 top-0 bg-[#07090e]/75 pointer-events-auto transition-all duration-200"
          :style="{ height: `${spotlightRect.top}px` }"
        ></div>
        <div
          class="fixed left-0 right-0 bottom-0 bg-[#07090e]/75 pointer-events-auto transition-all duration-200"
          :style="{ top: `${spotlightRect.top + spotlightRect.height}px` }"
        ></div>
        <div
          class="fixed left-0 bg-[#07090e]/75 pointer-events-auto transition-all duration-200"
          :style="{
            top: `${spotlightRect.top}px`,
            width: `${spotlightRect.left}px`,
            height: `${spotlightRect.height}px`,
          }"
        ></div>
        <div
          class="fixed right-0 bg-[#07090e]/75 pointer-events-auto transition-all duration-200"
          :style="{
            top: `${spotlightRect.top}px`,
            left: `${spotlightRect.left + spotlightRect.width}px`,
            height: `${spotlightRect.height}px`,
          }"
        ></div>

        <!-- Crisp Highlight Border Around Cutout -->
        <div
          class="fixed rounded-xl pointer-events-none transition-all duration-300 ease-out border-2 border-accent"
          :style="{
            top: `${spotlightRect.top}px`,
            left: `${spotlightRect.left}px`,
            width: `${spotlightRect.width}px`,
            height: `${spotlightRect.height}px`,
            boxShadow: '0 0 24px rgba(59, 130, 246, 0.45)',
          }"
        ></div>
      </template>

      <!-- Floating Coach-Mark Popover -->
      <div
        class="fixed pointer-events-auto w-[calc(100vw-1.5rem)] max-w-sm max-h-[75dvh] overflow-y-auto bg-surface border border-accent/40 rounded-2xl shadow-2xl p-4 sm:p-5 space-y-3.5 transition-all duration-300 ease-out"
        :style="popoverStyle"
      >
        <!-- Top Row: Mode badge, Auto-Play, Close -->
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-accent/15 border border-accent/30 text-accent">
              <i class="bi bi-stars"></i>
              {{ tourLabel }}
            </span>
            <span class="text-[11px] font-bold text-zinc-400 tabular-nums">
              {{ stepIndex + 1 }} / {{ currentSteps.length }}
            </span>
          </div>

          <div class="flex items-center gap-1.5">
            <button
              type="button"
              @click="toggleAutoPlay"
              :class="[
                'px-2 py-1 rounded-lg border text-[10px] font-semibold cursor-pointer inline-flex items-center gap-1 transition-colors',
                autoPlay
                  ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300'
                  : 'bg-elevated border-line text-zinc-300 hover:text-white',
              ]"
              :title="autoPlay ? 'Pause automatic advance' : 'Auto-advance steps every few seconds'"
            >
              <i :class="['bi', autoPlay ? 'bi-pause-fill' : 'bi-play-fill']"></i>
              <span>{{ autoPlay ? 'Auto On' : 'Auto Play' }}</span>
            </button>
            <button
              type="button"
              @click="pauseTour"
              class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
              aria-label="Close tour for now"
              title="Close for now (Esc)"
            >
              <i class="bi bi-x-lg text-xs"></i>
            </button>
          </div>
        </div>

        <!-- Auto-Play Countdown Bar -->
        <div
          v-if="autoPlay"
          class="w-full h-1 rounded-full bg-canvas overflow-hidden"
        >
          <div
            class="h-full bg-emerald-400 transition-all duration-100 ease-linear"
            :style="{ width: `${autoProgress}%` }"
          ></div>
        </div>

        <!-- Step Title & Body -->
        <div class="space-y-1.5">
          <h4 class="text-sm font-bold text-white leading-snug">
            {{ currentStep.title }}
          </h4>
          <p class="text-xs text-zinc-300 leading-relaxed">
            {{ currentStep.description }}
          </p>
          <p
            v-if="currentStep.hint"
            class="text-[11px] text-amber-300/90 bg-amber-500/10 border border-amber-500/20 rounded-lg px-2.5 py-1.5 leading-snug"
          >
            <i class="bi bi-lightbulb mr-1"></i>{{ currentStep.hint }}
          </p>
        </div>

        <!-- Optional Guided Page Transition Action -->
        <div v-if="currentStep.actionHref">
          <button
            type="button"
            @click="triggerStepAction(currentStep)"
            class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer inline-flex items-center justify-center gap-1.5 transition-colors"
          >
            <span>{{ currentStep.actionLabel || 'Continue Here' }}</span>
            <i class="bi bi-arrow-right"></i>
          </button>
        </div>

        <!-- Step Dots -->
        <div class="flex items-center gap-1.5 pt-0.5">
          <button
            v-for="(s, idx) in currentSteps"
            :key="s.key"
            type="button"
            @click="goToStep(idx)"
            :aria-label="`Go to step ${idx + 1}`"
            :class="[
              'h-1.5 rounded-full transition-all cursor-pointer',
              idx === stepIndex
                ? 'w-5 bg-accent'
                : idx < stepIndex
                  ? 'w-2 bg-emerald-400/70'
                  : 'w-2 bg-zinc-700 hover:bg-zinc-500',
            ]"
          ></button>
        </div>

        <!-- Controls -->
        <div class="flex items-center justify-between gap-2 pt-2 border-t border-line">
          <button
            type="button"
            @click="stopTour({ permanent: true })"
            class="text-[11px] font-medium text-zinc-400 hover:text-zinc-200 cursor-pointer"
          >
            Don't show again
          </button>

          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="stepIndex === 0"
              @click="prevStep"
              class="px-3 py-1.5 rounded-xl bg-elevated hover:bg-line disabled:opacity-40 disabled:cursor-not-allowed border border-line text-xs font-semibold text-zinc-200 cursor-pointer"
            >
              Back
            </button>
            <button
              type="button"
              @click="nextStep"
              class="px-3.5 py-1.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1"
            >
              <span>{{ stepIndex === currentSteps.length - 1 ? 'Finish' : 'Next' }}</span>
              <i :class="['bi', stepIndex === currentSteps.length - 1 ? 'bi-check-lg' : 'bi-arrow-right']"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useOrganizerTour } from '../../Composables/useOrganizerTour';

const page = usePage();
const {
  AUTO_PLAY_MS,
  active,
  mode,
  stepIndex,
  autoPlay,
  currentSteps,
  currentStep,
  detectModeFromUrl,
  persistSessionState,
  startTour,
  pauseTour,
  nextStep,
  prevStep,
  goToStep,
  stopTour,
} = useOrganizerTour();

const tourLabel = computed(() => {
  if (mode.value === 'create') return 'Create Event Tour';
  if (mode.value === 'tournaments_index') return 'Open Workspace';
  if (mode.value === 'workspace') return 'Workspace Tour';
  return 'Organizer Tour';
});

const spotlightRect = ref(null);
const viewport = ref({ width: 1280, height: 720 });
const autoProgress = ref(0);
let autoTimer = null;
let settleTimer = null;

const updateViewport = () => {
  viewport.value = {
    width: window.innerWidth,
    height: window.innerHeight,
  };
};

const findVisibleElement = (selectorList) => {
  if (!selectorList) return null;
  const selectors = selectorList.split(',').map((s) => s.trim());
  for (const sel of selectors) {
    const candidates = document.querySelectorAll(sel);
    for (const el of candidates) {
      const rect = el.getBoundingClientRect();
      if (rect.width > 0 && rect.height > 0) {
        return el;
      }
    }
  }
  return null;
};

const measureSpotlight = () => {
  if (!active.value) {
    spotlightRect.value = null;
    return;
  }

  const el = findVisibleElement(currentStep.value?.target);
  if (!el) {
    spotlightRect.value = null;
    return;
  }

  const rect = el.getBoundingClientRect();
  const padding = 6;
  spotlightRect.value = {
    top: Math.max(4, rect.top - padding),
    left: Math.max(4, rect.left - padding),
    width: Math.min(viewport.value.width - 8, rect.width + padding * 2),
    height: Math.min(viewport.value.height - 8, rect.height + padding * 2),
  };
};

const focusCurrentStep = async () => {
  if (!active.value) {
    spotlightRect.value = null;
    return;
  }

  const step = currentStep.value;
  if (step?.clickTarget) {
    const trigger = findVisibleElement(step.clickTarget);
    if (trigger) {
      trigger.click();
    }
  }

  await nextTick();
  window.clearTimeout(settleTimer);
  settleTimer = window.setTimeout(() => {
    const el = findVisibleElement(step?.target);
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
      window.setTimeout(measureSpotlight, 240);
    } else {
      spotlightRect.value = null;
    }
  }, 90);
};

const triggerStepAction = (step) => {
  if (!step?.actionHref) return;
  if (step.actionMode) {
    mode.value = step.actionMode;
    stepIndex.value = 0;
    autoPlay.value = false;
    persistSessionState();
  }
  router.visit(step.actionHref);
};

const popoverStyle = computed(() => {
  const margin = 12;
  const cardWidth = Math.min(384, viewport.value.width - margin * 2);
  const estimatedHeight = 290;

  if (!spotlightRect.value) {
    return {
      top: '50%',
      left: '50%',
      transform: 'translate(-50%, -50%)',
    };
  }

  const r = spotlightRect.value;
  const spaceBelow = viewport.value.height - (r.top + r.height);
  const spaceAbove = r.top;

  let top;
  if (spaceBelow >= estimatedHeight + margin) {
    top = r.top + r.height + margin;
  } else if (spaceAbove >= estimatedHeight + margin) {
    top = Math.max(margin, r.top - estimatedHeight - margin);
  } else {
    top = Math.max(margin, Math.min(viewport.value.height - estimatedHeight - margin, viewport.value.height - estimatedHeight - 16));
  }

  const idealLeft = r.left + r.width / 2 - cardWidth / 2;
  const left = Math.max(margin, Math.min(viewport.value.width - cardWidth - margin, idealLeft));

  return {
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
  };
});

const clearAutoTimer = () => {
  if (autoTimer) {
    window.clearInterval(autoTimer);
    autoTimer = null;
  }
  autoProgress.value = 0;
};

const startAutoTimer = () => {
  clearAutoTimer();
  if (!active.value || !autoPlay.value) return;

  const tickMs = 100;
  let elapsed = 0;
  autoTimer = window.setInterval(() => {
    elapsed += tickMs;
    autoProgress.value = Math.min(100, Math.round((elapsed / AUTO_PLAY_MS) * 100));
    if (elapsed >= AUTO_PLAY_MS) {
      elapsed = 0;
      autoProgress.value = 0;
      nextStep();
    }
  }, tickMs);
};

const toggleAutoPlay = () => {
  autoPlay.value = !autoPlay.value;
  persistSessionState();
};

const onKeydown = (e) => {
  if (!active.value) return;
  if (e.key === 'Escape') {
    pauseTour();
  } else if (e.key === 'ArrowRight') {
    nextStep();
  } else if (e.key === 'ArrowLeft') {
    prevStep();
  }
};

watch([active, stepIndex, mode], () => {
  if (active.value) {
    focusCurrentStep();
    if (autoPlay.value) {
      startAutoTimer();
    }
  } else {
    clearAutoTimer();
    spotlightRect.value = null;
  }
});

watch(autoPlay, (enabled) => {
  if (enabled && active.value) {
    startAutoTimer();
  } else {
    clearAutoTimer();
  }
});

watch(
  () => page.url,
  (url) => {
    if (!active.value) return;
    const expectedMode = detectModeFromUrl(url);
    if (expectedMode !== mode.value) {
      startTour(expectedMode, { enableAutoPlay: false });
      return;
    }
    focusCurrentStep();
  },
);

onMounted(() => {
  updateViewport();
  window.addEventListener('resize', updateViewport);
  window.addEventListener('resize', measureSpotlight);
  window.addEventListener('scroll', measureSpotlight, true);
  window.addEventListener('keydown', onKeydown);
  if (active.value) {
    const expectedMode = detectModeFromUrl(window.location.pathname);
    if (expectedMode !== mode.value) {
      mode.value = expectedMode;
      stepIndex.value = 0;
      persistSessionState();
    }
    focusCurrentStep();
  }
});

onBeforeUnmount(() => {
  clearAutoTimer();
  window.clearTimeout(settleTimer);
  window.removeEventListener('resize', updateViewport);
  window.removeEventListener('resize', measureSpotlight);
  window.removeEventListener('scroll', measureSpotlight, true);
  window.removeEventListener('keydown', onKeydown);
});
</script>
