<template>
  <div v-if="team" class="fixed inset-0 z-50 flex justify-end bg-canvas/80 backdrop-blur-sm">
    <!-- Backdrop click to close -->
    <div class="flex-1" @click="emit('close')"></div>

    <!-- Drawer Panel -->
    <div class="w-full max-w-xl bg-surface border-l border-line h-full flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex flex-wrap items-center justify-between gap-3 bg-surface">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-xl bg-elevated border border-line flex items-center justify-center text-sm font-black text-zinc-200 uppercase flex-shrink-0">
            {{ team.short_name || team.name.slice(0, 3) }}
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="text-base font-black text-white truncate">{{ team.name }}</h3>
              <span v-if="team.short_name" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-elevated text-zinc-300">
                [{{ team.short_name }}]
              </span>
            </div>
            <p class="text-[11px] text-zinc-400">
              {{ players.length }} / {{ maxPlayers }} players enrolled
              <span v-if="team.country"> • {{ team.country }}</span>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="emit('edit-team', team)"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-200 text-xs font-bold cursor-pointer"
          >
            Edit Squad
          </button>
          <button
            type="button"
            @click="emit('close')"
            class="p-2 rounded-lg text-zinc-400 hover:text-white hover:bg-elevated cursor-pointer"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>

      <!-- Body -->
      <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 sm:space-y-6">
        <!-- Quick Inline Add/Edit Player Form -->
        <div class="bg-canvas border border-line rounded-2xl p-4 space-y-3">
          <div class="flex items-center justify-between">
            <h4 class="text-xs font-extrabold text-white flex items-center gap-2">
              <i :class="['bi', editingPlayerId ? 'bi-pencil-square text-zinc-200' : 'bi-person-plus-fill text-zinc-200']"></i>
              <span>{{ editingPlayerId ? 'Edit Player' : 'Quick Add Player to Roster' }}</span>
            </h4>
            <button
              v-if="editingPlayerId"
              type="button"
              @click="resetPlayerForm"
              class="text-[11px] text-zinc-400 hover:text-white cursor-pointer"
            >
              Cancel Edit
            </button>
          </div>

          <form @submit.prevent="submitPlayer" class="space-y-3 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">In-Game Name (IGN) *</label>
                <input
                  v-model="playerForm.name"
                  type="text"
                  required
                  placeholder="e.g. JonathanOP"
                  class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:border-accent"
                />
                <p v-if="playerForm.errors.name" class="text-red-400 text-[10px] mt-1">{{ playerForm.errors.name }}</p>
              </div>

              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">Game UID / ID</label>
                <input
                  v-model="playerForm.game_uid"
                  type="text"
                  placeholder="e.g. 512349876"
                  class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white font-mono placeholder-zinc-500 focus:outline-none focus:border-accent"
                />
                <p v-if="playerForm.errors.game_uid" class="text-red-400 text-[10px] mt-1">{{ playerForm.errors.game_uid }}</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">Role</label>
                <select
                  v-model="playerForm.role"
                  class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white focus:outline-none focus:border-accent"
                >
                  <option v-for="r in playerRoleOptions" :key="r.value" :value="r.value">{{ r.label }}</option>
                </select>
              </div>

              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">Country</label>
                <input
                  v-model="playerForm.country"
                  type="text"
                  maxlength="4"
                  placeholder="IN"
                  class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white uppercase focus:outline-none focus:border-accent"
                />
              </div>

              <button
                type="submit"
                :disabled="playerForm.processing"
                class="w-full py-2 px-4 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-bold cursor-pointer flex items-center justify-center gap-1.5"
              >
                <span v-if="playerForm.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <i v-else class="bi bi-check-lg"></i>
                <span>{{ editingPlayerId ? 'Save Player' : 'Add Player' }}</span>
              </button>
            </div>
          </form>
        </div>

        <!-- Current Roster List -->
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <h4 class="text-xs font-black uppercase tracking-wider text-zinc-400">
              Current Roster ({{ players.length }})
            </h4>
            <span
              :class="[
                'text-[10px] font-bold px-2 py-0.5 rounded-md border',
                players.length >= maxPlayers
                  ? 'bg-elevated border-line text-emerald-400'
                  : 'bg-elevated border-line text-zinc-400'
              ]"
            >
              {{ players.length >= maxPlayers ? 'Roster Full' : `${maxPlayers - players.length} slot(s) open` }}
            </span>
          </div>

          <div v-if="players.length === 0" class="py-8 text-center rounded-xl border border-dashed border-line text-xs text-zinc-500">
            No players added yet. Use the quick form above to add players one after another.
          </div>

          <div v-else class="space-y-2">
            <div
              v-for="player in players"
              :key="player.id"
              class="p-3.5 rounded-xl bg-canvas border border-line flex items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-elevated border border-line text-zinc-300 flex items-center justify-center text-xs flex-shrink-0">
                  <i class="bi bi-person-fill"></i>
                </span>
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-white truncate">{{ player.name }}</span>
                    <span
                      :class="[
                        'text-[9px] font-bold px-1.5 py-0.5 rounded border uppercase flex items-center gap-1',
                        getPlayerRoleBadge(player.role).bg
                      ]"
                    >
                      <i :class="['bi', getPlayerRoleBadge(player.role).icon]"></i>
                      {{ getPlayerRoleBadge(player.role).label }}
                    </span>
                  </div>
                  <div class="text-[11px] text-zinc-400 mt-0.5">
                    UID: <code class="text-zinc-200 font-mono">{{ player.game_uid || 'N/A' }}</code>
                    <span v-if="player.country" class="ml-2 uppercase text-zinc-500">• {{ player.country }}</span>
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-1.5 flex-shrink-0">
                <button
                  type="button"
                  @click="startEditPlayer(player)"
                  class="p-1.5 rounded-lg bg-elevated hover:bg-line text-zinc-300 cursor-pointer"
                  title="Edit Player"
                >
                  <i class="bi bi-pencil text-[10px]"></i>
                </button>
                <button
                  type="button"
                  @click="emit('delete-player', { team, player })"
                  class="p-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 text-red-400 cursor-pointer"
                  title="Remove Player"
                >
                  <i class="bi bi-trash text-[10px]"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
  defaultPlayerRoles,
  getPlayerRoleBadge,
  getTeamPlayers,
} from './tournamentHelpers';

