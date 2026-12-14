<template>
  <div v-if="match" class="fixed inset-0 z-50 flex justify-end bg-canvas/80 backdrop-blur-sm">
    <div class="flex-1" @click="emit('close')"></div>

    <div class="w-full max-w-4xl bg-surface border-l border-line h-dvh sm:h-full flex flex-col shadow-lg">
      <!-- Header -->
      <div class="p-3.5 sm:p-5 border-b border-line space-y-2.5 sm:space-y-0 sm:flex sm:items-center sm:justify-between sm:gap-3">
        <div class="flex items-start sm:items-center justify-between gap-2.5 min-w-0 sm:flex-1">
          <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-elevated border border-line flex items-center justify-center font-mono font-bold text-xs text-zinc-200 flex-shrink-0">
              M{{ match.match_number }}
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <h3 class="text-sm sm:text-base font-bold text-zinc-100 truncate max-w-[190px] sm:max-w-none">
                  {{ match.name || `Match ${match.match_number}` }} — Results &amp; Scoreboard
                </h3>
                <span
                  v-if="hasSubmittedResults"
                  class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-line text-emerald-400 inline-flex items-center gap-1 shrink-0"
                >
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                  Submitted
                </span>
              </div>
              <p class="text-[11px] text-zinc-400 mt-0.5 leading-snug">
                Lobby: <strong class="text-zinc-200">{{ group?.name }}</strong>
                • {{ match.map || 'Erangel' }}
                <span v-if="activePointSystem" class="block sm:inline">
                  <span class="hidden sm:inline"> • </span>Rule: <strong class="text-zinc-200">{{ activePointSystem.name }}</strong> ({{ activePointSystem.kill_point }} pt/kill)
                </span>
              </p>
            </div>
          </div>

          <button
            type="button"
            @click="emit('close')"
            class="sm:hidden p-1.5 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer shrink-0"
            aria-label="Close drawer"
          >
            <i class="bi bi-x-lg text-sm"></i>
          </button>
        </div>

        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2">
          <a
            v-if="hasSubmittedResults"
            :href="`/organizer/matches/${match.id}/results/export`"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold flex items-center gap-1.5"
            title="Export Team & Player results to 2-sheet Excel"
          >
            <i class="bi bi-download text-accent"></i>
            <span>Export Excel</span>
          </a>

          <button
            type="button"
            @click="showImportModal = true"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-emerald-500/30 text-emerald-300 text-xs font-semibold cursor-pointer flex items-center gap-1.5"
            title="Import Team & Player results from 2-sheet Excel"
          >
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Import Excel</span>
          </button>

          <button
            type="button"
            @click="showOcrModal = true"
            class="px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-sky-500/30 text-sky-300 text-xs font-semibold cursor-pointer flex items-center gap-1.5"
            title="Scan match scoreboard screenshots using OCR to auto-fill draft results"
          >
            <i class="bi bi-camera-fill"></i>
            <span>Scan Screenshots</span>
          </button>

          <button
            v-if="hasSubmittedResults"
            type="button"
            @click="emit('reset-results', { match, group })"
            class="px-3 py-1.5 rounded-lg bg-red-950/30 hover:bg-red-950/60 border border-red-500/20 text-red-400 text-xs font-semibold cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Results</span>
          </button>

          <button
            type="button"
            @click="emit('close')"
            class="hidden sm:inline-flex p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
            aria-label="Close drawer"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>

      <!-- Body -->
      <div class="relative flex-1 overflow-y-auto p-3 sm:p-5 space-y-3 sm:space-y-4 text-xs">
        <div
          v-if="isSubmitting"
          class="sticky top-0 z-20 rounded-xl border border-accent/40 bg-surface/95 px-4 py-3 text-xs text-zinc-100 flex items-center gap-2.5 shadow-lg"
        >
          <span class="w-4 h-4 border-2 border-accent/30 border-t-accent rounded-full animate-spin shrink-0"></span>
          <span>Saving official match results &amp; recalculating all leaderboards... Please wait.</span>
        </div>

        <ImportReportPanel
          v-if="visibleImportReport"
          :report="visibleImportReport"
          @dismiss="reportDismissed = true"
        />
        <!-- Empty Teams State -->
        <div
          v-if="rows.length === 0"
          class="py-12 px-4 text-center rounded-2xl border border-dashed border-line bg-canvas space-y-3"
        >
          <p class="text-zinc-400">
            No squads have a slot assigned in this match yet. Assign slots in Lineup &amp; Slots first to view or enter results.
          </p>
          <div class="flex justify-center gap-2">
            <button
              type="button"
              @click="emit('open-lineup')"
              class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white font-semibold cursor-pointer"
            >
              Open Match Lineup
            </button>
            <button
              type="button"
              @click="emit('open-seeding')"
              class="px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 font-semibold cursor-pointer"
            >
              Go to Seeding Board
            </button>
          </div>
        </div>

        <template v-else>
          <!-- Toolbar -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-canvas border border-line rounded-xl p-3">
            <div class="text-[11px] text-zinc-400">
              Enter each squad's finishing <strong class="text-zinc-200">Rank</strong> &amp; <strong class="text-zinc-200">Kills</strong>, or open <strong class="text-zinc-200">Player Stats</strong> below.
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 sm:gap-2">
              <button
                v-if="hasAnyRosterPlayers"
                type="button"
                @click="toggleAllPlayers"
                class="col-span-2 sm:col-span-1 justify-center px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer inline-flex items-center gap-1.5"
              >
                <i class="bi bi-person-lines-fill text-accent"></i>
                <span>{{ allPlayersExpanded ? 'Collapse All Players' : 'Expand All Players' }}</span>
              </button>
              <button
                type="button"
                @click="sortByRank"
                class="justify-center px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer inline-flex items-center gap-1"
              >
                <i class="bi bi-sort-numeric-down"></i>
                <span>Sort by Rank</span>
              </button>
              <button
                type="button"
                @click="resequenceRanks"
                class="justify-center px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer"
              >
                Auto-Rank 1..{{ rows.length }}
              </button>
            </div>
          </div>

          <p v-if="submitError" class="p-3 rounded-xl bg-red-950/30 border border-red-500/30 text-red-300 text-xs">
            {{ submitError }}
          </p>

          <!-- Compact Link to Dedicated Match Proofs Page -->
          <div
            v-if="matchSubmissions.length > 0"
            class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 flex flex-wrap items-center justify-between gap-2.5"
          >
            <div class="flex items-center gap-2 text-xs text-zinc-200">
              <i class="bi bi-images text-amber-400"></i>
              <span>
                <strong>{{ matchSubmissions.length }}</strong> squad proof submission(s)
                <span v-if="pendingSubmissionsCount > 0" class="text-amber-300 font-semibold">
                  ({{ pendingSubmissionsCount }} pending review)
                </span>
              </span>
            </div>
            <Link
              :href="`/organizer/matches/${match.id}/proofs`"
              class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-zinc-950 text-xs font-bold inline-flex items-center gap-1.5"
            >
              <i class="bi bi-box-arrow-up-right text-[11px]"></i>
              <span>View Proofs Page</span>
            </Link>
          </div>

          <!-- OCR Pre-fill Review Banner -->
          <div
            v-if="ocrNotice"
            class="p-3 rounded-xl bg-sky-950/30 border border-sky-500/35 text-xs space-y-2"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="flex items-center gap-2 text-sky-200 font-semibold">
                <i class="bi bi-camera-fill text-sky-400"></i>
                <span>
                  OCR Draft Applied: {{ ocrNotice.stats?.teams_matched ?? 0 }} squad(s) &amp; {{ ocrNotice.stats?.players_matched ?? 0 }} player(s) pre-filled. Review values below and click Submit Results to save.
                </span>
              </div>
              <button
                type="button"
                @click="ocrNotice = null"
                class="text-zinc-400 hover:text-zinc-100 cursor-pointer shrink-0"
                aria-label="Dismiss OCR notice"
              >
                <i class="bi bi-x-lg"></i>
              </button>
            </div>
            <div v-if="ocrNotice.unmatched_lines?.length" class="text-[11px] text-amber-200 space-y-1">
              <div class="font-semibold text-amber-300">
                Unmatched OCR Lines ({{ ocrNotice.unmatched_lines.length }}):
              </div>
              <div class="flex flex-wrap gap-1.5">
                <span
                  v-for="(line, idx) in ocrNotice.unmatched_lines"
                  :key="idx"
                  class="px-2 py-0.5 rounded bg-canvas border border-amber-500/30 text-amber-200 font-mono"
                >
                  {{ line.ign_guess || line.raw_text }} ({{ line.finishes ?? '?' }})
                </span>
              </div>
            </div>
          </div>

          <!-- Scoreboard Rows -->
          <div class="space-y-2.5">
            <div
              v-for="row in rows"
              :key="row.team_id"
              :class="[
                'rounded-xl bg-canvas border overflow-hidden transition-colors',
                hasPlayerKillsMismatch(row) ? 'border-red-500/70' : 'border-line',
              ]"
            >
              <!-- Main Squad Result Row -->
              <div class="p-3 sm:p-3.5 grid grid-cols-12 gap-2.5 items-center">
                <!-- Squad Name -->
                <div class="col-span-7 sm:col-span-3 sm:order-2 min-w-0">
                  <div class="font-bold text-zinc-100 truncate text-[13px] sm:text-xs">{{ row.name }}</div>
                  <div class="text-[10px] text-zinc-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                    <span v-if="row.slot" class="font-mono text-blue-300">Slot #{{ row.slot }}</span>
                    <span v-if="row.short_name" class="font-mono">[{{ row.short_name }}]</span>
                  </div>
                </div>

                <!-- Live Calculated Points Breakdown -->
                <div class="col-span-5 sm:col-span-3 sm:order-6 flex items-center justify-end gap-2 sm:gap-3 text-right">
                  <div class="text-[10px] text-zinc-500 leading-tight">
                    <div>Place: <strong class="text-zinc-300">{{ calcPlacementPoints(row.rank) }}</strong></div>
                    <div>Kill: <strong class="text-zinc-300">{{ calcKillPoints(row.kills) }}</strong></div>
                  </div>
                  <div class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg bg-surface border border-line min-w-[54px] sm:min-w-[64px]">
                    <div class="text-[8px] sm:text-[9px] uppercase font-bold text-zinc-500">Total</div>
                    <div class="text-sm font-bold text-zinc-100 font-mono leading-tight">{{ calcTotalPoints(row) }}</div>
                  </div>
                </div>

                <!-- Rank -->
                <div class="col-span-3 sm:col-span-2 sm:order-1 space-y-1">
                  <label class="block text-[9px] sm:text-[10px] font-bold uppercase text-zinc-500">Rank #</label>
                  <input
                    v-model.number="row.rank"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="100"
                    required
                    class="w-full h-9 bg-surface border border-line rounded-lg px-2 sm:px-2.5 text-center sm:text-left font-mono font-bold text-zinc-100 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Kills -->
                <div class="col-span-3 sm:col-span-2 sm:order-3 space-y-1">
                  <label class="block text-[9px] sm:text-[10px] font-bold uppercase text-zinc-500">Kills</label>
                  <input
                    v-model.number="row.kills"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    class="w-full h-9 bg-surface border border-line rounded-lg px-2 sm:px-2.5 text-center sm:text-left font-mono text-zinc-100 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Bonus -->
                <div class="col-span-3 sm:col-span-1 sm:order-4 space-y-1">
                  <label class="block text-[9px] sm:text-[10px] font-bold uppercase text-zinc-500">Bonus</label>
                  <input
                    v-model.number="row.bonus_points"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    class="w-full h-9 bg-surface border border-line rounded-lg px-2 text-center sm:text-left font-mono text-zinc-200 focus:outline-none focus:border-accent"
                  />
                </div>

                <!-- Penalty -->
                <div class="col-span-3 sm:col-span-1 sm:order-5 space-y-1">
                  <label class="block text-[9px] sm:text-[10px] font-bold uppercase text-zinc-500">Penalty</label>
                  <input
                    v-model.number="row.penalty_points"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    class="w-full h-9 bg-surface border border-line rounded-lg px-2 text-center sm:text-left font-mono text-zinc-200 focus:outline-none focus:border-accent"
                  />
                </div>
              </div>

              <!-- Player Stats Action Bar -->
              <div class="px-3 py-2 border-t border-line/60 bg-surface/30 flex flex-wrap items-center justify-between gap-2">
                <button
                  v-if="row.players.length > 0"
                  type="button"
                  @click="row.expanded = !row.expanded"
                  :class="[
                    'w-full sm:w-auto inline-flex items-center justify-between sm:justify-start gap-2 px-3 py-1.5 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors',
                    row.expanded
                      ? 'bg-accent/15 border-accent/40 text-accent'
                      : hasEnteredPlayerStats(row)
                        ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300 hover:bg-emerald-500/20'
                        : 'bg-elevated border-line text-zinc-200 hover:border-accent/50 hover:text-white',
                  ]"
                >
                  <span class="inline-flex items-center gap-1.5">
                    <i class="bi bi-person-lines-fill"></i>
                    <span>{{ row.expanded ? 'Hide Player Stats' : `Player Stats (${row.players.length})` }}</span>
                  </span>
                  <span class="inline-flex items-center gap-1.5">
                    <span
                      v-if="hasEnteredPlayerStats(row)"
                      class="text-[10px] font-mono opacity-90"
                    >
                      • {{ sumPlayerKills(row) }}K
                    </span>
                    <i :class="['bi text-[10px]', row.expanded ? 'bi-chevron-up' : 'bi-chevron-down']"></i>
                  </span>
                </button>
                <button
                  v-else
                  type="button"
                  @click="emit('open-teams')"
                  class="w-full sm:w-auto inline-flex items-center justify-between sm:justify-start gap-2 px-3 py-1.5 rounded-lg border border-dashed border-line bg-surface/60 hover:border-zinc-500 text-[11px] text-zinc-400 hover:text-zinc-200 cursor-pointer transition-colors"
                >
                  <span class="inline-flex items-center gap-1.5">
                    <i class="bi bi-person-plus"></i>
                    <span>0 Roster Players — Add in Squads</span>
                  </span>
                  <i class="bi bi-arrow-right text-[10px]"></i>
                </button>

                <div
                  v-if="hasPlayerKillsMismatch(row)"
                  class="w-full sm:w-auto text-[11px] text-red-400 flex flex-wrap items-center justify-between sm:justify-end gap-2"
                >
                  <span>Player kills ({{ sumPlayerKills(row) }}) &gt; squad kills ({{ Number(row.kills) || 0 }})</span>
                  <button
                    type="button"
                    @click="syncKillsFromPlayers(row)"
                    class="underline font-semibold text-red-300 hover:text-red-200 cursor-pointer"
                  >
                    Set squad kills to {{ sumPlayerKills(row) }}
                  </button>
                </div>
              </div>

              <!-- Expandable Player Stats -->
              <div v-if="row.expanded && row.players.length > 0" class="border-t border-line bg-surface/60 p-3.5 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                    Player Stats (Optional)
                    <span class="ml-1.5 font-mono normal-case text-zinc-300">
                      • Sum: {{ sumPlayerKills(row) }} / {{ Number(row.kills) || 0 }} squad kills
                    </span>
                  </div>
                  <button
                    type="button"
                    @click="syncKillsFromPlayers(row)"
                    class="px-2.5 py-1 rounded-lg bg-accent/15 hover:bg-accent/25 border border-accent/30 text-[11px] font-semibold text-accent cursor-pointer inline-flex items-center gap-1"
                  >
                    <i class="bi bi-arrow-up-circle"></i>
                    <span>Use Player Sum as Squad Kills ({{ sumPlayerKills(row) }})</span>
                  </button>
                </div>

                <div class="space-y-2">
                  <div
                    v-for="p in row.players"
                    :key="p.player_id"
                    class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center p-2.5 rounded-lg bg-canvas border border-line"
                  >
                    <div class="sm:col-span-4 min-w-0">
                      <div class="font-semibold text-zinc-200 truncate">{{ p.name }}</div>
                      <div v-if="p.role || p.game_uid" class="text-[10px] text-zinc-500 truncate mt-0.5">
                        <span v-if="p.role" class="uppercase">{{ p.role }}</span>
                        <span v-if="p.role && p.game_uid"> • </span>
                        <span v-if="p.game_uid" class="font-mono">UID {{ p.game_uid }}</span>
                      </div>
                    </div>
                    <div class="sm:col-span-8 grid grid-cols-3 sm:grid-cols-5 gap-2">
                      <div>
                        <label class="block text-[9px] font-semibold uppercase text-zinc-500 mb-0.5">Kills</label>
                        <input v-model.number="p.kills" type="number" inputmode="numeric" min="0" class="w-full h-8 bg-surface border border-line rounded px-2 text-center sm:text-left text-xs font-mono text-zinc-100 focus:outline-none focus:border-accent" />
                      </div>
                      <div>
                        <label class="block text-[9px] font-semibold uppercase text-zinc-500 mb-0.5">Damage</label>
                        <input v-model.number="p.damage" type="number" inputmode="numeric" min="0" class="w-full h-8 bg-surface border border-line rounded px-2 text-center sm:text-left text-xs font-mono text-zinc-100 focus:outline-none focus:border-accent" />
                      </div>
                      <div>
                        <label class="block text-[9px] font-semibold uppercase text-zinc-500 mb-0.5">Assists</label>
                        <input v-model.number="p.assists" type="number" inputmode="numeric" min="0" class="w-full h-8 bg-surface border border-line rounded px-2 text-center sm:text-left text-xs font-mono text-zinc-100 focus:outline-none focus:border-accent" />
                      </div>
                      <div>
                        <label class="block text-[9px] font-semibold uppercase text-zinc-500 mb-0.5">Headshots</label>
                        <input v-model.number="p.headshots" type="number" inputmode="numeric" min="0" class="w-full h-8 bg-surface border border-line rounded px-2 text-center sm:text-left text-xs font-mono text-zinc-100 focus:outline-none focus:border-accent" />
                      </div>
                      <div>
                        <label class="block text-[9px] font-semibold uppercase text-zinc-500 mb-0.5">Revives</label>
                        <input v-model.number="p.revives" type="number" inputmode="numeric" min="0" class="w-full h-8 bg-surface border border-line rounded px-2 text-center sm:text-left text-xs font-mono text-zinc-100 focus:outline-none focus:border-accent" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Footer -->
      <div v-if="rows.length > 0" class="p-3 sm:p-4 border-t border-line bg-surface flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3">
        <span class="text-[10px] sm:text-[11px] text-zinc-400 text-center sm:text-left">
          Saving marks the match <strong class="text-zinc-200">Completed</strong> &amp; updates all leaderboards.
        </span>
        <button
          type="button"
          @click="submitResults"
          :disabled="isSubmitting"
          class="w-full sm:w-auto justify-center px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white text-xs font-semibold cursor-pointer flex items-center gap-1.5"
        >
          <span v-if="isSubmitting" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <span>{{ isSubmitting ? 'Saving & Recalculating...' : (hasSubmittedResults ? 'Update Results' : 'Submit Results') }}</span>
        </button>
      </div>
    </div>

    <MatchResultsImportModal
      :match="showImportModal ? match : null"
      :group-name="group?.name || ''"
      :slotted-count="rows.length"
      @close="showImportModal = false"
    />

    <MatchResultsOcrModal
      :match="showOcrModal ? match : null"
      :group="group"
      :slotted-count="rows.length"
      :roster-rows="rows"
      @close="showOcrModal = false"
      @apply-ocr="applyOcrDraft"
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ImportReportPanel from './ImportReportPanel.vue';
import MatchResultsImportModal from './MatchResultsImportModal.vue';
import MatchResultsOcrModal from './MatchResultsOcrModal.vue';
import { getGroupPointSystems, getTeamPlayers, unwrapList } from './tournamentHelpers';

