<template>
  <div class="p-3.5 sm:p-4 rounded-xl bg-sky-950/30 border border-sky-500/35 text-xs text-zinc-200 space-y-3">
    <!-- Header -->
    <div class="flex items-start justify-between gap-2">
      <div class="space-y-0.5 min-w-0">
        <div class="font-bold text-sky-300 flex items-center gap-1.5 text-xs sm:text-[13px]">
          <i class="bi bi-stars"></i>
          <span>Easy 3-Step Guide: Get Your Free Gemini Key</span>
        </div>
        <p class="text-[11px] text-zinc-300 leading-relaxed">
          Think of a <strong class="text-white">Gemini API key</strong> like a free personal code from Google that lets TournaX read scoreboard screenshots using your own free quota. Takes about <strong class="text-white">30 seconds</strong>.
        </p>
      </div>
      <button
        type="button"
        @click="emit('close')"
        class="text-zinc-400 hover:text-white p-1 rounded-lg hover:bg-white/10 transition-colors cursor-pointer shrink-0"
        aria-label="Close guide"
      >
        <i class="bi bi-x-lg text-[11px]"></i>
      </button>
    </div>

    <!-- Primary CTA + View Mode Toggle -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <a
        href="https://aistudio.google.com/apikey"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-400 text-zinc-950 font-bold text-[11px] transition-colors"
      >
        <i class="bi bi-box-arrow-up-right text-[10px]"></i>
        <span>Open Google AI Studio</span>
      </a>

      <button
        type="button"
        @click="showAllSteps = !showAllSteps"
        class="text-[11px] font-semibold text-sky-300 hover:text-sky-200 underline cursor-pointer"
      >
        {{ showAllSteps ? 'Switch to step-by-step tabs' : 'View all 3 steps at once' }}
      </button>
    </div>

    <!-- Interactive Step Tabs -->
    <div v-if="!showAllSteps" class="space-y-2.5">
      <div class="grid grid-cols-3 gap-1.5">
        <button
          v-for="step in steps"
          :key="step.id"
          type="button"
          @click="activeStep = step.id"
          class="px-2 py-1.5 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer flex items-center justify-center gap-1"
          :class="activeStep === step.id
            ? step.activeClass
            : 'bg-zinc-900/70 border-white/10 text-zinc-400 hover:text-zinc-200 hover:border-white/25'"
        >
          <span>{{ step.badge }}</span>
          <span class="truncate">{{ step.shortLabel }}</span>
        </button>
      </div>

      <div
        v-if="currentStep"
        class="rounded-xl bg-zinc-950/75 border border-white/10 p-2.5 sm:p-3 space-y-2"
      >
        <div class="flex items-start gap-2">
          <span
            class="w-5 h-5 rounded-full text-[11px] font-black flex items-center justify-center shrink-0 mt-0.5 text-zinc-950"
            :class="currentStep.dotClass"
          >
            {{ currentStep.id }}
          </span>
          <div class="min-w-0">
            <p class="font-bold text-white text-xs">{{ currentStep.title }}</p>
            <p class="text-[11px] text-zinc-300 leading-relaxed mt-0.5" v-html="currentStep.description"></p>
          </div>
        </div>

        <button
          type="button"
          @click="zoomImage = currentStep"
          class="group relative w-full rounded-lg overflow-hidden border border-white/10 hover:border-sky-400/60 transition-colors cursor-zoom-in block bg-zinc-950"
          title="Click to enlarge screenshot"
        >
          <img
            :src="currentStep.image"
            :alt="currentStep.alt"
            class="w-full h-auto block"
            loading="lazy"
          />
          <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/75 border border-white/15 text-[10px] font-semibold text-white inline-flex items-center gap-1 opacity-90 group-hover:opacity-100">
            <i class="bi bi-zoom-in"></i>
            <span>Tap to zoom</span>
          </span>
        </button>

        <div class="flex items-center justify-between pt-0.5">
          <button
            type="button"
            :disabled="activeStep <= 1"
            @click="activeStep = Math.max(1, activeStep - 1)"
            class="px-2.5 py-1 rounded-lg border border-white/10 text-[11px] font-semibold text-zinc-300 hover:bg-white/5 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
          >
            ← Back
          </button>
          <button
            v-if="activeStep < 3"
            type="button"
            @click="activeStep = Math.min(3, activeStep + 1)"
            class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white cursor-pointer"
          >
            Next step →
          </button>
          <span v-else class="text-[11px] font-semibold text-emerald-300 flex items-center gap-1">
            <i class="bi bi-check-circle-fill"></i>
            Ready to paste!
          </span>
        </div>
      </div>
    </div>

    <!-- Expanded All-3-Steps View -->
    <div v-else class="space-y-2.5">
      <div
        v-for="step in steps"
        :key="`all-${step.id}`"
        class="rounded-xl bg-zinc-950/75 border border-white/10 p-2.5 sm:p-3 space-y-2"
      >
        <div class="flex items-start gap-2">
          <span
            class="w-5 h-5 rounded-full text-[11px] font-black flex items-center justify-center shrink-0 mt-0.5 text-zinc-950"
            :class="step.dotClass"
          >
            {{ step.id }}
          </span>
          <div class="min-w-0">
            <p class="font-bold text-white text-xs">{{ step.title }}</p>
            <p class="text-[11px] text-zinc-300 leading-relaxed mt-0.5" v-html="step.description"></p>
          </div>
        </div>
        <button
          type="button"
          @click="zoomImage = step"
          class="group relative w-full rounded-lg overflow-hidden border border-white/10 hover:border-sky-400/60 transition-colors cursor-zoom-in block bg-zinc-950"
        >
          <img :src="step.image" :alt="step.alt" class="w-full h-auto block" loading="lazy" />
          <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/75 border border-white/15 text-[10px] font-semibold text-white inline-flex items-center gap-1">
            <i class="bi bi-zoom-in"></i>
            <span>Tap to zoom</span>
          </span>
        </button>
      </div>
    </div>

    <!-- Quick "Did I copy the right thing?" Checklist -->
    <div class="rounded-lg bg-zinc-950/60 border border-white/10 p-2.5 space-y-1 text-[11px]">
      <p class="font-bold text-zinc-200 flex items-center gap-1.5">
        <i class="bi bi-patch-check text-emerald-400"></i>
        Quick check — what should you copy?
      </p>
      <ul class="space-y-0.5 text-zinc-300">
        <li class="flex items-start gap-1.5">
          <i class="bi bi-check2 text-emerald-400 mt-0.5 shrink-0"></i>
          <span>Copy the code from <strong class="text-emerald-300">API Key</strong> (starts with <code class="px-1 py-0.2 rounded bg-emerald-500/15 text-emerald-300 font-mono">AQ...</code> or <code class="px-1 py-0.2 rounded bg-emerald-500/15 text-emerald-300 font-mono">AIza...</code>, no spaces).</span>
        </li>
        <li class="flex items-start gap-1.5">
          <i class="bi bi-x-lg text-rose-400 mt-0.5 text-[10px] shrink-0"></i>
          <span>Do <strong class="text-rose-300">not</strong> copy <strong>Name</strong>, <strong>Project name</strong>, or <strong>Project number</strong>.</span>
        </li>
        <li class="flex items-start gap-1.5">
          <i class="bi bi-shield-lock text-sky-400 mt-0.5 shrink-0"></i>
          <span>Your key is stored encrypted and stays private to your account.</span>
        </li>
      </ul>
    </div>

    <!-- Live Format Check Hint (when parent passes current input value) -->
    <div
      v-if="liveHint"
      class="rounded-lg px-2.5 py-2 border text-[11px] font-medium flex items-center gap-2"
      :class="liveHint.ok
        ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300'
        : 'bg-amber-500/10 border-amber-500/30 text-amber-200'"
    >
      <i class="bi shrink-0" :class="liveHint.ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'"></i>
      <span>{{ liveHint.message }}</span>
    </div>

    <!-- Fullscreen Zoom Lightbox -->
    <Teleport to="body">
      <div
        v-if="zoomImage"
        class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-sm p-3 sm:p-6 flex items-center justify-center"
        @click.self="zoomImage = null"
      >
        <div class="max-w-5xl w-full space-y-2.5">
          <div class="flex items-center justify-between gap-3 text-white">
            <p class="text-xs sm:text-sm font-bold">{{ zoomImage.title }}</p>
            <button
              type="button"
              @click="zoomImage = null"
              class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
            >
              <i class="bi bi-x-lg"></i>
              <span>Close</span>
            </button>
          </div>
          <img
            :src="zoomImage.image"
            :alt="zoomImage.alt"
            class="w-full h-auto rounded-xl border border-white/15 shadow-2xl"
          />
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
});