const props = defineProps({
  team: { type: Object, default: null },
  tournamentId: { type: Number, required: true },
  maxPlayers: { type: Number, default: 4 },
  metadata: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['close', 'edit-team', 'delete-player']);

const players = computed(() => getTeamPlayers(props.team));
const playerRoleOptions = computed(() =>
  props.metadata?.player_roles?.length ? props.metadata.player_roles : defaultPlayerRoles
);

const editingPlayerId = ref(null);

const playerForm = useForm({
  tournament_id: props.tournamentId,
  team_id: null,
  player_id: null,
  name: '',
  game_uid: '',
  role: 'fragger',
  country: 'US',
});

const resetPlayerForm = () => {
  editingPlayerId.value = null;
  playerForm.clearErrors();
  playerForm.reset();
  playerForm.tournament_id = props.tournamentId;
  playerForm.team_id = props.team?.id || null;
  playerForm.role = 'fragger';
  playerForm.country = props.team?.country || 'US';
};

watch(
  () => props.team?.id,
  () => resetPlayerForm(),
  { immediate: true }
);

const startEditPlayer = (player) => {
  editingPlayerId.value = player.id;
  playerForm.clearErrors();
  playerForm.tournament_id = props.tournamentId;
  playerForm.team_id = props.team.id;
  playerForm.player_id = player.id;
  playerForm.name = player.name;
  playerForm.game_uid = player.game_uid || '';
  playerForm.role = player.role || 'fragger';
  playerForm.country = player.country || props.team?.country || 'US';
};

const submitPlayer = () => {
  const opts = {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => resetPlayerForm(),
  };

  if (editingPlayerId.value) {
    playerForm.put('/organizer/players', opts);
  } else {
    playerForm.post('/organizer/players', opts);
  }
};
</script>

