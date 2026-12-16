<template>
  <Head title="Features — TournaX Esports Platform" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 overflow-x-hidden">
      <!-- Hero Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-8 sm:pt-16 sm:pb-10">
        <div class="max-w-3xl space-y-4">
          <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-zinc-300 text-[11px] font-semibold uppercase tracking-wider rounded-full">
            <i class="bi bi-stars text-accent"></i>
            <span>Platform Features</span>
          </div>

          <h1 class="text-3xl sm:text-5xl font-bold text-zinc-100 leading-tight tracking-tight">
            Built Simple for Every
            <span class="text-accent block sm:inline">Organizer &amp; Player.</span>
          </h1>

          <p class="text-zinc-400 text-sm sm:text-base leading-relaxed">
            Whether you host daily custom scrims and big tournaments, or play with your squad every evening, TournaX gives you everything in one clean place. Pick a tab below to see every feature.
          </p>
        </div>

        <!-- Two Clean Role Tabs: Organizer & Player -->
        <div class="pt-6 sm:pt-8">
          <div class="w-full sm:w-auto grid grid-cols-2 sm:inline-flex items-center gap-2 p-1.5 rounded-2xl bg-surface border border-line">
            <button
              type="button"
              @click="activeTab = 'organizer'"
              :class="[
                'px-3 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-colors cursor-pointer inline-flex items-center justify-center gap-2',
                activeTab === 'organizer'
                  ? 'bg-accent text-white'
                  : 'text-zinc-300 hover:text-white hover:bg-elevated'
              ]"
            >
              <i class="bi bi-trophy"></i>
              <span>Organizer</span>
              <span
                :class="[
                  'px-2 py-0.5 rounded-md text-[10px] font-mono',
                  activeTab === 'organizer' ? 'bg-white/20 text-white' : 'bg-canvas text-zinc-400'
                ]"
              >
                {{ organizerFeatures.length }}
              </span>
            </button>

            <button
              type="button"
              @click="activeTab = 'player'"
              :class="[
                'px-3 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-colors cursor-pointer inline-flex items-center justify-center gap-2',
                activeTab === 'player'
                  ? 'bg-accent text-white'
                  : 'text-zinc-300 hover:text-white hover:bg-elevated'
              ]"
            >
              <i class="bi bi-controller"></i>
              <span>Player</span>
              <span
                :class="[
                  'px-2 py-0.5 rounded-md text-[10px] font-mono',
                  activeTab === 'player' ? 'bg-white/20 text-white' : 'bg-canvas text-zinc-400'
                ]"
              >
                {{ playerFeatures.length }}
              </span>
            </button>
          </div>
        </div>
      </section>

      <!-- Active Tab Intro & Feature List -->
      <section class="border-t border-line bg-surface/30 py-10 sm:py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">
                {{ activeTab === 'organizer' ? 'For Tournament Organizers' : 'For Competitive Players & Squads' }}
              </span>
              <h2 class="text-xl sm:text-2xl font-bold text-zinc-100">
                {{
                  activeTab === 'organizer'
                    ? 'Run Daily Scrims & Full Tournaments Without Messy Spreadsheets'
                    : 'Book Scrims, Join Tournaments & Show Off Your Career'
                }}
              </h2>
              <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                {{
                  activeTab === 'organizer'
                    ? 'From recurring scrim slots and booking queues to tournament stages, live scoring, screenshot reading, and stream overlays — everything you get as an organizer.'
                    : 'From booking open scrim slots with saved presets to tournament Room IDs, match proofs, calendars, and a shareable career card.'
                }}
              </p>
            </div>

            <Link
              :href="activeTab === 'organizer' ? '/portal/register?role=organizer' : '/portal/register?role=player'"
              class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold transition-colors self-start sm:self-auto shrink-0"
            >
              <span>{{ activeTab === 'organizer' ? 'Join as Organizer' : 'Join as Player' }}</span>
              <i class="bi bi-arrow-right"></i>
            </Link>
          </div>

          <!-- Feature Cards Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            <article
              v-for="item in displayedFeatures"
              :key="item.title"
              class="bg-surface border border-line hover:border-zinc-700 rounded-2xl p-5 sm:p-6 transition-colors flex flex-col justify-between space-y-4 min-w-0"
            >
              <div class="space-y-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center text-accent text-lg">
                  <i :class="['bi', item.icon]"></i>
                </div>

                <h3 class="text-sm sm:text-base font-bold text-zinc-100 leading-snug break-words">
                  {{ item.title }}
                </h3>

                <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed break-words">
                  {{ item.description }}
                </p>
              </div>

              <ul class="space-y-1.5 pt-3 border-t border-line">
                <li
                  v-for="point in item.points"
                  :key="point"
                  class="flex items-start gap-2 text-xs text-zinc-300 leading-relaxed"
                >
                  <i class="bi bi-check2-circle text-emerald-400 mt-0.5 shrink-0"></i>
                  <span>{{ point }}</span>
                </li>
              </ul>
            </article>
          </div>
        </div>
      </section>

      <!-- Bottom Call-to-Action -->
      <section class="border-t border-line py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
          <div class="bg-surface border border-line rounded-2xl p-7 sm:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">Start Now</span>
              <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100">
                Pick Your Role and Get Started in Seconds
              </h2>
              <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                Create a free account as an Organizer to host scrims and tournaments, or as a Player to book slots, join events, and build your esports profile.
              </p>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap gap-3 shrink-0 w-full lg:w-auto">
              <Link
                href="/tournaments"
                class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors inline-flex items-center justify-center gap-2 w-full sm:w-auto"
              >
                <i class="bi bi-trophy"></i>
                <span>Browse Tournaments</span>
              </Link>
              <Link
                href="/tournaments?type=scrims"
                class="bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors inline-flex items-center justify-center gap-2 w-full sm:w-auto"
              >
                <i class="bi bi-calendar2-check"></i>
                <span>Browse Scrims</span>
              </Link>
              <Link
                href="/pricing"
                class="bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors inline-flex items-center justify-center gap-2 w-full sm:w-auto"
              >
                <span>View Pricing</span>
              </Link>
              <Link
                href="/download-beta"
                class="border border-line hover:border-zinc-600 text-zinc-300 hover:text-white font-semibold text-xs sm:text-sm px-5 py-3 rounded-xl transition-colors inline-flex items-center justify-center gap-2 w-full sm:w-auto"
              >
                <i class="bi bi-android2"></i>
                <span>Android App</span>
              </Link>
            </div>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const activeTab = ref('organizer');