const emit = defineEmits(['close']);

const activeStep = ref(1);
const showAllSteps = ref(false);
const zoomImage = ref(null);

const steps = [
  {
    id: 1,
    badge: '1',
    shortLabel: 'Open Keys',
    title: 'Click "Create API key" (or copy an existing one)',
    description: 'Sign in with any free Gmail account, then click <strong class="text-amber-300">Create API key</strong> in the top-right. If you already see a key listed, just click its blue <strong class="text-sky-300">Copy icon</strong>.',
    image: '/images/guides/gemini-step-1-create.png',
    alt: 'Real Google AI Studio API Keys dashboard highlighting the Create API key button and Copy icon',
    activeClass: 'bg-amber-400/20 border-amber-400/60 text-amber-200',
    dotClass: 'bg-amber-400',
  },
  {
    id: 2,
    badge: '2',
    shortLabel: 'Create Key',
    title: 'Keep the default project & click "Create key"',
    description: 'Leave <strong class="text-sky-300">Default Gemini Project</strong> selected (or pick your project), then click the highlighted <strong class="text-amber-300">Create key</strong> button.',
    image: '/images/guides/gemini-step-2-copy.png',
    alt: 'Real Google AI Studio Create a new key dialog highlighting the Create key button',
    activeClass: 'bg-amber-400/20 border-amber-400/60 text-amber-200',
    dotClass: 'bg-amber-400',
  },
  {
    id: 3,
    badge: '3',
    shortLabel: 'Copy Key',
    title: 'Click "Copy key" and paste it below',
    description: 'Copy <strong class="text-emerald-300">only the API Key row</strong> (or click <strong class="text-emerald-300">Copy key</strong>). Ignore Name, Project name, and Project number — then paste it below and save!',
    image: '/images/guides/gemini-step-3-paste.png',
    alt: 'Real Google AI Studio API key details dialog highlighting API Key and Copy key while marking Name, Project name, and Project number as do not copy',
    activeClass: 'bg-emerald-400/20 border-emerald-400/60 text-emerald-200',
    dotClass: 'bg-emerald-400',
  },
];

const currentStep = computed(() => steps.find((s) => s.id === activeStep.value) || steps[0]);

const liveHint = computed(() => {
  const raw = String(props.modelValue || '').trim();
  if (!raw) return null;
  if (/\s/.test(raw)) {
    return { ok: false, message: 'Heads up: your key has spaces inside it. Copy only the single API key string.' };
  }
  if (raw.startsWith('projects/') || /^\d+$/.test(raw)) {
    return { ok: false, message: 'That looks like a Project name or Project number. Click "Copy key" on the API Key row instead.' };
  }
  if (!raw.startsWith('AIza') && !raw.startsWith('AQ.')) {
    return { ok: false, message: 'Make sure you copied the API Key (usually starts with "AQ." or "AIza"), not the key name or project.' };
  }
  if (raw.length < 25) {
    return { ok: false, message: 'This looks too short. Use the "Copy key" button in Google AI Studio to copy the full key.' };
  }
  return { ok: true, message: 'Looks good! That matches a Google Gemini API key format — click Save.' };
});

const onKeydown = (e) => {
  if (e.key === 'Escape' && zoomImage.value) {
    zoomImage.value = null;
  }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

