<template>
  <section class="bg-surface border border-line rounded-2xl overflow-hidden">
    <button
      type="button"
      class="w-full flex items-center justify-between gap-3 px-4 sm:px-6 py-4 text-left cursor-pointer"
      @click="open = !open"
    >
      <span class="flex items-center gap-2 min-w-0">
        <i class="bi bi-stars text-accent text-base"></i>
        <span>
          <span class="block text-sm font-extrabold text-white">AI Setup &amp; Rules Copilot</span>
          <span class="block text-[11px] text-zinc-400 mt-0.5">Describe the event in plain English and fill the form, schedule, rules, and stage blueprint.</span>
        </span>
      </span>
      <i class="bi text-zinc-400" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
    </button>

    <div v-show="open" class="px-4 sm:px-6 pb-5 space-y-4 border-t border-line">
      <div class="pt-4 flex flex-wrap gap-2">
        <button
          v-for="preset in presets"
          :key="preset.label"
          type="button"
          class="px-3 py-1.5 rounded-full border border-line bg-canvas text-[11px] font-semibold text-zinc-300 hover:text-white hover:border-accent/60 transition cursor-pointer"
          @click="prompt = preset.prompt"
        >
          {{ preset.label }}
        </button>
      </div>

      <div>
        <label for="copilot-prompt" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
          Tournament brief
        </label>
        <textarea
          id="copilot-prompt"
          v-model="prompt"
          rows="4"
          maxlength="8000"
          class="w-full bg-canvas border border-line rounded-xl px-4 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors resize-none"
          placeholder="64 BGMI squads, 4 groups of 16. Seed Team Soul (RaZaOP IGL, iSPY), GodLike (...). Distribute evenly into Group A-D. PMGC points, no emulators"
        ></textarea>
        <p class="text-[10px] text-zinc-500 mt-1">{{ prompt.trim().length }} / 8000 · Include team + player names to seed and distribute</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label for="copilot-game" class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-1.5">Game override</label>
          <select
            id="copilot-game"
            v-model="gameId"
            class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-xs text-zinc-100 focus:outline-none focus:border-accent"
          >
            <option :value="null">Let copilot match</option>
            <option v-for="game in games" :key="game.id" :value="game.id">{{ game.name }}</option>
          </select>
        </div>
        <div>
          <label for="copilot-tone" class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-1.5">Tone</label>
          <select
            id="copilot-tone"
            v-model="tone"
            class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-xs text-zinc-100 focus:outline-none focus:border-accent"
          >
            <option value="">Auto</option>
            <option value="competitive">Competitive</option>
            <option value="casual">Casual</option>
            <option value="community">Community</option>
            <option value="corporate">Corporate</option>
          </select>
        </div>
        <div>
          <label for="copilot-start" class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-1.5">Anchor start</label>
          <input
            id="copilot-start"
            v-model="startDate"
            type="datetime-local"
            class="w-full bg-canvas border border-line rounded-xl px-3 py-2.5 text-xs text-zinc-100 focus:outline-none focus:border-accent"
          />
        </div>
      </div>

      <div
        class="rounded-xl border p-3"
        :class="hasGeminiKey ? 'bg-emerald-500/5 border-emerald-500/25' : 'bg-amber-500/5 border-amber-500/30'"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2 min-w-0 text-[11px]">
            <i class="bi text-sm shrink-0" :class="hasGeminiKey ? 'bi-key-fill text-emerald-400' : 'bi-exclamation-triangle-fill text-amber-400'"></i>
            <div>
              <template v-if="hasGeminiKey">
                <span class="font-semibold text-emerald-300">Personal Gemini key active</span>
                <span v-if="maskedGeminiKey" class="ml-1.5 font-mono text-[10px] text-zinc-400">({{ maskedGeminiKey }})</span>
              </template>
              <template v-else>
                <span class="font-semibold text-amber-200">No personal Gemini API key saved.</span>
                <span class="text-zinc-400 ml-1">Add your own free key to generate against your personal quota.</span>
              </template>
            </div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button
              type="button"
              title="How to get a Gemini API key"
              class="w-6 h-6 rounded-lg border border-line bg-canvas text-zinc-300 hover:text-white inline-flex items-center justify-center text-[11px] cursor-pointer"
              @click="showKeyGuide = !showKeyGuide"
            >
              <i class="bi bi-info-circle"></i>
            </button>
            <button
              type="button"
              class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition cursor-pointer inline-flex items-center gap-1"
              :class="hasGeminiKey ? 'border border-line bg-canvas text-zinc-300 hover:text-white' : 'bg-amber-500 hover:bg-amber-400 text-zinc-950'"
              @click="showKeySetup = !showKeySetup"
            >
              <i class="bi" :class="showKeySetup ? 'bi-x-lg' : 'bi-key'"></i>
              {{ showKeySetup ? 'Close' : (hasGeminiKey ? 'Change Key' : 'Set API Key') }}
            </button>
          </div>
        </div>

        <div v-if="showKeyGuide" class="mt-2.5 p-2.5 rounded-lg bg-canvas border border-line text-[11px] text-zinc-300 space-y-1">
          <div class="font-semibold text-zinc-100 flex items-center gap-1.5">
            <i class="bi bi-lightbulb text-amber-400"></i>
            How to get your free Gemini API key:
          </div>
          <ol class="list-decimal list-inside space-y-0.5 text-zinc-400">
            <li>
              Open
              <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline">Google AI Studio (aistudio.google.com/apikey)</a>.
            </li>
            <li>Sign in and click <strong class="text-zinc-200">Create API key</strong>.</li>
            <li>Copy the key (it starts with <code class="text-zinc-200">AIza...</code>).</li>
            <li>Paste it below. It is stored encrypted on your account.</li>
          </ol>
        </div>

        <div v-if="showKeySetup" class="mt-2.5 pt-2.5 border-t border-line/60 space-y-2">
          <div class="flex flex-col sm:flex-row gap-2">
            <input
              v-model="geminiKeyInput"
              :type="showKeyPlain ? 'text' : 'password'"
              autocomplete="off"
              placeholder="Paste your Gemini API key (AIza...)"
              class="flex-1 bg-canvas border border-line rounded-lg px-3 py-1.5 text-xs text-white font-mono focus:outline-none focus:border-accent"
              @keyup.enter="saveGeminiKey"
            />
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg border border-line text-zinc-300 text-xs cursor-pointer"
              @click="showKeyPlain = !showKeyPlain"
            >
              {{ showKeyPlain ? 'Hide' : 'Show' }}
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
              :disabled="isSavingKey || !geminiKeyInput.trim()"
              @click="saveGeminiKey"
            >
              {{ isSavingKey ? 'Saving...' : 'Save Key' }}
            </button>
          </div>
          <p v-if="keyError" class="text-[11px] text-red-400">{{ keyError }}</p>
        </div>
        <p v-if="keySuccess" class="mt-2 text-[11px] text-emerald-400">{{ keySuccess }}</p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <button
          type="button"
          class="bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-bold px-5 py-2.5 rounded-xl inline-flex items-center gap-2 cursor-pointer"
          :disabled="isGenerating || prompt.trim().length < 10"
          @click="generate"
        >
          <i class="bi" :class="isGenerating ? 'bi-arrow-repeat animate-spin' : 'bi-stars'"></i>
          {{ generateButtonLabel }}
        </button>
        <button
          v-if="isGenerating"
          type="button"
          class="text-xs font-semibold text-zinc-300 hover:text-white underline underline-offset-2 cursor-pointer"
          @click="cancelGenerate"
        >
          Stop
        </button>
        <p v-if="isGenerating && generateHint" class="text-xs text-zinc-400">{{ generateHint }}</p>
        <p v-if="errorMessage" class="text-xs text-red-400">{{ errorMessage }}</p>
      </div>

      <div v-if="result" class="rounded-2xl border border-accent/30 bg-accent/5 p-4 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="text-xs font-extrabold text-white">{{ result.tournament.name }}</p>
            <p class="text-[11px] text-zinc-400 mt-1">
              {{ formatLabel(result.tournament.mode) }} · {{ formatLabel(result.tournament.tournament_type) }} · {{ result.tournament.max_teams }} teams · {{ result.point_system.name }}
              <span v-if="(result.teams_seed || []).length"> · {{ result.teams_seed.length }} seeded squads</span>
            </p>
          </div>
          <button type="button" class="text-[11px] font-semibold text-zinc-400 hover:text-white cursor-pointer" @click="clearBlueprint">
            Clear blueprint
          </button>
        </div>

        <div v-if="result.warnings?.length" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 space-y-1">
          <p v-for="(warning, index) in result.warnings" :key="index" class="text-[11px] text-amber-200">
            {{ warning }}
          </p>
        </div>

        <div class="space-y-3">
          <p class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-400">Stages, rounds &amp; groups</p>
          <div v-for="(stage, stageIndex) in result.stages_blueprint" :key="stageIndex" class="rounded-xl border border-line bg-canvas p-3 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
              <input
                v-model="stage.name"
                type="text"
                maxlength="100"
                class="flex-1 min-w-[10rem] bg-surface border border-line rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-accent"
                @input="publishBlueprint"
              />
              <span class="text-[10px] uppercase tracking-wider text-zinc-400">{{ formatLabel(stage.stage_type) }}</span>
            </div>
            <div v-for="(round, roundIndex) in (stage.rounds || [])" :key="roundIndex" class="space-y-1.5">
              <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                <input
                  v-model="round.name"
                  type="text"
                  maxlength="100"
                  class="sm:col-span-2 bg-surface border border-line rounded-lg px-2.5 py-1.5 text-xs text-zinc-100 focus:outline-none focus:border-accent"
                  @input="publishBlueprint"
                />
                <label class="text-[10px] text-zinc-500">
                  Groups
                  <input v-model.number="round.number_of_groups" type="number" min="1" max="32" class="mt-1 w-full bg-surface border border-line rounded-lg px-2 py-1.5 text-xs text-zinc-100" @input="publishBlueprint" />
                </label>
                <label class="text-[10px] text-zinc-500">
                  Matches / group
                  <input v-model.number="round.matches_per_group" type="number" min="1" max="12" class="mt-1 w-full bg-surface border border-line rounded-lg px-2 py-1.5 text-xs text-zinc-100" @input="publishBlueprint" />
                </label>
              </div>
              <p
                v-if="(round.groups || []).length"
                class="text-[10px] text-zinc-400"
              >
                Groups: {{ round.groups.map((group) => group.name).join(' · ') }}
              </p>
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-line bg-canvas p-3">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <input
              v-model="result.point_system.name"
              type="text"
              maxlength="100"
              class="bg-surface border border-line rounded-lg px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-accent"
              @input="publishBlueprint"
            />
            <label class="text-[10px] text-zinc-400">
              Kill point
              <input
                v-model.number="result.point_system.kill_point"
                type="number"
                min="0"
                max="100"
                step="0.5"
                class="ml-2 w-20 bg-surface border border-line rounded-lg px-2 py-1.5 text-xs text-zinc-100"
                @input="publishBlueprint"
              />
            </label>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <span
              v-for="(points, rank) in result.point_system.placement_points"
              :key="rank"
              class="text-[10px] font-mono px-1.5 py-0.5 rounded-md bg-surface border border-line text-zinc-300"
            >
              #{{ rank }} {{ points }}
            </span>
          </div>
        </div>

        <div v-if="(result.teams_seed || []).length" class="space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-400">
              Seeded squads &amp; players ({{ result.teams_seed.length }})
            </p>
            <button
              type="button"
              class="text-[11px] font-semibold text-zinc-400 hover:text-white cursor-pointer"
              @click="clearRoster"
            >
              Clear roster
            </button>
          </div>
          <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
            <div
              v-for="(team, teamIndex) in result.teams_seed"
              :key="`${team.name}-${teamIndex}`"
              class="rounded-xl border border-line bg-canvas p-3"
            >
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-white">{{ team.name }}</span>
                <span v-if="team.short_name" class="text-[10px] font-mono text-zinc-400">{{ team.short_name }}</span>
                <span
                  v-if="team.group_name"
                  class="text-[10px] px-1.5 py-0.5 rounded-md bg-accent/15 border border-accent/30 text-accent"
                >
                  {{ team.group_name }}
                </span>
                <span class="text-[10px] text-zinc-500 ml-auto">{{ (team.players || []).length }} players</span>
              </div>
              <p v-if="(team.players || []).length" class="text-[11px] text-zinc-400 mt-1.5 leading-relaxed">
                {{ team.players.map((player) => player.name + (player.role ? ` (${player.role})` : '')).join(' · ') }}
              </p>
            </div>
          </div>
        </div>

        <div class="space-y-2">
          <label class="flex items-start gap-2 text-xs text-zinc-200 cursor-pointer">
            <input v-model="autoCreate" type="checkbox" class="mt-0.5 accent-orange-500" @change="publishBlueprint" />
            <span>
              <span class="font-semibold">Auto-create Stages, Rounds &amp; Point System on launch</span>
              <span class="block text-[11px] text-zinc-400 mt-0.5">Match rooms stay manual.</span>
            </span>
          </label>
          <label
            v-if="(result.teams_seed || []).length"
            class="flex items-start gap-2 text-xs text-zinc-200 cursor-pointer"
          >
            <input v-model="seedRoster" type="checkbox" class="mt-0.5 accent-orange-500" @change="publishBlueprint" />
            <span>
              <span class="font-semibold">Seed teams/players and distribute into groups on launch</span>
              <span class="block text-[11px] text-zinc-400 mt-0.5">
                Uses names from your prompt. Group distribution requires Pro / Esports Suite; Free Starter still creates the squads.
              </span>
            </span>
          </label>
        </div>
      </div>

      <p v-if="blueprintError" class="text-xs text-red-400">{{ blueprintError }}</p>
    </div>
  </section>
