<template>
  <div class="space-y-4">
    <div class="bg-surface border border-line rounded-2xl p-4 flex flex-wrap items-center gap-3">
      <ScrimDateNav :date="filters.date" label="Slot date" @change="emit('change-date', $event)" />
      <span class="text-[11px] text-zinc-500">Slot standings after results</span>
    </div>

    <div v-if="sessions.length === 0" class="bg-surface border border-line rounded-2xl p-10 text-center text-sm text-zinc-400">
      No sessions for this date.
    </div>

    <div
      v-for="session in sessions"
      :key="session.id"
      class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3"
    >
      <div>
        <h3 class="text-sm font-extrabold text-white">{{ session.slot?.label || 'Slot' }}</h3>
        <p class="text-[11px] text-zinc-500 mt-0.5">{{ session.status }} · {{ session.standings?.length || 0 }} ranked</p>
      </div>

      <div v-if="!(session.standings?.length)" class="rounded-xl bg-canvas border border-line px-4 py-6 text-center text-xs text-zinc-500">
        Standings appear after match results are entered for this session.
      </div>

      <div v-else class="space-y-1.5">
        <div
          v-for="row in session.standings"
          :key="row.rank + '-' + row.team?.id"
          class="flex items-center justify-between gap-3 rounded-xl bg-canvas border border-line px-3.5 py-2.5"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span class="text-xs font-black text-zinc-500 tabular-nums w-7">#{{ row.rank }}</span>
            <span class="text-xs font-bold text-zinc-100 truncate">{{ row.team?.name }}</span>
          </div>
          <span class="text-[11px] text-zinc-400 tabular-nums shrink-0">
            {{ row.points }} pts · {{ row.kills }} kills
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';

defineProps({
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['change-date']);
</script>
