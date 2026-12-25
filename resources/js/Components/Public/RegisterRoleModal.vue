<template>
  <Teleport to="body">
    <Transition name="modal-fade">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-canvas/80 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="register-role-modal-title"
        @click.self="dismiss"
      >
        <div class="relative w-full max-w-2xl tx-card-ticket tx-card-ticket-gold shadow-2xl overflow-hidden">

          <!-- Close button -->
          <button
            type="button"
            @click="dismiss"
            aria-label="Close registration popup"
            class="tx-btn-cut-sm absolute top-5 right-6 w-8 h-8 bg-elevated hover:bg-line border border-line text-zinc-400 hover:text-white flex items-center justify-center transition-colors cursor-pointer"
          >
            <i class="bi bi-x-lg text-xs"></i>
          </button>

          <div class="p-6 sm:p-8 space-y-6">
            <!-- Header -->
            <div class="space-y-2 pr-8">
              <div class="tx-tag-cut inline-flex items-center gap-2 px-3 py-1 bg-gold/10 border border-gold/30 text-[11px] font-mono font-bold uppercase tracking-wider text-gold-light">
                <span class="w-1.5 h-1.5 bg-emerald-400 animate-pulse"></span>
                Join TournaX Free
              </div>
              <h2
                id="register-role-modal-title"
                class="text-2xl sm:text-3xl font-bold text-white tracking-tight"
              >
                How do you want to get started?
              </h2>
              <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                Pick your role to create a free account and jump straight into tournaments or daily scrim lobbies.
              </p>
            </div>

            <!-- Role Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <!-- Player Card -->
              <Link
                href="/portal/register?role=player"
                @click="markDismissed"
                class="group tx-card-ticket-sm tx-card-ticket-hover p-5 flex flex-col justify-between gap-5"
                style="background-color: var(--color-canvas);"
              >
                <div class="space-y-3">
                  <div class="tx-tag-cut w-11 h-11 bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-xl">
                    <i class="bi bi-controller"></i>
                  </div>
                  <div class="space-y-1">
                    <h3 class="text-base font-bold text-white group-hover:text-emerald-300 transition-colors">
                      Register as Player
                    </h3>
                    <p class="text-xs text-zinc-400 leading-relaxed">
                      Compete in BGMI, Free Fire MAX &amp; esports events with your squad.
                    </p>
                  </div>
                  <ul class="space-y-1.5 text-[11px] text-zinc-300">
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
                class="group tx-card-ticket-sm tx-card-ticket-gold tx-card-ticket-hover p-5 flex flex-col justify-between gap-5"
                style="background-color: var(--color-canvas);"
              >
                <div class="space-y-3">
                  <div class="tx-tag-cut w-11 h-11 bg-gold/15 border border-gold/35 flex items-center justify-center text-gold-light text-xl">
                    <i class="bi bi-trophy-fill"></i>
                  </div>
                  <div class="space-y-1">
                    <h3 class="text-base font-bold text-white group-hover:text-gold-light transition-colors">
                      Register as Organizer
                    </h3>
                    <p class="text-xs text-zinc-400 leading-relaxed">
                      Host structured brackets, scrim series, and live broadcasts with ease.
                    </p>
                  </div>
                  <ul class="space-y-1.5 text-[11px] text-zinc-300">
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
            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-line text-xs">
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
                class="text-zinc-500 hover:text-zinc-200 font-medium transition-colors cursor-pointer"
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
import { onBeforeUnmount, onMounted, ref } from 'vue';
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