const organizerFeatures = [
  {
    icon: 'bi-compass',
    title: 'Organizer Dashboard & Setup Checklist',
    description:
      'See all your tournaments, active matches, and pending team join requests in one place. Every tournament workspace also gives you a clear step-by-step setup guide so you never miss a step before going live.',
    points: [
      'Switch event status anytime between Draft, Published, Live, and Completed.',
      'Quick links to manage requests, matches, seeding, and point tables.',
    ],
  },
  {
    icon: 'bi-calendar2-week',
    title: 'Scrim Series, Weekdays & Time Slots',
    description:
      'Host daily or weekly custom scrims as a reusable series — pick the game and mode, choose weekdays, define evening time slots, set capacity, and control when booking opens and closes before each session.',
    points: [
      'Create Solo, Duo, or Squad series with matches-per-session and max teams per slot.',
      'Activate, pause, or close a series anytime; auto-generate upcoming sessions from your weekly schedule.',
    ],
  },
  {
    icon: 'bi-inbox-fill',
    title: 'Scrim Booking Queue, Waitlist & SX Codes',
    description:
      'Players book open slots from the public scrim page or Player Portal. Review pending bookings, approve or reject with a reason, and fill waitlisted squads when capacity frees up — every booking gets a trackable SX reference code.',
    points: [
      'Optional auto-confirm when a slot still has open capacity.',
      'Reopen booking until start, edit one-off slots, or delete empty sessions from the Sessions tab.',
    ],
  },
  {
    icon: 'bi-lock',
    title: 'Lock Sessions, Lobby Slots & Scrim Matches',
    description:
      'When a slot is ready, lock the session to freeze the confirmed lobby, drag-and-drop drop slot numbers, and auto-create the match rows for that evening. Score results and keep squads visible in one scrim workspace.',
    points: [
      'Overview, Sessions, Requests, Squads, Matches, Standings, and Point Systems tabs in one place.',
      'Unlock a session to reopen changes before going live, or manage lineup and results per match.',
    ],
  },
  {
    icon: 'bi-table',
    title: 'Scrim Point Systems & Session Standings',
    description:
      'Attach a default point system to the whole series, or override scoring for a single session. Standings update as you save match ranks and kills so hosts and players can check the leaderboard after every custom.',
    points: [
      'Reuse BGMI / Classic / Free Fire style tables or build custom placement and kill points.',
      'Public session leaderboard pages for fans and competing squads.',
    ],
  },
  {
    icon: 'bi-stars',
    title: 'AI Tournament Setup & Rules Helper',
    description:
      'Do not want to build stages and groups manually? Just describe your tournament in plain words (like "64 teams BGMI tournament with 3 stages") and let AI create the stages, rounds, groups, match schedule, points table, and rules automatically.',
    points: [
      'Works for new tournaments or by copying settings from an older event.',
      'You can review and edit everything before publishing.',
    ],
  },
  {
    icon: 'bi-diagram-3',
    title: 'Stages, Rounds & Lobby Groups',
    description:
      'Run small 1-day scrims or large multi-week tournaments cleanly. Divide your event into Stages (Qualifiers, Semi-Finals, Finals), Rounds, and Lobby Groups like Group A, Group B, and Group C.',
    points: [
      'Supports Solo, Duo, and Squad formats for BGMI, Free Fire MAX, COD Mobile, and Valorant.',
      'Set how many top teams qualify from each round automatically.',
    ],
  },
  {
    icon: 'bi-inbox',
    title: 'Public Registration Page & Approval Queue',
    description:
      'Every tournament gets a shareable registration link where squads can submit their team name, players, and Game UIDs. Review applications and approve or reject teams from one clean list.',
    points: [
      'Turn registration on or off anytime with one click.',
      'See pending team request counts right on your workspace header.',
    ],
  },
  {
    icon: 'bi-people-fill',
    title: 'Squads, Player Roles & Bulk Excel Upload',
    description:
      'Add teams and players right inside the page drawer, or drag-and-drop an Excel/CSV file to add dozens of squads and players at once. You can also download all teams and player rosters into an Excel file anytime.',
    points: [
      'Save player IGN, Game UID, country, and role (IGL, Fragger, Sniper, Support, Scout).',
      'Shows a clear upload report with success, skipped, and error row details.',
    ],
  },
  {
    icon: 'bi-grid-1x2-fill',
    title: 'Auto Lobby Seeding & Group Reset',
    description:
      'Place approved squads into lobby groups without manual effort. Split teams evenly in one click, upload group seeding from an Excel/CSV file, export seeded lists, or reset any single group cleanly.',
    points: [
      'One-click auto distribution across all groups in a round.',
      'Reset seeding per group without touching other groups.',
    ],
  },
  {
    icon: 'bi-calendar2-week',
    title: 'Match Scheduler, Maps & Drop Slots',
    description:
      'Create single matches or generate multiple matches at once with rotating maps like Erangel, Miramar, Sanhok, Vikendi, or Bermuda. Import lobby teams into a match and drag-and-drop to arrange slot numbers.',
    points: [
      'Store custom Room ID, Room Password, and match time per match.',
      'Registered squad players automatically see their slot and room details.',
    ],
  },
  {
    icon: 'bi-camera',
    title: 'Scoreboard Screenshot Reader (OCR & AI)',
    description:
      'Skip typing scores by hand. Upload a match result screenshot right inside the match scoreboard drawer and TournaX reads team ranks, player names, and kills automatically using fast OCR or Gemini AI.',
    points: [
      'Supports stylized gaming fonts and special symbols in player IGNs.',
      'Add your own free Gemini API key in profile or directly from the match scanner.',
    ],
  },
  {
    icon: 'bi-file-earmark-spreadsheet',
    title: '2-Sheet Match Result Excel Import & Export',
    description:
      'Download a ready-to-fill 2-sheet Excel file for any match (Sheet 1 for Team Ranks & Kills, Sheet 2 for Individual Player Kills matched by team name), share it with room moderators, and upload results back in one click.',
    points: [
      'Pre-filled with the exact teams and players playing in that match.',
      'Export recorded match results cleanly for tournament archives.',
    ],
  },
  {
    icon: 'bi-award',
    title: 'Custom Point Systems & Tie-Breakers',
    description:
      'Use 1-click presets like BGMI 10-Point, Classic 15-Point, or Free Fire scoring, or build your own placement and kill points rules. Apply different rules to different lobby groups if needed.',
    points: [
      'Supports rank points, points per kill, bonus points, and penalties.',
      'Breaks ties automatically using Total Points, Placement Points, and Kills.',
    ],
  },
  {
    icon: 'bi-broadcast',
    title: 'Live Match Scorer & OBS Stream Overlay',
    description:
      'Update team eliminations and kills live while the match is running, and paste your tournament OBS link into OBS Studio so YouTube or Twitch viewers see real-time standings right on stream.',
    points: [
      'No OBS login needed — works with a private broadcast link.',
      'Includes WWCD highlights, live kills, and instant finalize into official standings.',
    ],
  },
  {
    icon: 'bi-bar-chart-line',
    title: '5-Level Live Leaderboards & Public Page',
    description:
      'Every saved match updates all leaderboards automatically. Both you and fans can check standings for the full Tournament, by Stage, Round, Lobby Group, or single Match on your public tournament link.',
    points: [
      'Public page lets visitors filter squads and standings by Stage, Round, or Group.',
      'Easy search to find any team or player quickly.',
    ],
  },
  {
    icon: 'bi-images',
    title: 'Player Proof Review & Dispute Handling',
    description:
      'Review screenshot proofs sent by team captains from a dedicated Match Proofs page. Every match shows how many proofs are pending, and you can scan any player screenshot in one click to verify or fix scores.',
    points: [
      'Approve or reject disputes clearly before locking final standings.',
      'Saves hours of checking WhatsApp or Discord screenshot DMs.',
    ],
  },
  {
    icon: 'bi-check2-square',
    title: 'Community Polls (Live & Closed)',
    description:
      'Run fan predictions, MVP polls, or map votes linked to your Tournament, Stage, Round, or Match. Load competing squads, players, or maps in one click, allow single or multiple choices, and edit polls anytime.',
    points: [
      'Choose who can vote: Everyone, Logged-in Users, or Registered Squad Players.',
      'Automatically separates active Live Polls and finished Closed Polls into clean tabs.',
    ],
  },
  {
    icon: 'bi-building',
    title: 'Organizer Brand Page & Flexible Plans',
    description:
      'Add your organization name, logo, description, contact email, and Instagram/Discord links so your tournaments look official and trustworthy. Upgrade or manage your organizer plan anytime from My Plan.',
    points: [
      'Your brand profile appears right beside every tournament you host.',
      'Supports Google Sign-In, forgot password recovery, and profile updates.',
    ],
  },
];

