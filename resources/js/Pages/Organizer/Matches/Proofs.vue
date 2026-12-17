<template>
  <Head :title="`Match Proofs - ${match.name}`" />

  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2 min-w-0">
        <Link
          :href="resolvedBackUrl"
          class="text-zinc-400 hover:text-white transition-colors"
          title="Back to Match Schedule"
        >
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span class="truncate">Match Proofs &amp; Disputes &middot; {{ match.name }}</span>
      </div>
    </template>

    <div class="max-w-7xl mx-auto space-y-5">
      <!-- Top Context & Navigation Banner -->
      <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-md border bg-elevated border-line text-zinc-200">
              M{{ match.match_number || match.id }}
            </span>
            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md border bg-canvas border-line text-zinc-300">
              {{ match.status }}
            </span>
            <span v-if="tournament.game" class="text-xs font-semibold text-zinc-400">
              {{ tournament.game }}
            </span>
            <span class="text-xs font-bold text-accent truncate">{{ tournament.name }}</span>
          </div>

          <h2 class="text-xl font-black text-white">
            {{ match.name }} — Submitted Squad Proofs
          </h2>

          <p class="text-xs text-zinc-400 flex flex-wrap items-center gap-1.5">
            <span class="text-zinc-200 font-semibold">{{ hierarchy.stage }}</span>
            <i class="bi bi-chevron-right text-[10px] text-zinc-600"></i>
            <span class="text-zinc-200 font-semibold">{{ hierarchy.round }}</span>
            <i class="bi bi-chevron-right text-[10px] text-zinc-600"></i>
            <span class="text-cyan-300 font-bold">{{ hierarchy.group }}</span>
            <span class="text-zinc-600">&bull;</span>
            <span>Map: {{ match.map }}</span>
            <template v-if="match.scheduled_at">
              <span class="text-zinc-600">&bull;</span>
              <span>{{ match.scheduled_at }}</span>
            </template>
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <Link
            :href="resolvedBackUrl"
            class="px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-bold text-zinc-200 inline-flex items-center gap-1.5"
          >
            <i class="bi bi-arrow-left text-[11px]"></i>
            <span>Back to Matches</span>
          </Link>

          <Link
            :href="resolvedScoreboardUrl"
            class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold inline-flex items-center gap-1.5"
          >
            <i class="bi bi-trophy-fill text-[11px]"></i>
            <span>Open Scoreboard Drawer</span>
          </Link>
        </div>
      </div>

      <!-- Summary KPI Strip -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-surface border border-line rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Total Submissions</p>
            <p class="text-xl font-bold text-white mt-0.5 tabular-nums">{{ summary.total }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-elevated border border-line text-zinc-300 flex items-center justify-center">
            <i class="bi bi-images"></i>
          </div>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Pending Review</p>
            <p class="text-xl font-bold text-sky-400 mt-0.5 tabular-nums">{{ summary.pending }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-sky-500/10 border border-sky-500/25 text-sky-400 flex items-center justify-center">
            <i class="bi bi-hourglass-split"></i>
          </div>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Score Disputes</p>
            <p class="text-xl font-bold text-amber-400 mt-0.5 tabular-nums">{{ summary.disputes }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/25 text-amber-400 flex items-center justify-center">
            <i class="bi bi-flag-fill"></i>
          </div>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Verified</p>
            <p class="text-xl font-bold text-emerald-400 mt-0.5 tabular-nums">{{ summary.approved }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 flex items-center justify-center">
            <i class="bi bi-check2-circle"></i>
          </div>
        </div>
      </div>

      <!-- Filter Tabs, Search & OCR Engine Picker -->
      <div class="bg-surface border border-line rounded-2xl p-4 space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <button
              v-for="tab in filterTabs"
              :key="tab.key"
              type="button"
              @click="activeFilter = tab.key"
              :class="[
                'px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5',
                activeFilter === tab.key
                  ? 'bg-accent/15 border-accent text-white'
                  : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
              ]"
            >
              <span>{{ tab.label }}</span>
              <span class="px-1.5 py-0.5 rounded bg-elevated text-[10px] tabular-nums">{{ tab.count }}</span>
            </button>
          </div>

          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <!-- OCR Driver Toggle -->
            <div class="inline-flex items-center rounded-xl border border-line bg-canvas p-1">
              <button
                type="button"
                @click="ocrDriver = 'tesseract'"
                :class="[
                  'px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer transition',
                  ocrDriver === 'tesseract'
                    ? 'bg-sky-500/20 text-sky-300'
                    : 'text-zinc-400 hover:text-zinc-200',
                ]"
              >
                Offline OCR
              </button>
              <button
                type="button"
                @click="ocrDriver = 'gemini'"
                :class="[
                  'px-2.5 py-1 rounded-lg text-[11px] font-semibold cursor-pointer transition inline-flex items-center gap-1',
                  ocrDriver === 'gemini'
                    ? 'bg-purple-500/20 text-purple-300'
                    : 'text-zinc-400 hover:text-zinc-200',
                ]"
              >
                <i class="bi bi-stars text-[10px]"></i>
                <span>AI Vision (Gemini)</span>
              </button>
            </div>

            <!-- Search Input -->
            <div class="relative w-full sm:w-64">
              <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-zinc-500 text-xs"></i>
              <input
                v-model="searchQuery"
                type="search"
                placeholder="Search squad or submitter..."
                class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl pl-8 pr-3 py-2 text-xs text-white placeholder-zinc-500"
              />
            </div>
          </div>
        </div>

        <p v-if="actionError" class="p-3 rounded-xl bg-red-950/40 border border-red-500/35 text-red-300 text-xs flex items-center gap-2">
          <i class="bi bi-exclamation-triangle-fill text-red-400"></i>
          <span>{{ actionError }}</span>
        </p>
      </div>

      <!-- Submissions List -->
      <div v-if="filteredSubmissions.length > 0" class="space-y-4">
        <article
          v-for="sub in filteredSubmissions"
          :key="sub.id"
          :class="[
            'bg-surface border rounded-2xl p-4 sm:p-5 space-y-4',
            sub.type === 'dispute' && sub.status === 'pending'
              ? 'border-amber-500/45'
              : 'border-line',
          ]"
        >
          <!-- Card Header -->
          <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <span v-if="sub.team_slot" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-canvas border border-line text-zinc-300">
                  Slot #{{ sub.team_slot }}
                </span>
                <h3 class="text-base font-extrabold text-white">
                  {{ sub.team?.name || `Squad #${sub.team_id}` }}
                </h3>
                <span
                  :class="[
                    'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border',
                    sub.type === 'dispute'
                      ? 'bg-amber-500/15 border-amber-500/35 text-amber-300'
                      : 'bg-sky-500/15 border-sky-500/35 text-sky-300',
                  ]"
                >
                  {{ sub.type === 'dispute' ? 'Score Dispute' : 'Match Proof' }}
                </span>
                <span
                  :class="[
                    'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border',
                    sub.status === 'approved'
                      ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300'
                      : sub.status === 'rejected'
                        ? 'bg-red-500/15 border-red-500/35 text-red-300'
                        : 'bg-zinc-800 border-zinc-700 text-zinc-300',
                  ]"
                >
                  {{ sub.status === 'approved' ? 'Verified' : (sub.status === 'rejected' ? 'Declined' : 'Pending Review') }}
                </span>
              </div>

              <p class="text-xs text-zinc-400 flex items-center gap-2">
                <img
                  v-if="sub.submitter?.avatar"
                  :src="sub.submitter.avatar"
                  :alt="sub.submitter.name"
                  class="w-5 h-5 rounded-full object-cover border border-line shrink-0"
                />
                <span>
                  Submitted by <strong class="text-zinc-200">{{ sub.submitter?.name || 'Player' }}</strong>
                  <span v-if="sub.created_at"> &middot; {{ formatDateTime(sub.created_at) }}</span>
                </span>
              </p>
            </div>

            <button
              v-if="sub.images?.length > 0"
              type="button"
              :disabled="scanningId === sub.id"
              @click="scanWithOcr(sub)"
              class="px-3.5 py-2 rounded-xl bg-sky-500/15 hover:bg-sky-500/25 border border-sky-500/35 text-sky-300 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50 shrink-0"
            >
              <i v-if="scanningId === sub.id" class="bi bi-arrow-repeat animate-spin"></i>
              <i v-else class="bi bi-camera-fill"></i>
              <span>{{ scanningId === sub.id ? 'Scanning Screenshots...' : 'Scan Proof with OCR' }}</span>
            </button>
          </div>

          <!-- Score Comparison Box -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3 rounded-xl bg-canvas border border-line">
              <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">Official Recorded Score</p>
              <p v-if="sub.recorded_result" class="text-sm font-bold text-zinc-200 mt-1 tabular-nums">
                Rank #{{ sub.recorded_result.rank }} &middot; {{ sub.recorded_result.kills }} Kills &middot; {{ sub.recorded_result.total_points }} Pts
              </p>
              <p v-else class="text-xs text-zinc-400 mt-1">
                No official result entered yet for this match.
              </p>
            </div>

            <div class="p-3 rounded-xl bg-canvas border border-line">
              <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">Player Claimed Score</p>
              <p
                v-if="sub.claimed_rank !== null || sub.claimed_kills !== null"
                class="text-sm font-bold text-amber-300 mt-1 tabular-nums"
              >
                {{ sub.claimed_rank !== null ? `Rank #${sub.claimed_rank}` : 'Rank not specified' }}
                &middot;
                {{ sub.claimed_kills !== null ? `${sub.claimed_kills} Kills` : 'Kills not specified' }}
              </p>
              <p v-else class="text-xs text-zinc-400 mt-1">
                No manual rank or kill claim provided (check screenshots below).
              </p>
            </div>
          </div>

          <!-- Reason / Notes -->
          <div v-if="sub.reason" class="p-3 rounded-xl bg-canvas border border-line text-xs text-zinc-200">
            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block mb-1">Player Note / Dispute Details</span>
            {{ sub.reason }}
          </div>

          <!-- Uploaded Screenshots -->
          <div v-if="sub.images?.length > 0" class="space-y-1.5">
            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 block">
              Attached Screenshots ({{ sub.images.length }}/4)
            </span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <button
                v-for="img in sub.images"
                :key="img.index"
                type="button"
                @click="previewImageUrl = img.url"
                class="group relative h-32 rounded-xl overflow-hidden border border-line hover:border-accent transition cursor-pointer bg-canvas"
              >
                <img :src="img.url" alt="Match proof screenshot" class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                <span class="absolute bottom-1.5 right-1.5 px-2 py-0.5 rounded bg-canvas/85 text-[10px] font-bold text-zinc-200 border border-line">
                  <i class="bi bi-zoom-in mr-1"></i>Zoom
                </span>
              </button>
            </div>
          </div>

          <!-- Inline OCR Extracted Preview (after clicking Scan Proof with OCR) -->
          <div
            v-if="ocrResultsById[sub.id]"
            class="p-4 rounded-xl bg-sky-950/25 border border-sky-500/35 space-y-3"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="text-xs font-bold text-sky-200 flex items-center gap-2">
                <i class="bi bi-stars text-sky-400"></i>
                <span>
                  OCR Result: {{ ocrResultsById[sub.id].stats?.teams_matched ?? 0 }} squad(s) &amp;
                  {{ ocrResultsById[sub.id].stats?.players_matched ?? 0 }} player(s) matched
                </span>
              </div>
              <button
                type="button"
                @click="applyOcrAndOpenScoreboard(sub.id)"
                class="px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
              >
                <i class="bi bi-box-arrow-up-right"></i>
                <span>Apply OCR &amp; Open Scoreboard Drawer</span>
              </button>
            </div>

            <div v-if="ocrResultsById[sub.id].matched_teams?.length" class="space-y-2">
              <div
                v-for="teamDraft in ocrResultsById[sub.id].matched_teams"
                :key="teamDraft.team_id"
                class="p-2.5 rounded-lg bg-canvas border border-line text-xs flex flex-wrap items-center justify-between gap-2"
              >
                <div>
                  <span class="font-bold text-white">{{ teamDraft.team_name }}</span>
                  <span class="ml-2 text-amber-300 font-semibold">Rank #{{ teamDraft.rank }}</span>
                  <span class="ml-2 text-emerald-300 font-semibold">{{ teamDraft.kills }} Kills</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="pl in teamDraft.players"
                    :key="pl.player_id"
                    class="px-2 py-0.5 rounded bg-surface border border-line text-[11px] text-zinc-300"
                  >
                    {{ pl.player_name }}: <strong>{{ pl.kills }}</strong>
                  </span>
                </div>
              </div>
            </div>

            <p v-else class="text-xs text-amber-300">
              No roster players could be matched automatically from this screenshot. Check the unmatched lines or zoom into the screenshot above.
            </p>
          </div>

          <!-- Existing Organizer Review Info -->
          <div
            v-if="sub.reviewed_at || sub.organizer_note"
            class="p-2.5 rounded-xl bg-canvas border border-line text-[11px] text-zinc-300 flex flex-wrap items-center justify-between gap-2"
          >
            <div>
              <strong class="text-zinc-100">Last Review:</strong>
              {{ sub.reviewer?.name || 'Organizer' }}
              <span v-if="sub.reviewed_at">({{ formatDateTime(sub.reviewed_at) }})</span>
              <span v-if="sub.organizer_note"> &mdash; {{ sub.organizer_note }}</span>
            </div>
          </div>

          <!-- Decision Controls -->
          <div class="pt-2 border-t border-line/70 flex flex-col sm:flex-row sm:items-center gap-2.5">
            <input
              v-model="noteById[sub.id]"
              type="text"
              maxlength="1000"
              :placeholder="sub.organizer_note || 'Add optional review note for the squad...'"
              class="flex-1 px-3 py-2 rounded-xl bg-canvas border border-line text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
            />
            <div class="flex items-center gap-2 shrink-0">
              <button
                type="button"
                :disabled="reviewingId === sub.id"
                @click="review(sub, 'approved')"
                class="px-4 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/35 text-emerald-300 text-xs font-bold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5"
              >
                <i class="bi bi-check2-circle"></i>
                <span>Verify</span>
              </button>
              <button
                type="button"
                :disabled="reviewingId === sub.id"
                @click="review(sub, 'rejected')"
                class="px-4 py-2 rounded-xl bg-red-950/40 hover:bg-red-950/70 border border-red-500/35 text-red-300 text-xs font-bold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5"
              >
                <i class="bi bi-x-circle"></i>
                <span>Decline</span>
              </button>
            </div>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div v-else class="bg-surface border border-dashed border-line rounded-2xl p-6 text-center space-y-2">
        <div class="w-12 h-12 rounded-2xl bg-canvas border border-line text-zinc-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-images"></i>
        </div>
        <h3 class="text-base font-extrabold text-white">No Match Proofs Found</h3>
        <p class="text-xs text-zinc-400 max-w-md mx-auto">
          {{ submissions.length === 0
            ? 'No squads have uploaded scoreboard screenshots or score disputes for this match yet.'
            : 'No submissions match your active filter or search query.' }}
        </p>
      </div>
    </div>

    <!-- Fullscreen Lightbox -->
    <div
      v-if="previewImageUrl"
      @click="previewImageUrl = ''"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-canvas/90 backdrop-blur-sm"
    >
      <img :src="previewImageUrl" alt="Full size match proof" class="max-w-full max-h-[90vh] rounded-xl border border-line shadow-2xl" />
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import axios from 'axios';
import { Head, Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';

const props = defineProps({
  tournament: { type: Object, required: true },
  hierarchy: { type: Object, required: true },
  match: { type: Object, required: true },
  is_scrim: { type: Boolean, default: false },
  back_url: { type: String, default: '' },
  scoreboard_url: { type: String, default: '' },
  summary: {
    type: Object,
    default: () => ({ total: 0, pending: 0, disputes: 0, approved: 0, rejected: 0 }),
  },
  submissions: { type: Array, default: () => [] },
});

const resolvedBackUrl = computed(() =>
  props.back_url || `/organizer/tournaments/${props.tournament.id}?tab=matches`,
);

const resolvedScoreboardUrl = computed(() =>
  props.scoreboard_url || `/organizer/tournaments/${props.tournament.id}?tab=matches&results_match=${props.match.id}`,
);

const activeFilter = ref('all');
const searchQuery = ref('');
const ocrDriver = ref('tesseract');
const scanningId = ref(null);
const reviewingId = ref(null);
const actionError = ref('');
const previewImageUrl = ref('');
const noteById = reactive({});
const ocrResultsById = reactive({});

const filterTabs = computed(() => [
  { key: 'all', label: 'All', count: props.summary.total ?? 0 },
  { key: 'pending', label: 'Pending', count: props.summary.pending ?? 0 },
  { key: 'dispute', label: 'Score Disputes', count: props.summary.disputes ?? 0 },
  { key: 'approved', label: 'Verified', count: props.summary.approved ?? 0 },
  { key: 'rejected', label: 'Declined', count: props.summary.rejected ?? 0 },
]);

const filteredSubmissions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  return (props.submissions || []).filter((sub) => {
    if (activeFilter.value === 'pending' && sub.status !== 'pending') return false;
    if (activeFilter.value === 'dispute' && sub.type !== 'dispute') return false;
    if (activeFilter.value === 'approved' && sub.status !== 'approved') return false;
    if (activeFilter.value === 'rejected' && sub.status !== 'rejected') return false;

    if (!q) return true;

    const haystack = [
      sub.team?.name,
      sub.team?.short_name,
      sub.submitter?.name,
      sub.submitter?.username,
      sub.reason,
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();

    return haystack.includes(q);
  });
});

