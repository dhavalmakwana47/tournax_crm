<template>
  <div class="flex min-h-screen lg:h-screen bg-canvas text-zinc-200 font-sans overflow-x-hidden lg:overflow-hidden">
    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex w-64 bg-surface border-r border-line flex-col flex-shrink-0 z-20">
      <div class="h-16 flex items-center justify-between px-6 border-b border-line">
        <a href="/" class="text-xl font-bold tracking-tight text-zinc-100">
          Tourna<span class="text-accent">X</span>
        </a>
        <span class="text-[10px] uppercase font-semibold tracking-wider text-zinc-400 bg-elevated px-2 py-0.5 rounded-md border border-line">
          Organizer
        </span>
      </div>

      <div class="px-4 pt-4">
        <Link
          href="/organizer/tournaments/create"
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
          :class="isCurrent('/organizer/organization')
            ? 'bg-accent/15 text-blue-400 border border-blue-500/20'
            : 'text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60'"
          class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors"
        >
          <i class="bi bi-building text-base"></i>
          <span>Organisation Info</span>
        </Link>

        <Link
          href="/organizer/tournaments"
          class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 transition-colors cursor-pointer"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-people text-base"></i>
            <span>Squads & Rosters</span>
          </div>
          <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-elevated border border-line text-zinc-400">
            Manage
          </span>
        </Link>

        <a
          href="#"
          class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-zinc-500 hover:text-zinc-400 hover:bg-elevated/30 transition-colors cursor-pointer"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-wallet2 text-base"></i>
            <span>Earnings</span>
          </div>
          <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-elevated text-zinc-500">Soon</span>
        </a>
      </nav>

      <div class="p-4 border-t border-line flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 overflow-hidden">
          <div class="w-9 h-9 rounded-xl bg-elevated border border-line flex items-center justify-center font-bold text-zinc-200 uppercase text-xs flex-shrink-0">
            {{ userInitials }}
          </div>
          <div class="overflow-hidden">
            <p class="text-xs font-semibold text-zinc-200 truncate">{{ userName }}</p>
            <p class="text-[11px] text-zinc-500 truncate">{{ organizationName || 'Organizer Portal' }}</p>
          </div>
        </div>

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
          <a href="/" class="text-lg font-bold tracking-tight text-zinc-100">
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
            href="/organizer/tournaments"
            @click="mobileNavOpen = false"
            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-zinc-400 hover:text-zinc-100 hover:bg-elevated/60 transition-colors"
          >
            <div class="flex items-center gap-3">
              <i class="bi bi-people text-base"></i>
              <span>Squads & Rosters</span>
            </div>
            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-elevated border border-line text-zinc-400">
              Manage
            </span>
          </Link>

          <a
            href="#"
            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-zinc-500"
          >
            <div class="flex items-center gap-3">
              <i class="bi bi-wallet2 text-base"></i>
              <span>Earnings</span>
            </div>
            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-elevated text-zinc-500">Soon</span>
          </a>
        </nav>

        <div class="p-4 border-t border-line flex items-center justify-between gap-3">
          <div class="flex items-center gap-2.5 overflow-hidden">
            <div class="w-9 h-9 rounded-xl bg-elevated border border-line flex items-center justify-center font-bold text-zinc-200 uppercase text-xs flex-shrink-0">
              {{ userInitials }}
            </div>
            <div class="overflow-hidden">
              <p class="text-xs font-semibold text-zinc-200 truncate">{{ userName }}</p>
              <p class="text-[11px] text-zinc-500 truncate">{{ organizationName || 'Organizer Portal' }}</p>
            </div>
          </div>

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
      <header class="h-16 border-b border-line bg-surface flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 sticky top-0 z-10">
        <div class="flex items-center gap-3 min-w-0">
          <button
            type="button"
            @click="mobileNavOpen = true"
            class="lg:hidden p-2 rounded-xl bg-elevated border border-line text-zinc-300 hover:text-white flex-shrink-0 cursor-pointer"
            aria-label="Open navigation"
          >
            <i class="bi bi-list text-lg leading-none"></i>
          </button>

          <h1 class="font-semibold text-sm sm:text-base text-zinc-100 truncate">
            <slot name="title">Overview</slot>
          </h1>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
          <div class="hidden sm:flex bg-elevated border border-line rounded-xl px-3 py-1.5 items-center gap-2 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span class="text-zinc-400 font-medium">Online</span>
          </div>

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
      <main class="flex-grow min-w-0 overflow-y-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7 relative">
        <!-- Flash Alert -->
        <div
          v-if="flashSuccess"
          class="mb-5 p-3.5 rounded-xl bg-surface border border-emerald-500/30 text-emerald-300 text-xs flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-2.5 min-w-0">
            <i class="bi bi-check-circle-fill text-emerald-400 text-sm flex-shrink-0"></i>
            <span class="break-words">{{ flashSuccess }}</span>
          </div>
          <button @click="dismissFlash" class="text-zinc-400 hover:text-zinc-200 cursor-pointer flex-shrink-0">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div
          v-if="flashError"
          class="mb-5 p-3.5 rounded-xl bg-surface border border-red-500/30 text-red-300 text-xs flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-2.5 min-w-0">
            <i class="bi bi-exclamation-octagon-fill text-red-400 text-sm flex-shrink-0"></i>
            <span class="break-words">{{ flashError }}</span>
          </div>
          <button @click="dismissFlash" class="text-zinc-400 hover:text-zinc-200 cursor-pointer flex-shrink-0">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const mobileNavOpen = ref(false);

const userName = computed(() => page.props.auth?.user?.name || 'Organizer');
const organizationName = computed(() => page.props.auth?.user?.organization_name || '');
const pendingRequestsCount = computed(() => Number(page.props.auth?.user?.pending_participation_requests_count || 0));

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
const flashSuccess = computed(() => (!dismissed.value ? page.props.flash?.success : null));
const flashError = computed(() => (!dismissed.value ? page.props.flash?.error : null));

watch(() => page.props.flash, () => {
  dismissed.value = false;
});

watch(() => page.url, () => {
  mobileNavOpen.value = false;
});

const dismissFlash = () => {
  dismissed.value = true;
};
</script>
