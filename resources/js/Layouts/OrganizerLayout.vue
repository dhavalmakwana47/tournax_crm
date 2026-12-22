<template>
  <div class="flex min-h-screen lg:h-screen bg-canvas text-zinc-200 font-sans overflow-x-hidden lg:overflow-hidden">
    <!-- Global Floating Flash Toasts (always sits above z-50 modals and drawers) -->
    <div
      v-if="flashSuccess || flashError"
      class="fixed top-4 left-1/2 -translate-x-1/2 z-[100] w-[calc(100vw-2rem)] max-w-xl space-y-2.5 pointer-events-none"
    >
      <div
        v-if="flashSuccess"
        class="pointer-events-auto p-3.5 rounded-xl bg-surface/95 backdrop-blur-md border border-emerald-500/40 text-emerald-300 text-xs flex items-center justify-between gap-3 shadow-2xl"
      >
        <div class="flex items-center gap-2.5 min-w-0">
          <i class="bi bi-check-circle-fill text-emerald-400 text-sm flex-shrink-0"></i>
          <span class="break-words font-medium">{{ flashSuccess }}</span>
        </div>
        <button @click="dismissFlash" class="text-zinc-400 hover:text-zinc-200 cursor-pointer flex-shrink-0 p-1" aria-label="Dismiss notification">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <div
        v-if="flashError"
        class="pointer-events-auto p-3.5 rounded-xl bg-surface/95 backdrop-blur-md border border-red-500/40 text-red-300 text-xs flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 shadow-2xl"
      >
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <i class="bi bi-exclamation-octagon-fill text-red-400 text-sm flex-shrink-0"></i>
          <span class="break-words font-medium">{{ flashError }}</span>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <Link
            v-if="showUpgradeOnError"
            href="/pricing"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-[11px] font-bold transition-colors whitespace-nowrap"
          >
            <span>Upgrade Plan</span>
            <i class="bi bi-arrow-right text-[10px]"></i>
          </Link>
          <button @click="dismissFlash" class="text-zinc-400 hover:text-zinc-200 cursor-pointer flex-shrink-0 p-1" aria-label="Dismiss notification">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex w-64 bg-surface border-r border-line flex-col flex-shrink-0 z-20">
      <div class="h-16 flex items-center justify-between px-6 border-b border-line">
        <a href="/" class="font-display text-xl font-bold tracking-tight text-zinc-100">
          Tourna<span class="text-accent">X</span>
        </a>
        <span class="text-[10px] uppercase font-semibold tracking-wider text-zinc-400 bg-elevated px-2 py-0.5 rounded-md border border-line">
          Organizer
        </span>
      </div>

      <div class="px-4 pt-4">
        <Link
          href="/organizer/tournaments/create"
          data-tour="sidebar-create-btn"
          class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-accent hover:bg-accent-hover text-white transition-colors cursor-pointer"
        >
          <i class="bi bi-plus-lg text-xs"></i>
          <span>Create Tournament</span>
        </Link>
      </div>

      <nav class="flex-grow px-4 py-4 space-y-1 overflow-y-auto">
        <Link
          href="/organizer/dashboard"
          :class="[
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
            isCurrent('/organizer/dashboard')
              ? 'bg-elevated text-zinc-100 border-line'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
          ]"
        >
          <i class="bi bi-speedometer2 text-base"></i>
          <span>Dashboard</span>
        </Link>

        <Link
          href="/organizer/tournaments"
          :class="[
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
            isCurrent('/organizer/tournaments')
              ? 'bg-elevated text-zinc-100 border-line'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
          ]"
        >
          <i class="bi bi-trophy text-base"></i>
          <span>My Tournaments</span>
        </Link>

        <Link
          href="/organizer/scrims"
          :class="[
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
            isCurrent('/organizer/scrims')
              ? 'bg-elevated text-zinc-100 border-line'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
          ]"
        >
          <i class="bi bi-controller text-base"></i>
          <span>Scrims</span>
        </Link>

        <Link
          href="/organizer/participation-requests"
          :class="[
            'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
            isCurrent('/organizer/participation-requests')
              ? 'bg-elevated text-zinc-100 border-line'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
          ]"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-inbox text-base"></i>
            <span>Requests</span>
          </div>
          <span
            v-if="pendingRequestsCount > 0"
            class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-amber-500/20 border border-amber-500/30 text-amber-300"
          >
            {{ pendingRequestsCount }}
          </span>
        </Link>

        <Link
          href="/organizer/organization"
          data-tour="sidebar-org"
          :class="isCurrent('/organizer/organization')
            ? 'bg-accent/15 text-blue-400 border border-blue-500/20'
            : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60'"
          class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors"
        >
          <i class="bi bi-building text-base"></i>
          <span>Organisation Info</span>
        </Link>

        <Link
          href="/organizer/my-plan"
          :class="[
            'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
            isCurrent('/organizer/my-plan')
              ? 'bg-elevated text-zinc-100 border-line'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
          ]"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-gem text-base"></i>
            <span>My Plan</span>
          </div>
          <span
            v-if="organizerPlan && !organizerPlan.is_paid"
            class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-accent/20 border border-accent/30 text-accent"
          >
            Free
          </span>
          <span
            v-else-if="organizerPlan && organizerPlan.is_paid"
            class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-500/30 text-emerald-300"
          >
            Pro
          </span>
        </Link>
      </nav>

      <div v-if="organizerPlan" class="px-4 pb-3">
        <div class="rounded-xl border border-line bg-canvas p-3 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-white truncate">{{ organizerPlan.plan_name }}</span>
            <Link
              v-if="organizerPlan.plan_slug !== 'esports-suite'"
              href="/pricing"
              class="text-[10px] font-semibold text-accent hover:underline flex-shrink-0"
            >
              Upgrade
            </Link>
          </div>
          <p class="text-[10px] text-zinc-400 tabular-nums">
            Active Events:
            <span class="text-zinc-200 font-semibold">
              {{ organizerPlan.active_tournaments_count }}/{{ organizerPlan.max_tournaments ?? '∞' }}
            </span>
            · Teams/Event:
            <span class="text-zinc-200 font-semibold">
              {{ organizerPlan.max_teams ? organizerPlan.max_teams.toLocaleString() : '∞' }}
            </span>
          </p>
        </div>
      </div>

      <div class="p-4 border-t border-line flex items-center justify-between gap-2">
        <Link
          href="/organizer/profile"
          :class="[
            'flex items-center gap-2.5 overflow-hidden flex-grow p-1.5 -m-1.5 rounded-xl transition-colors group border',
            isCurrent('/organizer/profile')
              ? 'bg-elevated border-line'
              : 'border-transparent hover:bg-elevated/70'
          ]"
          title="Edit Profile"
        >
          <div class="w-9 h-9 rounded-xl bg-elevated border border-line overflow-hidden flex items-center justify-center font-bold text-zinc-200 uppercase text-xs flex-shrink-0 group-hover:border-zinc-600 transition-colors">
            <img v-if="userAvatar" :src="userAvatar" :alt="userName" class="w-full h-full object-cover" />
            <span v-else>{{ userInitials }}</span>
          </div>
          <div class="overflow-hidden min-w-0">
            <p class="text-xs font-semibold text-zinc-200 truncate group-hover:text-white">{{ userName }}</p>
            <p class="text-[11px] text-zinc-500 truncate">{{ organizationName || 'Organizer Portal' }}</p>
          </div>
        </Link>

        <Link
          href="/logout"
          method="post"
          as="button"
          class="p-2 text-zinc-400 hover:text-red-400 hover:bg-elevated border border-transparent hover:border-line rounded-xl transition-colors cursor-pointer"
          title="Logout"
        >
          <i class="bi bi-box-arrow-right text-base"></i>
        </Link>
      </div>
    </aside>

    <!-- Mobile Navigation Drawer -->
    <div v-if="mobileNavOpen" class="fixed inset-0 z-50 flex lg:hidden">
      <div class="fixed inset-0 bg-canvas/80 backdrop-blur-sm" @click="mobileNavOpen = false"></div>

      <aside class="relative w-72 max-w-[82vw] bg-surface border-r border-line flex flex-col h-full z-10 shadow-lg">
        <div class="h-16 flex items-center justify-between px-5 border-b border-line">
          <a href="/" class="font-display text-lg font-bold tracking-tight text-zinc-100">
            Tourna<span class="text-accent">X</span>
          </a>
          <button
            type="button"
            @click="mobileNavOpen = false"
            class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
            aria-label="Close navigation"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div class="px-4 pt-4">
          <Link
            href="/organizer/tournaments/create"
            @click="mobileNavOpen = false"
            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-accent hover:bg-accent-hover text-white transition-colors"
          >
            <i class="bi bi-plus-lg text-xs"></i>
            <span>Create Tournament</span>
          </Link>
        </div>

        <nav class="flex-grow px-4 py-4 space-y-1 overflow-y-auto">
          <Link
            href="/organizer/dashboard"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors border',
              isCurrent('/organizer/dashboard')
                ? 'bg-elevated text-zinc-100 border-line'
                : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
            ]"
          >
            <i class="bi bi-speedometer2 text-base"></i>
            <span>Dashboard</span>
          </Link>

          <Link
            href="/organizer/tournaments"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors border',
              isCurrent('/organizer/tournaments')
                ? 'bg-elevated text-zinc-100 border-line'
                : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
            ]"
          >
            <i class="bi bi-trophy text-base"></i>
            <span>My Tournaments</span>
          </Link>

          <Link
            href="/organizer/scrims"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors border',
              isCurrent('/organizer/scrims')
                ? 'bg-elevated text-zinc-100 border-line'
                : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
            ]"
          >
            <i class="bi bi-controller text-base"></i>
            <span>Scrims</span>
          </Link>

          <Link
            href="/organizer/participation-requests"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors border',
              isCurrent('/organizer/participation-requests')
                ? 'bg-elevated text-zinc-100 border-line'
                : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
            ]"
          >
            <div class="flex items-center gap-3">
              <i class="bi bi-inbox text-base"></i>
              <span>Requests</span>
            </div>
            <span
              v-if="pendingRequestsCount > 0"
              class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-amber-500/20 border border-amber-500/30 text-amber-300"
            >
              {{ pendingRequestsCount }}
            </span>
          </Link>

          <Link
            href="/organizer/organization"
            @click="mobileNavOpen = false"
            :class="isCurrent('/organizer/organization')
              ? 'bg-accent/15 text-blue-400 border border-blue-500/20'
              : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60'"
            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors"
          >
            <i class="bi bi-building text-base"></i>
            <span>Organisation Info</span>
          </Link>

          <Link
            href="/organizer/my-plan"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors cursor-pointer border',
              isCurrent('/organizer/my-plan')
                ? 'bg-elevated text-zinc-100 border-line'
                : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 border-transparent'
            ]"
          >
            <div class="flex items-center gap-3">
              <i class="bi bi-gem text-base"></i>
              <span>My Plan</span>
            </div>
            <span
              v-if="organizerPlan && !organizerPlan.is_paid"
              class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-accent/20 border border-accent/30 text-accent"
            >
              Free
            </span>
            <span
              v-else-if="organizerPlan && organizerPlan.is_paid"
              class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-500/30 text-emerald-300"
            >
              Pro
            </span>
          </Link>
        </nav>

        <div class="p-4 border-t border-line flex items-center justify-between gap-2">
          <Link
            href="/organizer/profile"
            @click="mobileNavOpen = false"
            :class="[
              'flex items-center gap-2.5 overflow-hidden flex-grow p-1.5 -m-1.5 rounded-xl transition-colors border',
              isCurrent('/organizer/profile')
                ? 'bg-elevated border-line'
                : 'border-transparent hover:bg-elevated/70'
            ]"
            title="Edit Profile"
          >
            <div class="w-9 h-9 rounded-xl bg-elevated border border-line overflow-hidden flex items-center justify-center font-bold text-zinc-200 uppercase text-xs flex-shrink-0">
              <img v-if="userAvatar" :src="userAvatar" :alt="userName" class="w-full h-full object-cover" />
              <span v-else>{{ userInitials }}</span>
            </div>
            <div class="overflow-hidden min-w-0">
              <p class="text-xs font-semibold text-zinc-200 truncate">{{ userName }}</p>
              <p class="text-[11px] text-zinc-500 truncate">{{ organizationName || 'Organizer Portal' }}</p>
            </div>
          </Link>

          <Link
            href="/logout"
            method="post"
            as="button"
            class="p-2 text-zinc-400 hover:text-red-400 hover:bg-elevated border border-transparent hover:border-line rounded-xl transition-colors cursor-pointer"
            title="Logout"
          >
            <i class="bi bi-box-arrow-right text-base"></i>
          </Link>
        </div>
      </aside>
    </div>

    <!-- Main Content Area -->
    <div class="flex-grow flex flex-col min-w-0 lg:overflow-hidden">
      <!-- Top header bar -->
      <header class="h-16 border-b border-line bg-surface flex items-center justify-between gap-3 px-4 sm:px-5 lg:px-6 sticky top-0 z-10">
        <div class="flex items-center gap-3 min-w-0">
          <button
            type="button"
            @click="mobileNavOpen = true"
            class="lg:hidden p-2 rounded-xl bg-elevated border border-line text-zinc-300 hover:text-white flex-shrink-0 cursor-pointer"
            aria-label="Open navigation"
          >
            <i class="bi bi-list text-lg leading-none"></i>
          </button>

          <h1 class="font-display font-semibold text-sm sm:text-base text-zinc-100 truncate tracking-tight">
            <slot name="title">Overview</slot>
          </h1>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
          <div class="hidden sm:flex bg-elevated border border-line rounded-xl px-3 py-1.5 items-center gap-2 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span class="text-zinc-400 font-medium">Online</span>
          </div>

          <button
            type="button"
            @click="toggleTheme"
            class="inline-flex items-center justify-center gap-1.5 h-8 sm:h-[34px] px-2.5 sm:px-3 rounded-xl tx-panel tx-panel-hover tx-ink text-xs font-semibold transition-all cursor-pointer"
            :aria-label="`Switch to ${theme === 'dark' ? 'Light' : 'Dark'} mode`"
            :title="`Switch to ${theme === 'dark' ? 'Light' : 'Dark'} mode`"
          >
            <i :class="['bi text-sm', theme === 'dark' ? 'bi-sun-fill text-amber-400' : 'bi-moon-stars-fill text-blue-600']"></i>
            <span class="hidden md:inline">{{ theme === 'dark' ? 'Light' : 'Dark' }}</span>
          </button>

          <button
            type="button"
            @click="launchSpotlightTour"
            class="inline-flex items-center gap-1.5 bg-accent/15 hover:bg-accent/25 border border-accent/35 text-accent px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer"
            title="Start Interactive Step-by-Step Tour"
          >
            <i class="bi bi-stars"></i>
            <span class="hidden sm:inline">Tour Guide</span>
            <span class="sm:hidden">Tour</span>
          </button>

          <Link
            href="/organizer/tournaments/create"
            class="inline-flex items-center gap-1.5 bg-elevated hover:bg-line/70 border border-line text-zinc-200 px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors"
          >
            <i class="bi bi-plus-lg"></i>
            <span class="hidden sm:inline">New Tournament</span>
            <span class="sm:hidden">New</span>
          </Link>
        </div>
      </header>

      <!-- Main Body -->
      <main class="flex-grow min-w-0 overflow-y-auto px-4 sm:px-5 lg:px-6 py-4 sm:py-5 relative">
        <slot />
      </main>
    </div>

    <OrganizerSpotlightTour />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import OrganizerSpotlightTour from '../Components/Organizer/OrganizerSpotlightTour.vue';
