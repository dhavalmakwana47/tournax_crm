<template>
  <div v-if="team" class="fixed inset-0 z-50 flex justify-end bg-canvas/80 backdrop-blur-sm">
    <!-- Backdrop click to close -->
    <div class="flex-1" @click="emit('close')"></div>

    <!-- Drawer Panel -->
    <div class="w-full max-w-xl bg-surface border-l border-line h-full flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex flex-wrap items-center justify-between gap-3 bg-surface">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-xl bg-elevated border border-line flex items-center justify-center text-sm font-black text-zinc-200 uppercase flex-shrink-0 overflow-hidden">
            {{ (team.short_name || team.name).slice(0, 3) }}
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="text-base font-black text-white truncate">{{ team.name }}</h3>
              <span v-if="team.short_name" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-elevated text-zinc-300 flex-shrink-0">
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

          <form @submit.prevent="submitPlayer" novalidate class="space-y-3 text-xs">
            <!-- Registered Player Search -->
            <div class="space-y-2 pb-2 border-b border-line">
              <div class="flex items-center justify-between gap-2">
                <label class="block text-[10px] font-bold uppercase text-zinc-400">
                  Search Registered Player (Optional)
                </label>
                <span class="text-[10px] text-zinc-500">
                  Link existing TournaX player or enter manually below
                </span>
              </div>

              <!-- Selected Linked Player Pill -->
              <div
                v-if="selectedUser"
                class="p-2.5 rounded-xl bg-accent/15 border border-blue-500/30 flex items-center justify-between gap-2"
              >
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-8 h-8 rounded-lg bg-surface border border-blue-500/30 overflow-hidden flex items-center justify-center flex-shrink-0">
                    <img
                      v-if="selectedUser.avatar"
                      :src="selectedUser.avatar"
                      :alt="selectedUser.name"
                      class="w-full h-full object-cover"
                    />
                    <i v-else class="bi bi-patch-check-fill text-blue-400 text-sm"></i>
                  </div>
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-zinc-100 truncate">
                      {{ selectedUser.name }}
                      <span class="font-mono text-blue-300">@{{ selectedUser.username }}</span>
                    </p>
                    <p class="text-[10px] text-zinc-400 truncate">{{ selectedUser.email }}</p>
                  </div>
                </div>
                <button
                  type="button"
                  @click="clearSelectedUser"
                  class="px-2 py-1 rounded-lg bg-surface hover:bg-elevated border border-line text-[10px] text-zinc-300 cursor-pointer flex-shrink-0"
                >
                  Unlink
                </button>
              </div>

              <!-- Search Input & Dropdown -->
              <div v-else class="relative">
                <div class="relative">
                  <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500 text-xs pointer-events-none"></i>
                  <input
                    v-model="playerSearchQuery"
                    type="text"
                    placeholder="Type name, @username, or email (min 2 chars)..."
                    class="w-full bg-surface border border-line rounded-xl pl-8 pr-8 py-2 text-white placeholder-zinc-500 focus:outline-none focus:border-accent"
                  />
                  <span
                    v-if="isSearching"
                    class="w-3.5 h-3.5 border-2 border-zinc-500 border-t-zinc-200 rounded-full animate-spin absolute right-3 top-1/2 -translate-y-1/2"
                  ></span>
                  <button
                    v-else-if="playerSearchQuery"
                    type="button"
                    @click="clearSearch"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-zinc-200 cursor-pointer"
                  >
                    <i class="bi bi-x-lg text-[10px]"></i>
                  </button>
                </div>

                <!-- Search Results List -->
                <div
                  v-if="showSearchDropdown"
                  class="mt-1.5 rounded-xl bg-surface border border-line max-h-48 overflow-y-auto divide-y divide-line"
                >
                  <p v-if="searchError" class="p-2.5 text-[11px] text-red-400">
                    {{ searchError }}
                  </p>
                  <p v-else-if="!isSearching && searchResults.length === 0" class="p-2.5 text-[11px] text-zinc-500">
                    No active verified players found matching "{{ playerSearchQuery.trim() }}".
                  </p>
                  <button
                    v-for="user in searchResults"
                    :key="user.id"
                    type="button"
                    :disabled="isUserAlreadyInSquad(user.id)"
                    @click="selectRegisteredPlayer(user)"
                    class="w-full p-2.5 text-left flex items-center justify-between gap-2 hover:bg-elevated disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
                  >
                    <div class="flex items-center gap-2.5 min-w-0">
                      <div class="w-8 h-8 rounded-lg bg-canvas border border-line overflow-hidden flex items-center justify-center flex-shrink-0">
                        <img
                          v-if="user.avatar"
                          :src="user.avatar"
                          :alt="user.name"
                          class="w-full h-full object-cover"
                        />
                        <i v-else class="bi bi-person-fill text-zinc-400 text-xs"></i>
                      </div>
                      <div class="min-w-0">
                        <p class="text-xs font-semibold text-zinc-100 truncate">
                          {{ user.name }}
                          <span class="text-blue-300 font-mono text-[11px]">@{{ user.username }}</span>
                        </p>
                        <p class="text-[10px] text-zinc-500 truncate">{{ user.email }}</p>
                      </div>
                    </div>
                    <span
                      v-if="isUserAlreadyInSquad(user.id)"
                      class="text-[10px] px-2 py-0.5 rounded bg-elevated text-zinc-400 flex-shrink-0"
                    >
                      In Squad
                    </span>
                    <span
                      v-else
                      class="text-[10px] font-semibold px-2 py-0.5 rounded bg-accent/15 border border-blue-500/25 text-blue-300 flex-shrink-0"
                    >
                      Select
                    </span>
                  </button>
                </div>
              </div>

              <p v-if="playerForm.errors.user_id" class="text-red-400 text-[10px] mt-1">
                {{ playerForm.errors.user_id }}
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">In-Game Name (IGN) *</label>
                <input
                  v-model="playerForm.name"
                  type="text"
                  required
                  maxlength="20"
                  placeholder="e.g. JonathanOP"
                  class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white placeholder-zinc-500 focus:outline-none focus:border-accent"
                />
                <p v-if="playerForm.errors.name" class="text-red-400 text-[10px] mt-1">{{ playerForm.errors.name }}</p>
              </div>

              <div>
                <label class="block text-[10px] font-bold uppercase text-zinc-400 mb-1">Game UID (Numbers Only)</label>
                <UidInput
                  v-model="playerForm.game_uid"
                  placeholder="e.g. 512349876"
                  input-class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-white font-mono placeholder-zinc-500 focus:outline-none focus:border-accent"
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
                  maxlength="3"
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
            No players added yet. Search a registered player or enter one manually above.
          </div>

          <div v-else class="space-y-2">
            <div
              v-for="player in players"
              :key="player.id"
              class="p-3.5 rounded-xl bg-canvas border border-line flex items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-elevated border border-line text-zinc-300 overflow-hidden flex items-center justify-center text-xs flex-shrink-0">
                  <img
                    v-if="player.user?.avatar"
                    :src="player.user.avatar"
                    :alt="player.name"
                    class="w-full h-full object-cover"
                  />
                  <i v-else :class="['bi', player.user_id ? 'bi-person-check-fill text-blue-400' : 'bi-person-fill']"></i>
                </span>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-1.5">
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
                    <span
                      v-if="player.user_id"
                      class="text-[9px] font-mono px-1.5 py-0.5 rounded bg-accent/15 border border-blue-500/25 text-blue-300 flex items-center gap-1"
                    >
                      <i class="bi bi-patch-check-fill"></i>
                      <span>{{ player.user?.username ? `@${player.user.username}` : 'Registered' }}</span>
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
                  v-if="!player.user_id && player.claim_token"
                  type="button"
                  @click="copyClaimLink(player.claim_token)"
                  class="px-2 py-1 rounded-lg bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 text-[10px] font-mono font-bold text-cyan-300 cursor-pointer flex items-center gap-1"
                  :title="`Copy player claim invite link (${player.claim_token})`"
                >
                  <i :class="['bi', copiedClaimToken === player.claim_token ? 'bi-check2 text-emerald-400' : 'bi-link-45deg']"></i>
                  <span>{{ copiedClaimToken === player.claim_token ? 'Copied!' : player.claim_token }}</span>
                </button>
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
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import UidInput from '../../Form/UidInput.vue';
import {
  applyValidationErrors,
  validateNumericUid,
  validatePlayerIgn,
} from '../../../Utils/formValidation';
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