const props = defineProps({
  match: { type: Object, default: null },
  group: { type: Object, default: null },
  teams: { type: Array, default: () => [] },
  defaultPointSystems: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'reset-results', 'open-lineup', 'open-seeding', 'open-teams']);

const page = usePage();
const isSubmitting = ref(false);
const submitError = ref('');
const showImportModal = ref(false);
const showOcrModal = ref(false);
const ocrNotice = ref(null);
const reportDismissed = ref(false);
const rows = ref([]);
const lastMatchId = ref(null);

const matchResultsReport = computed(() => {
  const r = page.props.flash?.import_report;
  return r && r.scope === 'match_results' ? r : null;
});

watch(matchResultsReport, () => {
  reportDismissed.value = false;
});

const visibleImportReport = computed(() =>
  !reportDismissed.value && !showImportModal.value ? matchResultsReport.value : null,
);

const existingResults = computed(() => unwrapList(props.match?.results));
const hasSubmittedResults = computed(() => existingResults.value.length > 0);
const matchSubmissions = computed(() => unwrapList(props.match?.submissions));
const pendingSubmissionsCount = computed(() =>
  matchSubmissions.value.filter((s) => s.status === 'pending').length,
);

const activePointSystem = computed(() => {
  const groupSystems = getGroupPointSystems(props.group);
  return groupSystems.find((p) => p.status) || groupSystems[0] || props.defaultPointSystems[0] || null;
});