import { useOrganizerTour } from '../Composables/useOrganizerTour';
import { usePortalTheme } from '../Composables/usePortalTheme';

const { theme, toggleTheme } = usePortalTheme();

const page = usePage();
const mobileNavOpen = ref(false);
const { startTour } = useOrganizerTour();

const launchSpotlightTour = () => {
  const cleanPath = page.url.split('?')[0];
  const isSupported = cleanPath === '/organizer/dashboard'
    || cleanPath === '/organizer/tournaments/create'
    || cleanPath === '/organizer/tournaments'
    || /^\/organizer\/tournaments\/\d+$/.test(cleanPath);

  if (!isSupported) {
    startTour('dashboard', { enableAutoPlay: false });
    router.visit('/organizer/dashboard');
    return;
  }

  startTour(null, { enableAutoPlay: false });
};

const userName = computed(() => page.props.auth?.user?.name || 'Organizer');
const userAvatar = computed(() => page.props.auth?.user?.avatar || '/images/avatars/avatar-01.jpg');
const organizationName = computed(() => page.props.auth?.user?.organization_name || '');
const pendingRequestsCount = computed(() => Number(page.props.auth?.user?.pending_participation_requests_count || 0));
const organizerPlan = computed(() => page.props.auth?.user?.organizer_plan || null);

