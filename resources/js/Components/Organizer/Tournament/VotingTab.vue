<template>
  <div class="space-y-6">
    <!-- Top Header & Quick Share -->
    <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h3 class="text-base font-bold text-zinc-100 flex items-center gap-2">
            <i class="bi bi-check2-square text-accent"></i>
            <span>Community Polls</span>
          </h3>
          <p class="text-xs text-zinc-400 mt-0.5">
            {{ isScrim
              ? 'Create fan-favorite squad polls, slot predictions, MVP polls, or map choices linked to your scrim series.'
              : 'Create match predictions, fan-favorite squad polls, MVP polls, or map choices linked directly to your tournament structure.' }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
          <button
            v-if="tournament?.slug"
            type="button"
            @click="copyShareLink"
            class="bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer"
          >
            <i :class="['bi', copiedLink ? 'bi-check2 text-emerald-400' : 'bi-share']"></i>
            <span>{{ copiedLink ? 'Polls Link Copied!' : 'Copy Public Polls Link' }}</span>
          </button>

          <button
            type="button"
            @click="showCreateForm ? closeForm() : openCreateForm()"
            class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 cursor-pointer"
          >
            <i :class="['bi', showCreateForm ? 'bi-x-lg' : 'bi-plus-lg']"></i>
            <span>{{ showCreateForm ? 'Close Form' : 'Create Poll' }}</span>
          </button>
        </div>
      </div>

      <div
        v-if="feedbackMessage"
        :class="[
          'p-3 rounded-xl border text-xs flex items-center gap-2',
          feedbackError
            ? 'bg-rose-500/10 border-rose-500/30 text-rose-200'
            : 'bg-emerald-500/10 border-emerald-500/30 text-emerald-200'
        ]"
      >
        <i :class="['bi', feedbackError ? 'bi-exclamation-triangle-fill text-rose-400' : 'bi-check-circle-fill text-emerald-400']"></i>
        <span>{{ feedbackMessage }}</span>
      </div>
    </div>

    <!-- Create / Edit Poll Builder -->
    <form
      v-if="showCreateForm"
      @submit.prevent="submitPollForm"
      class="bg-surface border border-accent/40 rounded-2xl p-4 sm:p-6 space-y-5"
    >
      <div class="flex items-center justify-between border-b border-line pb-3">
        <h4 class="text-sm font-bold text-zinc-100">
          {{ editingPollId ? 'Edit Poll Configuration' : 'Create New Voting Poll' }}
        </h4>
        <span class="text-[11px] text-zinc-500">Min 2 · Max 32 options</span>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">
            Poll Question / Title <span class="text-rose-400">*</span>
          </label>
          <input
            v-model="form.title"
            type="text"
            required
            maxlength="160"
            placeholder="e.g. Which squad will win Match 1 on Erangel?"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          />
          <p v-if="formErrors.title" class="text-[11px] text-rose-400">{{ formErrors.title[0] }}</p>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">
            Who Can Vote? <span class="text-rose-400">*</span>
          </label>
          <select
            v-model="form.voter_scope"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="public">Open Public (Anyone with link · 1 vote per visitor)</option>
            <option value="authenticated">Signed-in Users Only (1 vote per TournaX account)</option>
            <option value="participants">Registered Squad Players Only (Tournament roster)</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Attach Poll To</label>
          <select
            v-model="form.scope"
            @change="onScopeChange"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="tournament">{{ isScrim ? 'Overall Scrim Series' : 'Overall Tournament' }}</option>
            <option v-if="isScrim" value="scrim_session" :disabled="sessions.length === 0">Specific Slot Session</option>
            <option v-if="!isScrim" value="stage" :disabled="stages.length === 0">Specific Stage</option>
            <option v-if="!isScrim" value="round" :disabled="flatRounds.length === 0">Specific Round</option>
            <option value="match" :disabled="flatMatches.length === 0">Specific Match</option>
          </select>
        </div>

        <div v-if="form.scope === 'scrim_session'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Select Slot Session <span class="text-rose-400">*</span></label>
          <select
            v-model="form.scrim_session_id"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="">Choose slot session...</option>
            <option v-for="s in sessions" :key="s.id" :value="s.id">
              {{ s.slot?.label || 'Slot' }} ({{ s.session_date || 'Scheduled' }})
            </option>
          </select>
        </div>

        <div v-else-if="form.scope === 'stage'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Select Stage <span class="text-rose-400">*</span></label>
          <select
            v-model="form.stage_id"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="">Choose stage...</option>
            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
        </div>

        <div v-else-if="form.scope === 'round'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Select Round <span class="text-rose-400">*</span></label>
          <select
            v-model="form.round_id"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="">Choose round...</option>
            <option v-for="r in flatRounds" :key="r.id" :value="r.id">{{ r.label }}</option>
          </select>
        </div>

        <div v-else-if="form.scope === 'match'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Select Match <span class="text-rose-400">*</span></label>
          <select
            v-model="form.match_id"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          >
            <option value="">Choose match...</option>
            <option v-for="m in flatMatches" :key="m.id" :value="m.id">{{ m.label }}</option>
          </select>
        </div>

        <div v-else class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Short Note (Optional)</label>
          <input
            v-model="form.description"
            type="text"
            maxlength="500"
            placeholder="e.g. Fan prediction closes before lobby launch"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Selection Mode</label>
          <label class="flex items-center gap-2.5 bg-canvas border border-line rounded-xl px-3.5 py-2.5 text-xs text-zinc-200 cursor-pointer">
            <input
              v-model="form.allow_multiple"
              type="checkbox"
              class="rounded border-line bg-surface text-accent focus:ring-accent"
            />
            <span>Allow voters to select multiple options</span>
          </label>
        </div>

        <div v-if="form.allow_multiple" class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">
            Max Selections Allowed <span class="text-zinc-500 font-normal">(Optional)</span>
          </label>
          <input
            v-model="form.max_selections"
            type="number"
            min="2"
            max="32"
            placeholder="Leave blank for unlimited"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2 text-xs text-zinc-100"
          />
          <p v-if="formErrors.max_selections" class="text-[11px] text-rose-400">{{ formErrors.max_selections[0] }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Opens At (Optional)</label>
          <input
            v-model="form.opens_at"
            type="datetime-local"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2 text-xs text-zinc-100"
          />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-zinc-300">Closes At (Optional)</label>
          <input
            v-model="form.closes_at"
            type="datetime-local"
            class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2 text-xs text-zinc-100"
          />
          <p v-if="formErrors.closes_at" class="text-[11px] text-rose-400">{{ formErrors.closes_at[0] }}</p>
        </div>
      </div>

      <!-- Quick Auto-Fill Toolbar + Option Rows -->
      <div class="space-y-3 pt-2 border-t border-line">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-xs font-semibold text-zinc-300">Voting Options <span class="text-rose-400">*</span></span>
          <div class="flex flex-wrap gap-2">
            <button
              v-if="teams.length >= 2"
              type="button"
              @click="loadTeamsPreset"
              class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
            >
              Load Squads ({{ Math.min(teams.length, 32) }})
            </button>
            <button
              v-if="allPlayers.length >= 2"
              type="button"
              @click="loadPlayersPreset"
              class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
            >
              Load Players ({{ Math.min(allPlayers.length, 32) }})
            </button>
            <button
              type="button"
              @click="loadMapsPreset"
              class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
            >
              Load Maps
            </button>
            <button
              type="button"
              @click="addOptionRow"
              :disabled="form.options.length >= 32"
              class="px-2.5 py-1 rounded-lg bg-accent/15 border border-accent text-[11px] font-semibold text-accent cursor-pointer disabled:opacity-40"
            >
              + Add Option
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <div
            v-for="(opt, idx) in form.options"
            :key="idx"
            class="flex items-center gap-2 bg-canvas border border-line rounded-xl px-3 py-2"
          >
            <span class="text-[11px] font-mono text-zinc-500 w-5 shrink-0">#{{ idx + 1 }}</span>
            <input
              v-model="opt.label"
              type="text"
              required
              maxlength="140"
              placeholder="Option name..."
              class="flex-1 bg-transparent text-xs text-zinc-100 focus:outline-none min-w-0"
            />
            <span
              v-if="opt.id && opt.votes_count !== undefined"
              class="text-[10px] font-mono text-zinc-500 shrink-0"
              title="Existing votes preserved if kept"
            >
              {{ opt.votes_count }}v
            </span>
            <button
              v-if="form.options.length > 2"
              type="button"
              @click="removeOptionRow(idx)"
              class="text-zinc-500 hover:text-rose-400 text-xs cursor-pointer"
              title="Remove option"
            >
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
        <p v-if="formErrors.options" class="text-[11px] text-rose-400">{{ formErrors.options[0] }}</p>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-line">
        <button
          type="button"
          @click="closeForm"
          class="px-4 py-2 rounded-xl bg-elevated text-zinc-300 text-xs font-bold cursor-pointer"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer disabled:opacity-50"
        >
          {{ saving ? (editingPollId ? 'Saving Changes...' : 'Creating Poll...') : (editingPollId ? 'Save Changes' : 'Publish Poll') }}
        </button>
      </div>
    </form>

    <!-- Sub-tabs: Live vs Closed Polls -->
    <div v-if="pollItems.length > 0" class="flex items-center justify-between gap-3">
      <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-surface border border-line">
        <button
          type="button"
          @click="pollStatusTab = 'live'"
          :class="[
            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5',
            pollStatusTab === 'live'
              ? 'bg-emerald-500/15 border border-emerald-500/35 text-emerald-300'
              : 'border border-transparent text-zinc-400 hover:text-zinc-200'
          ]"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
          <span>Live Polls</span>
          <span class="px-1.5 py-0.2 rounded bg-elevated text-[10px] font-mono text-zinc-200">
            {{ livePolls.length }}
          </span>
        </button>

        <button
          type="button"
          @click="pollStatusTab = 'closed'"
          :class="[
            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5',
            pollStatusTab === 'closed'
              ? 'bg-accent/15 border border-accent text-zinc-100'
              : 'border border-transparent text-zinc-400 hover:text-zinc-200'
          ]"
        >
          <i class="bi bi-lock text-[11px]"></i>
          <span>Closed Polls</span>
          <span class="px-1.5 py-0.2 rounded bg-elevated text-[10px] font-mono text-zinc-300">
            {{ closedPolls.length }}
          </span>
        </button>
      </div>
    </div>

    <!-- Existing Polls List -->
    <div v-if="displayedPolls.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <div
        v-for="poll in displayedPolls"
        :key="poll.id"
        class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[10px] font-semibold text-zinc-300">
                {{ poll.scope_label }}
              </span>
              <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] font-medium text-zinc-400">
                {{ poll.voter_scope_label }}
              </span>
              <span
                v-if="poll.allow_multiple"
                class="px-2 py-0.5 rounded-md bg-accent/15 border border-accent/30 text-[10px] font-semibold text-blue-300"
              >
                {{ poll.max_selections ? `Multi-Select (Max ${poll.max_selections})` : 'Multi-Select' }}
              </span>
              <span
                :class="[
                  'px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase',
                  poll.is_open
                    ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300'
                    : 'bg-zinc-800 border-zinc-700 text-zinc-400'
                ]"
              >
                {{ poll.is_open ? 'Live' : poll.status }}
              </span>
            </div>
            <h4 class="text-sm font-bold text-zinc-100 leading-snug">{{ poll.title }}</h4>
            <p v-if="poll.description" class="text-xs text-zinc-400">{{ poll.description }}</p>
          </div>

          <div class="text-right shrink-0">
            <div class="text-sm font-mono font-bold text-zinc-100">{{ poll.total_votes }}</div>
            <div class="text-[10px] text-zinc-500">votes</div>
          </div>
        </div>

        <!-- Option Progress Bars -->
        <div class="space-y-2">
          <div
            v-for="option in poll.options"
            :key="option.id"
            class="relative overflow-hidden rounded-xl bg-canvas border border-line px-3 py-2"
          >
            <div
              class="absolute inset-y-0 left-0 bg-accent/15 transition-all duration-300"
              :style="{ width: `${option.percentage}%` }"
            ></div>
            <div class="relative flex items-center justify-between gap-2 text-xs">
              <span class="font-medium text-zinc-200 truncate">
                {{ option.label }}
                <span v-if="option.team_tag" class="text-[10px] font-mono text-zinc-500 ml-1">[{{ option.team_tag }}]</span>
              </span>
              <span class="font-mono text-[11px] text-zinc-300 shrink-0">
                {{ option.percentage }}% ({{ option.votes_count }})
              </span>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-line text-xs">
          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="openEditForm(poll)"
              class="px-3 py-1.5 rounded-lg bg-accent/15 hover:bg-accent/25 border border-accent/40 text-blue-300 font-semibold cursor-pointer inline-flex items-center gap-1"
            >
              <i class="bi bi-pencil-square"></i>
              <span>Edit</span>
            </button>
            <button
              type="button"
              @click="togglePollStatus(poll)"
              class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 font-semibold cursor-pointer"
            >
              {{ poll.status === 'active' ? 'Close Poll' : 'Reopen Poll' }}
            </button>
          </div>

          <button
            type="button"
            @click="deletePoll(poll)"
            class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 font-semibold cursor-pointer"
          >
            Delete
          </button>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="!showCreateForm && pollItems.length > 0" class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2.5">
      <i class="bi bi-check2-square text-2xl text-zinc-500"></i>
      <h4 class="text-sm font-bold text-zinc-100">
        {{ pollStatusTab === 'live' ? 'No Live Polls' : 'No Closed Polls' }}
      </h4>
      <p class="text-xs text-zinc-400 max-w-md mx-auto">
        {{ pollStatusTab === 'live' ? 'All current polls are in the Closed Polls tab.' : 'Polls you close will move here automatically.' }}
      </p>
    </div>

    <div v-else-if="!showCreateForm" class="bg-surface border border-line rounded-2xl p-8 text-center space-y-3">
      <div class="w-11 h-11 rounded-xl bg-elevated border border-line flex items-center justify-center mx-auto text-accent">
        <i class="bi bi-check2-square text-lg"></i>
      </div>
      <h4 class="text-sm font-bold text-zinc-100">No Polls Yet</h4>
      <p class="text-xs text-zinc-400 max-w-md mx-auto">
        Launch fan predictions, MVP polls, or map choices for any stage, round, or match. Visitors can vote directly on your public tournament page.
      </p>
      <button
        type="button"
        @click="openCreateForm"
        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer"
      >
        <i class="bi bi-plus-lg"></i>
        <span>Create First Poll</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import axios from 'axios';
