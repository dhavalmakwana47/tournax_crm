<template>
  <div class="space-y-2 rounded-xl bg-slate-950/70 border border-slate-800/90 p-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <label class="text-[11px] font-bold uppercase tracking-wider text-slate-300 flex items-center gap-1.5">
        <i class="bi bi-search text-cyan-400"></i>
        Search &amp; Add Registered Player
      </label>
      <span class="text-[10px] text-slate-500">
        Search by name, @username, IGN, or Game UID
      </span>
    </div>

    <div class="relative">
      <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs pointer-events-none"></i>
      <input
        v-model="query"
        type="text"
        :disabled="isLineupFull"
        placeholder="Type player name, @username, IGN, or UID (min 2 chars)..."
        class="w-full pl-8 pr-8 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none disabled:opacity-50"
      />
      <span
        v-if="isSearching"
        class="w-3.5 h-3.5 border-2 border-slate-600 border-t-cyan-400 rounded-full animate-spin absolute right-3 top-1/2 -translate-y-1/2"
      ></span>
      <button
        v-else-if="query"
        type="button"
        @click="clearSearch"
        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-200 cursor-pointer"
        title="Clear search"
      >
        <i class="bi bi-x-lg text-[10px]"></i>
      </button>
    </div>

    <div
      v-if="showDropdown"
      class="rounded-xl bg-slate-900 border border-slate-800 max-h-52 overflow-y-auto divide-y divide-slate-800/80"
    >
      <p v-if="searchError" class="p-2.5 text-[11px] text-rose-400">
        {{ searchError }}
      </p>
      <p v-else-if="!isSearching && results.length === 0" class="p-2.5 text-[11px] text-slate-500">
        No active verified players found matching "{{ query.trim() }}".
      </p>

      <div
        v-for="user in results"
        :key="user.id"
        class="p-2.5 flex items-center justify-between gap-3 hover:bg-slate-800/60 transition-colors"
      >
        <div class="min-w-0 space-y-0.5">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-xs font-bold text-white truncate">{{ user.name }}</span>
            <span class="text-[11px] font-mono text-cyan-300">@{{ user.username }}</span>
          </div>

          <p
            v-if="resolveProfile(user)"
            class="text-[10px] text-slate-400 font-mono truncate"
          >
            IGN: <span class="text-slate-200">{{ resolveProfile(user).in_game_name }}</span>
            &middot; UID: <span class="text-cyan-300">{{ resolveProfile(user).game_uid }}</span>
            <span v-if="resolveProfile(user).game_name" class="text-slate-500">
              ({{ resolveProfile(user).game_name }})
            </span>
          </p>
          <p v-else class="text-[10px] text-slate-500">
            No saved game IGN / UID yet (you can fill UID manually after adding)
          </p>
        </div>

        <button
          type="button"
          :disabled="isLineupFull || isAdded(user)"
          @click="handleSelect(user)"
          class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold shrink-0 transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
          :class="isAdded(user)
            ? 'bg-slate-800 text-slate-400 border border-slate-700'
            : 'bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 border border-cyan-500/30'"
        >
          <template v-if="isAdded(user)">In Lineup</template>
          <template v-else-if="isLineupFull">Full (8/8)</template>
          <template v-else><i class="bi bi-plus-lg mr-1"></i>Add</template>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
  searchUrl: {
    type: String,
    default: '/player/players/search',
  },
  preferredGameId: {
    type: [Number, String, null],
    default: null,
  },
  existingUids: {
    type: Array,
    default: () => [],
  },
  existingUserIds: {
    type: Array,
    default: () => [],
  },
  isLineupFull: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['select']);

const query = ref('');
const results = ref([]);
const isSearching = ref(false);
const searchError = ref('');
const hasSearched = ref(false);

let debounceTimer = null;
let abortController = null;

const uidSet = computed(() => new Set(props.existingUids.map((uid) => String(uid).trim()).filter(Boolean)));
const userIdSet = computed(() => new Set(props.existingUserIds.map((id) => Number(id)).filter((id) => id > 0)));

const showDropdown = computed(() => (
  query.value.trim().replace(/^@+/, '').length >= 2
  && (isSearching.value || hasSearched.value || Boolean(searchError.value))
));

function resolveProfile(user) {
  const profiles = Array.isArray(user?.game_profiles) ? user.game_profiles : [];
  if (profiles.length === 0) return null;

  if (props.preferredGameId) {
    const matched = profiles.find((gp) => Number(gp.game_id) === Number(props.preferredGameId));
    if (matched) return matched;
  }

  return profiles[0];
}

function isAdded(user) {
  if (userIdSet.value.has(Number(user.id))) {
    return true;
  }

  const profile = resolveProfile(user);
  if (profile?.game_uid && uidSet.value.has(String(profile.game_uid).trim())) {
    return true;
  }

  return false;
}

function clearSearch() {
  if (debounceTimer) {
    clearTimeout(debounceTimer);
    debounceTimer = null;
  }
  if (abortController) {
    abortController.abort();
    abortController = null;
  }

  query.value = '';
  results.value = [];
  searchError.value = '';
  hasSearched.value = false;
  isSearching.value = false;
}

async function fetchPlayers(term) {
  if (abortController) {
    abortController.abort();
  }
  abortController = new AbortController();
  isSearching.value = true;
  searchError.value = '';

  try {
    const response = await fetch(`${props.searchUrl}?q=${encodeURIComponent(term)}`, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
      signal: abortController.signal,
    });

    if (!response.ok) {
      throw new Error('Search request failed.');
    }

    const payload = await response.json();
    results.value = Array.isArray(payload?.data) ? payload.data : [];
    hasSearched.value = true;
  } catch (error) {
    if (error.name !== 'AbortError') {
      searchError.value = 'Unable to search registered players right now.';
      results.value = [];
    }
  } finally {
    isSearching.value = false;
  }
}

watch(query, (rawValue) => {
  const normalized = rawValue.trim().replace(/^@+/, '');
  if (debounceTimer) {
    clearTimeout(debounceTimer);
    debounceTimer = null;
  }

  if (normalized.length < 2) {
    results.value = [];
    searchError.value = '';
    hasSearched.value = false;
    isSearching.value = false;
    return;
  }

  debounceTimer = setTimeout(() => {
    fetchPlayers(normalized);
  }, 280);
});

function handleSelect(user) {
  if (props.isLineupFull || isAdded(user)) return;
  emit('select', { user, profile: resolveProfile(user) });
  clearSearch();
}

onBeforeUnmount(clearSearch);
</script>

