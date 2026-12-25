<template>
  <Teleport to="body">
    <Transition name="modal-fade">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-4 bg-canvas/85 backdrop-blur-sm overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="register-role-modal-title"
        @click.self="dismiss"
      >
        <div class="relative w-full max-w-2xl max-h-[calc(100dvh-1.5rem)] sm:max-h-[calc(100dvh-2rem)] overflow-y-auto tx-card-ticket tx-card-ticket-gold shadow-2xl my-auto">

          <!-- Close button -->
          <button
            type="button"
            @click="dismiss"
            aria-label="Close registration popup"
            class="tx-btn-cut-sm sticky float-right top-3 mr-5 sm:absolute sm:float-none sm:top-5 sm:right-6 sm:mr-0 z-20 w-9 h-9 bg-elevated hover:bg-line border border-line text-zinc-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer"
          >
            <i class="bi bi-x-lg text-xs"></i>
          </button>

          <div class="p-4 sm:p-8 space-y-4 sm:space-y-6">
            <!-- Header -->
            <div class="space-y-1.5 sm:space-y-2 pr-10 sm:pr-12">
              <div class="tx-tag-cut inline-flex items-center gap-2 px-2.5 sm:px-3 py-1 bg-gold/10 border border-gold/30 text-[10px] sm:text-[11px] font-mono font-bold uppercase tracking-wider text-gold-light">
                <span class="w-1.5 h-1.5 bg-emerald-400 animate-pulse"></span>
                Join TournaX Free
              </div>
              <h2
                id="register-role-modal-title"
                class="font-display text-xl sm:text-3xl font-bold text-white tracking-tight leading-snug"
              >
                How do you want to get started?
              </h2>
              <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                Pick your role to create a free account and jump straight into tournaments or daily scrim lobbies.
              </p>
            </div>

            <!-- Role Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
              <!-- Player Card -->
              <Link
                href="/portal/register?role=player"
                @click="markDismissed"
                class="group tx-card-ticket-sm tx-card-ticket-hover p-4 sm:p-5 flex flex-col justify-between gap-3.5 sm:gap-5"
                style="background-color: var(--color-canvas);"
              >
                <div class="space-y-2.5 sm:space-y-3">
                  <div class="flex items-center gap-3 sm:block sm:space-y-3">
                    <div class="tx-tag-cut w-9 h-9 sm:w-11 sm:h-11 shrink-0 bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-lg sm:text-xl">
                      <i class="bi bi-controller"></i>
                    </div>
                    <div class="space-y-0.5 sm:space-y-1 min-w-0">
                      <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-emerald-300 transition-colors">
                        Register as Player
                      </h3>
                      <p class="text-[11px] sm:text-xs text-zinc-400 leading-snug sm:leading-relaxed">
                        Compete in BGMI, Free Fire MAX &amp; esports events with your squad.
                      </p>
                    </div>
                  </div>
                  <ul class="hidden sm:block space-y-1.5 text-[11px] text-zinc-300">
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-emerald-400"></i>
                      <span>Join tournaments &amp; daily scrims</span>
                    </li>
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-emerald-400"></i>
                      <span>Manage squad presets &amp; UIDs</span>
                    </li>
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-emerald-400"></i>
                      <span>Track verified match stats &amp; ranks</span>
                    </li>
                  </ul>
                </div>

                <span class="tx-btn-cut w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-colors">
                  <span>Continue as Player</span>
                  <i class="bi bi-arrow-right"></i>
                </span>
              </Link>

              <!-- Organizer Card -->
              <Link
                href="/portal/register?role=organizer"
                @click="markDismissed"
                class="group tx-card-ticket-sm tx-card-ticket-gold tx-card-ticket-hover p-4 sm:p-5 flex flex-col justify-between gap-3.5 sm:gap-5"
                style="background-color: var(--color-canvas);"
              >
                <div class="space-y-2.5 sm:space-y-3">
                  <div class="flex items-center gap-3 sm:block sm:space-y-3">
                    <div class="tx-tag-cut w-9 h-9 sm:w-11 sm:h-11 shrink-0 bg-gold/15 border border-gold/35 flex items-center justify-center text-gold-light text-lg sm:text-xl">
                      <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div class="space-y-0.5 sm:space-y-1 min-w-0">
                      <h3 class="text-sm sm:text-base font-bold text-white group-hover:text-gold-light transition-colors">
                        Register as Organizer
                      </h3>
                      <p class="text-[11px] sm:text-xs text-zinc-400 leading-snug sm:leading-relaxed">
                        Host structured brackets, scrim series, and live broadcasts with ease.
                      </p>
                    </div>
                  </div>
                  <ul class="hidden sm:block space-y-1.5 text-[11px] text-zinc-300">
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-gold"></i>
                      <span>Run tournaments &amp; custom rooms</span>
                    </li>
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-gold"></i>
                      <span>Excel / OCR scoreboard imports</span>
                    </li>
                    <li class="flex items-center gap-2">
                      <i class="bi bi-check2 text-gold"></i>
                      <span>Live OBS overlays &amp; points tables</span>
                    </li>
                  </ul>
                </div>

                <span class="tx-gold-btn tx-btn-cut w-full py-2.5 px-4 text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-all">
                  <span>Continue as Organizer</span>
                  <i class="bi bi-arrow-right"></i>
                </span>
              </Link>
            </div>

            <!-- Footer -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 sm:pt-4 border-t border-line text-xs">
              <p class="text-zinc-400">
                Already have an account?
                <Link
                  href="/portal/login"
                  @click="markDismissed"
                  class="text-gold-light hover:text-white font-semibold ml-1 transition-colors"
                >
                  Sign in
                </Link>
              </p>

              <button
                type="button"
                @click="dismiss"
                class="text-zinc-400 hover:text-zinc-100 font-medium transition-colors cursor-pointer py-1"
              >
                Maybe later
              </button>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  enabled: {
    type: Boolean,
    default: true,
  },
  delayMs: {
    type: Number,
    default: 6000,
  },
});

const STORAGE_KEY = 'tournax_register_popup_dismissed';

const isOpen = ref(false);
let showTimer = null;
let previousBodyOverflow = '';

const lockBodyScroll = (lock) => {
  if (typeof document === 'undefined') return;
  if (lock) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
  } else {
    document.body.style.overflow = previousBodyOverflow;
  }
};

watch(isOpen, (open) => {
  lockBodyScroll(open);
});

const isAlreadyDismissed = () => {
  try {
    return window.sessionStorage.getItem(STORAGE_KEY) === '1';
  } catch {
    return false;
  }
};

const markDismissed = () => {
  try {
    window.sessionStorage.setItem(STORAGE_KEY, '1');
  } catch {
    // Ignore storage errors (e.g., restricted browsing modes)
  }
  isOpen.value = false;
};

const dismiss = () => {
  markDismissed();
};

const onKeydown = (e) => {
  if (e.key === 'Escape' && isOpen.value) {
    dismiss();
  }
};

onMounted(() => {
  window.addEventListener('keydown', onKeydown);

  if (!props.enabled || isAlreadyDismissed()) return;

  showTimer = setTimeout(() => {
    if (props.enabled && !isAlreadyDismissed()) {
      isOpen.value = true;
    }
  }, props.delayMs);
});

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown);
  lockBodyScroll(false);
  if (showTimer) {
    clearTimeout(showTimer);
    showTimer = null;
  }
});
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.25s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}
</style>

