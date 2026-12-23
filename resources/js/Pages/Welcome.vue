<template>
  <Head title="TournaX — BGMI & Free Fire Esports Tournament & Scrims Platform" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100">
      <!-- Hero Section (Clean, Fast, Esports Tactical Look) -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 py-14 sm:py-20 lg:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
          <!-- Left Column: Copy & Actions -->
          <div class="lg:col-span-7 space-y-6">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-zinc-300 text-[11px] font-semibold uppercase tracking-wider rounded-full">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
              BGMI &amp; Free Fire Esports Platform
            </div>

            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-zinc-100 leading-tight tracking-tight">
              Host Scrims. Track Standings.
              <span class="text-accent block sm:inline">Win Together.</span>
            </h1>

            <p class="text-zinc-400 text-sm sm:text-base max-w-xl leading-relaxed">
              TournaX helps BGMI, Free Fire MAX, COD Mobile, and Valorant organizers run brackets, custom room ID lobbies, drop-slot seeding, Excel/OCR scoring, OBS broadcast overlays, and live points tables without clutter.
            </p>

            <div class="flex flex-wrap gap-3 pt-1">
              <component
                :is="user && isBladeDashboard ? 'a' : Link"
                :href="user ? dashboardUrl : '/portal/register?role=organizer'"
                class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors flex items-center gap-2"
              >
                <span>{{ user ? 'Go to Dashboard' : 'Start Hosting Free' }}</span>
                <i class="bi bi-arrow-right"></i>
              </component>
              <Link
                href="/tournaments"
                class="bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors flex items-center gap-2"
              >
                <i class="bi bi-trophy text-accent"></i>
                <span>Browse Tournaments</span>
              </Link>
              <Link
                href="/download-beta"
                class="bg-elevated hover:bg-line border border-line text-zinc-200 font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors flex items-center gap-2"
              >
                <i class="bi bi-android2"></i>
                <span>Android Beta</span>
              </Link>
              <a
                href="#how-it-works"
                class="border border-line hover:border-zinc-600 text-zinc-300 hover:text-white font-semibold text-xs sm:text-sm px-5 py-3 rounded-xl transition-colors flex items-center gap-2"
              >
                <i class="bi bi-play-circle"></i>
                <span>How It Works</span>
              </a>
            </div>

            <!-- Stats Ribbon -->
            <div class="grid grid-cols-3 gap-6 pt-8 border-t border-line max-w-md">
              <div v-for="stat in heroStats" :key="stat.label">
                <div class="text-2xl sm:text-3xl font-bold text-zinc-100">{{ stat.value }}</div>
                <div class="text-[11px] font-medium text-zinc-500 mt-0.5">{{ stat.label }}</div>
              </div>
            </div>
          </div>

          <!-- Right Column: Live Arena Feed + Tactical Match Standings Card -->
          <div class="lg:col-span-5">
            <div class="bg-surface border border-line rounded-2xl overflow-hidden">
              <div class="relative aspect-video overflow-hidden bg-elevated">
                <img
                  :src="heroArenaImage"
                  alt="BGMI Pro Series live mobile esports LAN tournament squad"
                  class="w-full h-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/35 to-transparent"></div>
                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
                  <span class="text-[10px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-canvas/80 backdrop-blur-sm border border-line text-zinc-200 inline-flex items-center gap-1.5">
                    <i class="bi bi-broadcast text-accent"></i>
                    <span>Lobby A · Match 3</span>
                  </span>
                  <span class="inline-flex items-center gap-1.5 text-[10px] uppercase tracking-wider text-emerald-300 font-semibold px-2.5 py-1 rounded-full bg-emerald-950/75 backdrop-blur-sm border border-emerald-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Live Arena
                  </span>
                </div>
                <div class="absolute bottom-3 left-4 right-4 flex items-end justify-between gap-3">
                  <div>
                    <h2 class="text-base font-bold text-white leading-snug">TournaX BGMI Pro Series</h2>
                    <p class="text-[11px] text-zinc-300 mt-0.5">Erangel &middot; Squad &middot; 10-Point Scoring</p>
                  </div>
                  <EsportsSticker variant="trophy" size-class="w-9 h-9 shrink-0" />
                </div>
              </div>

              <div class="p-5 sm:p-6 pt-3 space-y-2">
                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-zinc-500 pb-1">
                  <span>BGMI Squad</span>
                  <span>Points</span>
                </div>

                <div
                  v-for="(team, index) in leaderboard"
                  :key="team.name"
                  class="flex items-center justify-between p-2.5 rounded-xl bg-canvas border border-line"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span
                      :class="[
                        'w-6 h-6 rounded-md text-[11px] font-mono font-bold flex items-center justify-center border shrink-0',
                        index === 0 ? 'bg-accent/15 border-accent text-zinc-100' : 'bg-elevated border-line text-zinc-400'
                      ]"
                    >
                      #{{ index + 1 }}
                    </span>
                    <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path d="M12 2L20 5.5V11.5C20 16.5 16.5 20.3 12 22C7.5 20.3 4 16.5 4 11.5V5.5L12 2Z" fill="#1F232A" :stroke="index === 0 ? '#3B6FD8' : '#2A2F38'" stroke-width="1.6" />
                      <path :d="team.crest" :stroke="index === 0 ? '#7AA2F7' : '#9CA3AF'" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="min-w-0">
                      <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-zinc-100 truncate">{{ team.name }}</span>
                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-elevated text-zinc-400">{{ team.tag }}</span>
                      </div>
                    </div>
                  </div>
                  <div class="text-right shrink-0 ml-2">
                    <span class="text-xs font-mono font-bold text-zinc-100">{{ team.points }} pts</span>
                    <span class="text-[10px] text-zinc-500 ml-1.5">({{ team.kills }}K)</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Live & Featured BGMI / Free Fire Arena Showcase -->
      <section class="border-t border-line py-14 sm:py-18">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2 max-w-2xl">
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">Live Esports Arenas</span>
              <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">BGMI &amp; Free Fire Live Tournaments</h2>
              <p class="text-zinc-400 text-sm leading-relaxed">
                From daily custom scrims to packed LAN Grand Finals—experience pro-grade brackets, room credential security, and live broadcast overlays.
              </p>
            </div>
            <Link
              href="/tournaments"
              class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-accent hover:text-white transition-colors shrink-0"
            >
              <span>Explore Live Events</span>
              <i class="bi bi-arrow-right"></i>
            </Link>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <Link
              v-for="arena in arenaShowcase"
              :key="arena.title"
              :href="arena.href"
              class="group bg-surface border border-line hover:border-zinc-600 rounded-2xl overflow-hidden transition-colors flex flex-col"
            >
              <div class="relative aspect-video overflow-hidden bg-elevated">
                <img
                  :src="arena.image"
                  :alt="arena.alt"
                  loading="lazy"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/20 to-transparent"></div>
                <div class="absolute top-3 left-3 flex items-center gap-2">
                  <span
                    :class="[
                      'inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full backdrop-blur-sm border',
                      arena.badgeTone
                    ]"
                  >
                    <span :class="['w-1.5 h-1.5 rounded-full', arena.dotClass]"></span>
                    {{ arena.statusLabel }}
                  </span>
                  <span class="text-[10px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-canvas/80 backdrop-blur-sm border border-line text-zinc-200">
                    {{ arena.game }}
                  </span>
                </div>
              </div>

              <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                <div class="space-y-1.5">
                  <h3 class="text-sm font-bold text-zinc-100 group-hover:text-white transition-colors">
                    {{ arena.title }}
                  </h3>
                  <p class="text-xs text-zinc-400 leading-relaxed">
                    {{ arena.desc }}
                  </p>
                </div>

                <div class="pt-3 border-t border-line flex items-center justify-between text-[11px]">
                  <span class="text-zinc-400 font-medium">{{ arena.meta }}</span>
                  <span class="text-accent font-semibold inline-flex items-center gap-1">
                    <span>{{ arena.cta }}</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                  </span>
                </div>
              </div>
            </Link>
          </div>
        </div>
      </section>

      <!-- Features Section -->
      <section id="features" class="border-t border-line bg-surface/40 py-14 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10 sm:mb-12">
            <div class="max-w-xl space-y-2">
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">Platform Features</span>
              <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Built for Fast Esports Operations</h2>
              <p class="text-zinc-400 text-sm leading-relaxed">
                Everything organizers and players need from registration to final match leaderboards.
              </p>
            </div>
            <Link
              href="/features"
              class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-semibold text-zinc-200 transition-colors shrink-0 self-start sm:self-auto"
            >
              <span>Explore All Features</span>
              <i class="bi bi-arrow-right text-accent"></i>
            </Link>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
              v-for="feat in features"
              :key="feat.title"
              class="bg-surface border border-line hover:border-zinc-700 rounded-2xl p-6 transition-colors"
            >
              <div class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center text-accent text-lg mb-4">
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
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">Workflow</span>
              <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Up and Running in 4 Steps</h2>
              <p class="text-zinc-400 text-sm leading-relaxed">
                Launch an event in minutes with auto-generated lobbies, seeding boards, and live point calculations.
              </p>
            </div>
          </div>

          <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div
              v-for="(step, idx) in steps"
              :key="step.title"
              class="bg-surface border border-line rounded-2xl p-5 space-y-3"
            >
              <div class="flex items-center justify-between">
                <span class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center text-xs font-mono font-bold text-zinc-100">
                  0{{ idx + 1 }}
                </span>
                <span class="text-[11px] font-medium text-zinc-500">Step {{ idx + 1 }}</span>
              </div>
              <h3 class="text-sm font-bold text-zinc-100">{{ step.title }}</h3>
              <p class="text-xs text-zinc-400 leading-relaxed">{{ step.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Quick Links Hub (Easy Access to Beta, Pricing, FAQ, Contact, Privacy) -->
      <section class="border-t border-line bg-surface/40 py-14 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
              <span class="text-xs font-semibold uppercase tracking-wider text-accent">Explore TournaX</span>
              <h2 class="text-xl sm:text-2xl font-bold text-zinc-100 mt-1">Resources & Quick Links</h2>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <Link
              v-for="(card, idx) in quickLinks"
              :key="card.href"
              :href="card.href"
              :class="[
                'bg-surface border border-line hover:border-zinc-600 rounded-2xl p-5 transition-colors flex flex-col justify-between gap-4 min-w-0',
                idx === quickLinks.length - 1 ? 'sm:col-span-2 lg:col-span-1' : ''
              ]"
            >
              <div class="space-y-2">
                <div class="w-9 h-9 rounded-lg bg-elevated border border-line flex items-center justify-center text-zinc-200">
                  <i :class="['bi', card.icon]"></i>
                </div>
                <h3 class="text-sm font-bold text-zinc-100">{{ card.title }}</h3>
                <p class="text-xs text-zinc-400 leading-relaxed">{{ card.desc }}</p>
              </div>
              <span class="text-xs font-semibold text-accent flex items-center gap-1">
                <span>Open</span>
                <i class="bi bi-arrow-right text-[11px]"></i>
              </span>
            </Link>
          </div>
        </div>
      </section>

      <!-- Support Us / Donate Banner Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-12">
        <div class="bg-surface border border-line rounded-2xl p-6 sm:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div class="space-y-3 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-rose-300 text-[11px] font-semibold uppercase tracking-wider rounded-full">
              <i class="bi bi-heart-fill text-rose-400"></i>
              <span>Community Supported</span>
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100">
              Back Grassroots BGMI &amp; Free Fire Esports
            </h2>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              Your voluntary contribution helps us keep free organizer tiers open, power OCR scoreboard scanning, and maintain reliable match lobbies for local gaming communities across India.
            </p>
          </div>
          <div class="shrink-0 flex flex-wrap gap-3 w-full lg:w-auto">
            <Link
              href="/donate"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs sm:text-sm px-6 py-3 rounded-xl transition-colors inline-flex items-center justify-center gap-2 w-full sm:w-auto"
            >
              <i class="bi bi-heart-fill text-rose-200"></i>
              <span>Donate Us</span>
            </Link>
          </div>
        </div>
      </section>

      <!-- CTA Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 py-14 sm:py-20">
        <div class="bg-surface border border-line rounded-2xl p-8 sm:p-12 text-center space-y-5">
          <div class="flex justify-center">
            <EsportsSticker variant="crate" size-class="w-14 h-14" />
          </div>
          <span class="text-xs font-semibold uppercase tracking-wider text-accent block">Ready to Host?</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">Launch your next tournament today</h2>
          <p class="text-zinc-400 text-xs sm:text-sm max-w-lg mx-auto leading-relaxed">
            Manage Battle Royale, Knockout, League, or Swiss events with built-in roster management and real-time standings.
          </p>

          <div v-if="user" class="flex flex-wrap gap-3 justify-center pt-1">
            <component
              :is="isBladeDashboard ? 'a' : Link"
              :href="dashboardUrl"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs px-5 py-3 rounded-xl transition-colors flex items-center gap-2"
            >
              <i class="bi bi-speedometer2"></i>
              <span>Open Your Dashboard</span>
            </component>
          </div>
          <div v-else class="flex flex-wrap gap-3 justify-center pt-1">
            <Link
              href="/portal/register?role=player"
              class="bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold text-xs px-5 py-3 rounded-xl transition-colors flex items-center gap-2"
            >
              <i class="bi bi-controller"></i>
              <span>Join as Player</span>
            </Link>
            <Link
              href="/portal/register?role=organizer"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs px-5 py-3 rounded-xl transition-colors flex items-center gap-2"
            >
              <i class="bi bi-trophy"></i>
              <span>Become an Organizer</span>
            </Link>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import EsportsSticker from '../Components/Public/EsportsSticker.vue';
import { useDashboardDestination } from '@/Composables/useDashboardDestination';

const { user, dashboardUrl, isBladeDashboard } = useDashboardDestination();

const heroStats = [
  { label: 'Players Registered', value: '100+' },
  { label: 'Events Hosted', value: '10+' },
  { label: 'Game Titles', value: '2+' },
];

const heroArenaImage = '/images/tournaments/bgmi-live-arena.jpg';

const arenaShowcase = [
  {
    title: 'BGMI Champions Series · Erangel LAN',
    game: 'BGMI',
    statusLabel: 'Live Now',
    badgeTone: 'bg-emerald-950/80 border-emerald-500/35 text-emerald-300',
    dotClass: 'bg-emerald-400 animate-pulse',
    image: '/images/tournaments/bgmi-live-arena.jpg',
    alt: 'BGMI pro esports squad competing live in a packed LAN stadium arena',
    desc: '16 elite squads battling across Erangel and Miramar lobbies with live point multipliers and instant slot check-in.',
    meta: 'Squads · 4v64 Lobby',
    cta: 'View Lobby',
    href: '/tournaments',
  },
  {
    title: 'Free Fire Max Pro Clash · Bermuda Cup',
    game: 'Free Fire',
    statusLabel: 'Featured',
    badgeTone: 'bg-orange-950/80 border-orange-500/35 text-orange-300',
    dotClass: 'bg-orange-400',
    image: '/images/tournaments/freefire-live-stage.jpg',
    alt: 'Free Fire Max esports squad playing on smartphones under bright orange and cyan stage lights',
    desc: 'High-tempo Battle Royale and Clash Squad qualifiers built with secure Room ID vaults and automated team seeding.',
    meta: 'BR & Clash Squad',
    cta: 'Browse Cups',
    href: '/tournaments',
  },
  {
    title: 'Grand Finals Arena & OBS Broadcast Sync',
    game: 'Multi-Title',
    statusLabel: 'Pro Stage',
    badgeTone: 'bg-cyan-950/80 border-cyan-500/35 text-cyan-300',
    dotClass: 'bg-cyan-400',
    image: '/images/tournaments/esports-curved-finals.jpg',
    alt: 'Esports finals stage with curved stadium display showing live tactical map and standings',
    desc: 'Real-time match telemetry, kill-feed overlays, and live stage leaderboards synced directly from organizer scoring.',
    meta: 'Live Overlays Included',
    cta: 'Host Event',
    href: '/portal/register?role=organizer',
  },
];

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
  { href: '/download-beta', icon: 'bi-android2', title: 'Android Beta App', desc: 'Download the APK and check installation steps for mobile.' },
  { href: '/pricing', icon: 'bi-tag', title: 'Plans & Pricing', desc: 'Compare starter, pro organizer, and esports suite tiers.' },
  { href: '/faq', icon: 'bi-question-circle', title: 'FAQ & Guides', desc: 'Quick answers on brackets, teams, and scoring.' },
  { href: '/donate', icon: 'bi-heart-fill', title: 'Donate Us', desc: 'Support grassroots scrims and community match infrastructure.' },
  { href: '/contact', icon: 'bi-envelope', title: 'Contact Support', desc: 'Submit a support ticket or reach our team directly.' },
];
</script>
