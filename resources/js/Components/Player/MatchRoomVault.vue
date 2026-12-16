<template>
  <div
    v-if="roomAccess && !isCompleted"
    class="rounded-xl border"
    :class="[containerClass, compact ? 'p-2 space-y-1.5' : 'p-3.5 sm:p-4 space-y-3']"
  >
    <!-- Header Status Line -->
    <div class="flex flex-wrap items-center justify-between gap-1.5">
      <div class="flex items-center gap-1.5 min-w-0">
        <i :class="['bi', compact ? 'text-xs' : 'text-sm', headerIcon]"></i>
        <span :class="compact ? 'text-[10px] font-bold text-white truncate' : 'text-xs font-extrabold tracking-wide text-white'">
          {{ compact ? compactHeaderTitle : headerTitle }}
        </span>
      </div>

      <span
        v-if="roomAccess.isCheckedIn"
        class="inline-flex items-center gap-1 rounded-md bg-emerald-500/15 border border-emerald-500/30 font-extrabold uppercase tracking-wider text-emerald-300"
        :class="compact ? 'px-1.5 py-0.5 text-[8px]' : 'px-2 py-0.5 text-[10px]'"
      >
        <i class="bi bi-patch-check-fill"></i> {{ compact ? 'Checked In' : 'Squad Checked In' }}
      </span>
      <span
        v-else-if="roomAccess.checkInRequired"
        class="inline-flex items-center gap-1 rounded-md bg-amber-500/15 border border-amber-500/30 font-extrabold uppercase tracking-wider text-amber-300"
        :class="compact ? 'px-1.5 py-0.5 text-[8px]' : 'px-2 py-0.5 text-[10px]'"
      >
        Check-In Required
      </span>
    </div>

    <!-- Unlocked Room Credentials -->
    <div v-if="roomAccess.canViewRoom" class="grid grid-cols-1 gap-1.5" :class="compact ? '' : 'sm:grid-cols-2 sm:gap-2.5'">
      <div
        class="bg-slate-950/90 border border-slate-800 flex items-center justify-between gap-2"
        :class="compact ? 'rounded-lg px-2 py-1.5' : 'rounded-xl px-3.5 py-2.5'"
      >
        <div class="min-w-0">
          <p class="font-bold uppercase tracking-wider text-slate-500" :class="compact ? 'text-[8px]' : 'text-[10px]'">
            {{ compact ? 'Room ID' : 'Custom Room ID' }}
          </p>
          <p class="font-mono font-black text-cyan-300 truncate" :class="compact ? 'text-xs' : 'text-sm'">
            {{ roomAccess.roomId }}
          </p>
        </div>
        <button
          type="button"
          @click="copyValue('id', roomAccess.roomId)"
          class="rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 font-bold text-slate-200 cursor-pointer shrink-0 inline-flex items-center gap-1"
          :class="compact ? 'px-1.5 py-1 text-[9px]' : 'px-2.5 py-1.5 text-[11px]'"
        >
          <i :class="copiedField === 'id' ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy'"></i>
          <span>{{ copiedField === 'id' ? 'Copied' : 'Copy' }}</span>
        </button>
      </div>

      <div
        class="bg-slate-950/90 border border-slate-800 flex items-center justify-between gap-2"
        :class="compact ? 'rounded-lg px-2 py-1.5' : 'rounded-xl px-3.5 py-2.5'"
      >
        <div class="min-w-0">
          <p class="font-bold uppercase tracking-wider text-slate-500" :class="compact ? 'text-[8px]' : 'text-[10px]'">
            {{ compact ? 'Password' : 'Room Password' }}
          </p>
          <p class="font-mono font-black text-white truncate" :class="compact ? 'text-xs' : 'text-sm'">
            {{ roomAccess.roomPassword || 'No Password' }}
          </p>
        </div>
        <button
          v-if="roomAccess.roomPassword"
          type="button"
          @click="copyValue('pass', roomAccess.roomPassword)"
          class="rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 font-bold text-slate-200 cursor-pointer shrink-0 inline-flex items-center gap-1"
          :class="compact ? 'px-1.5 py-1 text-[9px]' : 'px-2.5 py-1.5 text-[11px]'"
        >
          <i :class="copiedField === 'pass' ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy'"></i>
          <span>{{ copiedField === 'pass' ? 'Copied' : 'Copy' }}</span>
        </button>
      </div>
    </div>

    <!-- Locked Room / Pending Check-In CTA -->
    <div v-else class="flex flex-col gap-2" :class="compact ? '' : 'sm:flex-row sm:items-center sm:justify-between gap-3'">
      <p class="text-slate-300 leading-relaxed" :class="compact ? 'text-[10px]' : 'text-xs'">
        <template v-if="roomAccess.canCheckIn && roomAccess.roomPublished">
          {{ compact ? 'Check in to unlock Room ID & Password.' : 'Room credentials are published and ready. Check in your squad now to unlock the Room ID and Password.' }}
        </template>
        <template v-else-if="roomAccess.canCheckIn">
          {{ compact ? 'Check in to confirm attendance.' : 'Check in to confirm attendance for this tournament. Room credentials will unlock automatically once published.' }}
        </template>
        <template v-else-if="roomAccess.roomPublished">
          {{ compact ? 'Complete check-in to view room credentials.' : 'Room credentials are restricted until your squad completes check-in.' }}
        </template>
        <template v-else>
          {{ compact ? 'Room ID & Password pending organizer publish.' : 'Room ID & Password will appear here once published by the tournament organizer.' }}
        </template>
      </p>

      <button
        v-if="roomAccess.canCheckIn && tournamentId && teamId"
        type="button"
        @click="checkInNow"
        :disabled="checkingIn"
        class="bg-amber-400 hover:bg-amber-300 active:scale-95 disabled:opacity-50 text-slate-950 font-extrabold transition-all cursor-pointer shrink-0 inline-flex items-center justify-center gap-1"
        :class="compact ? 'px-2.5 py-1.5 rounded-lg text-[10px]' : 'px-4 py-2 rounded-xl text-xs gap-1.5'"
      >
        <i class="bi bi-check2-circle"></i>
        <span>{{ checkingIn ? 'Checking In...' : (compact ? 'Check In' : 'Check In Squad') }}</span>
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
  compact: { type: Boolean, default: false },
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

const compactHeaderTitle = computed(() => {
  if (props.roomAccess?.canViewRoom) return 'Room Unlocked';
  if (props.roomAccess?.canCheckIn) return 'Check-In';
  return 'Room Vault';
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