</template>

<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
  games: {
    type: Array,
    default: () => [],
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['apply-fields', 'update:blueprint']);

const page = usePage();
const open = ref(true);
const prompt = ref('');
const gameId = ref(null);
const tone = ref('competitive');
const startDate = ref('');
const isGenerating = ref(false);
const generateElapsedSec = ref(0);
const errorMessage = ref('');
const result = ref(null);
const autoCreate = ref(true);
const seedRoster = ref(true);
let generateElapsedTimer = null;
let generateRequestId = 0;

const showKeySetup = ref(false);
const showKeyGuide = ref(false);
const geminiKeyInput = ref('');
const showKeyPlain = ref(false);
const isSavingKey = ref(false);
const keyError = ref('');
const keySuccess = ref('');
const localKeyOverride = ref(null);

const presets = [
  {
    label: '64 Squads BGMI Scrim',
    prompt: '64 BGMI squads, 4 groups of 16, top 4 from each advance to 16-team Grand Finals with 3 matches, PMGC placement + 1 kill point, no emulators',
  },
  {
    label: 'Copy existing tournament',
    prompt: 'copy Chennai Esports Global Championship 2026 into a new draft with the same teams, players, and group layout',
  },
  {
    label: '16-Team Grand Finals PMGC Points',
    prompt: '16-team grand finals, squad battle royale, 6 matches, PMGC placement points plus 1 point per kill, emulators banned',
  },
];

