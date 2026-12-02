<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 font-sans flex flex-col relative">
    <!-- Gaming grid pattern -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#020617_1px,transparent_1px),linear-gradient(to_bottom,#020617_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)] z-0 pointer-events-none opacity-40"></div>

    <!-- Top Navigation -->
    <header class="w-full bg-slate-900/60 backdrop-blur-xl border-b border-slate-800/80 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
        
        <!-- Brand / Identity -->
        <div class="flex items-center gap-6">
          <a href="/" class="text-2xl font-black tracking-widest text-white">
            Tourna<span class="text-cyan-400">X</span>
          </a>
          <span class="text-[9px] font-black uppercase tracking-widest text-cyan-400 bg-cyan-950/50 border border-cyan-500/20 px-2 py-0.5 rounded">
            Player Zone
          </span>
        </div>

        <!-- Horizontal Nav Links -->
        <nav class="hidden md:flex items-center gap-1">
          <Link 
            href="/player/dashboard" 
            :class="[
              'px-4 py-2 rounded-lg text-sm font-bold transition-all',
              page.url.startsWith('/player/dashboard')
                ? 'text-cyan-400 bg-cyan-950/20 border border-cyan-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/30'
            ]"
          >
            Dashboard
          </Link>
          <Link 
            href="/player/requests" 
            :class="[
              'px-4 py-2 rounded-lg text-sm font-bold transition-all',
              page.url.startsWith('/player/requests')
                ? 'text-cyan-400 bg-cyan-950/20 border border-cyan-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/30'
            ]"
          >
            My Requests
          </Link>
          <Link 
            href="/player/squads" 
            :class="[
              'px-4 py-2 rounded-lg text-sm font-bold transition-all',
              page.url.startsWith('/player/squads')
                ? 'text-cyan-400 bg-cyan-950/20 border border-cyan-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/30'
            ]"
          >
            My Squads
          </Link>
          <Link 
            href="/player/matches" 
            :class="[
              'px-4 py-2 rounded-lg text-sm font-bold transition-all',
              page.url.startsWith('/player/matches')
                ? 'text-cyan-400 bg-cyan-950/20 border border-cyan-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/30'
            ]"
          >
            Matches
          </Link>
          <Link 
            href="/player/stats" 
            :class="[
              'px-4 py-2 rounded-lg text-sm font-bold transition-all',
              page.url.startsWith('/player/stats')
                ? 'text-cyan-400 bg-cyan-950/20 border border-cyan-500/10'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/30'
            ]"
          >
            Stats &amp; UIDs
          </Link>
          <Link 
            href="/tournaments" 
            class="px-4 py-2 rounded-lg text-sm font-bold text-slate-400 hover:text-white hover:bg-slate-800/30 transition-all"
          >
            Find Tournaments
          </Link>
        </nav>

        <!-- User Actions / Profile Dropdown -->
        <div class="flex items-center gap-4">
          <div class="flex items-center gap-2 bg-slate-950/50 border border-slate-800/80 py-1.5 pl-3 pr-2.5 rounded-full">
            <Link
              href="/player/profile"
              class="flex items-center gap-2.5 hover:opacity-90 transition-opacity"
              title="Edit Profile"
            >
              <span class="text-xs font-bold text-slate-300 hidden sm:inline">{{ userName }}</span>
              <div class="w-8 h-8 rounded-full bg-cyan-500 flex items-center justify-center font-bold text-slate-950 uppercase text-xs">
                {{ userInitials }}
              </div>
            </Link>
            
            <Link 
              href="/logout" 
              method="post" 
              as="button" 
              class="ml-1 p-1 text-slate-500 hover:text-red-400 transition-colors cursor-pointer"
              title="Logout"
            >
              <i class="bi bi-box-arrow-right text-sm"></i>
            </Link>
          </div>
        </div>

      </div>

      <!-- Mobile Nav Bar -->
      <nav class="md:hidden border-t border-slate-800/70 px-4 py-2 flex items-center gap-2 overflow-x-auto">
        <Link
          href="/player/dashboard"
          :class="[
            'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all',
            page.url.startsWith('/player/dashboard')
              ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
              : 'text-slate-400 hover:text-white'
          ]"
        >
          Dashboard
        </Link>
        <Link
          href="/player/requests"
          :class="[
            'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all',
            page.url.startsWith('/player/requests')
              ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
              : 'text-slate-400 hover:text-white'
          ]"
        >
          My Requests
        </Link>
        <Link
          href="/player/squads"
          :class="[
            'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all',
            page.url.startsWith('/player/squads')
              ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
              : 'text-slate-400 hover:text-white'
          ]"
        >
          My Squads
        </Link>
        <Link
          href="/player/matches"
          :class="[
            'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all',
            page.url.startsWith('/player/matches')
              ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
              : 'text-slate-400 hover:text-white'
          ]"
        >
          Matches
        </Link>
        <Link
          href="/player/stats"
          :class="[
            'px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-all',
            page.url.startsWith('/player/stats')
              ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
              : 'text-slate-400 hover:text-white'
          ]"
        >
          Stats &amp; UIDs
        </Link>
        <Link
          href="/tournaments"
          class="px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap text-slate-400 hover:text-white transition-all"
        >
          Find Tournaments
        </Link>
      </nav>
    </header>

    <!-- Main Dynamic Content Wrapper -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-6 py-8 z-10">
      <!-- Title Block -->
      <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-extrabold tracking-tight text-white">
            <slot name="title">Player Dashboard</slot>
          </h2>
          <p class="text-sm text-slate-400 mt-1">
            <slot name="subtitle">Welcome to your tournament portal. Ready for the next match?</slot>
          </p>
        </div>
        <slot name="actions" />
      </div>

      <div
        v-if="page.props.flash?.success"
        class="mb-6 p-3.5 rounded-xl bg-slate-900/90 border border-emerald-500/40 text-emerald-300 text-xs flex items-center gap-2.5"
      >
        <i class="bi bi-check-circle-fill text-emerald-400 text-sm flex-shrink-0"></i>
        <span>{{ page.props.flash.success }}</span>
      </div>
      <div
        v-if="page.props.flash?.error"
        class="mb-6 p-3.5 rounded-xl bg-slate-900/90 border border-red-500/40 text-red-300 text-xs flex items-center gap-2.5"
      >
        <i class="bi bi-exclamation-octagon-fill text-red-400 text-sm flex-shrink-0"></i>
        <span>{{ page.props.flash.error }}</span>
      </div>

      <slot />
    </main>

    <!-- Public Gamers Footer -->
    <footer class="mt-auto bg-slate-900/20 border-t border-slate-900/60 py-6 text-center text-xs text-slate-600">
      <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row justify-between items-center gap-4">
        <span>© {{ new Date().getFullYear() }} TournaX. Dominate the bracket.</span>
        <div class="flex flex-wrap justify-center items-center gap-4">
          <a href="#" class="hover:text-slate-400 transition-colors">Privacy Policy</a>
          <a href="#" class="hover:text-slate-400 transition-colors">Terms of Service</a>
          <span class="text-slate-800 d-none d-sm-inline">|</span>
          <div class="flex gap-3 text-sm">
            <a href="https://linkedin.com" target="_blank" class="hover:text-cyan-400 transition-all hover:-translate-y-0.5" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
            <a href="https://instagram.com" target="_blank" class="hover:text-cyan-400 transition-all hover:-translate-y-0.5" title="Instagram"><i class="bi bi-instagram"></i></a>
            <a href="https://youtube.com" target="_blank" class="hover:text-cyan-400 transition-all hover:-translate-y-0.5" title="YouTube"><i class="bi bi-youtube"></i></a>
            <a href="https://facebook.com" target="_blank" class="hover:text-cyan-400 transition-all hover:-translate-y-0.5" title="Facebook"><i class="bi bi-facebook"></i></a>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const userName = computed(() => page.props.auth?.user?.name || 'Player');

const userInitials = computed(() => {
  const name = userName.value;
  if (!name) return 'P';
  const parts = name.split(' ');
  if (parts.length > 1) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
});
</script>
