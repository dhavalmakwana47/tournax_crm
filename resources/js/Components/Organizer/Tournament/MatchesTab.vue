<template>
  <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-line pb-5">
      <div>
        <h3 class="text-base font-black text-white flex items-center gap-2">
          <i class="bi bi-calendar2-week text-zinc-200"></i>
          Match Schedule
        </h3>
        <p class="text-xs text-zinc-400 mt-0.5">
          View, filter, and bulk-schedule matches across all lobby groups without hunting through nested folders.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          v-if="allGroups.length > 0"
          type="button"
          @click="emit('bulk-matches', { round: selectedRoundObject, group: selectedGroupObject })"
          class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all  flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-lightning-charge-fill"></i>
          <span>Quick Generate Matches</span>
        </button>

        <button
          v-if="allGroups.length > 0"
          type="button"
          @click="emit('create-match', { round: selectedRoundObject || firstRound, group: selectedGroupObject || availableGroups[0]?.group || allGroups[0].group })"
          class="bg-elevated hover:bg-line text-zinc-200 border border-line text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Add Single Match</span>
        </button>
      </div>
    </div>

    <!-- Filters Bar -->
    <div v-if="allGroups.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <select
        v-model="filterStageId"
        class="bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-xs text-zinc-200 focus:outline-none focus:border-accent"
      >
        <option value="all">All Stages</option>
        <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>

      <select
        v-model="filterRoundId"
        class="bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-xs text-zinc-200 focus:outline-none focus:border-accent"
      >
        <option value="all">All Rounds</option>
        <option v-for="r in availableRounds" :key="r.id" :value="r.id">{{ r.stageName }} → {{ r.name }}</option>
      </select>

      <select
        v-model="filterGroupId"
        class="bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-xs text-zinc-200 focus:outline-none focus:border-accent"
      >
        <option value="all">All Lobby Groups</option>
        <option v-for="g in availableGroups" :key="g.id" :value="g.id">{{ g.label }}</option>
      </select>

      <select
        v-model="filterStatus"
        class="bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-xs text-zinc-200 focus:outline-none focus:border-accent"
      >
        <option value="all">All Statuses</option>
        <option value="scheduled">Scheduled</option>
        <option value="live">Live</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>

    <!-- Empty State -->
    <div
      v-if="allGroups.length === 0"
      class="py-12 px-4 text-center border-2 border-dashed border-line rounded-2xl bg-canvas space-y-3"
    >
      <p class="text-xs text-zinc-400">Create a Stage, Round, and Lobby Group first before scheduling matches.</p>
      <button
        type="button"
        @click="emit('navigate-tab', 'structure')"
        class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2 rounded-xl cursor-pointer"
      >
        Go to Structure & Lobbies
      </button>
    </div>

    <div
      v-else-if="filteredMatches.length === 0"
      class="py-12 px-4 text-center border-2 border-dashed border-line rounded-2xl bg-canvas space-y-3"
    >
      <i class="bi bi-calendar-x text-3xl text-zinc-600 block"></i>
      <h4 class="text-sm font-bold text-white">No Matches Found</h4>
      <p class="text-xs text-zinc-400">Use Quick Generate Matches to populate matches across your lobbies in seconds.</p>
    </div>

    <!-- Flat Scannable Match Table/Cards -->
    <div v-else class="space-y-2.5">
      <div
        v-for="item in filteredMatches"
        :key="item.match.id"
        class="p-4 rounded-xl bg-canvas border border-line hover:border-line transition-all flex flex-col xl:flex-row xl:items-center justify-between gap-4 overflow-hidden"
      >
        <div class="flex items-start gap-3.5 min-w-0 flex-1">
          <div class="w-10 h-10 rounded-xl bg-surface border border-line flex items-center justify-center font-mono font-black text-xs text-zinc-200 flex-shrink-0">
            M{{ item.match.match_number }}
          </div>

          <div class="space-y-1 min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-sm font-bold text-white">
                {{ item.match.name || `Match ${item.match.match_number}` }}
              </span>
              <span :class="['text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md border', getMatchStatusClass(item.match.status)]">
                {{ item.match.status }}
              </span>
              <span
                v-if="pendingDisputeCount(item.match) > 0"
                class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md border bg-amber-500/15 border-amber-500/35 text-amber-300 inline-flex items-center gap-1"
              >
                <i class="bi bi-flag-fill text-[9px]"></i>
                {{ pendingDisputeCount(item.match) }} Dispute
              </span>
              <span
                v-else-if="pendingProofCount(item.match) > 0"
                class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md border bg-sky-500/15 border-sky-500/35 text-sky-300 inline-flex items-center gap-1"
              >
                <i class="bi bi-images text-[9px]"></i>
                {{ pendingProofCount(item.match) }} Proof
              </span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] text-zinc-400">
              <span class="text-zinc-200 font-semibold">{{ item.stageName }} / {{ item.roundName }} / {{ item.group.name }}</span>
              <span class="text-zinc-600">•</span>
              <span class="flex items-center gap-1">
                <i class="bi bi-geo-alt text-zinc-200"></i>
                {{ item.match.map || 'Erangel' }}
              </span>
              <span class="text-zinc-600">•</span>
              <span>{{ item.match.scheduled_at ? formatDate(item.match.scheduled_at) : 'Time TBD' }}</span>
              <span class="text-zinc-600">•</span>
              <span class="text-zinc-200 font-semibold">
                {{ unwrapList(item.match.teams).length }} Squads
              </span>
              <span v-if="unwrapList(item.match.results).length > 0" class="text-zinc-600">•</span>
              <span v-if="unwrapList(item.match.results).length > 0" class="text-emerald-400 font-semibold">
                Results Recorded
              </span>
              <span v-if="item.match.room_id" class="text-zinc-600">•</span>
              <span
                v-if="item.match.room_id"
                :class="[
                  'inline-flex items-center gap-1 font-mono font-semibold',
                  item.match.room_published_at ? 'text-cyan-300' : 'text-amber-300'
                ]"
              >
                <i class="bi bi-key-fill text-[10px]"></i>
                Room {{ item.match.room_id }} ({{ item.match.room_published_at ? 'Published' : 'Hidden' }})
              </span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full xl:w-auto xl:justify-end min-w-0">
          <button
            v-if="item.match.room_id"
            type="button"
            @click="toggleRoomPublish(item.match)"
            :class="[
              'px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5',
              item.match.room_published_at
                ? 'bg-emerald-500/15 hover:bg-emerald-500/25 border-emerald-500/35 text-emerald-300'
                : 'bg-amber-500/15 hover:bg-amber-500/25 border-amber-500/35 text-amber-300'
            ]"
            :title="item.match.room_published_at ? 'Hide room credentials from players' : 'Publish room credentials to slotted squads'"
          >
            <i :class="item.match.room_published_at ? 'bi bi-unlock-fill text-[11px]' : 'bi bi-lock-fill text-[11px]'"></i>
            <span>{{ item.match.room_published_at ? 'Hide Room' : 'Publish Room' }}</span>
          </button>
          <Link
            :href="`/organizer/matches/${item.match.id}/live`"
            class="px-3 py-1.5 rounded-lg bg-rose-600/15 hover:bg-rose-600/30 border border-rose-500/40 text-rose-300 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-broadcast text-[11px]"></i>
            <span>Live Scorer</span>
            <span
              v-if="organizerPlan && !organizerPlan.allow_live_scorer"
              class="text-[9px] font-black uppercase px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30"
            >
              Pro
            </span>
          </Link>
          <Link
            :href="`/organizer/matches/${item.match.id}/proofs`"
            :class="[
              'px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5',
              pendingDisputeCount(item.match) > 0
                ? 'bg-amber-500/15 hover:bg-amber-500/25 border-amber-500/40 text-amber-300'
                : totalSubmissionsCount(item.match) > 0
                  ? 'bg-sky-500/15 hover:bg-sky-500/25 border-sky-500/35 text-sky-300'
                  : 'bg-elevated hover:bg-line border-line text-zinc-200'
            ]"
            title="Open proof & score dispute list for this match"
          >
            <i class="bi bi-images text-[11px]"></i>
            <span>
              View Proofs{{ totalSubmissionsCount(item.match) > 0 ? ` (${totalSubmissionsCount(item.match)})` : '' }}
            </span>
          </Link>
          <button
            type="button"
            @click="emit('manage-results', { group: item.group, match: item.match })"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-100 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-trophy text-[11px]"></i>
            <span>{{ unwrapList(item.match.results).length > 0 ? 'View / Edit Results' : 'Submit Results' }}</span>
          </button>
          <button
            type="button"
            @click="emit('manage-lineup', { group: item.group, match: item.match })"
            class="px-3 py-1.5 rounded-lg bg-accent/15 hover:bg-accent/25 border border-accent/40 text-zinc-100 text-xs font-semibold transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-list-ol text-[11px]"></i>
            <span>Lineup & Slots ({{ unwrapList(item.match.teams).length }})</span>
          </button>
          <button
            type="button"
            @click="emit('edit-match', { group: item.group, match: item.match })"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-200 text-xs font-bold transition-colors cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-pencil text-[10px]"></i>
            <span>Edit</span>
          </button>
          <button
            type="button"
            @click="emit('delete-match', { match: item.match, group: item.group })"
            class="p-2 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
            title="Delete Match"
          >
            <i class="bi bi-trash text-xs"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const organizerPlan = computed(() => page.props.auth?.user?.organizer_plan || null);
