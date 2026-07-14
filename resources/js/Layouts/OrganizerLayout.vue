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

      <!-- Nav Links -->
      <nav class="flex-grow px-4 py-6 space-y-1">
        <Link 
          href="/organizer/dashboard" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all cursor-pointer bg-slate-800/50 text-orange-400 border border-orange-500/10"
        >
          <i class="bi bi-speedometer2 text-lg"></i>
          <span>Dashboard</span>
        </Link>
        
        <Link 
          href="#" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold text-slate-400 hover:text-white hover:bg-slate-800/30 transition-all cursor-pointer"
        >
          <i class="bi bi-trophy text-lg"></i>
          <span>My Tournaments</span>
        </Link>

        <Link 
          href="#" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold text-slate-400 hover:text-white hover:bg-slate-800/30 transition-all cursor-pointer"
        >
          <i class="bi bi-people text-lg"></i>
          <span>Registered Teams</span>
        </Link>

        <Link 
          href="#" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold text-slate-400 hover:text-white hover:bg-slate-800/30 transition-all cursor-pointer"
        >
          <i class="bi bi-wallet2 text-lg"></i>
          <span>Earnings & Subscriptions</span>
        </Link>
      </nav>

      <!-- Bottom Profile / Logout -->
      <div class="p-4 border-t border-slate-800 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-hidden">
          <div class="w-9 h-9 rounded-xl bg-orange-500 flex items-center justify-center font-bold text-white uppercase text-sm">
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
        <h1 class="font-bold text-lg text-slate-200">
          <slot name="title">Overview</slot>
        </h1>
        <div class="flex items-center gap-4">
          <div class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-1.5 flex items-center gap-2 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-slate-400 font-medium">Server Online</span>
          </div>
        </div>
      </header>

      <!-- Main Body -->
      <main class="flex-grow overflow-y-auto px-8 py-8 relative">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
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
</script>