import { getGroups, getMatches, getRounds, getTeamPlayers } from './tournamentHelpers';

const props = defineProps({
  tournament: { type: Object, required: true },
  parentType: { type: String, default: 'tournament' },
  stages: { type: Array, default: () => [] },
  sessions: { type: Array, default: () => [] },
  teams: { type: Array, default: () => [] },
  polls: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:polls']);
const isScrim = computed(() => props.parentType === 'scrim');
const pollApiBase = computed(() =>
  isScrim.value
    ? `/organizer/scrims/${props.tournament.id}/polls`
    : `/organizer/tournaments/${props.tournament.id}/polls`,
);

const pollItems = ref([...props.polls]);
const pollStatusTab = ref('live');
const livePolls = computed(() => pollItems.value.filter((p) => Boolean(p.is_open)));
const closedPolls = computed(() => pollItems.value.filter((p) => !p.is_open));
const displayedPolls = computed(() => (pollStatusTab.value === 'live' ? livePolls.value : closedPolls.value));
watch(
  () => props.polls,
  (val) => {
    pollItems.value = [...(val || [])];
  }
);

const showCreateForm = ref(false);
const editingPollId = ref(null);
const saving = ref(false);
const copiedLink = ref(false);
const feedbackMessage = ref('');
const feedbackError = ref(false);
const formErrors = ref({});

const form = reactive({
  title: '',
  description: '',
  scope: 'tournament',
  voter_scope: 'public',
  allow_multiple: false,
  max_selections: '',
  stage_id: '',
  round_id: '',
  match_id: '',
  scrim_session_id: '',
  opens_at: '',
  closes_at: '',
  options: [{ label: '' }, { label: '' }],
});

const flatRounds = computed(() => {
  const rows = [];
  props.stages.forEach((stage) => {
    getRounds(stage).forEach((round) => {
      rows.push({
        id: round.id,
        label: `${stage.name} → ${round.name || `Round ${round.round_number}`}`,
      });
    });
  });
  return rows;
});

const flatMatches = computed(() => {
  const rows = [];
  if (isScrim.value) {
    props.sessions.forEach((session) => {
      const slotName = session.slot?.label || 'Slot';
      (session.matches || []).forEach((match) => {
        const matchName = match.name || `Match ${match.match_number}`;
        rows.push({
          id: match.id,
          label: `${slotName} → ${matchName}${match.map ? ` (${match.map})` : ''}`,
          raw: match,
        });
      });
    });
    return rows;
  }
  props.stages.forEach((stage) => {
    getRounds(stage).forEach((round) => {
      getGroups(round).forEach((group) => {
        getMatches(group).forEach((match) => {
          const matchName = match.name || `Match ${match.match_number}`;
          rows.push({
            id: match.id,
            label: `${stage.name} → ${group.name} → ${matchName}${match.map ? ` (${match.map})` : ''}`,
            raw: match,
          });
        });
      });
    });
  });
  return rows;
});

const allPlayers = computed(() => {
  const list = [];
  props.teams.forEach((team) => {
    getTeamPlayers(team).forEach((player) => {
      list.push({
        id: player.id,
        name: player.name,
        teamId: team.id,
        teamTag: team.short_name || team.name,
      });
    });
  });
  return list;
});

function onScopeChange() {
  form.stage_id = '';
  form.round_id = '';
  form.match_id = '';
  form.scrim_session_id = '';
}

function addOptionRow() {
  if (form.options.length < 32) {
    form.options.push({ label: '' });
  }
}

function removeOptionRow(idx) {
  if (form.options.length > 2) {
    form.options.splice(idx, 1);
  }
}

function loadTeamsPreset() {
  const selected = props.teams.slice(0, 32).map((team) => ({
    label: team.name,
    team_id: team.id,
    player_id: null,
  }));
  if (selected.length >= 2) {
    form.options = selected;
  }
}

function loadPlayersPreset() {
  const selected = allPlayers.value.slice(0, 32).map((p) => ({
    label: `${p.name} (${p.teamTag})`,
    team_id: p.teamId,
    player_id: p.id,
  }));
  if (selected.length >= 2) {
    form.options = selected;
  }
}

function loadMapsPreset() {
  form.options = [
    { label: 'Erangel', team_id: null, player_id: null },
    { label: 'Miramar', team_id: null, player_id: null },
    { label: 'Sanhok', team_id: null, player_id: null },
    { label: 'Vikendi', team_id: null, player_id: null },
  ];
}

async function copyShareLink() {
  const slug = props.tournament?.slug;
  if (!slug || typeof window === 'undefined') return;
  const prefix = isScrim.value ? 'scrims' : 'tournaments';
  const shareUrl = `${window.location.origin}/${prefix}/${slug}?tab=polls`;
  try {
    await navigator.clipboard.writeText(shareUrl);
    copiedLink.value = true;
    setTimeout(() => {
      copiedLink.value = false;
    }, 2500);
  } catch {
    // Fallback ignored silently
  }
}

function resetForm() {
  editingPollId.value = null;
  form.title = '';
  form.description = '';
  form.scope = 'tournament';
  form.voter_scope = 'public';
  form.allow_multiple = false;
  form.max_selections = '';
  form.stage_id = '';
  form.round_id = '';
  form.match_id = '';
  form.scrim_session_id = '';
  form.opens_at = '';
  form.closes_at = '';
  form.options = [{ label: '' }, { label: '' }];
  formErrors.value = {};
}

function toDatetimeLocalValue(isoString) {
  if (!isoString) return '';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '';
  const pad = (n) => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function openCreateForm() {
  resetForm();
  showCreateForm.value = true;
}

function openEditForm(poll) {
  resetForm();
  editingPollId.value = poll.id;
  form.title = poll.title || '';
  form.description = poll.description || '';
  form.scope = poll.scope || 'tournament';
  form.voter_scope = poll.voter_scope || 'public';
  form.allow_multiple = Boolean(poll.allow_multiple);
  form.max_selections = poll.max_selections ? String(poll.max_selections) : '';
  form.stage_id = poll.stage_id || '';
  form.round_id = poll.round_id || '';
  form.match_id = poll.match_id || '';
  form.scrim_session_id = poll.scrim_session_id || '';
  form.opens_at = toDatetimeLocalValue(poll.opens_at);
  form.closes_at = toDatetimeLocalValue(poll.closes_at);
  form.options = (poll.options || []).map((opt) => ({
    id: opt.id,
    label: opt.label,
    team_id: opt.team_id || null,
    player_id: opt.player_id || null,
    votes_count: opt.votes_count,
  }));
  if (form.options.length < 2) {
    while (form.options.length < 2) form.options.push({ label: '' });
  }
  showCreateForm.value = true;
  if (typeof window !== 'undefined') {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}

function closeForm() {
  showCreateForm.value = false;
  resetForm();
}

async function submitPollForm() {
  saving.value = true;
  feedbackMessage.value = '';
  feedbackError.value = false;
  formErrors.value = {};

  const payload = {
    title: form.title,
    description: form.description || null,
    scope: form.scope,
    voter_scope: form.voter_scope,
    allow_multiple: form.allow_multiple,
    max_selections: form.allow_multiple && form.max_selections ? Number(form.max_selections) : null,
    stage_id: form.stage_id || null,
    round_id: form.round_id || null,
    match_id: form.match_id || null,
    scrim_session_id: form.scrim_session_id || null,
    opens_at: form.opens_at || null,
    closes_at: form.closes_at || null,
    options: form.options,
  };

  try {
    if (editingPollId.value) {
      const targetId = editingPollId.value;
      const res = await axios.put(`${pollApiBase.value}/${targetId}`, payload);
      if (res.data?.data) {
        pollItems.value = pollItems.value.map((p) => (p.id === targetId ? res.data.data : p));
        emit('update:polls', pollItems.value);
      }
      feedbackMessage.value = res.data?.message || 'Poll updated!';
    } else {
      const res = await axios.post(pollApiBase.value, payload);
      if (res.data?.data) {
        pollItems.value = [res.data.data, ...pollItems.value];
        emit('update:polls', pollItems.value);
        pollStatusTab.value = res.data.data.is_open ? 'live' : 'closed';
      }
      feedbackMessage.value = res.data?.message || 'Poll published!';
    }

    closeForm();
  } catch (err) {
    feedbackError.value = true;
    if (err?.response?.status === 422 && err?.response?.data?.errors) {
      formErrors.value = err.response.data.errors;
    }
    feedbackMessage.value = err?.response?.data?.message || 'Failed to save poll.';
  } finally {
    saving.value = false;
  }
}

async function togglePollStatus(poll) {
  const nextStatus = poll.status === 'active' ? 'closed' : 'active';
  try {
    const res = await axios.patch(
      `${pollApiBase.value}/${poll.id}/status`,
      { status: nextStatus }
    );
    if (res.data?.data) {
      pollItems.value = pollItems.value.map((p) => (p.id === poll.id ? res.data.data : p));
      emit('update:polls', pollItems.value);
    }
    feedbackError.value = false;
    feedbackMessage.value = res.data?.message || 'Poll updated.';
  } catch (err) {
    feedbackError.value = true;
    feedbackMessage.value = err?.response?.data?.message || 'Unable to update poll.';
  }
}

async function deletePoll(poll) {
  try {
    await axios.delete(`${pollApiBase.value}/${poll.id}`);
    pollItems.value = pollItems.value.filter((p) => p.id !== poll.id);
    emit('update:polls', pollItems.value);
    feedbackError.value = false;
    feedbackMessage.value = 'Poll deleted.';
  } catch (err) {
    feedbackError.value = true;
    feedbackMessage.value = err?.response?.data?.message || 'Unable to delete poll.';
  }
}
</script>