const hasGeminiKey = computed(() => {
  if (localKeyOverride.value !== null) {
    return localKeyOverride.value.hasKey;
  }
  return Boolean(page.props.auth?.user?.has_gemini_api_key);
});

const maskedGeminiKey = computed(() => {
  if (localKeyOverride.value !== null) {
    return localKeyOverride.value.maskedKey;
  }
  return page.props.auth?.user?.gemini_api_key_masked || null;
});

const blueprintError = computed(() => {
  const entries = Object.entries(props.errors || {});
  const match = entries.find(([key]) => (
    key.startsWith('stages_blueprint')
    || key.startsWith('point_system')
    || key.startsWith('teams_seed')
  ));
  if (!match) return '';
  const value = match[1];
  return Array.isArray(value) ? value[0] : String(value);
});

const looksLikeCopyPrompt = computed(() => /\b(copy|clone|duplicate|same as)\b/i.test(prompt.value));

const generateButtonLabel = computed(() => {
  if (!isGenerating.value) return 'Generate Setup';
  return 'Generating setup...';
});

const generateHint = computed(() => {
  if (!isGenerating.value) return '';
  if (generateElapsedSec.value >= 12) {
    return 'Still waiting on Gemini — usually under 25s. You can stop and retry.';
  }
  if (generateElapsedSec.value >= 5) {
    return 'Building stages, points, and rules...';
  }
  if (looksLikeCopyPrompt.value) {
    return 'Matching an owned tournament clones instantly; otherwise AI generates.';
  }
  return '';
});