const playerFeatures = [
  {
    icon: 'bi-speedometer2',
    title: 'Player Home Dashboard',
    description:
      'Log in and immediately see your upcoming matches, joined tournaments, squad status, quick check-in actions, mini match calendar, and your recent gaming stats in one simple dashboard.',
    points: [
      'See what matches are scheduled today and check in without searching.',
      'Works cleanly on both desktop and mobile phone browsers.',
    ],
  },
  {
    icon: 'bi-calendar2-check',
    title: 'Book Open Scrim Slots',
    description:
      'Browse tonight’s open custom slots by date and series, pick a saved squad preset, and book in one click from the Player Scrims page — or use the full public register form for that series.',
    points: [
      'See capacity, spots left, booking close time, and whether a slot is already full.',
      'Confirmed bookings flow into your Matches list and calendar alongside tournaments.',
    ],
  },
  {
    icon: 'bi-ticket-detailed',
    title: 'Scrim Requests Tracker & SX Codes',
    description:
      'Track every scrim booking under My Requests → Scrims. Filter by pending, confirmed, waitlisted, rejected, or cancelled, and keep your SX reference code handy to look up status on the public register page.',
    points: [
      'Cancel a booking you no longer need (when the host still allows it).',
      'Separate tabs for tournament applications and scrim slot bookings.',
    ],
  },
  {
    icon: 'bi-trophy',
    title: 'Find & Register for Tournaments',
    description:
      'Browse upcoming and live BGMI, Free Fire MAX, COD Mobile, and other esports tournaments. Check rules, stages, prize formats, and point tables, then register your team directly from the tournament page.',
    points: [
      'Filter tournaments by game or status (Open, Live, Completed) — or switch to Scrims.',
      'Track whether your tournament join requests are Pending, Approved, or Rejected.',
    ],
  },
  {
    icon: 'bi-people',
    title: 'Saved Squad Lineups (Presets)',
    description:
      'Save your regular squad teammates once — with their IGNs, Game UIDs, and roles — so you do not have to re-type player details every time you book a scrim or join a new tournament.',
    points: [
      'Book scrim slots or autofill registration forms from a preset in one click.',
      'Search registered players quickly when building or editing your lineup.',
    ],
  },
  {
    icon: 'bi-key',
    title: 'Claim Your Squad Spot with Token',
    description:
      'If a team captain or organizer already added your name to a squad roster, simply enter your claim token inside the Player Portal to link that tournament spot to your account.',
    points: [
      'Captains can also generate shareable claim tokens for teammates.',
      'All your match history and stats automatically link to your profile.',
    ],
  },
  {
    icon: 'bi-calendar3',
    title: 'Match Calendar (Month, Week & 24-Hour Day)',
    description:
      'Keep track of every tournament and scrim match date and lobby time on an interactive Player Calendar. Switch easily between Monthly view, Weekly view, and a 24-hour Daily timeline on mobile or desktop.',
    points: [
      'Shows your matches as clean clickable badges right on each date.',
      'Never overlap two custom slots or miss a qualification lobby.',
    ],
  },
  {
    icon: 'bi-shield-lock',
    title: 'Pre-Match Check-In & Room ID / Password',
    description:
      'Complete pre-match check-in from your Matches page, filter Tournament vs Scrim lobbies, see your exact lobby group and drop slot number, and view the Room ID and Room Password as soon as the organizer publishes them.',
    points: [
      'One-tap copy-friendly room details right before match start.',
      'Only competing squad players in that match can view room credentials.',
    ],
  },
  {
    icon: 'bi-upload',
    title: 'Upload Match Proofs & Flag Score Disputes',
    description:
      'Notice wrong kills or placement points after a match? Upload up to 4 scoreboard screenshots (up to 500 KB per image) directly on the match card so the organizer can verify and fix the score.',
    points: [
      'Track proof review status (Pending, Approved, Rejected) in real time.',
      'Helps keep every lobby fair and transparent.',
    ],
  },
  {
    icon: 'bi-graph-up-arrow',
    title: 'Career Stats & Verified Game IGNs',
    description:
      'See all your competitive numbers in one place — total matches played, total kills, Chicken Dinners / wins, top podium finishes, and tournament awards — plus save verified Game IGN profiles for each title.',
    points: [
      'Stats update automatically as organizers save official match results.',
      'Add multiple game profiles like BGMI and Free Fire MAX under one account.',
    ],
  },
  {
    icon: 'bi-person-badge',
    title: 'Public Player Profile & Shareable Career Card',
    description:
      'Every player gets a shareable public resume link (/players/yourname) showing verified IGNs, career kills, wins, trophies, and a one-click "Share My Career Card" image ready for Discord, Instagram, or clan tryouts.',
    points: [
      'Great way to prove your real tournament stats to esports scouts and teams.',
      'Pick from cool gaming character avatar presets for your profile picture.',
    ],
  },
  {
    icon: 'bi-bell',
    title: 'Instant Alerts & Push Notifications',
    description:
      'Turn on browser/device push notifications to get instant alerts when your match Room ID/Password is posted, your team request is approved, or match schedules change.',
    points: [
      'Includes an in-app notification inbox with unread counters and mark-all-read.',
      'Test your push notification setup anytime with one click.',
    ],
  },
  {
    icon: 'bi-check2-square',
    title: 'Vote in Live Tournament Polls',
    description:
      'Support your squad or have a say in tournament polls right on the tournament page — predict match winners, vote for MVPs, or help pick maps with single or multiple selections.',
    points: [
      'See live vote percentages and results immediately after submitting.',
      'Registered players can vote in exclusive squad-only tournament polls.',
    ],
  },
  {
    icon: 'bi-android2',
    title: 'Easy Sign-In, Profile & Android Companion App',
    description:
      'Sign in quickly with email or Google, update your gaming avatar and password anytime, read BGMI & Free Fire tournament guides, or download the TournaX Android Beta APK for mobile access.',
    points: [
      'Fast mobile-friendly interface built for esports players on phones.',
      'Safe account recovery and role switching support.',
    ],
  },
];

const displayedFeatures = computed(() =>
  activeTab.value === 'organizer' ? organizerFeatures : playerFeatures
);
</script>
