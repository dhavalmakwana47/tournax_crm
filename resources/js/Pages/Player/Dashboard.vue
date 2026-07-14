<template>
  <PlayerLayout>
    <template #title>Player Command Center</template>
    <template #subtitle>Manage your teams, view match times, and check your ranking.</template>
    
    <template #actions>
      <button class="bg-cyan-500 hover:bg-cyan-600 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all cursor-pointer shadow-lg shadow-cyan-500/10 flex items-center gap-1.5">
        <i class="bi bi-search text-xs"></i>Find Tournaments
      </button>
    </template>

    <div class="space-y-8">
      
      <!-- Stats Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="stat in stats" :key="stat.label" class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 hover:border-slate-700/60 transition-all group relative overflow-hidden">
          <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-cyan-500/5 rounded-full blur-xl transition-all group-hover:bg-cyan-500/10"></div>
          
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ stat.label }}</span>
            <div :class="['w-8 h-8 rounded-lg flex items-center justify-center text-sm', stat.iconBg, stat.iconColor]">
              <i :class="stat.icon"></i>
            </div>
          </div>
          <div class="text-2xl font-black text-white mb-0.5">{{ stat.value }}</div>
          <span class="text-[10px] text-cyan-400 font-semibold tracking-wider uppercase">{{ stat.tag }}</span>
        </div>
      </div>

      <!-- Main Body Grids (Upcoming match vs Squad details) -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left 2 Cols: Upcoming Match Schedule & Tournament Registrations -->
        <div class="lg:col-span-2 space-y-8">
          
          <!-- Upcoming Match -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6">
            <h3 class="text-md font-bold text-white mb-4 flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-cyan-500 animate-pulse"></span>
              Next Scheduled Match
            </h3>

            <div class="bg-slate-950/80 border border-slate-800 rounded-xl p-5 relative">
              <div class="absolute top-4 right-4 flex items-center gap-2 bg-cyan-950/50 border border-cyan-500/20 px-2 py-0.5 rounded text-[10px] text-cyan-400 font-bold uppercase tracking-widest">
                <i class="bi bi-clock-fill"></i> Starts in 2h 15m
              </div>

              <div class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider mb-3">BGMI Pro League &middot; Quarterfinals Match 4</div>

              <!-- VS Layout -->
              <div class="flex items-center justify-between gap-4 py-2">
                <div class="flex flex-col items-center flex-1 text-center">
                  <div class="w-12 h-12 bg-cyan-500/10 border border-cyan-500/20 rounded-xl flex items-center justify-center text-lg text-cyan-400 font-extrabold uppercase">
                    MY
                  </div>
                  <span class="text-xs font-bold text-slate-200 mt-2">My Squad (StormX)</span>
                  <span class="text-[10px] text-slate-500">Rank #4</span>
                </div>

                <div class="text-slate-600 font-black text-lg italic uppercase">VS</div>

                <div class="flex flex-col items-center flex-1 text-center">
                  <div class="w-12 h-12 bg-rose-500/10 border border-rose-500/20 rounded-xl flex items-center justify-center text-lg text-rose-400 font-extrabold uppercase">
                    NO
                  </div>
                  <span class="text-xs font-bold text-slate-200 mt-2">NightOwls</span>
                  <span class="text-[10px] text-slate-500">Rank #2</span>
                </div>
              </div>

              <!-- Action button -->
              <div class="mt-4 pt-4 border-t border-slate-900 flex justify-between items-center text-xs">
                <span class="text-slate-400"><i class="bi bi-geo-alt-fill mr-1 text-cyan-500"></i>Erangel (Map 1)</span>
                <button class="bg-cyan-500 hover:bg-cyan-600 active:scale-95 text-slate-950 font-bold px-4 py-2 rounded-lg cursor-pointer transition-all">
                  Join lobby
                </button>
              </div>
            </div>
          </div>

          <!-- My Active Tournaments -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6">
            <h3 class="text-md font-bold text-white mb-4">Joined Tournaments</h3>
            
            <div class="space-y-4">
              <div v-for="t in myTournaments" :key="t.name" class="p-4 bg-slate-950/40 border border-slate-800 rounded-xl flex items-center justify-between">
                <div>
                  <h4 class="text-sm font-bold text-white">{{ t.name }}</h4>
                  <p class="text-xs text-slate-400">Next match: {{ t.nextMatch }} &middot; Status: <span class="text-cyan-400 font-semibold">{{ t.status }}</span></p>
                </div>
                <div class="flex items-center gap-3">
                  <div class="text-right">
                    <p class="text-xs font-bold text-slate-300">{{ t.rank }}</p>
                    <p class="text-[10px] text-slate-500">Standings</p>
                  </div>
                  <button class="p-2 text-slate-400 hover:text-white bg-slate-900 border border-slate-800 rounded-lg cursor-pointer">
                    <i class="bi bi-chevron-right text-xs"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- Right 1 Col: Team Roster overview -->
        <div class="space-y-6">
          
          <!-- Team Roster Card -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-md font-bold text-white">StormX Roster</h3>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">4 / 5 Players</span>
            </div>

            <div class="space-y-3">
              <div v-for="member in roster" :key="member.name" class="flex items-center justify-between p-2.5 bg-slate-950/20 border border-slate-800/60 rounded-xl">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-400 text-xs font-bold uppercase">
                    {{ member.name.slice(0,2) }}
                  </div>
                  <div>
                    <p class="text-xs font-bold text-slate-200">{{ member.name }}</p>
                    <p class="text-[10px] text-slate-500">{{ member.uid }}</p>
                  </div>
                </div>
                <span 
                  :class="[
                    'text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded',
                    member.role === 'captain' 
                      ? 'bg-amber-500/10 border border-amber-500/20 text-amber-400' 
                      : 'bg-slate-800/40 border border-slate-800 text-slate-400'
                  ]"
                >
                  {{ member.role }}
                </span>
              </div>
            </div>
          </div>

          <!-- Tournament Rules Checklist -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-6">
            <h4 class="font-extrabold text-white mb-2 text-xs uppercase tracking-wider">Fair Play Notice</h4>
            <p class="text-[11px] text-slate-400 leading-relaxed">Ensure you have updated your In-Game UID before starting a tournament round match. If they do not match, points may not sync automatically.</p>
          </div>

        </div>

      </div>

    </div>
  </PlayerLayout>
