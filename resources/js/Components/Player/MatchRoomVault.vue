<template>
  <div v-if="roomAccess && !isCompleted" class="rounded-xl border p-3.5 sm:p-4 space-y-3" :class="containerClass">
    <!-- Header Status Line -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <i :class="['bi text-sm', headerIcon]"></i>
        <span class="text-xs font-extrabold tracking-wide text-white">{{ headerTitle }}</span>
      </div>

      <span
        v-if="roomAccess.isCheckedIn"
        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-extrabold uppercase tracking-wider text-emerald-300"
      >
        <i class="bi bi-patch-check-fill"></i> Squad Checked In
      </span>
      <span
        v-else-if="roomAccess.checkInRequired"
        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-500/15 border border-amber-500/30 text-[10px] font-extrabold uppercase tracking-wider text-amber-300"
      >
        Check-In Required
      </span>
    </div>

    <!-- Unlocked Room Credentials -->
    <div v-if="roomAccess.canViewRoom" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
      <div class="bg-slate-950/90 border border-slate-800 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Custom Room ID</p>
          <p class="text-sm font-mono font-black text-cyan-300 truncate">{{ roomAccess.roomId }}</p>
        </div>
        <button
          type="button"
          @click="copyValue('id', roomAccess.roomId)"
          class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 cursor-pointer shrink-0 inline-flex items-center gap-1"
        >
          <i :class="copiedField === 'id' ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy'"></i>
          <span>{{ copiedField === 'id' ? 'Copied' : 'Copy' }}</span>
        </button>
      </div>

      <div class="bg-slate-950/90 border border-slate-800 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2">
        <div class="min-w-0">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Room Password</p>
          <p class="text-sm font-mono font-black text-white truncate">{{ roomAccess.roomPassword || 'No Password' }}</p>
        </div>
        <button
          v-if="roomAccess.roomPassword"
          type="button"
          @click="copyValue('pass', roomAccess.roomPassword)"
          class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 cursor-pointer shrink-0 inline-flex items-center gap-1"
        >
          <i :class="copiedField === 'pass' ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy'"></i>
          <span>{{ copiedField === 'pass' ? 'Copied' : 'Copy' }}</span>
        </button>
      </div>
    </div>

    <!-- Locked Room / Pending Check-In CTA -->
    <div v-else class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <p class="text-xs text-slate-300 leading-relaxed">
        <template v-if="roomAccess.canCheckIn && roomAccess.roomPublished">
          Room credentials are published and ready. Check in your squad now to unlock the Room ID and Password.
        </template>
        <template v-else-if="roomAccess.canCheckIn">
          Check in to confirm attendance for this tournament. Room credentials will unlock automatically once published.
        </template>
        <template v-else-if="roomAccess.roomPublished">
          Room credentials are restricted until your squad completes check-in.
        </template>
        <template v-else>
          Room ID &amp; Password will appear here once published by the tournament organizer.
        </template>
      </p>

      <button
        v-if="roomAccess.canCheckIn && tournamentId && teamId"
        type="button"
        @click="checkInNow"
        :disabled="checkingIn"
        class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 active:scale-95 disabled:opacity-50 text-slate-950 text-xs font-extrabold transition-all cursor-pointer shrink-0 inline-flex items-center justify-center gap-1.5"
      >
        <i class="bi bi-check2-circle"></i>
        <span>{{ checkingIn ? 'Checking In...' : 'Check In Squad' }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  roomAccess: { type: Object, default: null },
  tournamentId: { type: Number, default: null },
  teamId: { type: Number, default: null },
  isCompleted: { type: Boolean, default: false },
});

const copiedField = ref(null);
const checkingIn = ref(false);

const containerClass = computed(() => {
  if (props.roomAccess?.canViewRoom) {
    return 'bg-cyan-950/25 border-cyan-500/35';
  }
  if (props.roomAccess?.canCheckIn) {
    return 'bg-amber-950/25 border-amber-500/30';
  }
  return 'bg-slate-950/60 border-slate-800';
});

const headerIcon = computed(() => {
  if (props.roomAccess?.canViewRoom) return 'bi-key-fill text-cyan-400';
  if (props.roomAccess?.canCheckIn) return 'bi-shield-check text-amber-400';
  return 'bi-lock-fill text-slate-400';
});

const headerTitle = computed(() => {
  if (props.roomAccess?.canViewRoom) return 'Lobby Room Vault Unlocked';
  if (props.roomAccess?.canCheckIn) return 'Check-In & Lobby Access';
  return 'Lobby Room Vault';
});

function checkInNow() {
  if (!props.tournamentId || !props.teamId || checkingIn.value) return;
  checkingIn.value = true;
  router.post(
    '/player/tournaments/check-in',
    { tournament_id: props.tournamentId, team_id: props.teamId },
    {
      preserveScroll: true,
      onFinish: () => {
        checkingIn.value = false;
      },
    },
  );
}

async function copyValue(field, value) {
  if (!value || !navigator?.clipboard) return;
  try {
    await navigator.clipboard.writeText(value);
    copiedField.value = field;
    setTimeout(() => {
      if (copiedField.value === field) copiedField.value = null;
    }, 1800);
  } catch {
    copiedField.value = null;
  }
}
</script>