function formatLabel(value) {
  return String(value || '').split('_').join(' ');
}

function clearGenerateTimer() {
  if (generateElapsedTimer) {
    clearInterval(generateElapsedTimer);
    generateElapsedTimer = null;
  }
  generateElapsedSec.value = 0;
}

function stopGenerating() {
  clearGenerateTimer();
  isGenerating.value = false;
}

function publishBlueprint() {
  if (!result.value) {
    emit('update:blueprint', null);
    return;
  }
  emit('update:blueprint', {
    enabled: autoCreate.value,
    stages_blueprint: result.value.stages_blueprint,
    point_system: result.value.point_system,
    teams_seed: seedRoster.value ? (result.value.teams_seed || []) : [],
  });
}

function clearBlueprint() {
  result.value = null;
  autoCreate.value = true;
  seedRoster.value = true;
  emit('update:blueprint', null);
}

function clearRoster() {
  if (!result.value) return;
  result.value.teams_seed = [];
  seedRoster.value = false;
  publishBlueprint();
}

function applyTournament(tournament) {
  emit('apply-fields', {
    game_id: tournament.game_id ? Number(tournament.game_id) : null,
    name: tournament.name || '',
    description: tournament.description || '',
    mode: tournament.mode,
    tournament_type: tournament.tournament_type,
    max_teams: Number(tournament.max_teams),
    max_players_per_team: Number(tournament.max_players_per_team),
    start_date: tournament.start_date || '',
    end_date: tournament.end_date || '',
    registration_start: tournament.registration_start || '',
    registration_end: tournament.registration_end || '',
    check_in_enabled: Boolean(tournament.check_in_enabled),
    allow_substitute: Boolean(tournament.allow_substitute),
    auto_qualify: Boolean(tournament.auto_qualify),
    leaderboard_type: tournament.leaderboard_type,
    rules: tournament.rules || '',
  });
}