import {
  formatDate,
  getGroups,
  getMatches,
  getMatchStatusClass,
  getRounds,
  unwrapList,
} from './tournamentHelpers';

const props = defineProps({
  stages: { type: Array, default: () => [] },
});

const emit = defineEmits([
  'create-match',
  'edit-match',
  'delete-match',
  'manage-lineup',
  'manage-results',
  'bulk-matches',
  'navigate-tab',
]);

const filterStageId = ref('all');
const filterRoundId = ref('all');
const filterGroupId = ref('all');
const filterStatus = ref('all');

function toggleRoomPublish(match) {
  router.patch(
    '/organizer/matches/room',
    {
      match_id: match.id,
      room_id: match.room_id,
      room_password: match.room_password || null,
      publish_room: !match.room_published_at,
    },
    { preserveScroll: true },
  );
}

const availableRounds = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    if (filterStageId.value !== 'all' && s.id !== filterStageId.value) return;
    getRounds(s).forEach((r) => {
      list.push({ ...r, stageName: s.name });
    });
  });
  return list;
});

const firstRound = computed(() => availableRounds.value[0] || null);

const allGroups = computed(() => {
  const list = [];
  props.stages.forEach((s) => {
    getRounds(s).forEach((r) => {
      getGroups(r).forEach((g) => {
        list.push({
          id: g.id,
          stageId: s.id,
          roundId: r.id,
          round: r,
          group: g,
          label: `${s.name} → ${r.name} → ${g.name}`,
        });
      });
    });
  });
  return list;
});

