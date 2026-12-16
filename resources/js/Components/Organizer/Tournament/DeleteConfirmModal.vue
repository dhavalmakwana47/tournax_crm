<template>
  <div
    v-if="show"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-canvas/80 backdrop-blur-sm"
  >
    <div class="bg-surface border border-red-500/30 rounded-2xl w-full max-w-sm p-6 space-y-4 shadow-lg relative text-center">
      <div class="w-12 h-12 rounded-2xl bg-red-950/40 border border-red-500/30 text-red-400 flex items-center justify-center mx-auto text-xl">
        <i class="bi bi-exclamation-triangle-fill"></i>
      </div>

      <div class="space-y-1">
        <h4 class="text-sm font-bold text-white capitalize">
          {{ modalTitle }}
        </h4>
        <p class="text-xs text-zinc-400">
          {{ actionPrompt }} <strong class="text-white">"{{ target?.name }}"</strong>?
          <span class="block mt-1.5 text-red-400/90 text-[11px]">
            {{ warningText }}
          </span>
        </p>
      </div>

      <div
        v-if="teamWarning"
        class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2.5 text-left space-y-1.5"
      >
        <p class="text-[11px] font-bold text-amber-300 flex items-center gap-1.5">
          <i class="bi bi-people-fill"></i>
          {{ teamWarning }}
        </p>
        <p v-if="teamNamesPreview" class="text-[10px] text-amber-200/80 leading-relaxed">
          {{ teamNamesPreview }}
        </p>
      </div>

      <div v-if="requiresTypedDelete" class="space-y-1.5 text-left">
        <label class="block text-[11px] font-semibold text-zinc-400">
          Type <span class="font-mono text-red-300">delete</span> to confirm
        </label>
        <input
          v-model="confirmText"
          type="text"
          autocomplete="off"
          spellcheck="false"
          placeholder="delete"
          class="w-full rounded-xl bg-canvas border border-line px-3 py-2.5 text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-red-500/50"
          @keyup.enter="tryConfirm"
        />
      </div>

      <div class="flex items-center justify-center gap-2.5 pt-2">
        <button
          type="button"
          @click="emit('close')"
          class="px-4 py-2 rounded-xl bg-elevated hover:bg-line text-zinc-300 text-xs font-bold transition-all cursor-pointer"
        >
          Cancel
        </button>
        <button
          type="button"
          @click="tryConfirm"
          :disabled="!canConfirm"
          class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white text-xs font-bold transition-all shadow-lg shadow-red-600/20 cursor-pointer flex items-center gap-1.5"
        >
          <span v-if="isDeleting" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <span>{{ confirmButtonLabel }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  target: { type: Object, default: null },
  isDeleting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);

const confirmText = ref('');

watch(
  () => [props.show, props.target?.id, props.target?.type],
  ([isOpen]) => {
    if (isOpen) confirmText.value = '';
  },
);

const teamCount = computed(() => Number(props.target?.teamCount || 0));

const requiresTypedDelete = computed(() =>
  Boolean(props.target?.requireTypeConfirm) || (props.target?.type === 'slot' && teamCount.value > 0),
);

const teamWarning = computed(() => {
  if (props.target?.type !== 'slot' || teamCount.value <= 0) return '';
  const n = teamCount.value;
  return `${n} team${n === 1 ? '' : 's'} registered in this slot. Deleting removes their bookings.`;
});

const teamNamesPreview = computed(() => {
  const names = props.target?.teamNames;
  if (!Array.isArray(names) || names.length === 0) return '';
  const shown = names.slice(0, 6);
  const extra = names.length - shown.length;
  return shown.join(', ') + (extra > 0 ? ` +${extra} more` : '');
});

const modalTitle = computed(() => {
  if (props.target?.type === 'group_seeding') {
    return 'Reset Group Seeding?';
  }
  if (props.target?.type === 'slot') {
    return 'Delete slot?';
  }
  return `Delete ${props.target?.type?.replace('_', ' ')}?`;
});

const actionPrompt = computed(() =>
  props.target?.type === 'group_seeding'
    ? 'Are you sure you want to clear all seeded squads from'
    : 'Are you sure you want to remove',
);

const confirmButtonLabel = computed(() =>
  props.target?.type === 'group_seeding' ? 'Confirm Reset' : 'Confirm Delete',
);

const canConfirm = computed(() => {
  if (props.isDeleting) return false;
  if (!requiresTypedDelete.value) return true;
  return confirmText.value.trim().toLowerCase() === 'delete';
});

const warningText = computed(() => {
  switch (props.target?.type) {
    case 'stage':
      return 'All nested rounds, lobby groups, and matches inside this stage will be permanently removed.';
    case 'round':
      return 'All lobby groups and matches inside this round will be permanently removed.';
    case 'group':
      return 'Assigned squad slots and scheduled matches for this lobby will be removed.';
    case 'team':
      return 'This squad and all its registered players will be removed from the tournament.';
    case 'player':
      return 'This player will be removed from the squad roster.';
    case 'group_team':
      return `This squad will be unassigned from ${props.target?.parentName || 'the lobby'}.`;
    case 'group_seeding':
      return 'All squads in this lobby group will return to Unassigned Squads and be cleared from unscored match lineups.';
    case 'point_system':
      return 'This custom scoring rule will be removed and the lobby will fall back to default scoring.';
    case 'match_results':
      return 'All recorded team & player points for this match will be cleared, leaderboards recalculated, and match status reverted to Scheduled.';
    case 'slot':
      return teamCount.value > 0
        ? 'This cannot be undone. Type delete below to permanently remove this slot and all registered teams.'
        : 'Bookings and matches for this slot date will be permanently removed.';
    case 'scrim_match':
      return 'This match will be removed from the session. Recorded results cannot be recovered.';
    case 'scrim_player':
      return 'This player will be removed from the squad roster.';
    default:
      return 'This match and any recorded results will be removed.';
  }
});

function tryConfirm() {
  if (!canConfirm.value) return;
  emit('confirm');
}
</script>