const existingUserIds = computed(
  () => new Set(players.value.map((p) => p.user_id).filter(Boolean)),
);

const editingPlayerId = ref(null);
const selectedUser = ref(null);
const playerSearchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const searchError = ref('');
const hasSearched = ref(false);

let searchTimer = null;
let searchAbortController = null;

const showSearchDropdown = computed(
  () => playerSearchQuery.value.trim().length >= 2 && (isSearching.value || hasSearched.value || Boolean(searchError.value)),
);

const playerForm = useForm({
  tournament_id: props.tournamentId,
  team_id: null,
  player_id: null,
  user_id: null,
  name: '',
  game_uid: '',
  role: 'fragger',
  country: 'US',
});

const clearSearch = () => {
  if (searchTimer) {
    clearTimeout(searchTimer);
    searchTimer = null;
  }
  if (searchAbortController) {
    searchAbortController.abort();
    searchAbortController = null;
  }
  playerSearchQuery.value = '';
  searchResults.value = [];
  searchError.value = '';
  hasSearched.value = false;
  isSearching.value = false;
};

onBeforeUnmount(clearSearch);

const fetchRegisteredPlayers = async (query) => {
  if (searchAbortController) {
    searchAbortController.abort();
  }
  searchAbortController = new AbortController();
  isSearching.value = true;
  searchError.value = '';

  try {
    const response = await fetch(
      `/organizer/players/search?q=${encodeURIComponent(query)}`,
      {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        signal: searchAbortController.signal,
      },
    );

    if (!response.ok) {
      throw new Error('Failed to search registered players.');
    }

    const payload = await response.json();
    searchResults.value = Array.isArray(payload?.data) ? payload.data : [];
    hasSearched.value = true;
  } catch (err) {
    if (err.name !== 'AbortError') {
      searchError.value = 'Unable to search players right now.';
      searchResults.value = [];
    }
  } finally {
    isSearching.value = false;
  }
};

