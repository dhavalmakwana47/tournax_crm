<template>
  <div class="flex min-h-screen lg:h-screen bg-slate-950 text-slate-100 font-sans overflow-x-hidden lg:overflow-hidden relative">
    <!-- Gaming grid pattern -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#020617_1px,transparent_1px),linear-gradient(to_bottom,#020617_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)] z-0 pointer-events-none opacity-40"></div>

    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex w-64 bg-slate-900/90 backdrop-blur-xl border-r border-slate-800/80 flex-col flex-shrink-0 z-20">
      <div class="h-16 flex items-center justify-between px-6 border-b border-slate-800/80">
        <a href="/" class="font-display text-xl font-black tracking-widest text-white">
          Tourna<span class="text-cyan-400">X</span>
        </a>
        <span class="text-[9px] font-black uppercase tracking-widest text-cyan-400 bg-cyan-950/60 border border-cyan-500/25 px-2 py-0.5 rounded-md">
          Player Zone
        </span>
      </div>

      <div class="px-4 pt-4">
        <Link
          href="/tournaments"
          class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 transition-colors cursor-pointer shadow-lg shadow-cyan-500/10"
        >
          <i class="bi bi-compass text-sm"></i>
          <span>Find Tournaments</span>
        </Link>
      </div>

      <nav class="flex-grow px-4 py-4 space-y-1 overflow-y-auto" aria-label="Player Navigation">
        <Link
          v-for="item in navItems"
          :key="item.href"
          :href="item.href"
          :class="[
            'flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors cursor-pointer border',
            isActive(item)
              ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30'
              : 'text-slate-400 hover:text-white hover:bg-slate-800/60 border-transparent'
          ]"
        >
          <span class="flex items-center gap-3 min-w-0">
            <i :class="['bi text-base', item.icon, isActive(item) ? 'text-cyan-400' : 'text-slate-400']"></i>
            <span class="truncate">{{ item.label }}</span>
          </span>
          <span
            v-if="item.href === '/player/matches' && liveMatchesCount > 0"
            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/40 text-[10px] font-black uppercase tracking-wider text-rose-300 shrink-0"
            :title="`${liveMatchesCount} live match${liveMatchesCount > 1 ? 'es' : ''} in progress`"
          >
            <span class="relative flex h-2 w-2">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
            </span>
            <span>LIVE</span>
          </span>
        </Link>
      </nav>

      <div class="p-4 border-t border-slate-800/80 flex items-center justify-between gap-2">
        <Link
          href="/player/profile"
          :class="[
            'flex items-center gap-2.5 overflow-hidden flex-grow p-1.5 -m-1.5 rounded-xl transition-colors group border',
            page.url.startsWith('/player/profile')
              ? 'bg-slate-800/80 border-slate-700'
              : 'border-transparent hover:bg-slate-800/50'
          ]"
          title="Edit Profile & Game UIDs"
        >
          <div class="w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 overflow-hidden flex items-center justify-center font-bold text-cyan-300 uppercase text-xs flex-shrink-0">
            <img v-if="userAvatar" :src="userAvatar" :alt="userName" class="w-full h-full object-cover" />
            <span v-else>{{ userInitials }}</span>
          </div>
          <div class="overflow-hidden min-w-0">
            <p class="text-xs font-bold text-slate-100 truncate group-hover:text-white">{{ userName }}</p>
            <p class="text-[11px] text-slate-400 truncate">Profile &amp; UIDs</p>
          </div>
        </Link>

        <button
          type="button"
          @click="signOut"
          :disabled="signingOut"
          class="p-2 text-slate-400 hover:text-rose-400 hover:bg-slate-800/70 border border-transparent hover:border-slate-700 rounded-xl transition-colors cursor-pointer disabled:opacity-50"
          title="Sign Out"
        >
          <i class="bi bi-box-arrow-right text-base"></i>
        </button>
      </div>
    </aside>

    <!-- Mobile Navigation Drawer -->
    <div v-if="mobileMenuOpen" class="fixed inset-0 z-50 flex lg:hidden">
      <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="mobileMenuOpen = false"></div>

      <aside class="relative w-72 max-w-[82vw] bg-slate-900 border-r border-slate-800 flex flex-col h-full z-10 shadow-xl">
        <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
          <a href="/" class="font-display text-lg font-black tracking-widest text-white">
            Tourna<span class="text-cyan-400">X</span>
          </a>
          <button
            type="button"
            @click="mobileMenuOpen = false"
            class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 cursor-pointer"
            aria-label="Close navigation"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div class="px-4 pt-4">
          <Link
            href="/tournaments"
            @click="mobileMenuOpen = false"
            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 transition-colors"
          >
            <i class="bi bi-compass text-sm"></i>
            <span>Find Tournaments</span>
          </Link>
        </div>

        <nav class="flex-grow px-4 py-4 space-y-1 overflow-y-auto" aria-label="Mobile Player Navigation">
          <Link
            v-for="item in navItems"
            :key="item.href"
            :href="item.href"
            @click="mobileMenuOpen = false"
            :class="[
              'flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors border',
              isActive(item)
                ? 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30'
                : 'text-slate-400 hover:text-white hover:bg-slate-800/60 border-transparent'
            ]"
          >
            <span class="flex items-center gap-3 min-w-0">
              <i :class="['bi text-base', item.icon, isActive(item) ? 'text-cyan-400' : 'text-slate-400']"></i>
              <span class="truncate">{{ item.label }}</span>
            </span>
            <span
              v-if="item.href === '/player/matches' && liveMatchesCount > 0"
              class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/40 text-[10px] font-black uppercase tracking-wider text-rose-300 shrink-0"
            >
              <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
              </span>
              <span>LIVE</span>
            </span>
          </Link>
        </nav>

        <div class="p-4 border-t border-slate-800 flex items-center justify-between gap-2">
          <Link
            href="/player/profile"
            @click="mobileMenuOpen = false"
            :class="[
              'flex items-center gap-2.5 overflow-hidden flex-grow p-1.5 -m-1.5 rounded-xl transition-colors border',
              page.url.startsWith('/player/profile')
                ? 'bg-slate-800/80 border-slate-700'
                : 'border-transparent hover:bg-slate-800/50'
            ]"
            title="Edit Profile & Game UIDs"
          >
            <div class="w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 overflow-hidden flex items-center justify-center font-bold text-cyan-300 uppercase text-xs flex-shrink-0">
              <img v-if="userAvatar" :src="userAvatar" :alt="userName" class="w-full h-full object-cover" />
              <span v-else>{{ userInitials }}</span>
            </div>
            <div class="overflow-hidden min-w-0">
              <p class="text-xs font-bold text-slate-100 truncate">{{ userName }}</p>
              <p class="text-[11px] text-slate-400 truncate">Profile &amp; UIDs</p>
            </div>
          </Link>

          <button
            type="button"
            @click="signOut"
            :disabled="signingOut"
            class="p-2 text-slate-400 hover:text-rose-400 hover:bg-slate-800/70 border border-transparent hover:border-slate-700 rounded-xl transition-colors cursor-pointer disabled:opacity-50"
            title="Sign Out"
          >
            <i class="bi bi-box-arrow-right text-base"></i>
          </button>
        </div>
      </aside>
    </div>

    <!-- Main Content Area -->
    <div class="flex-grow flex flex-col min-w-0 lg:overflow-hidden z-10">
      <!-- Top Header Bar -->
      <header class="h-16 border-b border-slate-800/80 bg-slate-900/80 backdrop-blur-xl flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 sticky top-0 z-30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <button
            type="button"
            @click="mobileMenuOpen = true"
            class="lg:hidden p-2 rounded-xl bg-slate-950/80 border border-slate-800 text-slate-200 hover:text-white flex-shrink-0 cursor-pointer"
            aria-label="Open player navigation menu"
          >
            <i class="bi bi-list text-lg leading-none"></i>
          </button>

          <h1 class="font-display font-extrabold text-sm sm:text-base text-white truncate tracking-tight">
            <slot name="title">Player Dashboard</slot>
          </h1>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
          <div class="hidden sm:flex bg-slate-950/80 border border-slate-800 rounded-xl px-3 py-1.5 items-center gap-2 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span class="text-slate-400 font-medium">Online</span>
          </div>

          <NotificationBell />

          <Link
            href="/player/profile"
            class="lg:hidden w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 overflow-hidden flex items-center justify-center font-bold text-cyan-300 uppercase text-xs"
            title="Profile & Game UIDs"
          >
            <img v-if="userAvatar" :src="userAvatar" :alt="userName" class="w-full h-full object-cover" />
            <span v-else>{{ userInitials }}</span>
          </Link>
        </div>
      </header>

      <!-- Main Body -->
      <main class="flex-grow min-w-0 overflow-x-hidden overflow-y-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7 relative flex flex-col">
        <div
          v-if="hasSubtitleOrActions"
          class="mb-5 sm:mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4"
        >
          <p class="text-xs sm:text-sm text-slate-400">
            <slot name="subtitle">Welcome to your tournament portal. Ready for the next match?</slot>
          </p>
          <div class="w-full sm:w-auto shrink-0">
            <slot name="actions" />
          </div>
        </div>

        <div
          v-if="page.props.flash?.success"
          class="mb-5 p-3.5 rounded-xl bg-slate-900/90 border border-emerald-500/40 text-emerald-300 text-xs flex items-center gap-2.5"
        >
          <i class="bi bi-check-circle-fill text-emerald-400 text-sm flex-shrink-0"></i>
          <span>{{ page.props.flash.success }}</span>
        </div>

        <div
          v-if="page.props.flash?.error"
          class="mb-5 p-3.5 rounded-xl bg-slate-900/90 border border-red-500/40 text-red-300 text-xs flex items-center gap-2.5"
        >
          <i class="bi bi-exclamation-octagon-fill text-red-400 text-sm flex-shrink-0"></i>
          <span>{{ page.props.flash.error }}</span>
        </div>

        <div class="flex-grow">
          <slot />
        </div>

        <!-- Footer -->
        <footer class="mt-10 pt-5 border-t border-slate-900/80 text-xs text-slate-600">
          <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
            <span>© {{ new Date().getFullYear() }} TournaX. Dominate the bracket.</span>
            <div class="flex flex-wrap justify-center items-center gap-4">
              <a href="/privacy-policy" class="hover:text-slate-400 transition-colors">Privacy Policy</a>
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
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useSlots, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NotificationBell from '../Components/Player/NotificationBell.vue';
import { unsubscribeWebPush } from '../Composables/usePusherNotifications';

const page = usePage();
const slots = useSlots();
const mobileMenuOpen = ref(false);
const signingOut = ref(false);

const hasSubtitleOrActions = computed(() => Boolean(slots.subtitle || slots.actions));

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
  { href: '/player/teams', label: 'Tournament Teams', icon: 'bi-trophy', matchPrefix: '/player/teams' },
  { href: '/player/scrims', label: 'Scrims', icon: 'bi-joystick', matchPrefix: '/player/scrims' },
  { href: '/player/matches', label: 'Matches', icon: 'bi-controller', matchPrefix: '/player/matches' },
  { href: '/player/calendar', label: 'Calendar', icon: 'bi-calendar3', matchPrefix: '/player/calendar' },
  { href: '/player/stats', label: 'Stats & UIDs', icon: 'bi-bar-chart-line', matchPrefix: '/player/stats' },
  { href: '/player/notifications', label: 'Notifications', icon: 'bi-bell', matchPrefix: '/player/notifications' },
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
const userAvatar = computed(() => page.props.auth?.user?.avatar || '/images/avatars/avatar-01.jpg');
const liveMatchesCount = computed(() => Number(page.props.auth?.user?.live_matches_count || 0));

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
