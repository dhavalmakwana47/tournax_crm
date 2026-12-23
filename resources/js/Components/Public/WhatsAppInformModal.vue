<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="wa-inform-modal-title"
    @click.self="emit('close')"
  >
    <div class="w-full max-w-md bg-surface border border-emerald-500/35 rounded-2xl shadow-2xl overflow-hidden animate-in">
      <!-- Header -->
      <div class="p-5 border-b border-line flex items-start justify-between gap-3 bg-emerald-500/5">
        <div class="flex items-start gap-3 min-w-0">
          <div class="w-11 h-11 rounded-2xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-400 flex items-center justify-center shrink-0">
            <i class="bi bi-whatsapp text-xl"></i>
          </div>
          <div class="min-w-0">
            <h3 id="wa-inform-modal-title" class="text-base font-bold text-zinc-100 leading-snug">
              Inform Organiser on WhatsApp
            </h3>
            <p class="text-xs text-zinc-400 mt-0.5 leading-relaxed">
              Your registration is submitted! Send your squad details and reference code directly to the organiser so they can review faster.
            </p>
          </div>
        </div>
        <button
          type="button"
          class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated transition-colors cursor-pointer shrink-0"
          aria-label="Close popup"
          @click="emit('close')"
        >
          <i class="bi bi-x-lg text-xs"></i>
        </button>
      </div>

      <!-- Body -->
      <div class="p-5 space-y-4">
        <!-- Reference Code Pill -->
        <div
          v-if="referenceCode"
          class="p-3 rounded-xl bg-canvas border border-line flex items-center justify-between gap-3"
        >
          <div class="min-w-0">
            <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
              Registration Code
            </span>
            <span class="text-base font-mono font-extrabold text-blue-300 tracking-wider">
              {{ referenceCode }}
            </span>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 transition-colors cursor-pointer shrink-0"
            @click="copyCode"
          >
            <i :class="['bi', codeCopied ? 'bi-check2 text-emerald-400' : 'bi-clipboard']"></i>
            <span>{{ codeCopied ? 'Copied' : 'Copy' }}</span>
          </button>
        </div>

        <!-- Message Preview -->
        <div class="space-y-1.5">
          <span class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
            Pre-filled Message Preview
          </span>
          <pre class="p-3.5 rounded-xl bg-canvas border border-line text-[11px] leading-relaxed text-zinc-300 whitespace-pre-wrap break-words font-sans max-h-48 overflow-y-auto">{{ message }}</pre>
        </div>

        <p class="text-[11px] text-zinc-500 leading-relaxed flex items-start gap-1.5">
          <i class="bi bi-info-circle text-zinc-400 mt-0.5 shrink-0"></i>
          <span>Tapping below opens WhatsApp with this message ready — you just need to press <strong>Send</strong>.</span>
        </p>

        <!-- Actions -->
        <div class="space-y-2.5 pt-2">
          <div v-if="whatsappUrl" class="relative pt-3">
            <!-- Animated pointing hand cue -->
            <div
              aria-hidden="true"
              class="wa-hand-cue pointer-events-none absolute -top-3.5 right-5 z-10 flex items-center gap-1 rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-zinc-950 shadow-lg"
            >
              <span>Tap Send!</span>
              <span class="text-sm leading-none">👇</span>
            </div>

            <a
              :href="whatsappUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="wa-send-btn relative w-full inline-flex items-center justify-center gap-2 px-4 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] text-white text-sm font-bold shadow-lg shadow-emerald-600/30 transition-all ring-2 ring-emerald-400/50"
              @click="emit('close')"
            >
              <i class="bi bi-whatsapp text-base"></i>
              <span>Send on WhatsApp</span>
              <span class="wa-hand-inline text-base leading-none" aria-hidden="true">👈</span>
            </a>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <button
              type="button"
              :class="[
                'inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer',
                whatsappUrl ? '' : 'col-span-2',
              ]"
              @click="copyMessage"
            >
              <i :class="['bi', msgCopied ? 'bi-check2 text-emerald-400' : 'bi-chat-left-text']"></i>
              <span>{{ msgCopied ? 'Message Copied!' : 'Copy Message' }}</span>
            </button>
            <button
              v-if="whatsappUrl"
              type="button"
              class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-canvas hover:bg-elevated border border-line text-xs font-semibold text-zinc-400 hover:text-zinc-200 transition-colors cursor-pointer"
              @click="emit('close')"
            >
              Skip for now
            </button>
          </div>
          <button
            v-if="!whatsappUrl"
            type="button"
            class="w-full inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-canvas hover:bg-elevated border border-line text-xs font-semibold text-zinc-400 hover:text-zinc-200 transition-colors cursor-pointer"
            @click="emit('close')"
          >
            Done
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  whatsappUrl: { type: String, default: null },
  message: { type: String, default: '' },
  referenceCode: { type: String, default: '' },
});

const emit = defineEmits(['close']);

const codeCopied = ref(false);
const msgCopied = ref(false);

async function copyCode() {
  if (!props.referenceCode || typeof navigator === 'undefined') return;
  try {
    await navigator.clipboard.writeText(props.referenceCode);
    codeCopied.value = true;
    setTimeout(() => { codeCopied.value = false; }, 2000);
  } catch {
    codeCopied.value = false;
  }
}

async function copyMessage() {
  if (!props.message || typeof navigator === 'undefined') return;
  try {
    await navigator.clipboard.writeText(props.message);
    msgCopied.value = true;
    setTimeout(() => { msgCopied.value = false; }, 2000);
  } catch {
    msgCopied.value = false;
  }
}

function onKeyDown(event) {
  if (event.key === 'Escape' && props.show) {
    emit('close');
  }
}

watch(
  () => props.show,
  (isOpen) => {
    if (typeof window === 'undefined') return;
    if (isOpen) {
      window.addEventListener('keydown', onKeyDown);
    } else {
      window.removeEventListener('keydown', onKeyDown);
    }
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeyDown);
  }
});
</script>

<style scoped>
@keyframes waHandBounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(5px); }
}

@keyframes waHandNudge {
  0%, 100% { transform: translateX(0); }
  50% { transform: translateX(-5px); }
}

@keyframes waPulseGlow {
  0%, 100% {
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55), 0 10px 24px -6px rgba(16, 185, 129, 0.45);
  }
  50% {
    box-shadow: 0 0 0 8px rgba(16, 185, 129, 0), 0 12px 28px -4px rgba(16, 185, 129, 0.65);
  }
}

.wa-hand-cue {
  animation: waHandBounce 0.9s ease-in-out infinite;
}

.wa-hand-inline {
  animation: waHandNudge 0.85s ease-in-out infinite;
}

.wa-send-btn {
  animation: waPulseGlow 1.6s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
  .wa-hand-cue,
  .wa-hand-inline,
  .wa-send-btn {
    animation: none;
  }
}
</style>