const placementRulesMap = computed(() => {
  const map = {};
  unwrapList(activePointSystem.value?.rules).forEach((r) => {
    map[Number(r.placement)] = Number(r.placement_points);
  });
  return map;
});

const killMultiplier = computed(() => Number(activePointSystem.value?.kill_point ?? 1));

const calcPlacementPoints = (rank) => placementRulesMap.value[Number(rank)] ?? 0;
const calcKillPoints = (kills) => Math.round((Number(kills) || 0) * killMultiplier.value);
const calcTotalPoints = (row) =>
  calcPlacementPoints(row.rank) +
  calcKillPoints(row.kills) +
  (Number(row.bonus_points) || 0) -
  (Number(row.penalty_points) || 0);

const findRosterPlayers = (teamId, savedPlayers = []) => {
  const fullTeam = props.teams.find((t) => Number(t.id) === Number(teamId));
  const roster = getTeamPlayers(fullTeam);
  const savedMap = new Map(savedPlayers.map((p) => [Number(p.player_id), p]));

  return roster.map((p) => {
    const saved = savedMap.get(Number(p.id));
    return {
      player_id: p.id,
      name: p.name,
      role: p.role || '',
      game_uid: p.game_uid || '',
      kills: saved ? Number(saved.kills) : 0,
      assists: saved ? Number(saved.assists) : 0,
      damage: saved ? Number(saved.damage) : 0,
      headshots: saved ? Number(saved.headshots) : 0,
      revives: saved ? Number(saved.revives) : 0,
    };
  });
};