async function scanWithOcr(sub) {
  if (scanningId.value) return;
  scanningId.value = sub.id;
  actionError.value = '';

  try {
    const response = await axios.post(`/organizer/matches/submissions/${sub.id}/ocr-parse`, {
      driver: ocrDriver.value,
      starting_rank: sub.claimed_rank || 1,
    });

    ocrResultsById[sub.id] = response.data?.data ?? response.data;
  } catch (err) {
    actionError.value = err.response?.data?.message || 'OCR scan failed on submitted proof images.';
  } finally {
    scanningId.value = null;
  }
}

function applyOcrAndOpenScoreboard(submissionId) {
  const payload = ocrResultsById[submissionId];
  if (payload && typeof window !== 'undefined' && window.sessionStorage) {
    window.sessionStorage.setItem(
      `tournax_ocr_draft_${props.match.id}`,
      JSON.stringify(payload),
    );
  }

  router.visit(resolvedScoreboardUrl.value);
}

async function review(sub, decision) {
  if (reviewingId.value) return;
  reviewingId.value = sub.id;
  actionError.value = '';

  try {
    await axios.patch(`/organizer/matches/submissions/${sub.id}/review`, {
      status: decision,
      organizer_note: noteById[sub.id] || null,
    });

    router.reload({ preserveScroll: true });
  } catch (err) {
    actionError.value = err.response?.data?.message || 'Failed to update submission status.';
  } finally {
    reviewingId.value = null;
  }
}

function formatDateTime(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return iso;
  return d.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
}
</script>

