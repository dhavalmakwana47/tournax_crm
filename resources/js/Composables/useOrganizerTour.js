import { computed, ref } from 'vue';

const SEEN_STORAGE_KEY = 'tournax_organizer_tour_seen';
const SESSION_STATE_KEY = 'tournax_organizer_tour_session';
const AUTO_PLAY_MS = 6500;

const readSessionState = () => {
  try {
    const raw = window.sessionStorage.getItem(SESSION_STATE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    if (parsed && typeof parsed === 'object') return parsed;
  } catch {
    // Ignore storage restrictions
  }
  return null;
};

const initialSession = typeof window !== 'undefined' ? readSessionState() : null;

const active = ref(Boolean(initialSession?.active));
const mode = ref(initialSession?.mode || 'dashboard'); // 'dashboard' | 'create' | 'tournaments_index' | 'workspace'
const stepIndex = ref(Number(initialSession?.stepIndex || 0));
const autoPlay = ref(Boolean(initialSession?.autoPlay));
const temporarilyDismissed = ref(false);

const persistSessionState = () => {
  try {
    if (!active.value) {
      window.sessionStorage.removeItem(SESSION_STATE_KEY);
      return;
    }
    window.sessionStorage.setItem(
      SESSION_STATE_KEY,
      JSON.stringify({
        active: active.value,
        mode: mode.value,
        stepIndex: stepIndex.value,
        autoPlay: autoPlay.value,
      }),
    );
  } catch {
    // Ignore storage restrictions
  }
};

const dashboardSteps = [
  {
    key: 'org-setup',
    target: '[data-tour="dashboard-org-btn"], [data-tour="sidebar-org"]',
    title: '1. Set Up Your Organisation',
    description: 'Configure your organisation name, logo, contact email, and Discord/social links so players trust your events.',
    hint: 'Your branding appears automatically on every public tournament page.',
  },
  {
    key: 'create-event',
    target: '[data-tour="dashboard-create-btn"], [data-tour="sidebar-create-btn"]',
    title: '2. Create Your First Tournament',
    description: 'Click "Create Tournament" right inside this highlight (or click the button below) to open the guided Tournament Builder.',
    hint: 'The interactive tour continues step-by-step inside the creation form!',
    actionLabel: 'Start Creating Tournament',
    actionHref: '/organizer/tournaments/create',
    actionMode: 'create',
  },
  {
    key: 'requests-queue',
    target: '[data-tour="dashboard-requests-btn"]',
    title: '3. Approve Team Registrations',
    description: 'Review incoming team signups here. Approve valid squads (with rosters) or reject incomplete entries with a reason.',
    hint: 'Approved squads are automatically added to your tournament roster.',
  },
  {
    key: 'status-strip',
    target: '[data-tour="dashboard-status-strip"]',
    title: '4. Track Event Stages',
    description: 'See how many tournaments are in Draft, Published (open for signup), Live, or Completed at a glance.',
    hint: 'Draft events stay hidden from the public until you publish them.',
  },
  {
    key: 'live-matches',
    target: '[data-tour="dashboard-matches-card"]',
    title: '5. Launch Live Scorer & Lobbies',
    description: 'Upcoming and live matches appear here so you can jump straight into Live Scorer (OBS overlay) or tournament setup.',
    hint: 'Live Scorer pushes real-time kills, knocks, and wipes to your stream overlay.',
  },
  {
    key: 'open-workspace',
    target: '[data-tour="dashboard-recent-tournaments"]',
    title: '6. Open Tournament Workspace',
    description: 'Click any tournament gear icon to build Stages & Lobbies, seed teams, set match slots, publish Room IDs, and enter final results.',
    hint: 'Open any tournament workspace and click "Tour Guide" to walk through all 6 workspace tabs.',
  },
];

const createSteps = [
  {
    key: 'create-general',
    target: '[data-tour="create-general-card"]',
    clickTarget: '[data-tour="create-tab-0"]',
    title: 'Step 1: Game, Name & Overview',
    description: 'Pick your Game (like BGMI or Free Fire), enter your Tournament Name, and optionally add an overview inside this highlighted box.',
    hint: 'You can type and click directly inside the spotlight! Click Next when ready.',
  },
  {
    key: 'create-mode',
    target: '[data-tour="create-mode-card"]',
    clickTarget: '[data-tour="create-tab-0"]',
    title: 'Step 2: Choose Squad Mode & Format',
    description: 'Select Solo, Duo, or Squad mode, then choose Battle Royale, League, Knockout, or Swiss format right below.',
    hint: 'For custom rooms with 4-player teams, choose Squad.',
  },
  {
    key: 'create-capacity',
    target: '[data-tour="create-capacity-card"]',
    clickTarget: '[data-tour="create-tab-1"]',
    title: 'Step 3: Teams Capacity & Roster Rules',
    description: 'Choose how many teams can join (e.g. 16 or 20), max players per team, and enable Check-In or Auto-Qualify if needed.',
    hint: 'Enabling Auto-Qualify approves teams automatically when they apply.',
  },
  {
    key: 'create-schedule',
    target: '[data-tour="create-schedule-card"]',
    clickTarget: '[data-tour="create-tab-2"]',
    title: 'Step 4: Set Event Dates & Signup Window',
    description: 'Pick your Tournament Start & End Date/Time, plus optional Registration Open/Close dates so teams can register online.',
    hint: 'Make sure End Date is after Start Date.',
  },
  {
    key: 'create-publish',
    target: '[data-tour="create-publish-card"]',
    clickTarget: '[data-tour="create-tab-3"]',
    title: 'Step 5: Draft vs Publish Directly',
    description: 'Choose Save as Draft while building lobbies, or Publish Directly so your public tournament page & registration link go live immediately.',
    hint: 'You can switch between Draft and Published anytime later.',
  },
  {
    key: 'create-submit',
    target: '[data-tour="create-submit-btn"]',
    clickTarget: '[data-tour="create-tab-3"]',
    title: 'Step 6: Launch Your First Tournament!',
    description: 'Click "Finish & Launch Tournament" inside this highlight to save your event. The tour will continue to guide you into the Workspace.',
    hint: 'If any required field was missed, clicking Finish automatically highlights it.',
  },
];

const tournamentsIndexSteps = [
  {
    key: 'index-open-hub',
    target: '[data-tour="tournaments-first-hub"], [data-tour="tournaments-empty-create"]',
    title: 'Open Your Tournament Workspace',
    description: 'Click "Hub" / "Open Hub" inside this spotlight to enter your tournament control room and set up Lobbies, Squads, Seeding, Matches & Results!',
    hint: 'Once inside the tournament hub, the 6-step Workspace Tour starts automatically.',
  },
];

const workspaceSteps = [
  {
    key: 'ws-status',
    target: '[data-tour="workspace-status"]',
    clickTarget: '[data-tour="tab-overview"]',
    title: '1. Control Tournament Status',
    description: 'Use Draft while preparing lobbies. Switch to Published to open team signups, Live during matches, and Completed after Finals.',
    hint: 'Your public page and OBS overlays respond automatically to this status.',
  },
  {
    key: 'ws-structure',
    target: '[data-tour="tab-structure"]',
    clickTarget: '[data-tour="tab-structure"]',
    title: '2. Stages, Rounds & Lobby Groups',
    description: 'Build your Stage -> Round -> Lobby Groups (Group A, B, C...) using Auto-Generate Groups and customize Placement & Kill Point rules.',
    hint: 'Notice the Structure tab loaded behind this spotlight so you can see where to add groups.',
  },
  {
    key: 'ws-teams',
    target: '[data-tour="tab-teams"]',
    clickTarget: '[data-tour="tab-teams"]',
    title: '3. Squads & Player Rosters',
    description: 'Approve pending team applications or add squads manually. Include players and Game UIDs so individual kills & damage can be recorded.',
    hint: 'Teams with roster players get expandable per-player stats in Match Results.',
  },
  {
    key: 'ws-seeding',
    target: '[data-tour="tab-seeding"]',
    clickTarget: '[data-tour="tab-seeding"]',
    title: '4. Lobby Seeding (Auto-Distribute)',
    description: 'Assign approved squads into your Lobby Groups for the round. Click Auto-Distribute to split all squads evenly in one click.',
    hint: 'Seeded squads can be imported directly into every match in that lobby.',
  },
  {
    key: 'ws-matches',
    target: '[data-tour="tab-matches"]',
    clickTarget: '[data-tour="tab-matches"]',
    title: '5. Matches, Slots, Room & Results',
    description: 'Create matches, import Lineup & Slots (#1-#100), publish Room ID/Password to alert players, run Live Scorer, or submit Official Results.',
    hint: 'Submitting results automatically marks the match Completed and updates all leaderboards.',
  },
  {
    key: 'ws-leaderboards',
    target: '[data-tour="tab-leaderboards"]',
    clickTarget: '[data-tour="tab-leaderboards"]',
    title: '6. Leaderboards & Broadcast Overlays',
    description: 'Inspect standings across Match, Group, Round, Stage, and Tournament scopes, or copy OBS Browser Source URLs for your live stream.',
    hint: 'You can replay this automated or manual tour anytime from the header "Tour Guide" button!',
  },
];

export function useOrganizerTour() {
  const currentSteps = computed(() => {
    if (mode.value === 'create') return createSteps;
    if (mode.value === 'tournaments_index') return tournamentsIndexSteps;
    if (mode.value === 'workspace') return workspaceSteps;
    return dashboardSteps;
  });

  const currentStep = computed(() => currentSteps.value[stepIndex.value] || currentSteps.value[0]);

  const detectModeFromUrl = (url = '') => {
    const clean = url.split('?')[0];
    if (clean === '/organizer/tournaments/create') return 'create';
    if (clean === '/organizer/tournaments') return 'tournaments_index';
    if (/^\/organizer\/tournaments\/\d+/.test(clean)) return 'workspace';
    return 'dashboard';
  };

  const hasSeenTour = () => {
    try {
      return window.localStorage.getItem(SEEN_STORAGE_KEY) === 'true';
    } catch {
      return false;
    }
  };

  const markTourSeen = () => {
    try {
      window.localStorage.setItem(SEEN_STORAGE_KEY, 'true');
    } catch {
      // Ignore storage access restrictions
    }
  };

  const startTour = (requestedMode = null, { enableAutoPlay = false } = {}) => {
    temporarilyDismissed.value = false;
    mode.value = requestedMode || detectModeFromUrl(window.location.pathname);
    stepIndex.value = 0;
    autoPlay.value = Boolean(enableAutoPlay);
    active.value = true;
    persistSessionState();
  };

  const pauseTour = () => {
    temporarilyDismissed.value = true;
    active.value = false;
    autoPlay.value = false;
    persistSessionState();
  };

  const stopTour = ({ permanent = true } = {}) => {
    active.value = false;
    autoPlay.value = false;
    if (permanent) {
      markTourSeen();
    } else {
      temporarilyDismissed.value = true;
    }
    persistSessionState();
  };

  const nextStep = () => {
    if (stepIndex.value >= currentSteps.value.length - 1) {
      stopTour({ permanent: true });
      return false;
    }
    stepIndex.value += 1;
    persistSessionState();
    return true;
  };

  const prevStep = () => {
    if (stepIndex.value > 0) {
      stepIndex.value -= 1;
      persistSessionState();
    }
  };

  const goToStep = (idx) => {
    if (idx >= 0 && idx < currentSteps.value.length) {
      stepIndex.value = idx;
      persistSessionState();
    }
  };

  return {
    AUTO_PLAY_MS,
    active,
    mode,
    stepIndex,
    autoPlay,
    temporarilyDismissed,
    currentSteps,
    currentStep,
    detectModeFromUrl,
    hasSeenTour,
    markTourSeen,
    persistSessionState,
    startTour,
    pauseTour,
    stopTour,
    nextStep,
    prevStep,
    goToStep,
  };
}