</template>

<script setup>
import PlayerLayout from '../../Layouts/PlayerLayout.vue';

const stats = [
  { label: 'Active Tournaments', value: '2', tag: 'Competing', icon: 'bi-trophy', iconBg: 'bg-cyan-950/40', iconColor: 'text-cyan-400' },
  { label: 'Matches Played', value: '24', tag: 'Total', icon: 'bi-controller', iconBg: 'bg-blue-950/40', iconColor: 'text-blue-400' },
  { label: 'Matches Won', value: '16', tag: '66% Winrate', icon: 'bi-check-circle', iconBg: 'bg-emerald-950/40', iconColor: 'text-emerald-400' },
  { label: 'Platform Rank', value: '#142', tag: 'Gold League', icon: 'bi-graph-up', iconBg: 'bg-purple-950/40', iconColor: 'text-purple-400' },
];

const myTournaments = [
  { name: 'BGMI Championship Series', nextMatch: 'Today @ 8:00 PM', status: 'Active', rank: '4th Place' },
  { name: 'Ultimate Showdown Season 3', nextMatch: 'Tomorrow @ 6:00 PM', status: 'Groups', rank: '12th Place' },
];

const roster = [
  { name: 'Player One', uid: 'UID#104928', role: 'captain' },
  { name: 'ShadowGamer', uid: 'UID#592837', role: 'player' },
  { name: 'RogueOne', uid: 'UID#302948', role: 'player' },
  { name: 'SubZero', uid: 'UID#948271', role: 'substitute' },
];
</script>
