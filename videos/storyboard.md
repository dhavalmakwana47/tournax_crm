# TournaX CRM — Organizer Portal Product Demo Video Storyboard

**Status:** Draft — **Awaiting User Approval before recording**
**Source Feature Inventory:** [feature-inventory.md](file:///home/dhaval/Dhaval/crm/tournax_crm/videos/feature-inventory.md)
**Target Spec:** `1920x1080` (Full HD), MP4 (`H.264` / `yuv420p`), `30 FPS`, AAC stereo audio (if audio track added)
**Output Structure:**
- `videos/organizer-portal-full-demo.mp4` — Master full product overview video (all chapters stitched with smooth transitions & title cards)
- `videos/feature-demos/01-intro-auth-hub.mp4` … `videos/feature-demos/10-closing-recap.mp4` — Individual chapter videos
- `videos/storyboard.md` — This approved storyboard
- `videos/feature-inventory.md` — Source-verified feature inventory
- `videos/coverage-report.md` — Generated post-recording mapping every feature to exact timestamps & honest verification status

---

## Visual & Production Direction

- **Branding:** TournaX wordmark (`Tourna` + gold `X`), official `public/icon-512.png` / `public/favicon.svg` and arena backdrop images (`public/images/tournaments/esports-curved-finals.jpg`, `bgmi-live-arena.jpg`, `champions-trophy-lift.jpg`).
- **Palette & Feel:** Match TournaX's dark esports aesthetic (`#0a0d13` canvas, elevated dark surfaces, `#f59e0b` / gold accent, crisp white typography). Show a crisp Dark ↔ Light theme toggle moment inside Chapter 1.
- **Screen Focus:** Full `1920x1080` live running Laravel + Inertia + Vue app as the hero.
- **Motion Polish:**
  - Smooth eased cursor movement + subtle click ripple indicators.
  - Gentle dynamic zoom-ins (`1.15x–1.35x`) on key actions (OCR match preview, Live Scorer kill buttons, OBS overlay builder, Seeding auto-distribute, Razorpay plan toggles).
  - Clean lower-third title badges introducing each feature name & 1-line benefit.
  - Brief `2.5–3s` animated chapter bumpers between modules.
- **Honesty Policy:** No fabricated UI, no mocking disabled features as working. AI Tournament Copilot and Gemini Vision OCR are currently **disabled by Admin** in the local DB (`AppSetting`), so they are shown transparently in their actual state (with **Offline Tesseract OCR** demonstrated live end-to-end!).

---

## Accounts & Existing Data Plan (Zero Destructive Changes)

| Role / Account | Current Plan | Used For |
|---|---|---|
| Organizer: `Orgsaniser@yopmail.com` (ID=2) | **Esports Suite** (unlocked) | Full Tournament workflow: Dashboard, Org Branding, Tournaments (`Chennai Esports Global Championship 2026`, `TEST 1`, `PMGC Copied Championship`), Create/Edit, Structure, Point Systems, Teams & Roster Drawer, Seeding, Matches, Lineup & Room Publish, Results Drawer, **Tesseract OCR**, Proofs & Disputes (match #76 has 2 existing submissions!), **Live Scorer + OBS Overlay**, 5-Level Leaderboards, Community Polls, My Plan (paid tier) |
| Organizer: `warbase777@gmail.com` (ID=10) | **Free Starter** (quota-limited) | **Scrims Module** (`MAMBA` active solo scrims, `GoHo` paused squad scrims, 136 sessions, live match #128), **Free Starter quota/upgrade prompts**, live tournament `Resolution Professional (RP)` |
| Public / Guest View | — | Public Landing (`/`), Public Tournament page, Open Registration Form, Public Polls voting, Public Scrim Lobby & Leaderboard, transparent **OBS Browser Source Overlay** (`/obs/{token}`) |
| Player Portal (optional brief cut) | Player | Viewing published Room ID/Pass & submitted proof lifecycle closing the loop |

---

## Chapter-by-Chapter Storyboard (Estimated Total: ~12–16 min, dictated naturally by workflows)

> Duration is flexible per requirements — each workflow runs at a comfortable, readable human pace rather than rushing to hit an arbitrary timestamp.

### Chapter 0 — Opening Brand Intro (~0:12)
- **Visual:** Animated dark esports arena backdrop (`esports-curved-finals.jpg` subtle parallax) + TournaX logo + tagline: *"Run Tournaments, Daily Scrims & Live OBS Broadcasts from One Command Center."*
- **Lower-third:** `TournaX Organizer Portal · Complete Product Walkthrough`

---

### Chapter 1 — Authentication, Shell, Theme & Tour Guide (`01-auth-hub-branding.mp4`, ~1:45)
- **Features Covered:** `A1`, `A2/A3` (quick peek), `A4` (button only), `A6`, `A7`, `A8`, `A9`, `B1`, `B2`
- **Live Workflow:**
  1. Open `/portal/login` → show `Player Portal` vs `Organizer Portal` role switcher, Google Sign-In button, Forgot Password & Register links (peek `/portal/register` briefly without spamming OTP emails).
  2. Sign in as Organizer (`Esports Suite` account) → land smoothly on **Organizer Dashboard (`/organizer/dashboard`)**.
  3. Point out shell anatomy: sidebar navigation, pending requests badge, active plan quota widget, Dark/Light theme toggle (**click Dark → Light → Dark** smoothly!).
  4. Launch **Interactive Spotlight Tour Guide** (`Tour Guide` button) → step through 2–3 spotlight highlights so viewers see built-in onboarding.
  5. Open **Organizer Hub KPIs**, **Events by Stage** status strip, **Live & Scheduled Match Lobbies**, and **Recent Tournaments**.
  6. Open **Organisation Info (`/organizer/organization`)**: showcase logo upload area, contact email, Tiptap rich-text bio editor, social links, **Live Preview** card, and click **Reader View** modal.
  7. Open **Profile Settings (`/organizer/profile`)**: show preset avatar grid, profile details, Password change section, and **Personal Gemini API Key (BYOK)** field.
- **Narration/Overlay Callout:** *"Built-in role login, onboarding tour, dark/light workspace themes, and instant public org branding."*

---

### Chapter 2 — Tournament Creation & Directory (`02-tournaments-creation.mp4`, ~1:45)
- **Features Covered:** `C1`, `C2`, `C3` (honest disabled state), `C4`, `C5`, `C6`, `C7`
- **Live Workflow:**
  1. Open **My Tournaments (`/organizer/tournaments`)** → click KPI filter cards, toggle status tabs (`All` / `Draft` / `Published` / `Live` / `Completed`), search/filter by game, toggle Card ↔ Table view.
  2. Click **Create Tournament (`/organizer/tournaments/create`)**:
     - Highlight **AI Setup & Rules Copilot** banner showing its real current state (*"Currently disabled by Admin — manual creation available below"* with caption explaining Gemini/Clone Copilot is built-in and admin-toggleable).
     - Walk all **4 steps** with live right-hand card preview updating in real time:
       - Step 1: Game (`BGMI`), Name, Description, WhatsApp contact, Mode (`Squad`), Format (`Battle Royale`).
       - Step 2: Max teams, players per team, Check-in, Substitutes, Auto-Qualify.
       - Step 3: Event dates & player registration window.
       - Step 4: Draft vs Publish Directly → submit a clean **demo tournament** (e.g., `TournaX Demo Cup 2026`).
  3. Land inside **Tournament Workspace Overview** (`?tab=overview`): show hero header banner, status dropdown (`Draft` → `Published` → `Live`), interactive setup checklist, settings & rules panel, and **Open Participation Form Link** card (toggle ON + copy URL).
  4. Quickly open **Edit Settings (`/organizer/tournaments/{id}/edit`)** to confirm full 4-step editing parity.

---

### Chapter 3 — Structure, Point Systems, Teams & Bulk Seeding (`03-structure-teams-seeding.mp4`, ~2:15)
- **Features Covered:** `D1`, `D2`, `D3`, `D4`, `D5`, `D6`, `D7`
- **Live Workflow (End-to-End Tournament Setup):**
  1. Open **Structure & Lobbies** tab: view Stage → Round → Lobby Groups tree; create a Stage/Round and demonstrate **Auto-Generate Groups** (Groups A & B).
  2. Open **Point Systems** tab: inspect Global Default template, open **PointSystemModal** to show kill multiplier + rank placement #1–#16 editing (apply to group or entire round).
  3. Open **Squads & Player Rosters** tab:
     - Show **Export Excel** & **Import Excel** modal (`SpreadsheetDropzone` + template download).
     - Register a demo squad → click squad to open **Team Roster Drawer** → add player with IGN, Game UID, role (`IGL`/`Fragger`), and demonstrate live TournaX player search.
  4. Jump to **Participation Requests Queue (`/organizer/participation-requests`)**:
     - Show summary counters, status tabs, tournament filter & UID/ref-code search.
     - Inspect a submitted team roster & show Approve / Reject-with-reason UI (non-destructively on a demo request or clearly walking existing records).
  5. Open **Lobby Seeding Board** tab:
     - Show Unassigned Squads vs Lobby Groups, Export/Import Excel modal, multi-select bulk move, and click **Randomize + Auto-Distribute** → show squads cleanly split across lobbies!

---

### Chapter 4 — Matches, Lineup, Room Vault & Official Results (`04-matches-results-excel.mp4`, ~2:00)
- **Features Covered:** `E1`, `E2`, `E3`, `E4`, `E5`
- **Live Workflow:**
  1. Open **Matches** tab: filter by Stage/Round/Group/Status.
  2. Open **Quick Generate Matches** (`BulkMatchModal`): generate matches across rotating maps (`Erangel`, `Miramar`, `Sanhok`) with automatic schedule intervals (also mention Round Robin multi-group support).
  3. Open **Lineup & Slots Drawer** (`MatchLineupDrawer`): click **Import All** seeded squads (with Randomize option) → adjust slot numbers → enter **Room ID & Room Password** and demonstrate publishing to squads.
  4. Open **Results & Scoreboard Drawer** (`MatchResultsDrawer`) on a populated match:
     - Expand a squad to show individual player kills/damage stats.
     - Show live point calculation using the active Point System.
     - Open **Import Excel** modal (2-sheet Teams + Players template & Export Excel button).

---

### Chapter 5 — Scoreboard OCR & Match Proofs / Disputes (`05-ocr-proofs-disputes.mp4`, ~1:45)
- **Features Covered:** `E6` (Tesseract live), `E7` (honest Gemini flag note), `E8`
- **Live Workflow:**
  1. Inside **Match Results Drawer**, click **Scan Screenshots** (`MatchResultsOcrModal`):
     - Show engine selector (**Offline Tesseract OCR** vs **AI Vision Gemini** — note clearly that Gemini AI Vision is currently disabled in Admin settings).
     - Upload real sample scoreboard screenshot (`public/Screenshot_20261225_195348.jpg`) → run **Offline Tesseract OCR** → zoom in on extracted squads/kills matching & preview!
  2. Open dedicated **Match Proofs & Disputes** page (`/organizer/matches/76/proofs` — real existing submissions!):
     - Show KPI strip (`Total`, `Pending`, `Score Disputes`, `Verified`), filter tabs & search.
     - Compare **Official Recorded Score vs Player Claimed Score**.
     - Click screenshot to open **Fullscreen Lightbox** zoom.
     - Click **Scan Proof with OCR**, review inline extracted draft + **Apply OCR & Open Scoreboard Drawer** button.
     - Show Organizer note input + **Verify / Decline** actions.

---

### Chapter 6 — Real-Time Live Scorer & OBS Broadcast Overlay (`06-live-scorer-obs.mp4`, ~2:00)
- **Features Covered:** `E9`, `E10`, `F1`
- **Live Workflow (Flagship Showcase!):**
  1. Launch **Live Scorer** (`/organizer/matches/{demoMatch}/live`) from Esports Suite account:
     - Show status banner, Pusher Real-Time Active indicator, scoring rule strip, **Load Submitted Results**, **Reset Live**, and **Finalize Official Result**.
     - Click **Go Live Now** → update live kills, knocks, squad eliminations & alive status → zoom in on instant live standings recalculation!
  2. Highlight the **OBS Browser Source Overlay Link Builder**:
     - Show all **5 ranking scopes** (`Match Live`, `Group`, `Round`, `Stage`, `Tournament Overall`) + **4 broadcast layouts** (`Side HUD Classic`, `Side HUD LAN Pro`, `Pro Board 2-Col`, `Full Table Classic`) + Dock Left/Right.
     - Open live **OBS Overlay** preview (`/obs/{token}?layout=side_pro`) and side-by-side / picture-in-picture cut showing `table_pro` (`BgmiProBoard`) & `side` (`BgmiSideStandings`) updating as live score actions fire!
  3. Return to **Tournament Workspace → Leaderboards** tab (`F1`):
     - Switch through all **5 scopes** (`Tournament` → `Stage` → `Round` → `Group` → `Match`).
     - Toggle **Classic Table** ↔ **Pro Board** design!

---

### Chapter 7 — Community Polls & Public Fan Experience (`07-polls-public-loop.mp4`, ~1:15)
- **Features Covered:** `F2`, `I3`
- **Live Workflow:**
  1. Open **Polls** tab inside Tournament Workspace (`VotingTab.vue`):
     - Create a match prediction / fan-favorite squad poll (select scope, voter scope: `Open Public` / `Signed-in` / `Registered Squads`, options).
     - Copy Public Polls Link → toggle poll active/inactive.
  2. Switch to **Public Facing Pages** (real browser tab):
     - Show Public Homepage (`/`), Public Tournament page (`/tournaments/{slug}`) with live standings & active poll → cast a live vote and see live tally!
     - Show Open Registration Page (`/tournaments/{slug}/register`) demonstrating what players fill out when the Organizer enables the toggle.

---

### Chapter 8 — Scrim Series & Daily Lobbies Module (`08-scrims-module.mp4`, ~2:15)
- **Features Covered:** `G1`, `G2`, `G3`, `G4`, `G5`, `G6`, `G7`, `G8`, `G9`
- **Live Workflow (using `warbase777@gmail.com` owning `MAMBA` & `GoHo`):**
  1. Open **Scrims Directory (`/organizer/scrims`)**: KPI strip, status tabs, `MAMBA` (Active Solo) & `GoHo` (Paused Squad).
  2. Open **Create Scrim Series (`/organizer/scrims/create`)**: show recurring weekdays, daily slot templates, booking open/close windows, auto-confirm toggle, matches per lobby, and live card preview.
  3. Open **`MAMBA` Scrim Workspace (`/organizer/scrims/1`)** and walk its tabs cleanly:
     - **Overview** & **Settings** (Activate/Pause/Close hero controls + Public Scrim Link).
     - **Point Systems** (series default + per-lobby override modal).
     - **Sessions / Lobbies** (date navigator across generated lobbies, `+ Add lobby`, custom lobby modal, Lock/Unlock, plan `Max 2d ahead` badge on Free Starter!).
     - **Requests** (`pending` / `waitlisted` / `rejected` filter queue).
     - **Squads** (lobby bookings, manual register, player roster actions, Excel template/import/export).
     - **Matches** (match shells, **Scrim Lineup Drawer**, Room ID/Password publish, shared Scoreboard/OCR drawer).
     - **Standings** (Cumulative Series view with **Top 3 Podium** & period filters ↔ Per-Lobby standings!).
     - **Polls** (Scrim-scoped community poll builder).
  4. Quick glimpse of Public Scrim page (`/scrims/mamba-lsb5ow`) & Leaderboard.

---

### Chapter 9 — Plan Quotas, Razorpay Billing & Subscription Management (`09-plans-billing-quotas.mp4`, ~1:15)
- **Features Covered:** `H1`, `H2`, `H3`, `H4`, `H5`
- **Live Workflow:**
  1. On **Free Starter** account (`warbase777@gmail.com`), show:
     - Sidebar quota card (`Active Events: 2/2`) & Create Tournament warning banner.
     - Attempting to open gated feature (e.g. **Live Scorer**) → shows clean upgrade prompt flash toast (`Upgrade Plan →`).
  2. Open **My Plan (`/organizer/my-plan`)**:
     - **Overview tab:** Active tier, validity dates, live usage progress bars (Tournaments & Scrim Series), feature entitlement matrix.
     - **Transactions tab:** Payment history, status badges, eye-icon masking/reveal for payment IDs (keep masked during recording or use dummy test IDs only!).
     - **Upgrade tab:** Compare Free Starter / Pro Organizer / Esports Suite, toggle **Monthly Auto-Renew** ↔ **One-Time (30 days)**, discount badges. (Stop before live/real payment — Razorpay is in TEST mode; do **not** cancel existing `Esports Suite` subscription.)
  3. Quick peek at public `/pricing` page.

---

### Chapter 10 — Ecosystem Note & Closing Scene (`10-closing-recap.mp4`, ~0:30)
- **Features Covered:** Brief mention of `I1` (127-endpoint Organizer REST API v1 + Scribe docs for mobile app), `I2` (bulk approve-all API), `I4` (Player Portal companion flow), and summary of verified modules.
- **Visual:** Clean dark esports closing slate with TournaX logo, key metrics banner (`Tournaments · Daily Scrims · Live Scorer · 4 OBS Overlays · OCR · Excel · Polls · Razorpay`), and CTA.

---

## Items Intentionally NOT Faked / Disclosed Honestly

| Item | Reason | How Handled in Video & Coverage Report |
|---|---|---|
| AI Tournament Copilot (`C3`) | Disabled in DB (`ai_tournament_copilot_enabled = "0"`) | Show real UI banner stating Admin-disabled; document honestly in `coverage-report.md` (if you enable it before Phase 5, we will record it live!) |
| Gemini Vision OCR (`E7`) | Disabled in DB (`ai_gemini_ocr_enabled = "0"`) | Show engine toggle honestly; run **Offline Tesseract OCR** live instead |
| Google OAuth Login (`A4`) | External Google consent flow / real account | Show login button only; do not fake OAuth success |
| Razorpay Live Charge (`H3`/`H4`) | Safety rule: no real payments; keep active `Esports Suite` intact | Show TEST-mode billing UI, Monthly/One-Time toggle, Pricing & Cancel confirmation modal without executing destructive cancel or payment |
| Web Push VAPID (`I5`) | `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` unset locally | Documented in inventory & coverage report; Pusher live sync IS demonstrated |
| Bulk Approve-All Scrim Bookings (`I2`) | API-only (`POST /api/v1/organizer/scrims/bookings/approve-all`) | Noted in ecosystem chapter & coverage report |

---

## Open Decisions Before Phase 4 & 5 (Your Approval Needed)

Please review and confirm:
1. **Storyboard approval:** Do you approve this 11-chapter structure (full master video + individual chapter MP4s)?
2. **Test Login Credentials:** Please provide passwords (or approve resetting/creating temporary local demo credentials without touching business data) for:
   - Organizer (Esports Suite): `Orgsaniser@yopmail.com`
   - Organizer (Free Starter + Scrims): `warbase777@gmail.com`
   - Optional Player account for the brief cross-role loop.
3. **AI Features Toggle:** Keep AI Tournament Copilot & Gemini OCR **as currently disabled** (documented honestly), OR will you enable them in Admin Settings before recording?
4. **Audio Preference:** Silent visual demo with polished text overlays + optional background music, OR synthesized voiceover narration?
5. **Tooling Install:** Approve installing `playwright` (Chromium driver) and `ffmpeg` locally (outside project business code) so we can capture 1920x1080 video and render H.264 MP4 outputs?

