<template>
  <div class="flex h-screen bg-slate-950 text-slate-100 font-sans overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col flex-shrink-0 z-20">
      <!-- Brand Logo -->
      <div class="h-16 flex items-center justify-between px-6 border-b border-slate-800">
        <a href="/" class="text-xl font-black tracking-wider text-white">
          Tourna<span class="text-orange-500">X</span>
        </a>
        <span class="text-[10px] uppercase font-bold tracking-wider text-orange-500 bg-orange-950/40 px-2 py-0.5 rounded-full border border-orange-500/20">
          Organizer
        </span>
      </div>

      <!-- Quick Action CTA -->
      <div class="px-4 pt-4">
        <Link 
          href="/organizer/tournaments/create"
          class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white shadow-lg shadow-orange-500/10 transition-all cursor-pointer border border-orange-400/20"
        >
          <i class="bi bi-plus-circle-fill text-sm"></i>
          <span>Create Tournament</span>
        </Link>
      </div>

      <!-- Nav Links -->
      <nav class="flex-grow px-4 py-4 space-y-1 overflow-y-auto">
        <Link 
          href="/organizer/dashboard" 
          :class="[
            'flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all cursor-pointer',
            isCurrent('/organizer/dashboard')
              ? 'bg-slate-800/80 text-orange-400 border border-orange-500/20 shadow-sm'
              : 'text-slate-400 hover:text-white hover:bg-slate-800/40 border border-transparent'
          ]"
        >
          <i class="bi bi-speedometer2 text-lg"></i>
          <span>Dashboard</span>
        </Link>
        
        <Link 
          href="/organizer/tournaments" 
          :class="[
            'flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all cursor-pointer',
            isCurrent('/organizer/tournaments')
              ? 'bg-slate-800/80 text-orange-400 border border-orange-500/20 shadow-sm'
              : 'text-slate-400 hover:text-white hover:bg-slate-800/40 border border-transparent'
          ]"
        >
          <i class="bi bi-trophy text-lg"></i>
          <span>My Tournaments</span>
        </Link>

        <Link 
          href="/organizer/tournaments" 
          class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-slate-400 hover:text-white hover:bg-slate-800/40 transition-all cursor-pointer"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-people text-lg"></i>
            <span>Squads & Rosters</span>
          </div>
          <span class="text-[9px] uppercase font-bold tracking-wider px-1.5 py-0.5 rounded bg-orange-500/10 border border-orange-500/20 text-orange-400">Manage</span>
        </Link>

        <a 
          href="#" 
          class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-slate-500 hover:text-slate-400 hover:bg-slate-800/20 transition-all cursor-pointer"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-wallet2 text-lg"></i>
            <span>Earnings</span>
          </div>
          <span class="text-[9px] uppercase font-bold tracking-wider px-1.5 py-0.5 rounded bg-slate-800 text-slate-400">Soon</span>
        </a>
      </nav>

      <!-- Bottom Profile / Logout -->
      <div class="p-4 border-t border-slate-800 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-hidden">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-orange-500 to-amber-600 flex items-center justify-center font-bold text-white uppercase text-sm shadow-md">
            {{ userInitials }}
          </div>
          <div class="overflow-hidden">
            <p class="text-xs font-bold text-slate-200 truncate">{{ userName }}</p>
            <p class="text-[10px] text-slate-500 truncate">Organizer Portal</p>
          </div>
        </div>
        
        <!-- Logout Link -->
        <Link 
          href="/logout" 
          method="post" 
          as="button" 
          class="p-2 text-slate-400 hover:text-red-400 hover:bg-red-950/20 border border-transparent hover:border-red-500/10 rounded-xl transition-all cursor-pointer"
          title="Logout"
        >
          <i class="bi bi-box-arrow-right text-lg"></i>
        </Link>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-grow flex flex-col min-w-0 overflow-hidden">
      <!-- Top header bar -->
      <header class="h-16 border-b border-slate-800/80 bg-slate-900/40 backdrop-blur-md flex items-center justify-between px-8 z-10">
        <div class="flex items-center gap-3">
          <h1 class="font-bold text-lg text-slate-100">
            <slot name="title">Overview</slot>
          </h1>
        </div>

        <div class="flex items-center gap-4">
          <div class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 flex items-center gap-2 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-slate-400 font-medium">Server Online</span>
          </div>

          <Link
            href="/organizer/tournaments/create"
            class="hidden sm:inline-flex items-center gap-1.5 bg-orange-500/10 hover:bg-orange-500/20 border border-orange-500/30 text-orange-400 px-3 py-1.5 rounded-xl text-xs font-bold transition-all"
          >
            <i class="bi bi-plus-lg"></i>
            <span>New Tournament</span>
          </Link>
        </div>
      </header>

      <!-- Main Body -->
      <main class="flex-grow overflow-y-auto px-8 py-8 relative">
        <!-- Flash Alert -->
        <div 
          v-if="flashSuccess" 
          class="mb-6 p-4 rounded-xl bg-emerald-950/60 border border-emerald-500/30 text-emerald-300 text-sm flex items-center justify-between shadow-lg shadow-emerald-950/20"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-check-circle-fill text-emerald-400 text-lg"></i>
            <span>{{ flashSuccess }}</span>
          </div>
          <button @click="dismissFlash" class="text-emerald-400/60 hover:text-emerald-300">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <div 
          v-if="flashError" 
          class="mb-6 p-4 rounded-xl bg-red-950/60 border border-red-500/30 text-red-300 text-sm flex items-center justify-between shadow-lg shadow-red-950/20"
        >
          <div class="flex items-center gap-3">
            <i class="bi bi-exclamation-octagon-fill text-red-400 text-lg"></i>
            <span>{{ flashError }}</span>
          </div>
          <button @click="dismissFlash" class="text-red-400/60 hover:text-red-300">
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

const userName = computed(() => page.props.auth?.user?.name || 'Organizer');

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

// Flash messages
const dismissed = ref(false);
const flashSuccess = computed(() => (!dismissed.value ? page.props.flash?.success : null));
const flashError = computed(() => (!dismissed.value ? page.props.flash?.error : null));

watch(() => page.props.flash, () => {
  dismissed.value = false;
});

const dismissFlash = () => {
  dismissed.value = true;
};
</script>
