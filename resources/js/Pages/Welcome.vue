<template>
  <PublicLayout>
    <div class="relative overflow-hidden bg-slate-950 text-slate-100">
      
      <!-- Premium Animated Glowing Backgrounds -->
      <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-orange-600/10 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>
      <div class="absolute top-[30%] right-[-10%] w-[55%] h-[55%] bg-cyan-600/10 rounded-full blur-[140px] pointer-events-none animate-pulse-glow-delayed"></div>
      <div class="absolute bottom-[-10%] left-[20%] w-[45%] h-[45%] bg-purple-600/5 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>

      <!-- Hero Section -->
      <section class="max-w-7xl mx-auto px-6 py-24 lg:py-36 relative z-10 perspective-3d">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-center">
          
          <!-- Left Column: Copy & Actions -->
          <div class="lg:col-span-7 space-y-8">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-gradient-to-r from-orange-500/10 to-orange-500/5 border border-orange-500/30 text-orange-400 text-[10px] font-black uppercase tracking-widest rounded-full shadow-lg shadow-orange-500/5 animate-float-slow">
              <i class="bi bi-fire text-xs"></i> NEXT-GEN TOURNAMENT ARCHITECTURE
            </div>
            
            <h1 class="text-5xl sm:text-7xl font-black text-white leading-none tracking-tight">
              Compete.<br />
              Organize.<br />
              <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 to-amber-400 drop-shadow-[0_2px_20px_rgba(249,115,22,0.3)]">Dominate.</span>
            </h1>
            
            <p class="text-slate-400 text-sm sm:text-base max-w-xl leading-relaxed">
              TournaX bridges the gap between pro-grade tournament brackets and competitive esports leagues. Set up qualifiers, customize leaderboards, manage team entries, and broadcast live brackets.
            </p>

            <div class="flex flex-wrap gap-4 pt-2">
              <Link href="/portal/register" class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white font-black text-xs uppercase tracking-wider px-7 py-4 rounded-xl transition-all flex items-center gap-2 cursor-pointer shadow-lg shadow-orange-500/20 hover:shadow-orange-500/30 border border-orange-400/20">
                Get Started Free <i class="bi bi-arrow-right text-sm"></i>
              </Link>
              <Link href="/download-beta" class="bg-gradient-to-r from-cyan-500 to-blue-500 hover:from-cyan-600 hover:to-blue-600 active:scale-[0.98] text-slate-950 font-black text-xs uppercase tracking-wider px-7 py-4 rounded-xl transition-all flex items-center gap-2 cursor-pointer shadow-lg shadow-cyan-500/20 hover:shadow-cyan-500/30 border border-cyan-400/20">
                <i class="bi bi-android2 text-sm"></i> Try Beta Version
              </Link>
              <a href="#how-it-works" class="border border-slate-800 hover:border-slate-700 text-slate-300 hover:text-white font-bold text-xs uppercase tracking-wider px-7 py-4 rounded-xl transition-all flex items-center gap-2 cursor-pointer bg-slate-900/40 backdrop-blur-sm">
                <i class="bi bi-play-circle text-sm"></i> How It Works
              </a>
            </div>

            <!-- Stats Ribbon -->
            <div class="grid grid-cols-3 gap-8 pt-10 border-t border-slate-900 max-w-md">
              <div v-for="stat in heroStats" :key="stat.label">
                <div class="text-3xl font-black text-white tracking-tight">{{ stat.value }}</div>
                <div class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mt-1">{{ stat.label }}</div>
              </div>
            </div>
          </div>

          <!-- Right Column: Interactive 3D Card Dashboard -->
          <div class="lg:col-span-5 flex justify-center relative">
            <!-- 3D grid layout underlay -->
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#ffffff03_1px,transparent_1px),linear-gradient(to_bottom,#ffffff03_1px,transparent_1px)] bg-[size:2rem_2rem] border border-white/5 rounded-3xl [transform:rotateX(25deg)_rotateY(-15deg)_translateZ(-50px)] pointer-events-none opacity-60"></div>

            <!-- Floating labels -->
            <div class="absolute -top-8 right-4 bg-slate-900/90 border border-slate-800 rounded-xl px-4 py-2 text-[11px] text-white shadow-xl flex items-center gap-2 z-20 animate-float border-orange-500/20">
              <span class="text-orange-500"><i class="bi bi-shield-check"></i></span>
              Match #4 Bracket Generated
            </div>
            <div class="absolute -bottom-8 left-4 bg-slate-900/90 border border-slate-800 rounded-xl px-4 py-2 text-[11px] text-white shadow-xl flex items-center gap-2 z-20 animate-float-delayed border-cyan-500/20">
              <span class="text-cyan-400"><i class="bi bi-person-plus"></i></span>
              Team StormX Registered
            </div>

            <!-- Main Holographic Card -->
            <div class="w-full max-w-sm bg-gradient-to-b from-slate-900 to-slate-950 border border-slate-800/80 rounded-2xl p-6 shadow-2xl relative z-10 card-3d cursor-default">
              <div class="flex items-center justify-between mb-5">
                <span class="text-[10px] font-black uppercase tracking-widest bg-orange-500/10 border border-orange-500/30 text-orange-400 px-3 py-1 rounded-md">
                  <i class="bi bi-controller mr-1"></i> Live Arena
                </span>
                <span class="flex items-center gap-2 text-xs text-emerald-400 font-bold uppercase tracking-wider">
                  <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> BroadCast Live
                </span>
              </div>

              <div class="text-base font-black text-white mb-0.5 tracking-tight">TournaX Championship S1</div>
              <div class="text-[11px] text-slate-500 font-medium mb-5">Round 3 &middot; Quarterfinals &middot; Best of 3</div>
              
              <div class="text-[10px] uppercase font-bold text-slate-600 tracking-widest mb-3 border-b border-slate-850 pb-1.5">Leaderboard</div>

              <div class="space-y-3">
                <div v-for="(team, index) in leaderboard" :key="team.name" class="flex items-center justify-between py-1 transition-all hover:translate-x-1 duration-150">
                  <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-slate-600 w-3">{{ index + 1 }}</span>
                    <div :class="['w-8 h-8 rounded-lg flex items-center justify-center text-xs font-black text-white shadow-md', team.bg]">
                      {{ team.name[0] }}
                    </div>
                    <span class="text-xs font-bold text-slate-200">{{ team.name }}</span>
                  </div>
                  <span class="text-xs font-black text-orange-500">{{ team.points }} pts</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Custom 3D separator grid -->
      <div class="h-[1px] w-full bg-gradient-to-r from-transparent via-slate-800 to-transparent my-10"></div>

      <!-- Features Section -->
      <section class="py-24 relative z-10">
        <div class="max-w-7xl mx-auto px-6">
          <div class="text-center max-w-xl mx-auto mb-20 space-y-3">
            <span class="text-xs font-black uppercase tracking-widest text-orange-500">Feature Deck</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Designed for Competitive Scale</h2>
            <p class="text-slate-400 text-sm leading-relaxed">
              We provide tools for both gaming enthusiasts hosting local community matches and high-tier organizations launching regional leagues.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <div v-for="feat in features" :key="feat.title" class="bg-gradient-to-b from-slate-900 to-slate-950/40 border border-slate-900 hover:border-orange-500/20 rounded-2xl p-6 transition-all duration-300 card-3d group">
              <div class="w-12 h-12 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-orange-400 text-xl mb-6 transition-transform group-hover:scale-110 duration-300">
                <i :class="feat.icon"></i>
              </div>
              <h3 class="text-sm font-extrabold text-white mb-3 tracking-tight">{{ feat.title }}</h3>
              <p class="text-xs text-slate-400 leading-relaxed">{{ feat.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- How it Works (3D Connected Timeline) -->
      <section id="how-it-works" class="max-w-7xl mx-auto px-6 py-24 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 items-center">
          
          <div class="lg:col-span-4 space-y-4">
            <span class="text-xs font-black uppercase tracking-widest text-orange-500">Operation Pipeline</span>
            <h2 class="text-3xl font-extrabold text-white tracking-tight leading-tight">Up and Running in 4 Steps</h2>
            <p class="text-slate-400 text-sm leading-relaxed">
              We simplify event setups. From team invitation requests to automatic point integrations, TournaX guides you through the process.
            </p>
          </div>

          <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-8 relative">
            <div v-for="(step, idx) in steps" :key="step.title" class="bg-slate-900/40 border border-slate-900 hover:border-slate-800 rounded-2xl p-6 relative overflow-hidden transition-all duration-300 hover:bg-slate-900/60 group">
              <div class="absolute -right-12 -bottom-12 w-24 h-24 bg-white/[0.01] rounded-full group-hover:scale-125 transition-transform duration-500"></div>
              
              <div class="flex items-center justify-between mb-5">
                <div class="w-9 h-9 rounded-xl bg-orange-500/10 border border-orange-500/30 flex items-center justify-center text-xs font-black text-orange-500 shadow-md">
                  {{ idx + 1 }}
                </div>
                <span class="text-[9px] font-black uppercase tracking-widest text-slate-600 group-hover:text-orange-500/40 transition-colors">Phase 0{{ idx + 1 }}</span>
              </div>
              
              <h3 class="text-sm font-extrabold text-white mb-2 tracking-tight">{{ step.title }}</h3>
              <p class="text-xs text-slate-400 leading-relaxed">{{ step.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- CTA Bracket Section -->
      <section class="max-w-7xl mx-auto px-6 py-24 relative z-10">
        <div class="bg-gradient-to-b from-slate-900 to-slate-950 border border-slate-800/80 rounded-2xl p-12 text-center relative overflow-hidden shadow-2xl">
          <div class="absolute inset-0 bg-radial from-orange-500/5 via-transparent to-transparent pointer-events-none"></div>

          <span class="text-xs font-black uppercase tracking-widest text-orange-500">Ready to Broadcast?</span>
          <h2 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight mt-2 mb-4">Deploy your first tournament today</h2>
          <p class="text-slate-400 text-xs sm:text-sm max-w-lg mx-auto mb-8 leading-relaxed">
            Manage single elimination, round robins, or custom battle royales. Create teams, link player roles, and track live scores.
          </p>
          
          <div class="flex flex-wrap gap-4 justify-center">
            <Link href="/portal/register?role=player" class="bg-gradient-to-r from-cyan-500 to-blue-500 hover:from-cyan-600 hover:to-blue-600 active:scale-[0.98] text-slate-950 font-black text-xs uppercase tracking-wider px-6 py-3.5 rounded-xl transition-all flex items-center gap-2 cursor-pointer shadow-lg shadow-cyan-500/10 border border-cyan-400/20">
              <i class="bi bi-controller text-sm"></i> Join as Player
            </Link>
            <Link href="/portal/register?role=organizer" class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white font-black text-xs uppercase tracking-wider px-6 py-3.5 rounded-xl transition-all flex items-center gap-2 cursor-pointer shadow-lg shadow-orange-500/10 border border-orange-400/20">
              <i class="bi bi-trophy text-sm"></i> Become an Organizer
            </Link>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';

const heroStats = [
  { label: 'Players Registered', value: '10K+' },
  { label: 'Events Hosted', value: '500+' },
  { label: 'Game Titles', value: '50+' },
];

const leaderboard = [
  { name: 'StormX', points: '320', bg: 'bg-orange-500 shadow-orange-500/20' },
  { name: 'NightOwls', points: '295', bg: 'bg-indigo-500 shadow-indigo-500/20' },
  { name: 'PhantomRise', points: '270', bg: 'bg-cyan-500 shadow-cyan-500/20' },
  { name: 'VoidSquad', points: '240', bg: 'bg-slate-700 shadow-slate-700/20' },
];

const features = [
  { icon: 'bi-trophy', title: 'Tournament Management', desc: 'Create and manage single elimination, double elimination, round robin, and swiss format tournaments with full bracket control.' },
  { icon: 'bi-people', title: 'Team Builder', desc: 'Form squads, invite players, assign roles, and manage your roster. Keep your team organized from recruitment to competition.' },
  { icon: 'bi-bar-chart-line', title: 'Live Leaderboards', desc: 'Real-time rankings across matches, rounds, and full tournaments. Track kills, scores, and standings as the action unfolds.' },
  { icon: 'bi-controller', title: 'Multi-Game Support', desc: 'Host tournaments across multiple games. Each game supports custom maps, point systems, and in-game player profiles.' },
  { icon: 'bi-bell', title: 'Smart Notifications', desc: 'Stay in the loop with match schedules, team invitations, tournament updates, and result announcements — all in one place.' },
  { icon: 'bi-shield-lock', title: 'Role-Based Access', desc: 'Granular permissions for players, organizers, and admins. Keep your platform secure and well-governed at every level.' },
];

const steps = [
  { title: 'Create Account', desc: 'Register as a Player or Organizer. Your role shapes your entire experience on the platform.' },
  { title: 'Build Your Team', desc: 'Players create or join teams. Invite teammates, set roles, and get your squad competition-ready.' },
  { title: 'Join or Host', desc: 'Players register for open tournaments. Organizers create events, set formats, and manage brackets.' },
  { title: 'Compete & Win', desc: 'Play matches, track live scores, climb the leaderboard, and claim your prize and glory.' },
];
</script>

<style scoped>
@keyframes float {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(-12px) rotate(1.5deg); }
}

@keyframes float-delayed {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(12px) rotate(-1.5deg); }
}

@keyframes pulse-glow {
  0%, 100% { opacity: 0.15; transform: scale(1); }
  50% { opacity: 0.3; transform: scale(1.04); }
}

@keyframes pulse-glow-delayed {
  0%, 100% { opacity: 0.12; transform: scale(1.02); }
  50% { opacity: 0.25; transform: scale(0.98); }
}

.animate-float {
  animation: float 6s ease-in-out infinite;
}

.animate-float-delayed {
  animation: float-delayed 8s ease-in-out infinite;
}

.animate-float-slow {
  animation: float 10s ease-in-out infinite;
}

.animate-pulse-glow {
  animation: pulse-glow 7s ease-in-out infinite;
}

.animate-pulse-glow-delayed {
  animation: pulse-glow-delayed 9s ease-in-out infinite;
}

.perspective-3d {
  perspective: 1200px;
}

.card-3d {
  transition: transform 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28), box-shadow 0.4s;
  transform-style: preserve-3d;
}

.card-3d:hover {
  transform: translateY(-8px) rotateX(5deg) rotateY(-5deg);
  box-shadow: 
    0 35px 60px -15px rgba(0, 0, 0, 0.9), 
    0 0 50px -10px rgba(249, 115, 22, 0.18);
}
</style>
