<template>
  <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <h3 class="text-base font-extrabold text-white flex items-center gap-2">
          <i class="bi bi-controller text-cyan-400"></i>
          <span>Default In-Game UIDs &amp; Profiles</span>
        </h3>
        <p class="text-xs text-slate-400 mt-0.5">
          Save your verified IGN and Game UID / Riot ID per game so organizers can verify rosters cleanly and tournament registration forms autofill automatically.
        </p>
      </div>
      <Link
        v-if="showProfileLink"
        href="/player/profile"
        class="text-xs font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1 shrink-0"
      >
        Account Settings <i class="bi bi-arrow-right text-[10px]"></i>
      </Link>
    </div>

    <!-- Saved Profiles List -->
    <div v-if="gameProfiles.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3">
      <div
        v-for="item in gameProfiles"
        :key="item.id"
        class="p-4 bg-slate-950/70 border border-slate-800 rounded-xl flex items-center justify-between gap-3"
      >
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-cyan-500/15 border border-cyan-500/30 text-cyan-300">
              {{ item.game_name }}
            </span>
            <span v-if="item.preferred_role" class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
              {{ roleLabel(item.preferred_role) }}
            </span>
          </div>
          <p class="text-sm font-bold text-white truncate">{{ item.in_game_name }}</p>
          <p class="text-xs font-mono text-slate-400 truncate">UID: {{ item.game_uid }}</p>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
          <button
            type="button"
            @click="populateForEdit(item)"
            class="p-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-300 hover:text-white cursor-pointer"
            title="Edit Game UID"
          >
            <i class="bi bi-pencil text-xs"></i>
          </button>
          <button
            type="button"
            @click="removeProfile(item)"
            class="p-2 rounded-lg bg-slate-900 hover:bg-rose-950/60 border border-slate-700 text-slate-400 hover:text-rose-400 cursor-pointer"
            title="Remove Game UID"
          >
            <i class="bi bi-trash text-xs"></i>
          </button>
        </div>
      </div>
    </div>

    <div v-else class="p-4 rounded-xl bg-slate-950/50 border border-dashed border-slate-800 text-xs text-slate-400">
      No default Game UIDs saved yet. Add your primary BGMI UID, Valorant Riot ID, or other supported title ID below.
    </div>

    <!-- Upsert Form -->
    <form @submit.prevent="submit" novalidate class="pt-4 border-t border-slate-800/80 space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1">
            Game <span class="text-rose-400">*</span>
          </label>
          <select
            v-model="form.game_id"
            required
            class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
          >
            <option value="">Select Game</option>
            <option v-for="game in games" :key="game.id" :value="game.id">
              {{ game.name }}
            </option>
          </select>
          <p v-if="form.errors.game_id" class="text-[11px] text-rose-400 mt-1">{{ form.errors.game_id }}</p>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1">
            In-Game Name (IGN) <span class="text-rose-400">*</span>
          </label>
          <input
            v-model="form.in_game_name"
            type="text"
            required
            maxlength="20"
            placeholder="e.g. AaravIGL"
            class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none"
          />
          <p v-if="form.errors.in_game_name" class="text-[11px] text-rose-400 mt-1">{{ form.errors.in_game_name }}</p>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1">
            Game UID <span class="text-rose-400">*</span>
          </label>
          <UidInput
            v-model="form.game_uid"
            required
            placeholder="e.g. 5123456789 (2-18 digits)"
          />
          <p v-if="form.errors.game_uid" class="text-[11px] text-rose-400 mt-1">{{ form.errors.game_uid }}</p>
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1">In-Game Role</label>
          <select
            v-model="form.preferred_role"
            class="w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
          >
            <option value="">Any Role</option>
            <option v-for="role in playerRoles" :key="role.value" :value="role.value">
              {{ role.label }}
            </option>
          </select>
        </div>
      </div>

      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="form.processing || games.length === 0"
          class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 disabled:opacity-50 text-slate-950 text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5"
        >
          <i class="bi bi-check2-circle"></i>
          <span>{{ form.processing ? 'Saving...' : 'Save Default Game UID' }}</span>
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import UidInput from '../Form/UidInput.vue';
import {
  applyValidationErrors,
  validateNumericUid,
  validatePlayerIgn,
} from '../../Utils/formValidation';

const props = defineProps({
  gameProfiles: { type: Array, default: () => [] },
  games: { type: Array, default: () => [] },
  playerRoles: { type: Array, default: () => [] },
  showProfileLink: { type: Boolean, default: false },
});

const form = useForm({
  game_id: props.games?.[0]?.id ?? '',
  in_game_name: '',
  game_uid: '',
  preferred_role: 'igl',
});

function roleLabel(roleValue) {
  return props.playerRoles?.find((role) => role.value === roleValue)?.label || roleValue;
}

function populateForEdit(item) {
  form.clearErrors();
  form.game_id = item.game_id;
  form.in_game_name = item.in_game_name;
  form.game_uid = item.game_uid;
  form.preferred_role = item.preferred_role || '';
}

function submit() {
  const valid = applyValidationErrors(form, {
    game_id: form.game_id ? null : 'Please select a game.',
    in_game_name: validatePlayerIgn(form.in_game_name, { required: true, max: 20 }),
    game_uid: validateNumericUid(form.game_uid, { required: true, min: 2, max: 18 }),
  });

  if (!valid) {
    return;
  }

  form.post('/player/game-profiles', {
    preserveScroll: true,
    onSuccess: () => {
      form.in_game_name = '';
      form.game_uid = '';
    },
  });
}

function removeProfile(item) {
  if (!window.confirm(`Remove saved UID for ${item.game_name}?`)) {
    return;
  }

  router.delete(`/player/game-profiles/${item.id}`, {
    preserveScroll: true,
  });
}
</script>