watch(
  () => [props.match, props.group],
  ([m]) => {
    submitError.value = '';
    if (!m) {
      rows.value = [];
      lastMatchId.value = null;
      showImportModal.value = false;
      showOcrModal.value = false;
      ocrNotice.value = null;
      return;
    }

    const sameMatch = Number(lastMatchId.value) === Number(m.id);
    if (!sameMatch) {
      showImportModal.value = false;
      showOcrModal.value = false;
      ocrNotice.value = null;
    }
    const expandedByTeam = sameMatch
      ? new Map(rows.value.map((r) => [Number(r.team_id), Boolean(r.expanded)]))
      : new Map();
    lastMatchId.value = m.id;

    const matchTeams = unwrapList(m.teams);
    const slottedTeams = matchTeams
      .filter((t) => t.slot !== null && Number(t.slot) > 0)
      .sort((a, b) => Number(a.slot) - Number(b.slot));
    const savedByTeamId = new Map(existingResults.value.map((r) => [Number(r.team_id), r]));

    const builtRows = slottedTeams.map((t, idx) => {
      const saved = savedByTeamId.get(Number(t.id));
      const savedPlayers = unwrapList(saved?.players);
      return {
        team_id: t.id,
        slot: Number(t.slot),
        name: t.name,
        short_name: t.short_name || '',
        rank: saved ? Number(saved.rank) : idx + 1,
        kills: saved ? Number(saved.kills) : 0,
        bonus_points: saved ? Number(saved.bonus_points) : 0,
        penalty_points: saved ? Number(saved.penalty_points) : 0,
        survival_time: saved ? Number(saved.survival_time) : 0,
        expanded: expandedByTeam.get(Number(t.id)) ?? false,
        players: findRosterPlayers(t.id, savedPlayers),
      };
    });

    rows.value = builtRows.sort((a, b) => Number(a.rank) - Number(b.rank));

    if (typeof window !== 'undefined' && window.sessionStorage) {
      const key = `tournax_ocr_draft_${m.id}`;
      const rawDraft = window.sessionStorage.getItem(key);
      if (rawDraft) {
        window.sessionStorage.removeItem(key);
        try {
          applyOcrDraft(JSON.parse(rawDraft));
        } catch (_) {}
      }
    }
  },
  { immediate: true, deep: true }
);

