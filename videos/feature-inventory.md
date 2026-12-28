# TournaX CRM — Organizer Portal Feature Inventory

**Generated from source code & live database inspection:** 2026-12-28
**Repository:** `/home/dhaval/Dhaval/crm/tournax_crm`
**Stack:** Laravel 12 + PHP 8.2/8.3 + Inertia.js v2 + Vue 3 + Tailwind CSS v4 + MySQL + Redis + Pusher + Sanctum + Spatie Permission + Razorpay + OpenSpout + Tesseract OCR / Google Gemini

---

## 1. Executive Summary & Quantitative Snapshot

| Metric | Verified Count / State |
|---|---|
| Organizer Web Routes (`/organizer/*`) | ~123 routes (`routes/front.php`) |
| Organizer REST API Routes (`/api/v1/organizer/*`) | 127 routes (`routes/organizer.php`, total 250 organizer route entries) |
| Organizer Inertia Pages | 12 core pages (`resources/js/Pages/Organizer/**`) |
| Organizer Modular Components | 35+ Vue components (`Components/Organizer/Tournament/**`, `Scrim/**`, `Obs/**`, `Profile/**`) |
| Eloquent Models | 60 models (`app/Models/`) |
| Roles (Spatie Permission) | `Super Admin`, `Admin`, `Organizer`, `Player` |
| Subscription Plans | `Free Starter` (`free-starter`), `Pro Organizer` (`pro-organizer`), `Esports Suite` (`esports-suite`) |
| Games Configured | `BGMI` (id=1), `FreeFire` (id=2) |
| Existing DB Sample Data | 5 tournaments (draft/published/live/completed), 2 scrim series, 136 scrim sessions, 61 teams, 230 roster players, 83 matches, 111 match results, 2 proof submissions, 5 participation requests, 22 point systems, 2 polls |
| Real-time Broadcast | Pusher configured (`BROADCAST_CONNECTION=pusher`), polling fallback built-in |
| Payments | Razorpay configured in **TEST** mode (`rzp_test_*`) |
| OCR Engine | Tesseract 4.1.1 installed locally (default driver `tesseract`); Gemini API key set in `.env` |
| Sample Scoreboard Screenshots | `public/Screenshot_20261225_195348.jpg`, `195414.jpg`, `195433.jpg` |
| Branding Assets | `public/favicon.svg`, `public/icon-192.png`, `public/icon-512.png`, `public/images/tournaments/*.jpg` |

---

## 2. Implementation Status Legend

- **✅ Fully Implemented** — End-to-end backend + frontend + DB verified; runnable and recordable directly.
- **🟡 Flag-Gated / Environment-Dependent** — Code is fully implemented, but currently disabled via Admin `AppSetting`, missing local env key, or external-provider constraint. Must be clearly disclosed and NOT misrepresented as active in the current config.
- **🔵 API-Only / Companion Surface** — Implemented in `/api/v1/*` (for mobile app / integrations) or on Public/Player portal; no standalone Organizer web button.
- **⚪ Out of Scope (Separate Portal)** — Admin Blade portal (`routes/web.php`) or Player portal (`routes/front.php` `/player/*`) shown only where needed to close an Organizer end-to-end loop.

---

## 3. Complete Organizer Portal Feature Inventory

