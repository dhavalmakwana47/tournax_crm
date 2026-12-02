<template>
  <div class="min-h-screen bg-slate-950 text-slate-100 font-sans flex flex-col relative">
    <!-- Gaming grid pattern -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#020617_1px,transparent_1px),linear-gradient(to_bottom,#020617_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)] z-0 pointer-events-none opacity-40"></div>

    <!-- Top Navigation -->
    <header class="w-full bg-slate-900/80 backdrop-blur-xl border-b border-slate-800/80 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <!-- Brand / Identity -->
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <a href="/" class="text-xl sm:text-2xl font-black tracking-widest text-white shrink-0">
            Tourna<span class="text-cyan-400">X</span>
          </a>
          <span class="hidden sm:inline-block text-[9px] font-black uppercase tracking-widest text-cyan-400 bg-cyan-950/50 border border-cyan-500/20 px-2 py-0.5 rounded shrink-0">
            Player Zone
          </span>
        </div>

        <!-- Desktop Horizontal Nav Links -->
        <nav class="hidden lg:flex items-center gap-1" aria-label="Player Navigation">
          <Link
            v-for="item in navItems"
            :key="item.href"
            :href="item.href"
            :class="[
              'px-3.5 py-2 rounded-lg text-sm font-bold transition-all inline-flex items-center gap-1.5 whitespace-nowrap',
              isActive(item)
                ? 'text-cyan-400 bg-cyan-950/30 border border-cyan-500/20'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/40 border border-transparent'
            ]"
          >
            <i :class="['bi text-xs', item.icon]"></i>
            <span>{{ item.label }}</span>
          </Link>
        </nav>

        <!-- Right Controls: Notifications + Profile + Hamburger -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
          <NotificationBell />

          <div class="flex items-center gap-2 bg-slate-950/60 border border-slate-800/80 py-1 pl-2.5 pr-2 rounded-full">
            <Link
              href="/player/profile"
              class="flex items-center gap-2 hover:opacity-90 transition-opacity"
              title="Edit Profile & Game UIDs"
            >
              <span class="text-xs font-bold text-slate-300 hidden sm:inline max-w-[120px] truncate">{{ userName }}</span>
              <div class="w-8 h-8 rounded-full bg-cyan-500 flex items-center justify-center font-bold text-slate-950 uppercase text-xs">
                {{ userInitials }}
              </div>
            </Link>

            <button
              type="button"
              @click="signOut"
              :disabled="signingOut"
              class="hidden lg:inline-flex p-1 text-slate-500 hover:text-red-400 transition-colors cursor-pointer disabled:opacity-50"
              title="Logout"
            >
              <i class="bi bi-box-arrow-right text-sm"></i>
            </button>
          </div>

          <!-- Mobile Hamburger Toggle -->
          <button
            type="button"
            @click="mobileMenuOpen = !mobileMenuOpen"
            :aria-expanded="mobileMenuOpen ? 'true' : 'false'"
            aria-label="Toggle player navigation menu"
            class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-950/80 hover:bg-slate-800 border border-slate-800 text-slate-200 transition-colors cursor-pointer"
          >
            <i :class="['bi text-xl leading-none', mobileMenuOpen ? 'bi-x-lg' : 'bi-list']"></i>
          </button>
        </div>
      </div>

      <!-- Mobile Hamburger Dropdown Drawer -->
      <div
        v-show="mobileMenuOpen"
        class="lg:hidden border-t border-slate-800/80 bg-slate-950/95 backdrop-blur-xl px-4 py-4 space-y-3"
      >
        <nav class="space-y-1.5" aria-label="Mobile Player Navigation">
          <Link
            v-for="item in navItems"
            :key="item.href"
            :href="item.href"
            @click="mobileMenuOpen = false"
            :class="[
              'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-bold transition-all border',
              isActive(item)
                ? 'bg-cyan-500/15 border-cyan-500/35 text-cyan-300'
                : 'bg-slate-900/50 border-slate-800/70 text-slate-300 hover:text-white hover:bg-slate-900'
            ]"
          >
            <span class="flex items-center gap-3">
              <i :class="['bi text-base', item.icon, isActive(item) ? 'text-cyan-400' : 'text-slate-400']"></i>
              <span>{{ item.label }}</span>
            </span>
            <i class="bi bi-chevron-right text-xs opacity-60"></i>
          </Link>
        </nav>

        <div class="pt-3 border-t border-slate-800/80 grid grid-cols-2 gap-2.5">
          <Link
            href="/player/profile"
            @click="mobileMenuOpen = false"
            class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-bold text-slate-200 hover:text-white"
          >
            <i class="bi bi-person-gear text-cyan-400"></i>
            <span>Profile &amp; UIDs</span>
          </Link>

          <button
            type="button"
            @click="signOut"
            :disabled="signingOut"
            class="flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-rose-950/40 border border-rose-500/30 text-xs font-bold text-rose-300 hover:bg-rose-950/60 cursor-pointer disabled:opacity-50"
          >
            <i class="bi bi-box-arrow-right"></i>
            <span>{{ signingOut ? 'Signing Out...' : 'Sign Out' }}</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Main Dynamic Content Wrapper -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 z-10">
      <!-- Title Block -->
      <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
            <slot name="title">Player Dashboard</slot>
          </h2>
          <p class="text-xs sm:text-sm text-slate-400 mt-1">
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
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row justify-between items-center gap-4">
        <span>© {{ new Date().getFullYear() }} TournaX. Dominate the bracket.</span>
        <div class="flex flex-wrap justify-center items-center gap-4">
          <a href="#" class="hover:text-slate-400 transition-colors">Privacy Policy</a>
          <a href="#" class="hover:text-slate-400 transition-colors">Terms of Service</a>
          <span class="text-slate-800 hidden sm:inline">|</span>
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
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NotificationBell from '../Components/Player/NotificationBell.vue';
import { unsubscribeWebPush } from '../Composables/usePusherNotifications';

const page = usePage();
const mobileMenuOpen = ref(false);
const signingOut = ref(false);

async function signOut() {
  if (signingOut.value) return;
  signingOut.value = true;
  mobileMenuOpen.value = false;
  await unsubscribeWebPush();
  router.post('/logout', {}, {
    onFinish: () => {
      signingOut.value = false;
    },
  });
}

const navItems = [
  { href: '/player/dashboard', label: 'Dashboard', icon: 'bi-grid-1x2', matchPrefix: '/player/dashboard' },
  { href: '/player/requests', label: 'My Requests', icon: 'bi-clipboard2-check', matchPrefix: '/player/requests' },
  { href: '/player/squads', label: 'My Squads', icon: 'bi-people', matchPrefix: '/player/squads' },
  { href: '/player/matches', label: 'Matches', icon: 'bi-controller', matchPrefix: '/player/matches' },
  { href: '/player/stats', label: 'Stats & UIDs', icon: 'bi-bar-chart-line', matchPrefix: '/player/stats' },
  { href: '/tournaments', label: 'Find Tournaments', icon: 'bi-compass', matchPrefix: '/tournaments' },
];

function isActive(item) {
  return page.url.startsWith(item.matchPrefix);
}

watch(
  () => page.url,
  () => {
    mobileMenuOpen.value = false;
  },
);

const onKeyDown = (event) => {
  if (event.key === 'Escape') {
    mobileMenuOpen.value = false;
  }
};

onMounted(() => {
  window.addEventListener('keydown', onKeyDown);
});

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeyDown);
});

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