const availableGroups = computed(() =>
  allGroups.value.filter((g) => {
    if (filterStageId.value !== 'all' && g.stageId !== filterStageId.value) return false;
    if (filterRoundId.value !== 'all' && g.roundId !== filterRoundId.value) return false;
    return true;
  })
);

watch(filterStageId, () => {
  filterRoundId.value = 'all';
  filterGroupId.value = 'all';
});

watch(filterRoundId, () => {
  filterGroupId.value = 'all';
});

const selectedRoundObject = computed(() =>
  availableRounds.value.find((r) => r.id === filterRoundId.value) || firstRound.value
);

const selectedGroupObject = computed(() =>
  availableGroups.value.find((g) => g.id === filterGroupId.value)?.group || null
);

const filteredMatches = computed(() => {
  const items = [];
  props.stages.forEach((s) => {
    if (filterStageId.value !== 'all' && s.id !== filterStageId.value) return;
    getRounds(s).forEach((r) => {
      if (filterRoundId.value !== 'all' && r.id !== filterRoundId.value) return;
      getGroups(r).forEach((g) => {
        if (filterGroupId.value !== 'all' && g.id !== filterGroupId.value) return;
        getMatches(g).forEach((m) => {
          if (filterStatus.value !== 'all' && m.status !== filterStatus.value) return;
          items.push({
            stageName: s.name,
            roundName: r.name,
            group: g,
            match: m,
          });
        });
      });
    });
  });
  return items;
});

function pendingDisputeCount(match) {
  return unwrapList(match?.submissions).filter((s) => s.type === 'dispute' && s.status === 'pending').length;
}

function pendingProofCount(match) {
  return unwrapList(match?.submissions).filter((s) => s.status === 'pending').length;
}

function totalSubmissionsCount(match) {
  return unwrapList(match?.submissions).length;
}
</script>