### Module A: Authentication, SSO, Account & Shell Experience

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| A1 | **Portal Login (Role Switcher)** | ✅ | `GET/POST /portal/login` (`Auth/Login.vue`) | Choose `Organizer Portal` vs `Player Portal`, sign in with email/password | Spatie `Organizer` role | Guest | Select Organizer → enter credentials → redirect to `/organizer/dashboard` |
| A2 | **Portal Registration & Email OTP Verification** | ✅ | `GET/POST /portal/register`, `GET/POST /portal/verify-otp`, `POST /portal/resend-otp` | Register as Organizer, verify 6-digit OTP, resend OTP (throttled) | `OtpService`, `MAIL_MAILER=smtp` | Guest | Register → receive OTP email → verify → free plan auto-assigned → login |
| A3 | **Forgot & Reset Password (OTP)** | ✅ | `GET/POST /portal/forgot-password`, `/verify-otp`, `/resend`, `/reset-password` | Request reset OTP, verify, set new password | `ForgotPasswordService` | Guest | Enter email → OTP verify → reset password → login |
| A4 | **Google OAuth Login** | 🟡 | `/portal/auth/google/redirect`, `/callback` | Sign in with Google | External Google OAuth credentials (`GOOGLE_CLIENT_ID` set) | Guest | Redirects to Google consent screen (cannot automate live Google login safely in demo; show button & UI only) |
| A5 | **Mobile-to-Web SSO Handoff** | 🔵 | `POST /api/v1/auth/web-handoff`, `GET /auth/mobile-handoff` | One-time token handoff from mobile app to web session | Sanctum token | Organizer / Player | Mobile app requests short-lived URL → browser opens signed session |
| A6 | **Organizer Shell, Dark/Light Theme & Responsive Nav** | ✅ | `OrganizerLayout.vue`, `usePortalTheme.js` | Sidebar nav, mobile drawer, pending requests badge, plan quota pill, Dark/Light theme toggle, floating flash toasts with Upgrade CTA, logout | Shared Inertia props (`HandleInertiaRequests`) | Organizer | Persistent chrome across all `/organizer/*` pages; toggles `theme-light` class live |
| A7 | **Interactive Spotlight Tour Guide** | ✅ | `OrganizerSpotlightTour.vue`, `useOrganizerTour.js` | Header **Tour Guide** button launching step-by-step spotlight tours on Dashboard (6 steps), Create Tournament (6 steps), Tournaments Index, and Workspace (6 steps) | `sessionStorage` / `localStorage` | Organizer | Click Tour Guide → spotlight highlights live elements → Next/Prev/Play walkthrough |
| A8 | **Organizer Profile, Avatar & Password Settings** | ✅ | `GET /organizer/profile`, `PUT /organizer/profile`, `PUT /organizer/profile/password` (`Organizer/Profile/Edit.vue`, `ProfileEditor.vue`) | Update name/username/bio, choose preset avatar (`avatar-01..20.jpg`), upload avatar, change/set password | `PortalProfileController`, `ProfileService` | Organizer | Edit details / pick avatar → Save → reflected in sidebar; update password |
| A9 | **Personal Gemini API Key (BYOK)** | 🟡 | `PUT /organizer/profile/gemini-key` (in `ProfileEditor.vue`) | Save, mask, or clear personal Google Gemini API key for AI OCR & Copilot | Encrypted column on `users`, used when AI features are enabled | Organizer | Currently AI features are disabled by Admin; key-management UI is still usable and masked |

---

### Module B: Organizer Hub & Organisation Branding

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| B1 | **Organizer Dashboard (Operations Hub)** | ✅ | `GET /organizer/dashboard` (`Organizer/Dashboard.vue`) | Scoped KPI cards, Events-by-Stage status strip, Live & Scheduled Match Lobbies quick-jump to Live Scorer/Workspace, Recent Tournaments, Pending Requests preview, Quick Action buttons | `OrganizerDashboardService` | Organizer | Overview hub connecting directly to Creation, Requests, Organisation, Live Scorer, and Workspaces |
| B2 | **Organisation Info & Live Public Bio Preview** | ✅ | `GET /organizer/organization`, `PUT /organizer/organization` (`Organizer/Organization/Edit.vue`) | Upload logo (PNG/JPG/WebP ≤100 KB), set name & contact email, rich-text description (Tiptap editor, up to 10,000 chars with progress meter), add up to 4 social/community links (Discord, YouTube, etc.), live sidebar preview + full Reader View modal with TOC | `OrganizerOrganizationService`, `RichTextSanitizer` | Organizer | Update branding → preview live → save → auto-displayed on all public tournament & scrim pages |

---