const hasAnyRosterPlayers = computed(() => rows.value.some((r) => r.players.length > 0));
const allPlayersExpanded = computed(() => {
  const rowsWithPlayers = rows.value.filter((r) => r.players.length > 0);
  return rowsWithPlayers.length > 0 && rowsWithPlayers.every((r) => r.expanded);
});

const toggleAllPlayers = () => {
  const expand = !allPlayersExpanded.value;
  rows.value.forEach((r) => {
    if (r.players.length > 0) {
      r.expanded = expand;
    }
  });
};

const hasEnteredPlayerStats = (row) =>
  row.players.some(
    (p) =>
      (Number(p.kills) || 0) > 0 ||
      (Number(p.damage) || 0) > 0 ||
      (Number(p.assists) || 0) > 0 ||
      (Number(p.headshots) || 0) > 0 ||
      (Number(p.revives) || 0) > 0
  );

const sortByRank = () => {
  rows.value = [...rows.value].sort((a, b) => Number(a.rank) - Number(b.rank));
};

const resequenceRanks = () => {
  rows.value = rows.value.map((r, idx) => ({ ...r, rank: idx + 1 }));
};

const sumPlayerKills = (row) =>
  row.players.reduce((sum, p) => sum + (Number(p.kills) || 0), 0);

const hasPlayerKillsMismatch = (row) =>
  row.players.length > 0 && sumPlayerKills(row) > (Number(row.kills) || 0);

