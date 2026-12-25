<template>
  <Head title="TournaX — BGMI & Free Fire Esports Tournament & Scrims Platform" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100">
      <!-- Top Highlights Slider: 5 Recent Tournaments + 2 Recent Scrims -->
      <HomeHighlightSlider
        :tournaments="recentTournaments"
        :scrims="recentScrims"
      />

      <!-- Hero Section (Clean, Fast, Esports Tactical Look) -->
      <section class="relative overflow-hidden">
        <div
          aria-hidden="true"
          class="pointer-events-none absolute inset-0"
          style="background: radial-gradient(ellipse 65% 55% at 22% 10%, rgba(212,168,83,0.11), transparent 68%), radial-gradient(ellipse 55% 45% at 85% 25%, rgba(59,111,216,0.12), transparent 70%);"
        ></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-14 sm:py-20 lg:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
          <!-- Left Column: Copy & Actions -->
          <div class="lg:col-span-7 space-y-6">
            <div class="tx-tag-cut inline-flex items-center gap-2 px-3 py-1.5 bg-gold/10 border border-gold/35 text-gold-light text-[11px] font-mono font-bold uppercase tracking-wider">
              <span class="w-1.5 h-1.5 bg-gold"></span>
              BGMI &amp; Free Fire Esports Platform
            </div>

            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold text-zinc-100 leading-tight tracking-tight">
              Host Scrims. Track Standings.
              <span class="tx-gold-text block sm:inline">Win Together.</span>
            </h1>

            <p class="text-zinc-400 text-sm sm:text-base max-w-xl leading-relaxed">
              TournaX helps BGMI, Free Fire MAX, COD Mobile, and Valorant organizers run brackets, custom room ID lobbies, drop-slot seeding, Excel/OCR scoring, OBS broadcast overlays, and live points tables without clutter.
            </p>

            <div class="flex flex-wrap gap-3 pt-1">
              <component
                :is="user && isBladeDashboard ? 'a' : Link"
                :href="user ? dashboardUrl : '/portal/register?role=organizer'"
                class="tx-gold-btn font-bold text-xs sm:text-sm px-6 py-3 rounded-xl transition-all flex items-center gap-2"
              >
                <span>{{ user ? 'Go to Dashboard' : 'Start Hosting Free' }}</span>
                <i class="bi bi-arrow-right"></i>
              </component>
              <Link
                href="/tournaments"
                class="tx-btn-cut bg-elevated hover:bg-line border border-gold/35 hover:border-gold/60 text-gold-light font-semibold text-xs sm:text-sm px-6 py-3 transition-colors flex items-center gap-2"
              >
                <i class="bi bi-trophy text-gold"></i>
                <span>Browse Tournaments</span>
              </Link>
              <Link
                href="/download-beta"
                class="tx-btn-cut bg-elevated hover:bg-line border border-line text-zinc-200 font-semibold text-xs sm:text-sm px-6 py-3 transition-colors flex items-center gap-2"
              >
                <i class="bi bi-google-play"></i>
                <span>Android App</span>
              </Link>
              <a
                href="#how-it-works"
                class="tx-btn-cut border border-line hover:border-gold/40 text-zinc-300 hover:text-gold-light font-semibold text-xs sm:text-sm px-5 py-3 transition-colors flex items-center gap-2"
              >
                <i class="bi bi-play-circle"></i>
                <span>How It Works</span>
              </a>
            </div>

            <!-- Stats Ribbon -->
            <div class="grid grid-cols-3 gap-6 pt-8 border-t border-line max-w-md">
              <div v-for="stat in heroStats" :key="stat.label">
                <div class="font-display text-2xl sm:text-3xl font-bold text-zinc-100">{{ stat.value }}</div>
                <div class="text-[11px] font-medium text-zinc-400 mt-0.5">{{ stat.label }}</div>
              </div>
            </div>
          </div>

          <!-- Right Column: Live Arena Feed + Tactical Match Standings Card -->
          <div class="lg:col-span-5">
            <div class="tx-card-ticket tx-card-ticket-gold overflow-hidden">
              <div class="relative aspect-video overflow-hidden bg-elevated">
                <img
                  :src="heroArenaImage"
                  alt="Live mobile battle royale esports championship arena with Miramar map on the overhead screen"
                  class="w-full h-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/35 to-transparent"></div>
                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
                  <span class="tx-tag-cut text-[10px] font-semibold uppercase tracking-wider px-2.5 py-1 bg-canvas/85 backdrop-blur-sm border border-gold/35 text-gold-light inline-flex items-center gap-1.5">
                    <i class="bi bi-broadcast text-gold"></i>
                    <span>Lobby A · Match 3</span>
                  </span>
                  <span class="tx-tag-cut inline-flex items-center gap-1.5 text-[10px] uppercase tracking-wider text-emerald-300 font-semibold px-2.5 py-1 bg-emerald-950/80 backdrop-blur-sm border border-emerald-500/35">
                    <span class="w-1.5 h-1.5 bg-emerald-400 animate-pulse"></span>
                    Live Arena
                  </span>
                </div>
                <div class="absolute bottom-3 left-4 right-4 flex items-end justify-between gap-3">
                  <div>
                    <h2 class="font-display text-base font-bold text-white leading-snug">TournaX BGMI Pro Series</h2>
                    <p class="text-[11px] text-zinc-300 mt-0.5">Erangel &middot; Squad &middot; 10-Point Scoring</p>
                  </div>
                  <EsportsSticker variant="trophy" size-class="w-9 h-9 shrink-0" />
                </div>
              </div>

              <div class="p-5 sm:p-6 pt-3 space-y-2">
                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-zinc-400 pb-1">
                  <span>BGMI Squad</span>
                  <span>Points</span>
                </div>

                <div
                  v-for="(team, index) in leaderboard"
                  :key="team.name"
                  :class="[
                    'flex items-center justify-between p-2.5 bg-canvas border-b border-line/70 border-l-2 transition-colors',
                    index === 0 ? 'border-l-gold bg-gold/[0.06]' : 'border-l-transparent hover:border-l-zinc-600'
                  ]"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span
                      :class="[
                        'tx-rank-skew w-7 h-6 text-[11px] font-mono font-bold flex items-center justify-center shrink-0',
                        index === 0 ? 'bg-gold text-[#0b0c10]' : 'bg-elevated border border-line text-zinc-400'
                      ]"
                    >
                      <span>#{{ index + 1 }}</span>
                    </span>
                    <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path d="M12 2L20 5.5V11.5C20 16.5 16.5 20.3 12 22C7.5 20.3 4 16.5 4 11.5V5.5L12 2Z" fill="#1F232A" :stroke="index === 0 ? '#D4A853' : '#2A2F38'" stroke-width="1.6" />
                      <path :d="team.crest" :stroke="index === 0 ? '#F5D487' : '#9CA3AF'" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="min-w-0">
                      <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-zinc-100 truncate">{{ team.name }}</span>
                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-elevated text-zinc-400">{{ team.tag }}</span>
                      </div>
                    </div>
                  </div>
                  <div class="text-right shrink-0 ml-2">
                    <span :class="['text-xs font-mono font-bold', index === 0 ? 'text-gold-light' : 'text-zinc-100']">{{ team.points }} pts</span>
                    <span class="text-[10px] text-zinc-400 ml-1.5">({{ team.kills }}K)</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        </div>
      </section>

      <!-- Championship Trophy Lift Scroll Showcase -->
      <ScrollTrophyLift />

      <!-- Features Section -->
      <section id="features" class="border-t border-line bg-surface/40 py-14 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10 sm:mb-12">
            <div class="max-w-xl space-y-2.5">
              <span class="tx-eyebrow-bar">Platform Features</span>
              <div class="tx-gold-rule max-w-[180px]"></div>
              <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Built for Fast Esports Operations</h2>
              <p class="text-zinc-400 text-sm leading-relaxed">
                Everything organizers and players need from registration to final match leaderboards.
              </p>
            </div>
            <Link
              href="/features"
              class="tx-btn-cut inline-flex items-center gap-2 px-4 py-2.5 bg-surface hover:bg-elevated border border-line hover:border-gold/40 text-xs font-semibold text-zinc-200 transition-colors shrink-0 self-start sm:self-auto"
            >
              <span>Explore All Features</span>
              <i class="bi bi-arrow-right text-gold"></i>
            </Link>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
              v-for="feat in features"
              :key="feat.title"
              class="tx-card-ticket tx-card-ticket-hover p-6"
            >
              <div class="tx-tag-cut w-10 h-10 bg-gold/12 border border-gold/30 flex items-center justify-center text-gold-light text-lg mb-4">
                <i :class="feat.icon"></i>
              </div>
              <h3 class="text-sm font-bold text-zinc-100 mb-2">{{ feat.title }}</h3>
              <p class="text-xs text-zinc-400 leading-relaxed">{{ feat.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- How it Works -->
      <section id="how-it-works" class="border-t border-line py-14 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          <div class="lg:col-span-4 space-y-4">
            <EsportsSticker variant="helmet" size-class="w-14 h-14" />
            <div class="space-y-3">
              <span class="tx-eyebrow-bar">Workflow</span>
              <div class="tx-gold-rule max-w-[140px]"></div>
              <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Up and Running in 4 Steps</h2>
              <p class="text-zinc-400 text-sm leading-relaxed">
                Launch an event in minutes with auto-generated lobbies, seeding boards, and live point calculations.
              </p>
            </div>
          </div>

          <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div
              v-for="(step, idx) in steps"
              :key="step.title"
              class="tx-card-ticket-sm tx-card-ticket-hover p-5 space-y-3"
            >
              <div class="flex items-center justify-between">
                <span class="tx-rank-skew w-9 h-7 bg-gold/15 border border-gold/40 flex items-center justify-center text-xs font-mono font-bold text-gold-light">
                  <span>0{{ idx + 1 }}</span>
                </span>
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-400">Step {{ idx + 1 }}</span>
              </div>
              <h3 class="text-sm font-bold text-zinc-100">{{ step.title }}</h3>
              <p class="text-xs text-zinc-400 leading-relaxed">{{ step.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Quick Links Hub (Easy Access to Android App, Pricing, FAQ, Contact, Privacy) -->
      <section class="border-t border-line bg-surface/40 py-14 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2">
              <span class="tx-eyebrow-bar">Explore TournaX</span>
              <div class="tx-gold-rule max-w-[180px]"></div>
              <h2 class="font-display text-xl sm:text-2xl font-bold text-zinc-100 mt-1">Resources & Quick Links</h2>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <Link
              v-for="(card, idx) in quickLinks"
              :key="card.href"
              :href="card.href"
              :class="[
                'tx-card-ticket-sm tx-card-ticket-hover p-5 flex flex-col justify-between gap-4 min-w-0',
                idx === quickLinks.length - 1 ? 'sm:col-span-2 lg:col-span-1' : ''
              ]"
            >
              <div class="space-y-2">
                <div class="tx-tag-cut w-9 h-9 bg-elevated border border-line flex items-center justify-center text-gold-light">
                  <i :class="['bi', card.icon]"></i>
                </div>
                <h3 class="text-sm font-bold text-zinc-100">{{ card.title }}</h3>
                <p class="text-xs text-zinc-400 leading-relaxed">{{ card.desc }}</p>
              </div>
              <span class="text-xs font-semibold text-gold-light flex items-center gap-1">
                <span>Open</span>
                <i class="bi bi-arrow-right text-[11px]"></i>
              </span>
            </Link>
          </div>
        </div>
      </section>

      <!-- Support Us / Donate Banner Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-12">
        <div
          class="tx-card-ticket tx-card-ticket-gold p-6 sm:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6"
          style="background-color: #181b20; background-image: linear-gradient(225deg, rgba(245,212,135,0.85) 0, rgba(245,212,135,0.85) 15.8px, transparent 16.2px), linear-gradient(135deg, rgba(212,168,83,0.12) 0%, #181b20 55%);"
        >
          <div class="space-y-3 max-w-2xl">
            <div class="tx-tag-cut inline-flex items-center gap-2 px-3 py-1 bg-gold/10 border border-gold/30 text-gold-light text-[11px] font-mono font-bold uppercase tracking-wider">
              <i class="bi bi-heart-fill text-rose-400"></i>
              <span>Community Supported</span>
            </div>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-100">
              Back Grassroots BGMI &amp; Free Fire Esports
            </h2>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              Your voluntary contribution helps us keep free organizer tiers open, power OCR scoreboard scanning, and maintain reliable match lobbies for local gaming communities across India.
            </p>
          </div>
          <div class="shrink-0 flex flex-wrap gap-3 w-full lg:w-auto">
            <Link
              href="/donate"
              class="tx-gold-btn font-bold text-xs sm:text-sm px-6 py-3 rounded-xl transition-all inline-flex items-center justify-center gap-2 w-full sm:w-auto"
            >
              <i class="bi bi-heart-fill"></i>
              <span>Donate Us</span>
            </Link>
          </div>
        </div>
      </section>

      <!-- CTA Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 py-14 sm:py-20">
        <div
          class="tx-card-ticket tx-card-ticket-gold p-8 sm:p-12 text-center space-y-5"
          style="background-color: #181b20; background-image: linear-gradient(225deg, rgba(245,212,135,0.85) 0, rgba(245,212,135,0.85) 15.8px, transparent 16.2px), radial-gradient(ellipse 75% 65% at 50% 0%, rgba(212,168,83,0.14), transparent 72%);"
        >
          <div class="flex justify-center">
            <EsportsSticker variant="crate" size-class="w-14 h-14" />
          </div>
          <div class="flex flex-col items-center gap-2">
            <span class="tx-eyebrow-bar">Ready to Host?</span>
            <div class="tx-gold-rule max-w-[160px]" style="background: linear-gradient(90deg, transparent, rgba(212,168,83,0.55), transparent);"></div>
          </div>
          <h2 class="font-display text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Launch your next tournament today</h2>
          <p class="text-zinc-400 text-xs sm:text-sm max-w-lg mx-auto leading-relaxed">
            Manage Battle Royale, Knockout, League, or Swiss events with built-in roster management and real-time standings.
          </p>

          <div v-if="user" class="flex flex-wrap gap-3 justify-center pt-1">
            <component
              :is="isBladeDashboard ? 'a' : Link"
              :href="dashboardUrl"
              class="tx-gold-btn font-bold text-xs px-5 py-3 rounded-xl transition-all flex items-center gap-2"
            >
              <i class="bi bi-speedometer2"></i>
              <span>Open Your Dashboard</span>
            </component>
          </div>
          <div v-else class="flex flex-wrap gap-3 justify-center pt-1">
            <Link
              href="/portal/register?role=player"
              class="tx-btn-cut bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold text-xs px-5 py-3 transition-colors flex items-center gap-2"
            >
              <i class="bi bi-controller"></i>
              <span>Join as Player</span>
            </Link>
            <Link
              href="/portal/register?role=organizer"
              class="tx-gold-btn font-bold text-xs px-5 py-3 rounded-xl transition-all flex items-center gap-2"
            >
              <i class="bi bi-trophy"></i>
              <span>Become an Organizer</span>
            </Link>
          </div>
        </div>
      </section>
    </div>

    <RegisterRoleModal :enabled="!user" :delay-ms="6000" />
  </PublicLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import EsportsSticker from '../Components/Public/EsportsSticker.vue';
import HomeHighlightSlider from '../Components/Public/HomeHighlightSlider.vue';
import RegisterRoleModal from '../Components/Public/RegisterRoleModal.vue';
import ScrollTrophyLift from '../Components/Public/ScrollTrophyLift.vue';
import { useDashboardDestination } from '@/Composables/useDashboardDestination';

defineProps({
  recentTournaments: {
    type: Array,
    default: () => [],
  },
  recentScrims: {
    type: Array,
    default: () => [],
  },
});

const { user, dashboardUrl, isBladeDashboard } = useDashboardDestination();

const heroStats = [
  { label: 'Players Registered', value: '100+' },
  { label: 'Events Hosted', value: '10+' },
  { label: 'Game Titles', value: '2+' },
];

const heroArenaImage = '/images/tournaments/bgmi-live-arena.jpg?v=2';

const leaderboard = [
  { name: 'GodLike Esports', tag: 'GODL', points: '320', kills: '48', crest: 'M8 10L12 7L16 10L14.5 15H9.5L8 10Z' },
  { name: 'Team Soul', tag: 'SOUL', points: '295', kills: '42', crest: 'M9 15L12 7L15 15M10 12.5H14' },
  { name: 'Team XSpark', tag: 'TX', points: '270', kills: '39', crest: 'M13 7L9 12H12.5L11 17L15 11.5H11.5L13 7Z' },
  { name: 'Orangutan Gaming', tag: 'OG', points: '240', kills: '31', crest: 'M8 11.5C8 9.2 9.8 7.5 12 7.5C14.2 7.5 16 9.2 16 11.5C16 13.8 14.2 15.5 12 15.5C9.8 15.5 8 13.8 8 11.5Z' },
];

const features = [
  { icon: 'bi-calendar2-week', title: 'Scrim Series & Lobby Booking', desc: 'Run recurring weekday customs with daily lobbies, capacity, waitlists, SX codes, and lobby standings.' },
  { icon: 'bi-trophy', title: 'Tournament & Stage Control', desc: 'Organize qualifiers, semi-finals, and grand finals with structured rounds and lobby groups.' },
  { icon: 'bi-people', title: 'Squads & Player Rosters', desc: 'Register squads, manage IGNs, UIDs, and roles (IGL, Fragger, Sniper, Support, Scout) in one drawer.' },
  { icon: 'bi-bar-chart-line', title: '5-Level Leaderboards', desc: 'Automatic standings across Tournament, Stage, Round, Group, and Match levels with tie-breakers.' },
  { icon: 'bi-award', title: 'Custom Point Systems', desc: 'Per-lobby kill multipliers and placement point tables with 1-click BGMI, Classic, and Free Fire presets.' },
  { icon: 'bi-list-ol', title: 'Drag & Drop Match Slots', desc: 'Import lobby squads into matches and reorder drop slots or lanes effortlessly.' },
];

const steps = [
  { title: 'Create Account', desc: 'Sign up as an Organizer or Player in under a minute.' },
  { title: 'Register Squads', desc: 'Add participating teams and rosters inline without switching pages.' },
  { title: 'Seed Lobbies & Slots', desc: 'Auto-distribute teams into lobby groups and schedule matches with rotating maps.' },
  { title: 'Submit & Track Scores', desc: 'Record match ranks and kills to update every leaderboard automatically.' },
];

const quickLinks = [
  { href: '/download-beta', icon: 'bi-google-play', title: 'Android App', desc: 'Get TournaX on Google Play for live lobbies and match alerts.' },
  { href: '/pricing', icon: 'bi-tag', title: 'Plans & Pricing', desc: 'Compare starter, pro organizer, and esports suite tiers.' },
  { href: '/faq', icon: 'bi-question-circle', title: 'FAQ & Guides', desc: 'Quick answers on brackets, teams, and scoring.' },
  { href: '/donate', icon: 'bi-heart-fill', title: 'Donate Us', desc: 'Support grassroots scrims and community match infrastructure.' },
  { href: '/contact', icon: 'bi-envelope', title: 'Contact Support', desc: 'Submit a support ticket or reach our team directly.' },
];
</script>
