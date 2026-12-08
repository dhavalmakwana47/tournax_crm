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
          @click="emit('confirm')"
          :disabled="isDeleting"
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
import { computed } from 'vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  target: { type: Object, default: null },
  isDeleting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);

const modalTitle = computed(() => {
  if (props.target?.type === 'group_seeding') {
    return 'Reset Group Seeding?';
  }
  return `Delete ${props.target?.type?.replace('_', ' ')}?`;
});

const actionPrompt = computed(() =>
  props.target?.type === 'group_seeding'
    ? 'Are you sure you want to clear all seeded squads from'
    : 'Are you sure you want to remove'
);

const confirmButtonLabel = computed(() =>
  props.target?.type === 'group_seeding' ? 'Confirm Reset' : 'Confirm Delete'
);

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
    default:
      return 'This match and any recorded results will be removed.';
  }
});
</script>