### Module C: Tournament Management & AI Copilot

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| C1 | **Tournaments Directory & Command Toolbar** | ✅ | `GET /organizer/tournaments` (`Organizer/Tournaments/Index.vue`) | 4 clickable KPI cards, status filter tabs (`all`, `draft`, `published`, `live`, `completed`), search, game filter, sort, card/table view switcher, quick jump to Hub / Requests / Public Page | `TournamentService`, `GameRepository` | Organizer | Filter/search events → switch views → open tournament Hub or Create |
| C2 | **4-Step Tournament Builder + Live Preview** | ✅ | `GET /organizer/tournaments/create`, `POST /organizer/tournaments` (`Organizer/Tournaments/Create.vue`) | Step 1: Game, Name, Description, WhatsApp Number, Mode (`Solo`/`Duo`/`Squad`), Format (`Battle Royale`/`League`/`Knockout`/`Swiss`); Step 2: Team Capacity, Roster Size, Check-in/Substitute/Auto-Qualify; Step 3: Event Dates & Registration Window; Step 4: Draft vs Publish Directly. Live card preview + active plan quota warning banner | `CreateTournamentAction`, `PlanQuotaService` | Organizer (quota-limited: Free=2 active, Pro=10, Suite=∞) | Walk 4 steps → preview updates live → submit → redirects to workspace or index |
| C3 | **AI Setup & Rules Copilot (incl. Tournament Clone)** | 🟡 | `POST /organizer/tournaments/copilot/generate`, `POST /organizer/tournaments/copilot/apply` (`TournamentCopilotPanel.vue`) | Plain-English prompt → Gemini blueprint (or local clone of owned tournament) generating settings, rules, stages, rounds, groups, point system & seeded rosters | **`AppSetting: ai_tournament_copilot_enabled = "0"` (DISABLED by Admin in DB right now)** | Organizer | Currently renders "This feature is currently disabled by Admin. You can still create tournaments manually below." Will be documented honestly as **currently disabled** (optional toggle note for user) |
| C4 | **Edit Tournament Settings** | ✅ | `GET /organizer/tournaments/{id}/edit`, `PUT /organizer/tournaments/{id}` (`Organizer/Tournaments/Edit.vue`) | 4-step editor updating name, format, WhatsApp, slots, schedule, registration window, rules, scoring settings | `UpdateTournamentAction`, `TournamentCompletionGuardService` | Organizer | Modify settings → save → updated in workspace & public page |
| C5 | **Tournament Lifecycle Status Control** | ✅ | `PATCH /organizer/tournaments/{id}/status` (workspace header dropdown) | Switch `draft` → `published` → `live` → `completed` with completion guard checking incomplete children | `TournamentService::updateStatus`, `TournamentCompletionGuardService` | Organizer | Change status in hero header → updates public visibility, registration & OBS overlay access |
| C6 | **Tournament Workspace Overview & Checklist** | ✅ | `GET /organizer/tournaments/{id}?tab=overview` (`OverviewTab.vue`, `TournamentTutorialGuide.vue`) | Interactive setup progress checklist, Open Registration Link card, 4 KPI cards, Settings summary, Official Rules panel | `OrganizerTournamentController::show` | Organizer | Central command center inside each tournament with 8 tabbed modules |
| C7 | **Open Registration Link & Toggle** | ✅ | `PATCH /organizer/tournaments/{id}/registration-toggle` (`OpenRegistrationCard.vue`) | Toggle public signup form ON/OFF, copy shareable URL (`/tournaments/{slug}/register`), warn if registration dates not set, jump to Edit Settings | `TournamentRegistrationService` | Organizer | Toggle Active → copy link → players register online → requests appear in Queue |

---

### Module D: Tournament Structure, Point Systems, Teams & Seeding

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| D1 | **Stages, Rounds & Lobby Groups (Master-Detail)** | ✅ | `POST/PUT/DELETE /organizer/stages`, `/rounds`, `/groups`, `POST /organizer/groups/generate` (`StructureTab.vue`, `StructureModals.vue`) | Create/edit/delete Stages (with type & order), Rounds, Lobby Groups; 1-click Auto-Generate Groups; jump straight to Seeding, Point Rules, or Match creation | `GroupService`, `PlanQuotaService` (`allow_auto_generate`, max stages/rounds) | Organizer (Free: 1 stage, 2 rounds, no auto-gen; Pro/Suite: unlocked) | Build Stage → Round → auto-generate Groups A/B/C/D |
| D2 | **Custom & Global Point Systems** | ✅ | `POST/PUT/DELETE /organizer/point-systems` (`PointSystemsTab.vue`, `PointSystemModal.vue`) | View Global Default templates, create/edit custom kill point & placement point rules per Lobby Group or apply preset across an entire Round | `PointSystemService`, `EnsureGroupPointSystemAction` | Organizer (Custom gated: Pro/Suite) | Configure kill multiplier + rank #1..#16 pts → auto-used in match scoring & leaderboards |
| D3 | **Squads & Player Roster Drawer** | ✅ | `POST/PUT/DELETE /organizer/teams`, `/organizer/players`, `GET /organizer/players/search` (`TeamsTab.vue`, `TeamRosterDrawer.vue`) | Add/edit/delete squads (name, short tag, country); slide-over roster drawer to add/edit/delete players with Game UID, role (`fragger`/`support`/`igl`/`sniper`/`scout`), and linked TournaX user search | `TeamService`, `PlayerSearchController` | Organizer (max teams/event by plan: Free=32, Pro=512, Suite=10,000) | Register squad → open roster drawer → search/link registered player → save |
| D4 | **Team Roster Excel Import / Export / Template** | ✅ | `GET /organizer/tournaments/{t}/teams/import-template`, `GET .../teams/export`, `POST /organizer/teams/import` (`TeamImportModal.vue`, `SpreadsheetDropzone.vue`, `ImportReportPanel.vue`) | Download `.xlsx` template, drag-and-drop upload with validation & detailed import report panel, export current squads & players to Excel | OpenSpout (`TeamExcelImportService`) | Organizer | Download template → upload Excel → review report → teams & players created |
| D5 | **Lobby Seeding Board & Auto-Distribute** | ✅ | `POST /organizer/groups/assign-team`, `/remove-team`, `/bulk-assign`, `/auto-distribute`, `/reset-seeding` (`SeedingTab.vue`) | Split board showing Unassigned Squads vs Lobby Groups; multi-select bulk move, 1-click Auto-Distribute (with Randomize toggle), unassign individual squad, reset group seeding | `BulkAssignGroupTeamsAction`, `AutoDistributeTeamsAction`, `ResetGroupSeedingAction` | Organizer (Bulk/Auto gated: Pro/Suite) | Pick Round → select squads or Randomize + Auto-Distribute → evenly fills Groups |
| D6 | **Seeding Excel Import / Export / Template** | ✅ | `GET /organizer/rounds/{r}/seeding/import-template`, `GET .../export`, `POST /organizer/rounds/seeding/import` (`SeedingImportModal.vue`) | Download seeding template, export round group assignments, upload `.xlsx` to bulk-seed groups | `RoundSeedingExcelService` | Organizer (Pro/Suite) | Export/template → upload → seeding board updates with report |
| D7 | **Participation Requests Queue** | ✅ | `GET /organizer/participation-requests`, `POST .../approve`, `POST .../reject` (`ParticipationRequests/Index.vue`) | Summary KPIs, status tabs (`Pending`/`Accepted`/`Rejected`/`All`), tournament filter, search by ref code/team/captain/player UID, view full submitted roster, **Accept & Add Team** or **Reject with reason** (triggers email/push notification) | `TournamentRegistrationService`, `ParticipationRequestReviewedNotification` | Organizer | Filter pending → inspect roster & UIDs → Approve (auto-adds team+players) or Reject with reason |

