<template>
  <Head title="My Squads & Saved Roster Presets" />

  <PlayerLayout>
    <template #title>My Squads &amp; Saved Roster Presets</template>
    <template #subtitle>Save reusable team lineups for 1-click tournament entry and claim organizer-created roster slots.</template>

    <template #actions>
      <div class="flex items-center gap-2.5">
        <button
          type="button"
          @click="openNewPresetForm"
          class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all cursor-pointer shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
        >
          <i class="bi bi-plus-lg"></i>New Squad Preset
        </button>
      </div>
    </template>

    <div class="space-y-8">
      <!-- Claim Roster Slot Card -->
      <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="space-y-1 max-w-2xl">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
              <i class="bi bi-link-45deg text-cyan-400 text-base"></i>
              Claim an Existing Roster Slot
            </h3>
            <p class="text-xs text-slate-400 leading-relaxed">
              Added manually by an organizer or captain? Enter the Claim Code (e.g. <code class="text-cyan-300 font-mono">TXC-XXXXXXXXXX</code>) to link that slot, stats, and match lobbies directly to your account.
            </p>
          </div>

          <form @submit.prevent="submitClaim" novalidate class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
            <input
              v-model="claimForm.claim_token"
              type="text"
              required
              maxlength="64"
              placeholder="Enter Claim Code (TXC-...)"
              class="w-full sm:w-64 px-3.5 py-2.5 bg-slate-950/90 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-xl text-xs font-mono uppercase text-white placeholder-slate-500"
            />
            <button
              type="submit"
              :disabled="claimForm.processing || !claimForm.claim_token.trim()"
              class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 disabled:opacity-50 text-slate-950 text-xs font-bold transition-all cursor-pointer shrink-0 inline-flex items-center justify-center gap-1.5"
            >
              <i class="bi bi-person-check-fill"></i>
              <span>{{ claimForm.processing ? 'Linking...' : 'Claim Roster Slot' }}</span>
            </button>
          </form>
        </div>
        <p v-if="claimForm.errors.claim_token" class="text-xs text-rose-400 mt-2">
          {{ claimForm.errors.claim_token }}
        </p>
      </section>

      <!-- Preset Editor Modal / Drawer Card -->
      <section
        v-if="showPresetForm"
        class="bg-slate-900/80 border border-cyan-500/30 rounded-2xl p-5 sm:p-6 space-y-5"
      >
        <div class="flex items-center justify-between gap-2">
          <div>
            <h3 class="text-base font-extrabold text-white">
              {{ editingPresetId ? 'Edit Saved Squad Preset' : 'Create Saved Squad Preset' }}
            </h3>
            <p class="text-xs text-slate-400 mt-0.5">
              Saved presets let you autofill Team Name, Captain Details, and all Teammate UIDs on any tournament registration form in 1 click.
            </p>
          </div>
          <button
            type="button"
            @click="closePresetForm"
            class="p-2 text-slate-400 hover:text-white rounded-lg bg-slate-950 border border-slate-800 cursor-pointer"
          >
            <i class="bi bi-x-lg text-xs"></i>
          </button>
        </div>

        <form @submit.prevent="submitPreset" novalidate class="space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                Team / Preset Name <span class="text-rose-400">*</span>
              </label>
              <input
                v-model="presetForm.name"
                type="text"
                required
                maxlength="20"
                placeholder="e.g. Apex Phantoms"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
              />
              <p v-if="presetForm.errors.name" class="text-[11px] text-rose-400 mt-1">{{ presetForm.errors.name }}</p>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Short Tag</label>
              <input
                v-model="presetForm.short_name"
                type="text"
                maxlength="6"
                placeholder="APX"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs uppercase text-white focus:border-cyan-500/50 focus:outline-none"
              />
              <p v-if="presetForm.errors.short_name" class="text-[11px] text-rose-400 mt-1">{{ presetForm.errors.short_name }}</p>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Preferred Game</label>
              <select
                v-model="presetForm.game_id"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
              >
                <option value="">Any Game</option>
                <option v-for="game in games" :key="game.id" :value="game.id">{{ game.name }}</option>
              </select>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Country</label>
              <input
                v-model="presetForm.country"
                type="text"
                maxlength="3"
                placeholder="IN"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs uppercase text-white focus:border-cyan-500/50 focus:outline-none"
              />
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Captain Name</label>
              <input
                v-model="presetForm.captain_name"
                type="text"
                maxlength="20"
                placeholder="Captain IGN / Name"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
              />
              <p v-if="presetForm.errors.captain_name" class="text-[11px] text-rose-400 mt-1">{{ presetForm.errors.captain_name }}</p>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Captain Email</label>
              <input
                v-model="presetForm.captain_email"
                type="email"
                maxlength="30"
                placeholder="captain@team.gg"
                class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs text-white focus:border-cyan-500/50 focus:outline-none"
              />
              <p v-if="presetForm.errors.captain_email" class="text-[11px] text-rose-400 mt-1">{{ presetForm.errors.captain_email }}</p>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-300 uppercase tracking-wider mb-1.5">Phone / Discord</label>
              <UidInput
                v-model="presetForm.captain_phone"
                :max-length="20"
                placeholder="e.g. 9876543210 (numbers only)"
                input-class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs font-mono text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none"
              />
              <p v-if="presetForm.errors.captain_phone" class="text-[11px] text-rose-400 mt-1">{{ presetForm.errors.captain_phone }}</p>
            </div>
          </div>

          <!-- Preset Roster Rows -->
          <div class="space-y-3 pt-2 border-t border-slate-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs font-bold text-white uppercase tracking-wider">
                Saved Lineup ({{ presetForm.players.length }} / 8 Players)
              </span>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  v-if="matchedGameProfile"
                  type="button"
                  @click="fillSelfIntoPreset"
                  class="px-3 py-1.5 rounded-lg bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 text-[11px] font-bold text-cyan-300 cursor-pointer"
                  :title="`Fill Slot #1 with ${matchedGameProfile.in_game_name} (${matchedGameProfile.game_uid})`"
                >
                  <i class="bi bi-person-check mr-1"></i>Fill My IGN / UID
                </button>
                <button
                  v-if="presetForm.players.length < 8"
                  type="button"
                  @click="addPresetPlayer"
                  class="px-3 py-1.5 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-cyan-400 cursor-pointer"
                >
                  <i class="bi bi-person-plus mr-1"></i>Add Player
                </button>
              </div>
            </div>

            <RegisteredPlayerSearch
              :preferred-game-id="presetForm.game_id || null"
              :existing-uids="existingLineupUids"
              :existing-user-ids="existingLineupUserIds"
              :is-lineup-full="isLineupFull"
              @select="addRegisteredPlayerToPreset"
            />

            <div class="space-y-2.5">
              <div
                v-for="(player, idx) in presetForm.players"
                :key="idx"
                class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-xl bg-slate-950/70 border border-slate-800 items-start"
              >
                <div class="sm:col-span-4">
                  <input
                    v-model="player.name"
                    type="text"
                    required
                    maxlength="20"
                    :placeholder="`Player #${idx + 1} IGN *`"
                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none"
                  />
                  <p v-if="player.username" class="text-[10px] text-cyan-300/90 font-mono mt-1">
                    <i class="bi bi-patch-check-fill mr-1"></i>@{{ player.username }}
                  </p>
                  <p v-if="presetForm.errors[`players.${idx}.name`]" class="text-[10px] text-rose-400 mt-1">
                    {{ presetForm.errors[`players.${idx}.name`] }}
                  </p>
                </div>

                <div class="sm:col-span-4">
                  <UidInput
                    v-model="player.game_uid"
                    required
                    placeholder="Numeric Game UID *"
                    input-class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs font-mono text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none"
                  />
                  <p v-if="presetForm.errors[`players.${idx}.game_uid`]" class="text-[10px] text-rose-400 mt-1">
                    {{ presetForm.errors[`players.${idx}.game_uid`] }}
                  </p>
                </div>

                <div class="sm:col-span-3">
                  <select
                    v-model="player.role"
                    required
                    class="w-full px-3 py-2 bg-slate-900 border border-slate-800 rounded-lg text-xs text-white focus:border-cyan-500/50 focus:outline-none"
                  >
                    <option v-for="role in playerRoles" :key="role.value" :value="role.value">
                      {{ role.label }}
                    </option>
                  </select>
                </div>

                <div class="sm:col-span-1 flex justify-end">
                  <button
                    v-if="presetForm.players.length > 1"
                    type="button"
                    @click="removePresetPlayer(idx)"
                    class="p-2 text-slate-500 hover:text-rose-400 cursor-pointer"
                    title="Remove player"
                  >
                    <i class="bi bi-trash text-xs"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-slate-800">
            <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
              <input v-model="presetForm.is_default" type="checkbox" class="rounded bg-slate-950 border-slate-700 text-cyan-500" />
              <span>Set as default autofill squad for new registrations</span>
            </label>

            <div class="flex items-center gap-2.5">
              <button
                type="button"
                @click="closePresetForm"
                class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-300 cursor-pointer"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="presetForm.processing"
                class="px-5 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 disabled:opacity-50 text-slate-950 text-xs font-bold cursor-pointer"
              >
                {{ presetForm.processing ? 'Saving...' : (editingPresetId ? 'Update Preset' : 'Save Squad Preset') }}
              </button>
            </div>
          </div>
        </form>
      </section>

      <!-- Saved Squad Presets Grid -->
      <section class="space-y-4">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-base font-extrabold text-white">Saved Squad Presets ({{ presets.length }})</h3>
            <p class="text-xs text-slate-400">Reusable rosters ready for 1-click autofill when entering any tournament.</p>
          </div>
        </div>

        <div v-if="presets.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div
            v-for="preset in presets"
            :key="preset.id"
            class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 flex flex-col justify-between gap-4"
          >
            <div class="space-y-3">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h4 class="text-base font-extrabold text-white truncate">{{ preset.name }}</h4>
                    <span v-if="preset.short_name" class="text-[10px] font-mono font-bold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                      {{ preset.short_name }}
                    </span>
                    <span v-if="preset.is_default" class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-cyan-500/15 border border-cyan-500/30 text-cyan-300">
                      Default
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-400 mt-0.5">
                    {{ preset.game_name || 'All Games' }} &middot; {{ preset.players.length }} Players
                    <span v-if="preset.updated_at"> &middot; Updated {{ preset.updated_at }}</span>
                  </p>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    @click="editPreset(preset)"
                    class="p-2 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white cursor-pointer"
                    title="Edit preset"
                  >
                    <i class="bi bi-pencil text-xs"></i>
                  </button>
                  <button
                    type="button"
                    @click="deletePreset(preset)"
                    class="p-2 rounded-lg bg-slate-950 hover:bg-rose-950/60 border border-slate-800 text-slate-400 hover:text-rose-400 cursor-pointer"
                    title="Delete preset"
                  >
                    <i class="bi bi-trash text-xs"></i>
                  </button>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div
                  v-for="(p, idx) in preset.players"
                  :key="idx"
                  class="px-3 py-2 rounded-xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between gap-2"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-200 truncate">{{ p.name }}</p>
                    <p class="text-[10px] font-mono text-slate-500 truncate">{{ p.game_uid }}</p>
                  </div>
                  <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 shrink-0">
                    {{ p.role }}
                  </span>
                </div>
              </div>
            </div>

            <div class="pt-3 border-t border-slate-800/70 flex items-center justify-between text-xs">
              <span class="text-[11px] text-slate-400 truncate">
                Captain: <span class="text-slate-200">{{ preset.captain_name || 'Account Default' }}</span>
              </span>
              <Link href="/tournaments" class="text-xs font-bold text-cyan-400 hover:text-cyan-300 shrink-0">
                Use in Tournament <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>
          </div>
        </div>

        <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-8 text-center space-y-2.5">
          <p class="text-sm font-bold text-white">No Saved Squad Presets Yet</p>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            Create a preset with your 4–5 teammate IGNs and Character UIDs so registering for scrims and tournaments takes 1 click.
          </p>
          <button
            type="button"
            @click="openNewPresetForm"
            class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold cursor-pointer"
          >
            <i class="bi bi-plus-lg"></i>Create Your First Preset
          </button>
        </div>
      </section>

      <!-- Official Teams & Claimable Teammate Slots -->
      <section class="space-y-4">
        <div>
          <h3 class="text-base font-extrabold text-white">My Tournament Teams ({{ teams.length }})</h3>
          <p class="text-xs text-slate-400">Official rosters linked via your player slots or team ownership, including invite codes for unlinked teammates.</p>
        </div>

        <div v-if="teams.length > 0" class="space-y-5">
          <div
            v-for="team in teams"
            :key="team.id"
            class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6 space-y-4"
          >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <h4 class="text-base font-extrabold text-white">{{ team.name }}</h4>
                  <span v-if="team.shortName" class="text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                    {{ team.shortName }}
                  </span>
                  <span v-if="team.isOwner" class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-amber-500/10 border border-amber-500/20 text-amber-400">
                    Captain / Owner
                  </span>
                </div>
                <div v-if="team.tournaments.length > 0" class="flex flex-wrap items-center gap-2 mt-1.5">
                  <Link
                    v-for="t in team.tournaments"
                    :key="t.slug"
                    :href="t.url"
                    class="text-[11px] font-semibold text-cyan-400 hover:text-cyan-300 bg-cyan-950/30 border border-cyan-500/20 px-2 py-0.5 rounded-md"
                  >
                    {{ t.name }}
                  </Link>
                </div>
              </div>

              <button
                type="button"
                @click="cloneTeamToPreset(team)"
                class="self-start sm:self-center inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200 cursor-pointer transition-colors"
              >
                <i class="bi bi-bookmark-plus text-cyan-400"></i>Save Roster as Preset
              </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div
                v-for="member in team.members"
                :key="member.id"
                class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3"
              >
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-white truncate">{{ member.name }}</span>
                    <span v-if="member.isCurrentUser" class="text-[10px] font-bold text-cyan-400">(You)</span>
                    <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                      {{ member.role }}
                    </span>
                  </div>
                  <p class="text-[11px] font-mono text-slate-500 mt-0.5">
                    {{ member.gameUid ? `UID: ${member.gameUid}` : 'UID not assigned' }}
                  </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <span
                    v-if="member.isLinked"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-[10px] font-bold text-emerald-400"
                  >
                    <i class="bi bi-check-circle-fill"></i> Linked
                  </span>

                  <template v-else-if="team.canManageInvites">
                    <button
                      v-if="member.claimToken"
                      type="button"
                      @click="copyClaimLink(member.claimToken)"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 text-[10px] font-mono font-bold text-cyan-300 cursor-pointer"
                      title="Copy invite link & claim code"
                    >
                      <span>{{ member.claimToken }}</span>
                      <i :class="copiedToken === member.claimToken ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy'"></i>
                    </button>

                    <button
                      v-else
                      type="button"
                      @click="issueClaimCode(team.id, member.id)"
                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[10px] font-bold text-slate-200 cursor-pointer"
                    >
                      <i class="bi bi-key"></i> Generate Claim Code
                    </button>
                  </template>

                  <span
                    v-else
                    class="px-2 py-1 rounded-lg bg-slate-900 border border-slate-800 text-[10px] font-semibold text-slate-500"
                  >
                    Unclaimed
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 text-center">
          <p class="text-xs text-slate-400">
            No tournament teams linked yet. Submit a team registration, create a squad preset above, or claim your slot with a captain's code.
          </p>
        </div>
      </section>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import RegisteredPlayerSearch from '../../Components/Player/RegisteredPlayerSearch.vue';