const userInitials = computed(() => {
  const name = userName.value;
  if (!name) return 'O';
  const parts = name.split(' ');
  if (parts.length > 1) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
});

const isCurrent = (path) => {
  if (path === '/organizer/dashboard') {
    return page.url === '/organizer/dashboard';
  }
  return page.url.startsWith(path);
};

const dismissed = ref(false);
let flashTimer = null;

const clearFlashTimer = () => {
  if (flashTimer !== null) {
    window.clearTimeout(flashTimer);
    flashTimer = null;
  }
};

const scheduleSuccessAutoDismiss = () => {
  clearFlashTimer();
  if (page.props.flash?.success && !page.props.flash?.error) {
    flashTimer = window.setTimeout(() => {
      dismissed.value = true;
      flashTimer = null;
    }, 4000);
  }
};

const flashSuccess = computed(() => (!dismissed.value ? page.props.flash?.success : null));
const flashError = computed(() => (!dismissed.value ? page.props.flash?.error : null));
const showUpgradeOnError = computed(() => {
  if (!flashError.value) return false;
  if (page.props.flash?.upgrade_required) return true;
  const msg = String(flashError.value).toLowerCase();
  return msg.includes('upgrade') || msg.includes('pro organizer') || msg.includes('esports suite') || msg.includes('plan allows');
});

watch(() => page.props.flash, () => {
  dismissed.value = false;
  scheduleSuccessAutoDismiss();
}, { immediate: true, deep: true });

watch(() => page.url, () => {
  mobileNavOpen.value = false;
});

const dismissFlash = () => {
  clearFlashTimer();
  dismissed.value = true;
};

onBeforeUnmount(clearFlashTimer);
</script>
