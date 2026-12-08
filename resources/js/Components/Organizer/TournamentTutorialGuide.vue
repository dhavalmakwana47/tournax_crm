<template>
  <div class="bg-surface border border-line rounded-2xl overflow-hidden">
    <!-- Collapsed Bar -->
    <div
      v-if="collapsed"
      class="px-4 py-3 flex flex-wrap items-center justify-between gap-3"
    >
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-8 h-8 rounded-xl bg-accent/15 border border-accent/30 text-accent flex items-center justify-center flex-shrink-0">
          <i class="bi bi-compass"></i>
        </span>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-zinc-100">Tournament Flow Guide</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-elevated border border-line text-zinc-300 tabular-nums">
              {{ completedCount }} / {{ steps.length }} ready
            </span>
          </div>
          <p class="text-[11px] text-zinc-400 truncate">
            Next suggested: <strong class="text-zinc-200">{{ nextPendingStep.shortTitle }}</strong> — {{ nextPendingStep.tagline }}
          </p>
        </div>
      </div>

      <button
        type="button"
        @click="launchTour"
        class="px-3.5 py-1.5 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5"
      >
        <i class="bi bi-stars text-accent"></i>
        <span>Spotlight Tour</span>
      </button>

      <button
        type="button"
        @click="setCollapsed(false)"
        class="px-3.5 py-1.5 rounded-xl bg-accent/15 hover:bg-accent/25 border border-accent/35 text-accent text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5"
      >
        <i class="bi bi-play-circle"></i>
        <span>Open Walkthrough</span>
      </button>
    </div>

    <!-- Expanded Interactive Walkthrough -->
    <div v-else class="p-4 sm:p-6 space-y-5">
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="space-y-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-accent/15 text-accent border border-accent/30">
              <i class="bi bi-signpost-split"></i>
              Step-by-Step Guide
            </span>
            <span class="text-[11px] font-bold text-zinc-300 tabular-nums">
              {{ completedCount }} / {{ steps.length }} Steps Ready
            </span>
          </div>
          <h3 class="text-sm sm:text-base font-bold text-zinc-100">
            How to Host a Tournament on TournaX
          </h3>
          <p class="text-xs text-zinc-400">
            Click any step below to understand what happens next and jump straight to that screen.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <!-- Stepper / Summary Toggle -->
          <div class="inline-flex rounded-xl bg-canvas border border-line p-1">
            <button
              type="button"
              @click="viewMode = 'step'"
              :class="[
                'px-3 py-1 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer',
                viewMode === 'step' ? 'bg-elevated text-white' : 'text-zinc-400 hover:text-zinc-200',
              ]"
            >
              Step-by-Step
            </button>
            <button
              type="button"
              @click="viewMode = 'summary'"
              :class="[
                'px-3 py-1 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer',
                viewMode === 'summary' ? 'bg-elevated text-white' : 'text-zinc-400 hover:text-zinc-200',
              ]"
            >
              Full Flow Summary
            </button>
          </div>

          <button
            type="button"
            @click="launchTour"
            class="px-3 py-1.5 rounded-xl bg-accent/15 hover:bg-accent/25 border border-accent/35 text-[11px] font-semibold text-accent cursor-pointer inline-flex items-center gap-1.5"
          >
            <i class="bi bi-stars"></i>
            <span>Spotlight Tour</span>
          </button>

          <button
            type="button"
            @click="setCollapsed(true)"
            class="px-3 py-1.5 rounded-xl bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-300 cursor-pointer inline-flex items-center gap-1.5"
          >
            <i class="bi bi-chevron-up"></i>
            <span>Hide Guide</span>
          </button>
        </div>
      </div>

      <!-- Progress Bar -->
      <div class="w-full h-1.5 rounded-full bg-canvas border border-line overflow-hidden">
        <div
          class="h-full bg-accent transition-all duration-300"
          :style="{ width: `${progressPercent}%` }"
        ></div>
      </div>

      <!-- MODE 1: Interactive Step-by-Step Walkthrough -->
      <template v-if="viewMode === 'step'">
        <!-- Clickable Step Pills -->
        <div class="flex lg:grid lg:grid-cols-8 gap-2 overflow-x-auto pb-1">
          <button
            v-for="(step, idx) in steps"
            :key="step.key"
            type="button"
            @click="activeIndex = idx"
            :class="[
              'flex-shrink-0 lg:flex-shrink text-left px-3 py-2 rounded-xl border transition-all cursor-pointer flex items-center lg:flex-col lg:items-start gap-2 lg:gap-1 min-w-[138px] lg:min-w-0',
              activeIndex === idx
                ? 'bg-accent/15 border-accent text-white'
                : step.done
                  ? 'bg-canvas border-emerald-500/30 text-zinc-200 hover:border-emerald-500/50'
                  : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200 hover:border-zinc-700',
            ]"
          >
            <div class="flex items-center justify-between w-full gap-1.5">
              <span
                :class="[
                  'w-5 h-5 rounded-md text-[10px] font-bold flex items-center justify-center flex-shrink-0',
                  step.done
                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                    : activeIndex === idx
                      ? 'bg-accent text-white'
                      : 'bg-elevated text-zinc-400',
                ]"
              >
                <i v-if="step.done" class="bi bi-check-lg"></i>
                <span v-else>{{ idx + 1 }}</span>
              </span>
              <span
                v-if="step.isNextSuggested"
                class="text-[9px] font-bold uppercase tracking-wider text-amber-300 hidden lg:inline"
              >
                Next
              </span>
            </div>
            <span class="text-[11px] font-semibold truncate w-full">
              {{ step.shortTitle }}
            </span>
          </button>
        </div>

        <!-- Active Step Detail Card -->
        <div class="bg-canvas border border-line rounded-xl p-4 sm:p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-elevated border border-line text-zinc-300">
                  Step {{ activeIndex + 1 }} of {{ steps.length }}
                </span>
                <span
                  v-if="activeStep.done"
                  class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 inline-flex items-center gap-1"
                >
                  <i class="bi bi-check-circle-fill"></i>
                  Completed
                </span>
                <span
                  v-else-if="activeStep.isNextSuggested"
                  class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-amber-500/15 border border-amber-500/30 text-amber-300"
                >
                  Recommended Next
                </span>
                <span
                  v-else
                  class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-elevated border border-line text-zinc-400"
                >
                  Pending
                </span>
              </div>

              <h4 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                <i :class="['bi text-accent', activeStep.icon]"></i>
                <span>{{ activeStep.title }}</span>
              </h4>
              <p class="text-xs text-zinc-300 leading-relaxed max-w-3xl">
                {{ activeStep.summary }}
              </p>
            </div>
          </div>

          <!-- Key Actions / Tips -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
            <div class="p-3 rounded-xl bg-surface border border-line space-y-2">
              <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                What to do in this step
              </div>
              <ul class="space-y-1.5 text-[11px] text-zinc-300">
                <li
                  v-for="(item, bulletIdx) in activeStep.bullets"
                  :key="bulletIdx"
                  class="flex items-start gap-2"
                >
                  <i class="bi bi-check2 text-accent mt-0.5 flex-shrink-0"></i>
                  <span>{{ item }}</span>
                </li>
              </ul>
            </div>

            <div class="p-3 rounded-xl bg-surface border border-line flex flex-col justify-between gap-2">
              <div class="space-y-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-1.5">
                  <i class="bi bi-lightbulb text-amber-300"></i>
                  <span>Organizer Tip &amp; Current Status</span>
                </div>
                <p class="text-[11px] text-zinc-300 leading-relaxed">
                  {{ activeStep.tip }}
                </p>
              </div>
              <div class="text-[11px] font-medium px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-zinc-300">
                <span class="text-zinc-500">Live Status: </span>
                <span :class="activeStep.done ? 'text-emerald-300 font-semibold' : 'text-zinc-200'">
                  {{ activeStep.statusText }}
                </span>
              </div>
            </div>
          </div>

          <!-- Footer Navigation -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-line">
            <div class="flex items-center gap-2">
              <button
                type="button"
                :disabled="activeIndex === 0"
                @click="activeIndex--"
                class="px-3 py-2 rounded-xl bg-elevated hover:bg-line disabled:opacity-40 disabled:cursor-not-allowed border border-line text-xs font-semibold text-zinc-200 cursor-pointer inline-flex items-center gap-1.5"
              >
                <i class="bi bi-arrow-left"></i>
                <span>Previous</span>
              </button>
              <button
                type="button"
                :disabled="activeIndex === steps.length - 1"
                @click="activeIndex++"
                class="px-3 py-2 rounded-xl bg-elevated hover:bg-line disabled:opacity-40 disabled:cursor-not-allowed border border-line text-xs font-semibold text-zinc-200 cursor-pointer inline-flex items-center gap-1.5"
              >
                <span>Next Step</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>

            <div>
              <button
                v-if="context === 'workspace' && activeStep.targetTab"
                type="button"
                @click="emit('navigate-tab', activeStep.targetTab)"
                class="w-full sm:w-auto justify-center px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5"
              >
                <span>{{ activeStep.cta }}</span>
                <i class="bi bi-arrow-right"></i>
              </button>
              <Link
                v-else
                :href="activeStep.href"
                class="w-full sm:w-auto justify-center px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold inline-flex items-center gap-1.5"
              >
                <span>{{ activeStep.cta }}</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
            </div>
          </div>
        </div>
      </template>

      <!-- MODE 2: Full 8-Step Flow Summary Roadmap -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div
          v-for="(step, idx) in steps"
          :key="step.key"
          class="p-3.5 rounded-xl bg-canvas border flex flex-col justify-between gap-3 transition-colors"
          :class="step.done ? 'border-emerald-500/30' : 'border-line hover:border-zinc-700'"
        >
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span
                :class="[
                  'w-6 h-6 rounded-lg text-xs font-bold flex items-center justify-center',
                  step.done ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-elevated text-zinc-300',
                ]"
              >
                <i v-if="step.done" class="bi bi-check-lg"></i>
                <span v-else>{{ idx + 1 }}</span>
              </span>
              <span
                :class="[
                  'text-[10px] font-bold uppercase tracking-wider',
                  step.done ? 'text-emerald-400' : step.isNextSuggested ? 'text-amber-300' : 'text-zinc-500',
                ]"
              >
                {{ step.done ? 'Done' : step.isNextSuggested ? 'Next' : 'Pending' }}
              </span>
            </div>
            <h4 class="text-xs font-bold text-zinc-100">{{ step.title }}</h4>
            <p class="text-[11px] text-zinc-400 leading-snug">{{ step.tagline }}</p>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2 border-t border-line/60">
            <button
              type="button"
              @click="openStepFromSummary(idx)"
              class="text-[11px] font-semibold text-zinc-300 hover:text-white cursor-pointer"
            >
              Read Guide
            </button>
            <button
              v-if="context === 'workspace' && step.targetTab"
              type="button"
              @click="emit('navigate-tab', step.targetTab)"
              class="text-[11px] font-semibold text-accent hover:underline cursor-pointer inline-flex items-center gap-1"
            >
              <span>Go</span>
              <i class="bi bi-arrow-right text-[10px]"></i>
            </button>
            <Link
              v-else
              :href="step.href"
              class="text-[11px] font-semibold text-accent hover:underline inline-flex items-center gap-1"
            >
              <span>Open</span>
              <i class="bi bi-arrow-right text-[10px]"></i>
            </Link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useOrganizerTour } from '../../Composables/useOrganizerTour';