watch(playerSearchQuery, (raw) => {
  const trimmed = raw.trim();
  if (searchTimer) {
    clearTimeout(searchTimer);
    searchTimer = null;
  }

  if (trimmed.length < 2) {
    searchResults.value = [];
    searchError.value = '';
    hasSearched.value = false;
    isSearching.value = false;
    return;
  }

  searchTimer = setTimeout(() => {
    fetchRegisteredPlayers(trimmed);
  }, 280);
});

const isUserAlreadyInSquad = (userId) => (
  existingUserIds.value.has(userId) && Number(playerForm.user_id) !== Number(userId)
);

const selectRegisteredPlayer = (user) => {
  if (isUserAlreadyInSquad(user.id)) return;
  selectedUser.value = user;
  playerForm.user_id = user.id;
  playerForm.clearErrors('user_id');

  const profile = Array.isArray(user.game_profiles) && user.game_profiles.length > 0
    ? user.game_profiles[0]
    : null;

  if (!playerForm.name.trim()) {
    playerForm.name = (profile?.in_game_name || user.name || user.username || '').slice(0, 20);
  }
  if (!playerForm.game_uid.trim() && profile?.game_uid) {
    playerForm.game_uid = String(profile.game_uid).slice(0, 18);
  }

  clearSearch();
};

const clearSelectedUser = () => {
  const prevName = selectedUser.value?.name || selectedUser.value?.username || '';
  if (playerForm.name === prevName) {
    playerForm.name = '';
  }
  selectedUser.value = null;
  playerForm.user_id = null;
  playerForm.clearErrors('user_id');
};

const resetPlayerForm = () => {
  editingPlayerId.value = null;
  selectedUser.value = null;
  clearSearch();
  playerForm.clearErrors();
  playerForm.reset();
  playerForm.tournament_id = props.tournamentId;
  playerForm.team_id = props.team?.id || null;
  playerForm.user_id = null;
  playerForm.role = 'fragger';
  playerForm.country = props.team?.country || 'US';
};

watch(
  () => props.team?.id,
  () => resetPlayerForm(),
  { immediate: true }
);

const startEditPlayer = (player) => {
  clearSearch();
  editingPlayerId.value = player.id;
  playerForm.clearErrors();
  playerForm.tournament_id = props.tournamentId;
  playerForm.team_id = props.team.id;
  playerForm.player_id = player.id;
  playerForm.user_id = player.user_id || null;
  selectedUser.value = player.user_id
    ? (player.user ? { ...player.user, id: player.user_id } : { id: player.user_id, name: player.name, username: 'linked', email: '' })
    : null;
  playerForm.name = player.name;
  playerForm.game_uid = player.game_uid || '';
  playerForm.role = player.role || 'fragger';
  playerForm.country = player.country || props.team?.country || 'US';
};

const submitPlayer = () => {
  const valid = applyValidationErrors(playerForm, {
    name: validatePlayerIgn(playerForm.name, { required: true, max: 20 }),
    game_uid: validateNumericUid(playerForm.game_uid, { required: false, min: 2, max: 18 }),
  });

  if (!valid) {
    return;
  }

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

const copiedClaimToken = ref(null);
const copyClaimLink = async (token) => {
  if (!token || !navigator?.clipboard) return;
  try {
    const shareUrl = `${window.location.origin}/player/squads?claim=${encodeURIComponent(token)}`;
    await navigator.clipboard.writeText(shareUrl);
    copiedClaimToken.value = token;
    setTimeout(() => {
      if (copiedClaimToken.value === token) copiedClaimToken.value = null;
    }, 1800);
  } catch {
    copiedClaimToken.value = null;
  }
};
</script>