---

### Module E: Matches, Scoring, OCR, Proofs, Live Scorer & OBS Broadcast

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| E1 | **Match Schedule & Bulk/Round-Robin Generation** | ✅ | `POST/PUT/DELETE /organizer/matches`, `/generate`, `/round-robin` (`MatchesTab.vue`, `BulkMatchModal.vue`) | Filter by Stage/Round/Group/Status; create single match; **Quick Generate** multiple matches with rotating maps & intervals; **Round Robin** multi-group match generation | `MatchService`, `GenerateMatchesAction`, `GenerateRoundRobinMatchesAction` | Organizer (auto-gen gated: Pro/Suite) | Filter lobby → Quick Generate 4 matches across maps → schedule populated |
| E2 | **Match Lineup & Slots Drawer** | ✅ | `POST /organizer/matches/add-team`, `/remove-team`, `/update-slots`, `/import-group-teams` (`MatchLineupDrawer.vue`) | 1-click import seeded lobby squads (with optional Randomize), add/remove individual squad, edit custom Slot #1–#100 numbers | `ImportMatchGroupTeamsAction`, `SyncMatchLinkedGroupsAction` | Organizer | Open Lineup → Import All squads → adjust slot numbers → Save |
| E3 | **Room ID & Password Publishing** | ✅ | `PATCH /organizer/matches/room` (`MatchLineupDrawer.vue` / `MatchesTab.vue`) | Set Room ID & Room Password and publish to registered squad players (in-app + Pusher/Web Push) | `MatchService`, `PlayerNotificationBroadcast` | Organizer | Enter Room ID/Pass → publish → players immediately see Room Vault on Player Portal |
| E4 | **Official Match Results & Expandable Player Stats** | ✅ | `POST/DELETE /organizer/matches/results` (`MatchResultsDrawer.vue`) | Enter rank & kills per squad, expand squad to record individual player kills/damage/stats, live point calculation preview using active Point System, reset results | `MatchResultService`, `LeaderboardService` | Organizer | Open Scoreboard → enter ranks & player kills → Save → recalculates all 5-level leaderboards |
| E5 | **Match Results Excel Import / Export / Template** | ✅ | `GET /organizer/matches/{m}/results/import-template`, `GET .../export`, `POST /organizer/matches/results/import` (`MatchResultsImportModal.vue`) | Download 2-sheet `.xlsx` template (Teams + Players), import filled workbook with validation report, export submitted official results | `MatchResultsExcelService` | Organizer | Download template → upload → team & player stats populated & leaderboards updated |
| E6 | **Scoreboard Screenshot OCR Pre-Fill (Tesseract)** | ✅ | `POST /organizer/matches/results/ocr-parse` (`MatchResultsOcrModal.vue`) | Upload 1–6 scoreboard screenshots → parse via **Offline Tesseract OCR** → match team/player IGNs against roster (`RosterIgnMatcher`) → preview & apply draft results into Scoreboard Drawer | `tesseract 4.1.1` (installed!), `MatchResultsOcrService`, `ScoreboardImagePreprocessor` | Organizer | Upload sample screenshot → scan with Tesseract → review matched squads/kills → apply draft |
| E7 | **AI Vision Scoreboard OCR (Google Gemini)** | 🟡 | Same endpoint with `driver=gemini` (`MatchResultsOcrModal.vue`, `Proofs.vue`) | High-accuracy AI Vision extraction using Gemini | **`AppSetting: ai_gemini_ocr_enabled = "0"` (DISABLED by Admin in DB right now)** | Organizer | UI toggle is visible; attempting Gemini driver returns disabled error until Admin enables it (will demonstrate Tesseract live and explain Gemini toggle honestly) |
| E8 | **Match Proofs & Score Disputes Review** | ✅ | `GET /organizer/matches/{m}/proofs`, `PATCH /organizer/matches/submissions/{s}/review`, `POST .../ocr-parse` (`Organizer/Matches/Proofs.vue`) | KPI summary (`Total`, `Pending`, `Disputes`, `Verified`), filter tabs & search, compare **Official Recorded Score vs Player Claimed Score**, zoom screenshots in lightbox, **Scan Proof with OCR**, apply OCR draft straight to Scoreboard Drawer, Verify or Decline with organizer note | `MatchResultSubmissionService` | Organizer | Open Proofs (match #76 has 2 existing submissions!) → zoom proof → OCR scan → Verify/Decline |
| E9 | **Real-Time Live Match Scorer** | ✅ | `GET /organizer/matches/{m}/live`, `POST .../start`, `/load-submitted`, `/update`, `/reset`, `/finalize` (`Organizer/Matches/LiveScorer.vue`) | Go Live Now, track live kills/knocks/alive/eliminations/placements per team & player, Pusher real-time sync badge, Load Submitted Results, Reset Live, **Finalize Official Result** (updates all 5-level leaderboards & marks match completed) | `LiveMatchScoreService`, `LiveScoreUpdated` event, Pusher | Organizer (**Pro Organizer & Esports Suite**; blocked on Free Starter) | Use Esports Suite account (`Orgsaniser@yopmail.com`) or demo lock banner on Free Starter → Go Live → live kill/elim clicks → preview updates |
| E10 | **OBS Live Broadcast Overlay (4 Layouts, 5 Scopes)** | ✅ | `GET /obs/{token}`, `GET /obs/{token}/data` (`Obs/Overlay.vue`, `BgmiSideStandings.vue`, `BgmiSideProStandings.vue`, `BgmiProBoard.vue`) | Token-gated transparent `1920x1080` browser source URL builder inside Live Scorer & Leaderboards: **Match Live / Group / Round / Stage / Tournament** × **Side HUD Classic / Side HUD LAN Pro / Pro Board 2-Col / Full Table Classic** + Dock Left/Right; security guard requires match to be `live` | `ObsOverlayController`, `LiveLeaderboardService`, `usePusherLiveOverlay` | Organizer (Pro/Suite; White-label on Esports Suite) | Select scope + layout → copy URL / click **Preview** → opens live broadcast overlay syncing in real time |

---

### Module F: Leaderboards & Community Polls

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| F1 | **5-Level Leaderboards & Design Toggle** | ✅ | `Tournaments/Show.vue?tab=leaderboards` (`LeaderboardsTab.vue`) | Switch across 5 scopes (**Tournament Overall**, **Stage**, **Round**, **Lobby Group**, **Match**), target dropdown, search, toggle **Classic Table** vs **Pro Board** view, live match & Pusher auto-sync indicators | `GetTournamentLeaderboardsAction`, `LeaderboardService` | Organizer | Switch scopes → inspect tie-breakers (`Points > Placement > Kills`) → toggle Pro Board |
| F2 | **Community Polls (Tournaments & Scrims)** | ✅ | `POST/PUT/PATCH/DELETE /organizer/tournaments/{t}/polls`, `/organizer/scrims/{s}/polls` (`VotingTab.vue`) | Create/edit/toggle active/delete polls (2–32 options, optional multi-select), attach to Overall Event / Stage / Round / Scrim Session / Match, set voter scope (`public` / `authenticated` / `participants`), copy public polls link | `TournamentPollService`, `PublicTournamentPollController`, `PublicScrimPollController` | Organizer | Create poll → toggle status → copy link → vote on public page → live tallies update |

---

### Module G: Scrim Series & Daily Lobbies Module

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| G1 | **Scrim Series Directory & Lifecycle** | ✅ | `GET /organizer/scrims`, `POST .../activate`, `/pause`, `/close` (`Organizer/Scrims/Index.vue`, `Show.vue`) | 4 KPI cards, status filter tabs, search, create new series, **Activate / Pause / Close** lifecycle controls, link to Public Scrim page | `ScrimSeriesService`, `PlanQuotaService` (Free: 1 active, Pro: 5, Suite: ∞) | Organizer (demo with `warbase777@gmail.com` which owns `MAMBA` & `GoHo`) | Filter series → open `MAMBA` / `GoHo` workspace → view lifecycle controls |
| G2 | **Create & Edit Scrim Series (Recurring Schedule)** | ✅ | `GET /organizer/scrims/create`, `POST /organizer/scrims`, `PUT /organizer/scrims/{s}` (`Organizer/Scrims/Create.vue`, `SettingsTab.vue`) | Game, name, description, WhatsApp number, mode (`Solo`/`Duo`/`Squad`), active weekdays, slot templates (label, start/end time, capacity), matches per lobby, booking open/close windows, auto-confirm toggle, default point system, live preview | `ScrimSeriesService`, `ScrimSessionScheduler`, `scrims:generate-sessions` cron (daily 00:15) | Organizer | Configure recurring slots & rules → create/activate → auto-generates upcoming lobbies |
| G3 | **Daily Scrim Lobbies (Sessions) & Custom Lobbies** | ✅ | `POST .../generate-sessions`, `POST .../sessions`, `.../custom`, `PUT/DELETE .../sessions/{id}`, `POST .../lock`, `/unlock` (`SessionsTab.vue`, `ScrimDateNav.vue`) | Date navigation strip, view daily lobby cards & booking counts, **Generate lobbies** (respects plan `max_scrim_slot_days_ahead`), **+ Add lobby** (from template or custom time/capacity), edit/delete lobby, **Lock** (auto-creates match shells) / **Unlock** lobby | `ScrimSessionScheduler`, `ScrimSessionMatchService` | Organizer (Free: 2 days ahead, Pro: 14 days, Suite: ∞) | Switch dates → add/edit lobby → lock lobby → matches created |
| G4 | **Scrim Booking Requests Queue** | ✅ | `POST /organizer/scrims/bookings/{b}/approve`, `/reject` (`RequestsTab.vue`) | Filter `pending`, `waitlisted`, `rejected`; inspect squad roster & booker; approve or reject with reason | `ScrimBookingService` | Organizer | Review pending/waitlisted booking → approve/reject (note: bulk `approve-all` is **API-only** right now — see Module I) |
| G5 | **Scrim Squads, Manual Registration & Excel Import/Export** | ✅ | `POST .../register-team`, `POST/PUT/DELETE .../players`, `GET .../import-template`, `GET .../teams/export`, `POST .../teams/import` (`SquadsTab.vue`) | Browse bookings per lobby, manually register a squad, add/edit/remove roster players, download Excel template, import squads via `.xlsx`, export lobby squads | `ScrimRosterService`, `OrganizerScrimTeamImportController` | Organizer | Select lobby → inspect squads → manage players / Excel import-export |
| G6 | **Scrim Matches, Lineup, Room Publish & Results** | ✅ | `POST .../matches`, `/generate`, `DELETE .../matches`, `POST .../update-slots`, `/import-match-teams`, `/publish-room` (`MatchesTab.vue`, `ScrimLineupDrawer.vue`, `MatchResultsDrawer.vue`) | Create/generate/delete match shells per lobby, open Scrim Lineup Drawer (import confirmed squads, edit slots), publish Room ID/Password, open shared Scoreboard/OCR/Excel Drawer, launch Live Scorer (with OBS overlay) | `ScrimSessionMatchService`, `MatchResultsExcelService`, `MatchResultsOcrService` | Organizer (Live Scorer gated on Pro/Suite) | Lock lobby → import lineup → publish Room → enter results/OCR → updates standings |
| G7 | **Scrim Point Systems (Series Default & Per-Session Override)** | ✅ | `POST/PUT /organizer/scrims/{s}/point-systems`, `PUT .../sessions/{id}/point-system` (`PointSystemsTab.vue`, `ScrimPointSystemModal.vue`) | Create custom scrim point system, assign as Series Default or override an individual lobby session | `ScrimPointSystemService` | Organizer (Custom gated: Pro/Suite) | Set series rule → override one lobby → standings respect override |
| G8 | **Scrim Standings (Cumulative Series + Per-Lobby)** | ✅ | `Show.vue?tab=standings` (`StandingsTab.vue`) | Toggle **Series Cumulative** (with date period pills & Top 3 Podium strip) vs **Per-Lobby** standings by date | `ScrimResultService` | Organizer | View podium & cumulative table → switch periods → switch to Per-Lobby |
| G9 | **Scrim Community Polls** | ✅ | `POST/PUT/PATCH/DELETE /organizer/scrims/{s}/polls` (`VotingTab.vue`) | Same full poll builder attached to overall Scrim Series, specific Slot Session, or Match | `TournamentPollService` | Organizer | Create fan poll on scrim → share public link |

---

### Module H: Subscription, Plan Quotas & Razorpay Billing

| ID | Feature Name | Status | Related Pages / Routes | User Actions | Dependencies | Role / Plan | Actual Workflow |
|---|---|---|---|---|---|---|---|
| H1 | **My Plan Overview & Usage Meters** | ✅ | `GET /organizer/my-plan` (`Organizer/MyPlan.vue`) | View active tier, price, start/end dates & days remaining, masked/revealable payment IDs (eye icon), usage progress bars (Active Tournaments & Active Scrim Series), full feature entitlement matrix | `PlanQuotaService`, `OrganizerMyPlanController` | Organizer | Inspect live quotas and enabled/locked features per tier |
| H2 | **Transactions History & Privacy Masking** | ✅ | `MyPlan.vue` (Transactions tab) | View all Razorpay/free subscription records, status badges, validity periods, toggle visibility of Razorpay Payment/Order/Sub IDs, totals summary | `OrganizerSubscriptionService::getTransactionHistory` | Organizer | Review billing history & reveal/hide transaction IDs |
| H3 | **Upgrade / Pricing Plans & Razorpay Checkout** | 🟡 | `MyPlan.vue` (Upgrade tab), `GET /pricing`, `POST /organizer/subscription/initiate`, `/verify`, `POST /webhooks/razorpay` | Compare Free Starter / Pro Organizer / Esports Suite, toggle **Monthly Auto-Renew** vs **One-Time (30 days)**, discount badges, initiate Razorpay Checkout (**TEST mode** `rzp_test_*`) | `RazorpayService`, `RazorpayWebhookService` | Organizer | Demo plan comparison & billing toggle safely; do **NOT** complete real payment (test mode only — we can show pricing UI + Upgrade modal/initiation or stop before card entry) |
| H4 | **Cancel Recurring Subscription** | ✅ | `POST /organizer/subscription/cancel` | Cancel active auto-renew subscription with confirmation modal; immediately downgrades to Free Starter | `OrganizerSubscriptionService::cancelActiveSubscription` | Organizer (paid recurring only) | Show confirmation UI only during demo (do NOT cancel real/test active `Esports Suite` account permanently!) |
| H5 | **Plan Quota Enforcement & Upgrade Prompts** | ✅ | `PlanQuotaException`, `OrganizerLayout.vue` flash banner, `Create.vue` quota warning | Blocks exceeding Free Starter limits (e.g. Live Scorer, active tournament limit, scrim slot days ahead) with clear "Upgrade Plan" CTA | `PlanQuotaService` | Free Starter vs Paid | Demonstrate naturally on `warbase777@gmail.com` (Free Starter) vs unlocked experience on `Orgsaniser@yopmail.com` (Esports Suite) |

---

### Module I: API-Only, Ecosystem & Companion Features

| ID | Feature Name | Status | Related Pages / Routes | Notes |
|---|---|---|---|---|
| I1 | **Organizer REST API v1 (Mobile App Backend)** | 🔵 | `routes/organizer.php` (`/api/v1/organizer/*`, 127 routes) + Scribe Docs (`resources/views/scribe/index.blade.php`) | Full parity for mobile app: auth, dashboard, org, participation requests, tournaments, stages/rounds/groups/matches/results, 5-level leaderboards, point systems, teams/players, scrims, polls, subscriptions. |
| I2 | **Bulk Approve All Scrim Bookings** | 🔵 | `POST /api/v1/organizer/scrims/bookings/approve-all` | Implemented in API controller (`OrganizerScrimController::approveAllBookings`); no dedicated web button found in `Scrim/RequestsTab.vue`. |
| I3 | **Public Tournament & Scrim Showcase Pages** | ✅ | `/`, `/features`, `/tournaments`, `/tournaments/{slug}`, `/tournaments/{slug}/register`, `/scrims/{slug}`, `/scrims/{slug}/register`, `/scrims/{slug}/slots/{session}/leaderboard`, `/players/{username}`, `/pricing`, `/blog`, `/donate`, `/contact`, `/faq` | Great companion clips to show what players & fans see immediately after an Organizer publishes a tournament, scrim, poll, or leaderboard! |
| I4 | **Player Portal Touchpoints** | ⚪ | `/player/dashboard`, `/player/requests`, `/player/scrims`, `/player/matches` (Room Vault + Proof upload), `/player/calendar`, `/player/notifications`, `/player/stats` | Optional brief cross-role cut showing a player seeing published Room ID/Pass and submitting a proof screenshot that lands in the Organizer's Proofs queue. |
| I5 | **Web Push Notifications (VAPID)** | 🟡 | `SendWebPushNotificationJob`, `PlayerPushSubscriptionController` | Pusher IS configured and active; `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` are **not set** in local `.env` right now, so browser Web Push delivery is inactive locally. |
| I6 | **Admin Portal (`routes/web.php`)** | ⚪ | `/dashboard`, `/users`, `/roles`, `/permissions`, `/games`, `/templates`, `/subscription-plans`, `/subscription-features`, `/admin/subscriptions`, `/admin/tournaments`, `/admin/blog`, `/admin/ai-usage`, `/admin/settings/notifications`, `/commands` | Separate Blade-based Back-Office Admin portal (not the Organizer Portal). Out of primary scope, mentioned only as context for AI feature toggles (`ai_tournament_copilot_enabled`, `ai_gemini_ocr_enabled`). |

---

## 4. Plan Quota & Permission Matrix (Verified from `config/plans.php`)

| Capability | Free Starter | Pro Organizer | Esports Suite |
|---|---|---|---|
| Max Active Tournaments | 2 | 10 | Unlimited |
| Max Teams / Tournament | 32 | 512 | 10,000 |
| Max Stages / Tournament | 1 | 4 | Unlimited |
| Max Rounds / Tournament | 2 | 8 | Unlimited |
| Max Active Scrim Series | 1 | 5 | Unlimited |
| Scrim Slot Scheduling Window | 2 days ahead | 14 days ahead | Unlimited |
| Auto-Generate Groups & Matches | ❌ | ✅ | ✅ |
| Bulk Seeding & Auto-Distribute | ❌ | ✅ | ✅ |
| Custom Point Systems | ❌ | ✅ | ✅ |
| Live Scorer & OBS Overlay | ❌ | ✅ | ✅ |
| White-Label OBS Overlay | ❌ | ❌ | ✅ |

---

## 5. Technical Readiness & Gaps Discovered (For Phase 4–8)

1. **Tools installed:** PHP 8.2.34, Node v26.13.0, Python 3.10.12, Google Chrome (`/usr/bin/google-chrome`), Tesseract 4.1.1, MySQL (running), Redis (running).
2. **Tools missing (need to install before recording):**
   - `playwright` (Node or Python) for automated 1920x1080 recording.
   - `ffmpeg` for H.264 MP4 encoding, chapter concatenation, title cards, transitions, zooms, and optional voiceover/music muxing.
3. **Vite build freshness:** `public/build/` was built on `Dec 25 15:22`, while git HEAD is `Dec 28` — run `npm run build` before starting Phase 5 recording so recorded UI matches latest source.
4. **Test credentials needed:** DB has 3 Organizer accounts (`Orgsaniser@yopmail.com` on **Esports Suite**, `warbase777@gmail.com` on **Free Starter**, `orgniser5@yopmail.com` on **Free Starter**) and 2 Player accounts. Passwords are hashed — **confirm or provide login credentials** (or approve creating a dedicated temporary demo account / passwordless local session only inside test environment) before Phase 5.
5. **Disabled AI Flags in local DB:**
   - `ai_tournament_copilot_enabled = "0"`
   - `ai_gemini_ocr_enabled = "0"`
   - Confirm whether we should record them honestly in their current **disabled** state, OR if you will enable them in Admin Settings before recording.
6. **Non-destructive recording policy:**
   - Do **not** cancel existing `Esports Suite` subscription.
   - Do **not** delete existing tournaments/scrims/results.
   - Record Live Scorer & create/edit actions on dedicated demo records (or roll back / clean up test records created solely for recording).