const STORAGE_KEY = 'tournax_organizer_tutorial_collapsed';

const props = defineProps({
  context: {
    type: String,
    default: 'dashboard',
  },
  progress: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['navigate-tab']);

const p = computed(() => props.progress || {});

const workspaceBaseUrl = computed(() =>
  p.value.tournamentId ? `/organizer/tournaments/${p.value.tournamentId}` : '/organizer/tournaments/create',
);

const tabHref = (tab) => (
  p.value.tournamentId ? `${workspaceBaseUrl.value}?tab=${tab}` : '/organizer/tournaments/create'
);

const rawSteps = computed(() => [
  {
    key: 'organization',
    shortTitle: '1. Org Profile',
    title: 'Brand Your Organisation',
    tagline: 'Set your org name, logo, and public links.',
    icon: 'bi-building',
    done: Boolean(p.value.orgConfigured),
    summary: 'Start by setting up your organiser identity so players recognize your brand on public tournament pages and registration links.',
    bullets: [
      'Add your Organisation Name, Contact Email, and short bio.',
      'Upload your square organisation logo and Discord / YouTube / Instagram links.',
    ],
    tip: 'Your organisation card automatically displays on every published tournament showcase page.',
    statusText: p.value.orgConfigured ? 'Organisation configured.' : 'Organisation profile not set up yet.',
    cta: p.value.orgConfigured ? 'Review Organisation Info' : 'Set Up Organisation',
    href: '/organizer/organization',
    targetTab: null,
  },
  {
    key: 'create_tournament',
    shortTitle: '2. Create Event',
    title: 'Create & Publish a Tournament',
    tagline: 'Choose game, mode, max teams, and registration dates.',
    icon: 'bi-trophy',
    done: Boolean(p.value.hasTournament),
    summary: 'Configure your game, squad size (Solo/Duo/Squad), max teams, schedule dates, and registration window. Keep it Draft while setting up or Publish when ready for signups.',
    bullets: [
      'Pick the game, tournament format, and max teams allowed per event.',
      'Set Registration Start & End dates so players can submit teams online.',
    ],
    tip: 'Published tournaments get a shareable public registration URL and showcase page.',
    statusText: p.value.hasTournament
      ? (p.value.hasPublished ? 'Tournament created and published.' : 'Draft tournament created — publish when ready.')
      : 'No tournament created yet.',
    cta: p.value.hasTournament ? 'Edit Tournament Settings' : 'Create First Tournament',
    href: p.value.tournamentId ? `/organizer/tournaments/${p.value.tournamentId}/edit` : '/organizer/tournaments/create',
    targetTab: 'overview',
  },
  {
    key: 'structure',
    shortTitle: '3. Stages & Lobbies',
    title: 'Build Stages, Rounds & Lobby Groups',
    tagline: 'Create Stage 1, Rounds, Lobby Groups & Point Rules.',
    icon: 'bi-diagram-3-fill',
    done: Boolean(p.value.hasGroups),
    summary: 'Structure your event into Stages (e.g. Qualifiers, Semi-Finals, Finals), Rounds, and Lobby Groups (Group A, B, C...) with custom placement & kill point rules.',
    bullets: [
      'Create a Stage and Round inside the Structure & Lobbies tab.',
      'Use Auto-Generate Groups to create multiple lobbies at once and review Point Rules.',
    ],
    tip: 'Standard BGMI 10-pt or 15-pt rules are attached automatically — you can customize placement or kill points anytime before results.',
    statusText: p.value.hasGroups
      ? `${p.value.groupsCount || 'Lobby'} group(s) configured.`
      : (p.value.hasTournament ? 'Add stages, rounds, and lobby groups.' : 'Create a tournament first (Step 2).'),
    cta: p.value.hasTournament ? 'Open Structure & Lobbies' : 'Create Tournament First',
    href: tabHref('structure'),
    targetTab: 'structure',
  },
  {
    key: 'teams',
    shortTitle: '4. Squads & Rosters',
    title: 'Enroll Squads & Player Rosters',
    tagline: 'Approve registrations or add squads with players.',
    icon: 'bi-people-fill',
    done: Boolean(p.value.hasTeams),
    summary: 'Review incoming team registrations in Requests Queue or add squads directly. Include player names & Game UIDs so individual kills and damage can be tracked.',
    bullets: [
      'Share your registration link from Overview and approve/reject pending requests.',
      'Ensure each squad has its player roster added under Squads & Rosters.',
    ],
    tip: 'Player kills & damage inputs in Match Results only appear for squads that have players added to their roster.',
    statusText: p.value.hasTeams
      ? `${p.value.teamsCount || 1}+ squad(s) enrolled.`
      : 'No squads enrolled yet.',
    cta: p.value.hasTournament ? 'Open Squads & Rosters' : 'Open Requests Queue',
    href: p.value.hasTournament ? tabHref('teams') : '/organizer/participation-requests',
    targetTab: 'teams',
  },
  {
    key: 'seeding',
    shortTitle: '5. Lobby Seeding',
    title: 'Assign Squads into Lobby Groups',
    tagline: 'Distribute enrolled teams into Group A, B, etc.',
    icon: 'bi-grid-1x2-fill',
    done: Boolean(p.value.hasSeededTeams),
    summary: 'Place enrolled squads into their lobby groups for the current round. Use 1-click Auto-Distribute to split teams evenly across groups.',
    bullets: [
      'Select your Stage & Round on the Lobby Seeding board.',
      'Click Auto-Distribute (with optional shuffle) or assign squads manually.',
    ],
    tip: 'Once squads are seeded into a group, every match in that group can import them in 1 click.',
    statusText: p.value.hasSeededTeams
      ? 'Squads seeded into lobby groups.'
      : 'Assign squads into groups on the Seeding board.',
    cta: 'Open Lobby Seeding',
    href: tabHref('seeding'),
    targetTab: 'seeding',
  },
  {
    key: 'matches',
    shortTitle: '6. Matches & Room',
    title: 'Schedule Matches, Slots & Room ID/Pass',
    tagline: 'Create matches, set slots #1-100 & publish room details.',
    icon: 'bi-calendar2-week',
    done: Boolean(p.value.hasMatches),
    summary: 'Create matches per lobby group, open Lineup & Slots to import seeded squads (assigning exact slot numbers), and publish Custom Room ID & Password before start.',
    bullets: [
      'Use Bulk Generate Matches or add single matches with map & start time.',
      'Open Lineup & Slots -> Import from Group, then click Room ID/Pass -> Publish.',
    ],
    tip: 'Publishing Room Credentials sends instant in-app & push alerts to checked-in players in their Match Center.',
    statusText: p.value.hasMatches
      ? `${p.value.matchesCount || 1}+ match(es) scheduled.`
      : 'No matches scheduled yet.',
    cta: 'Open Match Schedule',
    href: tabHref('matches'),
    targetTab: 'matches',
  },
  {
    key: 'live_results',
    shortTitle: '7. Live & Results',
    title: 'Run Live Scorer or Submit Official Results',
    tagline: 'Stream OBS live scores or enter final ranks, kills & player stats.',
    icon: 'bi-broadcast-pin',
    done: Boolean(p.value.hasCompletedMatch),
    summary: 'During a match, launch Live Scorer for real-time kills, knocks & wipes on your OBS Broadcast Overlay. After the match, submit official Ranks, Squad Kills & Player Stats.',
    bullets: [
      'Live Scorer pushes real-time updates to your OBS Browser Source URL.',
      'Results & Scoreboard saves Ranks, Squad Kills, Bonus/Penalty, and Player Kills & Damage.',
    ],
    tip: 'Note: Finalizing from Live Scorer saves team ranks & kills — open Results & Scoreboard afterward if you also want to add per-player damage & assists.',
    statusText: p.value.hasCompletedMatch
      ? 'At least one match finalized with official results.'
      : 'Run a live match or submit results for a scheduled match.',
    cta: 'Go to Match Schedule',
    href: tabHref('matches'),
    targetTab: 'matches',
  },
  {
    key: 'leaderboards',
    shortTitle: '8. Standings & End',
    title: 'Review Leaderboards & Complete Event',
    tagline: 'Verify Group/Stage/Overall standings and mark Completed.',
    icon: 'bi-bar-chart-line',
    done: Boolean(p.value.hasCompletedTournament),
    summary: 'Check recalculated standings across Match, Group, Round, Stage, and Tournament scopes, share public standings or OBS table overlays, and mark the tournament Completed.',
    bullets: [
      'Filter standings by Match, Group, Round, Stage, or Overall Tournament.',
      'Switch tournament status to Completed once your Grand Finals conclude.',
    ],
    tip: 'Your public tournament page automatically updates its leaderboard and awards showcase.',
    statusText: p.value.hasCompletedTournament
      ? 'Tournament completed!'
      : 'Open Leaderboards or update status when finals conclude.',
    cta: 'Open Leaderboards',
    href: tabHref('leaderboards'),
    targetTab: 'leaderboards',
  },
]);

const nextStepKey = computed(() => rawSteps.value.find((s) => !s.done)?.key ?? null);

const steps = computed(() =>
  rawSteps.value.map((s) => ({
    ...s,
    isNextSuggested: s.key === nextStepKey.value,
  })),
);

const completedCount = computed(() => steps.value.filter((s) => s.done).length);
const progressPercent = computed(() => Math.round((completedCount.value / steps.value.length) * 100));
const nextPendingStep = computed(() => steps.value.find((s) => !s.done) || steps.value[steps.value.length - 1]);

const readStoredCollapsed = () => {
  try {
    const val = window.localStorage.getItem(STORAGE_KEY);
    if (val === 'true') return true;
    if (val === 'false') return false;
  } catch {
    // Ignore storage access restrictions
  }
  return Boolean(p.value.hasCompletedTournament && p.value.hasTournament);
};

const collapsed = ref(readStoredCollapsed());
const viewMode = ref('step');

const initialStepIdx = steps.value.findIndex((s) => !s.done);
const activeIndex = ref(initialStepIdx >= 0 ? initialStepIdx : 0);
const activeStep = computed(() => steps.value[activeIndex.value] || steps.value[0]);

const setCollapsed = (val) => {
  collapsed.value = val;
  try {
    window.localStorage.setItem(STORAGE_KEY, val ? 'true' : 'false');
  } catch {
    // Ignore storage access restrictions
  }
};

const { startTour } = useOrganizerTour();

const launchTour = () => {
  startTour(props.context === 'workspace' ? 'workspace' : 'dashboard', { enableAutoPlay: false });
};

const openStepFromSummary = (idx) => {
  activeIndex.value = idx;
  viewMode.value = 'step';
};
</script>