const syncKillsFromPlayers = (row) => {
  row.kills = sumPlayerKills(row);
  if (submitError.value) {
    submitError.value = '';
  }
};

const applyOcrDraft = (payload) => {
  const matchedTeamsMap = new Map(
    (payload?.matched_teams || []).map((t) => [Number(t.team_id), t]),
  );

  rows.value.forEach((row) => {
    const draft = matchedTeamsMap.get(Number(row.team_id));
    if (!draft) {
      return;
    }

    if (Number(draft.rank) > 0) {
      row.rank = Number(draft.rank);
    }

    const playerKillMap = new Map(
      (draft.players || []).map((p) => [Number(p.player_id), Number(p.kills) || 0]),
    );

    row.players.forEach((player) => {
      if (playerKillMap.has(Number(player.player_id))) {
        player.kills = playerKillMap.get(Number(player.player_id));
      }
    });

    row.kills = Math.max(Number(draft.kills) || 0, sumPlayerKills(row));
    row.expanded = true;
  });

  rows.value.sort((a, b) => (Number(a.rank) || 999) - (Number(b.rank) || 999));
  ocrNotice.value = {
    stats: payload?.stats || {},
    unmatched_lines: payload?.unmatched_lines || [],
    warnings: payload?.warnings || [],
  };
  showOcrModal.value = false;
  submitError.value = '';
};