async function generate() {
  if (isGenerating.value || prompt.value.trim().length < 10) return;

  const requestId = ++generateRequestId;
  isGenerating.value = true;
  errorMessage.value = '';
  clearGenerateTimer();
  generateElapsedTimer = setInterval(() => {
    if (requestId === generateRequestId) {
      generateElapsedSec.value += 1;
    }
  }, 1000);

  const requestTimeoutMs = 25000;

  try {
    const response = await Promise.race([
      axios.post('/organizer/tournaments/copilot/generate', {
        prompt: prompt.value.trim(),
        game_id: gameId.value || null,
        start_date: startDate.value || null,
        tone: tone.value || null,
      }, {
        timeout: requestTimeoutMs,
      }),
      new Promise((_, reject) => {
        setTimeout(() => {
          const err = new Error('timeout');
          err.code = 'ECONNABORTED';
          reject(err);
        }, requestTimeoutMs);
      }),
    ]);

    if (requestId !== generateRequestId) return;

    const payload = response.data?.data;
    if (!payload?.tournament) {
      throw new Error('The copilot returned an empty setup.');
    }
    result.value = {
      ...payload,
      teams_seed: Array.isArray(payload.teams_seed) ? payload.teams_seed : [],
    };
    autoCreate.value = true;
    seedRoster.value = (result.value.teams_seed || []).length > 0;
    applyTournament(payload.tournament);
    publishBlueprint();
  } catch (err) {
    if (requestId !== generateRequestId) return;

    const aborted = err.code === 'ECONNABORTED'
      || err.message?.includes('timeout');
    if (aborted) {
      errorMessage.value = 'Setup generation timed out. Try again, or shorten the prompt.';
    } else {
      const validation = err.response?.data?.errors;
      const first = validation ? Object.values(validation)[0] : null;
      errorMessage.value = (Array.isArray(first) ? first[0] : null)
        || err.response?.data?.message
        || err.message
        || 'Could not generate a tournament setup.';
    }
  } finally {
    if (requestId === generateRequestId) {
      stopGenerating();
    }
  }
}

async function saveGeminiKey() {
  const trimmed = geminiKeyInput.value.trim();
  if (!trimmed || isSavingKey.value) return;
  isSavingKey.value = true;
  keyError.value = '';
  keySuccess.value = '';

  try {
    const response = await axios.put('/organizer/profile/gemini-key', {
      gemini_api_key: trimmed,
    });
    localKeyOverride.value = {
      hasKey: Boolean(response.data?.has_gemini_api_key),
      maskedKey: response.data?.gemini_api_key_masked || null,
    };
    geminiKeyInput.value = '';
    showKeySetup.value = false;
    showKeyPlain.value = false;
    keySuccess.value = response.data?.message || 'Personal Gemini API key saved successfully.';
    router.reload({ only: ['auth'] });
  } catch (err) {
    keyError.value = err.response?.data?.errors?.gemini_api_key?.[0]
      || err.response?.data?.message
      || 'Failed to save Gemini API key.';
  } finally {
    isSavingKey.value = false;
  }
}

function cancelGenerate() {
  generateRequestId += 1;
  errorMessage.value = 'Generation stopped.';
  stopGenerating();
}

onUnmounted(() => {
  generateRequestId += 1;
  stopGenerating();
});
</script>