import UidInput from '../../Components/Form/UidInput.vue';
import {
  applyValidationErrors,
  isValidEmail,
  validateNumericUid,
  validatePlayerIgn,
} from '../../Utils/formValidation';

const props = defineProps({
  squadData: {
    type: Object,
    default: () => ({
      teams: [],
      presets: [],
      games: [],
      playerRoles: [],
      gameProfiles: [],
    }),
  },
  prefillClaimCode: {
    type: String,
    default: '',
  },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? {});

const teams = computed(() => props.squadData?.teams ?? []);
const presets = computed(() => props.squadData?.presets ?? []);
const games = computed(() => props.squadData?.games ?? []);
const playerRoles = computed(() => props.squadData?.playerRoles ?? []);
const gameProfiles = computed(() => props.squadData?.gameProfiles ?? []);

const showPresetForm = ref(false);
const editingPresetId = ref(null);
const copiedToken = ref(null);

const claimForm = useForm({
  claim_token: props.prefillClaimCode || '',
});

const blankPlayer = (index) => ({
  name: '',
  game_uid: '',
  role: index === 0 ? 'igl' : 'fragger',
  country: '',
  user_id: null,
  username: '',
});

const presetForm = useForm({
  name: '',
  short_name: '',
  country: '',
  captain_name: authUser.value?.name || '',
  captain_email: authUser.value?.email || '',
  captain_phone: '',
  game_id: '',
  is_default: false,
  players: [blankPlayer(0), blankPlayer(1), blankPlayer(2), blankPlayer(3)],
});

const matchedGameProfile = computed(() => {
  if (gameProfiles.value.length === 0) return null;
  if (presetForm.game_id) {
    return gameProfiles.value.find((gp) => Number(gp.game_id) === Number(presetForm.game_id)) || gameProfiles.value[0];
  }
  return gameProfiles.value[0];
});

function fillSelfIntoPreset() {
  const gp = matchedGameProfile.value;
  if (!gp || presetForm.players.length === 0) return;

  presetForm.players[0] = {
    name: gp.in_game_name || '',
    game_uid: gp.game_uid || '',
    role: gp.preferred_role || 'igl',
    country: presetForm.players[0]?.country || '',
    user_id: authUser.value?.id || null,
    username: authUser.value?.username || '',
  };
}

function openNewPresetForm() {
  editingPresetId.value = null;
  presetForm.reset();
  presetForm.clearErrors();
  presetForm.captain_name = authUser.value?.name || '';
  presetForm.captain_email = authUser.value?.email || '';
  presetForm.players = [blankPlayer(0), blankPlayer(1), blankPlayer(2), blankPlayer(3)];
  fillSelfIntoPreset();
  showPresetForm.value = true;
}

function editPreset(preset) {
  editingPresetId.value = preset.id;
  presetForm.clearErrors();
  presetForm.name = preset.name || '';
  presetForm.short_name = preset.short_name || '';
  presetForm.country = preset.country || '';
  presetForm.captain_name = preset.captain_name || authUser.value?.name || '';
  presetForm.captain_email = preset.captain_email || authUser.value?.email || '';
  presetForm.captain_phone = preset.captain_phone || '';
  presetForm.game_id = preset.game_id || '';
  presetForm.is_default = Boolean(preset.is_default);
  presetForm.players = preset.players?.length
    ? preset.players.map((p) => ({ ...p }))
    : [blankPlayer(0)];
  showPresetForm.value = true;
}

function cloneTeamToPreset(team) {
  editingPresetId.value = null;
  presetForm.clearErrors();
  presetForm.name = team.name || '';
  presetForm.short_name = team.shortName || '';
  presetForm.country = team.country || '';
  presetForm.captain_name = authUser.value?.name || '';
  presetForm.captain_email = authUser.value?.email || '';
  presetForm.captain_phone = '';
  presetForm.game_id = '';
  presetForm.is_default = false;
  presetForm.players = team.members?.length
    ? team.members.slice(0, 8).map((m, idx) => ({
        name: m.name || '',
        game_uid: m.gameUid || '',
        role: m.role || (idx === 0 ? 'igl' : 'fragger'),
        country: '',
      }))
    : [blankPlayer(0)];
  showPresetForm.value = true;
  window?.scrollTo({ top: 0, behavior: 'smooth' });
}

function closePresetForm() {
  showPresetForm.value = false;
  editingPresetId.value = null;
}

const existingLineupUids = computed(() => (
  presetForm.players.map((p) => String(p.game_uid || '').trim()).filter(Boolean)
));

const existingLineupUserIds = computed(() => (
  presetForm.players.map((p) => Number(p.user_id || 0)).filter((id) => id > 0)
));

const isLineupFull = computed(() => {
  const hasEmptySlot = presetForm.players.some((p) => !p.name?.trim() && !p.game_uid?.trim());
  return !hasEmptySlot && presetForm.players.length >= 8;
});

function addRegisteredPlayerToPreset({ user, profile }) {
  const emptyIdx = presetForm.players.findIndex((p) => !p.name?.trim() && !p.game_uid?.trim());
  if (emptyIdx === -1 && presetForm.players.length >= 8) return;

  const targetIdx = emptyIdx !== -1 ? emptyIdx : presetForm.players.length;
  const availableRoles = new Set(playerRoles.value.map((r) => r.value));
  const resolvedRole = profile?.preferred_role && availableRoles.has(profile.preferred_role)
    ? profile.preferred_role
    : (targetIdx === 0 ? 'igl' : 'fragger');

  const nextRow = {
    name: String(profile?.in_game_name || user.name || user.username || '').trim().slice(0, 20),
    game_uid: String(profile?.game_uid || '').trim().slice(0, 18),
    role: resolvedRole,
    country: emptyIdx !== -1 ? (presetForm.players[emptyIdx]?.country || '') : '',
    user_id: user.id,
    username: user.username || '',
  };

  if (emptyIdx !== -1) {
    presetForm.players[emptyIdx] = nextRow;
  } else {
    presetForm.players.push(nextRow);
  }

  presetForm.clearErrors(`players.${targetIdx}.name`, `players.${targetIdx}.game_uid`, `players.${targetIdx}.role`);
}

function addPresetPlayer() {
  if (presetForm.players.length >= 8) return;
  presetForm.players.push(blankPlayer(presetForm.players.length));
}

function removePresetPlayer(idx) {
  if (presetForm.players.length <= 1) return;
  presetForm.players.splice(idx, 1);
}

function submitPreset() {
  const errors = {};
  const trimmedName = presetForm.name.trim();
  if (trimmedName.length < 2 || trimmedName.length > 20) {
    errors.name = 'Team / preset name must be between 2 and 20 characters.';
  }
  if (presetForm.short_name && presetForm.short_name.trim().length > 6) {
    errors.short_name = 'Short tag cannot exceed 6 characters.';
  }
  if (presetForm.captain_name && presetForm.captain_name.trim().length > 20) {
    errors.captain_name = 'Captain name cannot exceed 20 characters.';
  }
  if (presetForm.captain_email) {
    const trimmedEmail = presetForm.captain_email.trim();
    if (!isValidEmail(trimmedEmail)) {
      errors.captain_email = 'Please enter a valid captain email address.';
    } else if (trimmedEmail.length > 30) {
      errors.captain_email = 'Captain email cannot exceed 30 characters.';
    }
  }
  if (presetForm.captain_phone && !/^\d{1,20}$/.test(presetForm.captain_phone.trim())) {
    errors.captain_phone = 'Phone / Discord must contain digits only (max 20 digits).';
  }

  const seenUids = new Set();
  presetForm.players.forEach((player, idx) => {
    const ignError = validatePlayerIgn(player.name, { required: true, max: 20 });
    if (ignError) errors[`players.${idx}.name`] = ignError;

    const uidError = validateNumericUid(player.game_uid, { required: true, min: 2, max: 18 });
    if (uidError) {
      errors[`players.${idx}.game_uid`] = uidError;
    } else if (seenUids.has(player.game_uid.trim())) {
      errors[`players.${idx}.game_uid`] = `Duplicate Game UID '${player.game_uid}' in roster.`;
    } else {
      seenUids.add(player.game_uid.trim());
    }
  });

  if (!applyValidationErrors(presetForm, errors)) {
    return;
  }

  const submitOptions = {
    preserveScroll: true,
    onSuccess: () => {
      closePresetForm();
    },
  };

  const submitForm = presetForm.transform((data) => ({
    ...data,
    players: data.players.map((p) => ({
      name: p.name,
      game_uid: p.game_uid,
      role: p.role,
      country: p.country || '',
    })),
  }));

  if (editingPresetId.value) {
    submitForm.put(`/player/squads/presets/${editingPresetId.value}`, submitOptions);
    return;
  }

  submitForm.post('/player/squads/presets', submitOptions);
}

function deletePreset(preset) {
  if (!window.confirm(`Delete saved squad preset "${preset.name}"?`)) {
    return;
  }

  router.delete(`/player/squads/presets/${preset.id}`, {
    preserveScroll: true,
  });
}

function submitClaim() {
  if (!applyValidationErrors(claimForm, {
    claim_token: claimForm.claim_token.trim() ? null : 'Please enter an invite claim code.',
  })) {
    return;
  }

  claimForm.post('/player/squads/claim', {
    preserveScroll: true,
    onSuccess: () => {
      claimForm.reset();
    },
  });
}

function issueClaimCode(teamId, playerId) {
  router.post(`/player/squads/teams/${teamId}/players/${playerId}/claim-token`, {}, {
    preserveScroll: true,
  });
}

async function copyClaimLink(token) {
  if (!token || !navigator?.clipboard) return;
  try {
    const shareUrl = `${window.location.origin}/player/squads?claim=${encodeURIComponent(token)}`;
    await navigator.clipboard.writeText(shareUrl);
    copiedToken.value = token;
    setTimeout(() => {
      if (copiedToken.value === token) copiedToken.value = null;
    }, 1800);
  } catch {
    copiedToken.value = null;
  }
}
</script>