const submitResults = () => {
  if (!props.match || rows.value.length === 0) return;

  const invalidRow = rows.value.find((r) => hasPlayerKillsMismatch(r));
  if (invalidRow) {
    invalidRow.expanded = true;
    submitError.value = `${invalidRow.name}: total player kills (${sumPlayerKills(invalidRow)}) cannot exceed squad kills (${Number(invalidRow.kills) || 0}). Increase squad kills or adjust player kills.`;
    return;
  }

  submitError.value = '';
  isSubmitting.value = true;

  const payload = {
    match_id: props.match.id,
    results: rows.value.map((r) => ({
      team_id: r.team_id,
      rank: Number(r.rank) || 1,
      kills: Number(r.kills) || 0,
      bonus_points: Number(r.bonus_points) || 0,
      penalty_points: Number(r.penalty_points) || 0,
      survival_time: Number(r.survival_time) || 0,
      players: r.players.map((p) => ({
        player_id: p.player_id,
        kills: Number(p.kills) || 0,
        assists: Number(p.assists) || 0,
        damage: Number(p.damage) || 0,
        headshots: Number(p.headshots) || 0,
        revives: Number(p.revives) || 0,
      })),
    })),
  };

  router.post('/organizer/matches/results', payload, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => emit('close'),
    onError: (errors) => {
      submitError.value = Object.values(errors)[0] || 'Failed to submit match results.';
    },
    onFinish: () => {
      isSubmitting.value = false;
    },
  });
};
</script>

