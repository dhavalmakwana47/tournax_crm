<template>
  <Head title="Player Dashboard" />

  <PlayerLayout>
    <template #title>Player Command Center</template>
    <template #subtitle>Track your match schedule, lobby slots, squad rosters, and tournament standings.</template>

    <template #actions>
      <Link
        href="/tournaments"
        class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
      >
        <i class="bi bi-search text-xs"></i>Find Tournaments
      </Link>
    </template>

    <div class="space-y-8">
      <!-- Real Player-Scoped KPI Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div
          v-for="card in kpiCards"
          :key="card.label"
          class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 hover:border-slate-700/60 transition-all group relative overflow-hidden"
        >
          <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-cyan-500/5 rounded-full blur-xl transition-all group-hover:bg-cyan-500/10"></div>

          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ card.label }}</span>
            <div :class="['w-8 h-8 rounded-lg flex items-center justify-center text-sm', card.iconBg, card.iconColor]">
              <i :class="card.icon"></i>
            </div>
          </div>

          <div class="text-2xl font-black text-white mb-0.5 tabular-nums">{{ card.value }}</div>
          <span :class="['text-[11px] font-semibold tracking-wide', card.tagColor]">{{ card.tag }}</span>
        </div>
      </div>

      <!-- Main Body Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
        <!-- Left 2 Cols: Next Match & Joined Tournaments -->
        <div class="lg:col-span-2 space-y-6 lg:space-y-8">
          <!-- Next Scheduled / Live Match Card -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
              <h3 class="text-md font-bold text-white flex items-center gap-2">
                <span
                  :class="[
                    'w-2.5 h-2.5 rounded-full animate-pulse',
                    nextMatch?.status === 'live' ? 'bg-emerald-400' : 'bg-cyan-500'
                  ]"
                ></span>
                {{ nextMatch?.status === 'live' ? 'Live Match Active' : 'Next Scheduled Match' }}
              </h3>

              <span
                v-if="nextMatch"
                :class="[
                  'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-widest border',
                  nextMatch.status === 'live'
                    ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400'
                    : 'bg-cyan-950/60 border-cyan-500/20 text-cyan-400'
                ]"
              >
                <i :class="nextMatch.status === 'live' ? 'bi bi-broadcast' : 'bi bi-clock-fill'"></i>
                {{ nextMatch.relativeTime || nextMatch.scheduledLabel }}
              </span>
            </div>

            <div v-if="nextMatch" class="bg-slate-950/80 border border-slate-800 rounded-xl p-4 sm:p-5 space-y-5">
              <!-- Context Header -->
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                  <div class="text-[11px] text-cyan-400 font-bold uppercase tracking-wider">
                    {{ nextMatch.tournament?.name || (nextMatch.isScrim ? 'Scrim Match' : 'Tournament Match') }}
                    <span v-if="nextMatch.tournament?.game" class="text-slate-500"> &middot; {{ nextMatch.tournament.game }}</span>
                    <span v-if="nextMatch.isScrim || nextMatch.tournament?.type === 'scrim'" class="ml-1 text-[9px] text-amber-300">SCRIM</span>
                  </div>
                  <h4 class="text-base sm:text-lg font-extrabold text-white mt-0.5">
                    {{ nextMatch.name }}
                  </h4>
                  <p class="text-xs text-slate-400 mt-0.5">
                    {{ [nextMatch.stageName, nextMatch.roundName].filter(Boolean).join(' · ') || 'Match Schedule' }}
                  </p>
                </div>

                <div class="inline-flex items-center gap-2 bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 self-start">
                  <div class="w-8 h-8 rounded-lg bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-xs font-black text-cyan-400 uppercase">
                    {{ (nextMatch.teamShortName || nextMatch.teamName || 'TM').slice(0, 3) }}
                  </div>
                  <div>
                    <p class="text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Playing As</p>
                    <p class="text-xs font-bold text-white">{{ nextMatch.teamName || 'Assigned Squad' }}</p>
                  </div>
                </div>
              </div>

              <!-- Match Details Grid -->
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-slate-900/70 border border-slate-800/80 rounded-xl p-3">
                  <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lobby Group</p>
                  <p class="text-xs sm:text-sm font-bold text-white mt-1 truncate">
                    {{ nextMatch.lobbyGroup || 'Main Lobby' }}
                  </p>
                </div>

                <div class="bg-slate-900/70 border border-slate-800/80 rounded-xl p-3">
                  <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Assigned Slot</p>
                  <p class="text-xs sm:text-sm font-bold text-cyan-400 mt-1">
                    {{ nextMatch.assignedSlot !== null ? `Slot #${nextMatch.assignedSlot}` : 'TBD' }}
                    <span v-if="nextMatch.assignedLane" class="text-slate-400 font-medium text-[11px]"> ({{ nextMatch.assignedLane }})</span>
                  </p>
                </div>

                <div class="bg-slate-900/70 border border-slate-800/80 rounded-xl p-3">
                  <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Map</p>
                  <p class="text-xs sm:text-sm font-bold text-white mt-1 truncate">
                    {{ nextMatch.map || 'TBD' }}
                  </p>
                </div>

                <div class="bg-slate-900/70 border border-slate-800/80 rounded-xl p-3">
                  <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Scheduled Time</p>
                  <p class="text-xs sm:text-sm font-bold text-white mt-1">
                    {{ nextMatch.scheduledLabel }}
                  </p>
                </div>
              </div>

              <!-- Footer Action -->
              <div class="pt-4 border-t border-slate-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <span class="text-slate-400">
                  <i class="bi bi-people-fill mr-1.5 text-cyan-500"></i>
                  {{ nextMatch.teamsCount }} Squads Assigned in Lobby
                </span>

                <Link
                  v-if="nextMatch.tournament?.url"
                  :href="nextMatch.tournament.url"
                  class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 font-bold px-4 py-2 rounded-lg transition-all inline-flex items-center justify-center gap-1.5"
                >
                  Open Tournament Page <i class="bi bi-arrow-right"></i>
                </Link>
              </div>

              <!-- Secure Room Vault & Check-In -->
              <MatchRoomVault
                :room-access="nextMatch.roomAccess"
                :tournament-id="nextMatch.tournament?.id ?? null"
                :team-id="nextMatch.teamId ?? null"
                :is-completed="nextMatch.status === 'completed'"
              />
            </div>

            <!-- Empty Next Match State -->
            <div v-else class="bg-slate-950/60 border border-dashed border-slate-800 rounded-xl p-6 text-center">
              <div class="w-11 h-11 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3 text-lg">
                <i class="bi bi-calendar2-x"></i>
              </div>
              <h4 class="text-sm font-bold text-white">No Upcoming Matches Scheduled</h4>
              <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">
                Once an organizer assigns your squad to a match lobby, your lobby group, slot number, map, and start time will appear here.
              </p>
              <Link
                href="/tournaments"
                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-cyan-400 transition-colors"
              >
                <i class="bi bi-compass"></i> Explore Open Tournaments
              </Link>
            </div>
          </div>

          <!-- Joined Tournaments & Standings -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
              <h3 class="text-md font-bold text-white">Joined Tournaments</h3>
              <div class="flex items-center gap-2">
                <button
                  v-if="focusedTid"
                  type="button"
                  @click="clearFocusedTournament"
                  class="px-2.5 py-1 rounded-lg bg-cyan-950/50 hover:bg-cyan-950/80 border border-cyan-500/35 text-[11px] font-bold text-cyan-300 cursor-pointer"
                >
                  Showing Filtered · Show All
                </button>
                <span class="text-[11px] text-slate-400 font-semibold">{{ visibleJoinedTournaments.length }} Active / Past</span>
              </div>
            </div>

            <div v-if="visibleJoinedTournaments.length > 0" class="space-y-3">
              <div
                v-for="item in visibleJoinedTournaments"
                :key="`${item.id}-${item.teamId}`"
                class="p-4 bg-slate-950/50 border border-slate-800 hover:border-slate-700 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors"
              >
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span
                      :class="[
                        'text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-md border',
                        tournamentStatusClass(item.status)
                      ]"
                    >
                      {{ item.statusLabel }}
                    </span>
                    <span v-if="item.game" class="text-[11px] font-semibold text-slate-400">{{ item.game }}</span>
                    <span v-if="item.mode" class="text-[10px] text-slate-500 uppercase">&middot; {{ item.mode }}</span>
                  </div>

                  <Link :href="item.url" class="text-sm font-bold text-white hover:text-cyan-400 transition-colors block truncate">
                    {{ item.name }}
                  </Link>
                  <p class="text-xs text-slate-400 mt-0.5">
                    Squad: <span class="text-slate-200 font-semibold">{{ item.teamName }}</span>
                    <span v-if="item.startDate"> &middot; Starts {{ item.startDate }}</span>
                  </p>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-900">
                  <div class="text-left sm:text-right">
                    <template v-if="item.standing">
                      <p class="text-sm font-black text-cyan-400 tabular-nums">#{{ item.standing.rank }} Standing</p>
                      <p class="text-[11px] text-slate-400 tabular-nums">
                        {{ item.standing.points }} pts &middot; {{ item.standing.kills }} kills
                      </p>
                    </template>
                    <template v-else>
                      <p class="text-xs font-bold text-slate-300 capitalize">{{ item.entryStatus.replace('_', ' ') }}</p>
                      <p class="text-[11px] text-slate-500">Standings pending</p>
                    </template>
                  </div>

                  <button
                    v-if="item.canCheckIn"
                    type="button"
                    @click="checkInTournament(item)"
                    :disabled="checkingInTournamentId === item.id"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-extrabold text-slate-950 bg-amber-400 hover:bg-amber-300 disabled:opacity-50 rounded-lg transition-colors cursor-pointer"
                  >
                    <i class="bi bi-check2-circle"></i>
                    <span>{{ checkingInTournamentId === item.id ? 'Checking In...' : 'Check In' }}</span>
                  </button>

                  <span
                    v-else-if="item.isCheckedIn"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-bold text-emerald-300 bg-emerald-500/10 border border-emerald-500/25 rounded-lg"
                  >
                    <i class="bi bi-patch-check-fill"></i> Checked In
                  </span>

                  <Link
                    :href="item.url"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold text-slate-200 hover:text-white bg-slate-900 hover:bg-slate-800 border border-slate-700 rounded-lg transition-colors"
                  >
                    Standings <i class="bi bi-chevron-right text-[10px]"></i>
                  </Link>
                </div>
              </div>
            </div>

            <div v-else class="bg-slate-950/60 border border-dashed border-slate-800 rounded-xl p-6 text-center">
              <p class="text-sm font-bold text-white">No Joined Tournaments Yet</p>
              <p class="text-xs text-slate-400 mt-1">
                Submit a team entry on any public tournament page or ask your squad captain to add your Player UID to the team roster.
              </p>
            </div>
          </div>
        </div>

        <!-- Right 1 Col: Squad Roster & Applications -->
        <div class="space-y-6">
          <!-- Real Squad Roster Card -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
              <h3 class="text-md font-bold text-white truncate">
                {{ activeSquad ? `${activeSquad.name} Roster` : 'My Squad Roster' }}
              </h3>
              <Link href="/player/squads" class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1 shrink-0">
                Manage <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>

            <!-- Squad Switcher if player belongs to multiple teams -->
            <div v-if="squads.length > 1" class="flex flex-wrap gap-1.5 mb-4">
              <button
                v-for="(squad, idx) in squads"
                :key="squad.id"
                type="button"
                @click="selectedSquadIdx = idx"
                :class="[
                  'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer',
                  selectedSquadIdx === idx
                    ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                    : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'
                ]"
              >
                {{ squad.shortName || squad.name }}
              </button>
            </div>

            <div v-if="activeSquad" class="space-y-2.5">
              <div
                v-for="member in activeSquad.members"
                :key="member.id"
                class="flex items-center justify-between gap-2 p-2.5 bg-slate-950/40 border border-slate-800/60 rounded-xl"
              >
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 text-xs font-bold uppercase shrink-0">
                    {{ member.name.slice(0, 2) }}
                  </div>
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-200 truncate">
                      {{ member.name }}
                      <span v-if="member.isCurrentUser" class="ml-1 text-[10px] text-cyan-400 font-semibold">(You)</span>
                    </p>
                    <p class="text-[10px] text-slate-500 truncate">
                      {{ member.gameUid ? `UID: ${member.gameUid}` : 'UID not set' }}
                    </p>
                  </div>
                </div>

                <span
                  :class="[
                    'text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded shrink-0',
                    member.role === 'igl' || member.role === 'captain'
                      ? 'bg-amber-500/10 border border-amber-500/20 text-amber-400'
                      : 'bg-slate-800/60 border border-slate-700 text-slate-400'
                  ]"
                >
                  {{ member.role }}
                </span>
              </div>
            </div>

            <div v-else class="bg-slate-950/60 border border-dashed border-slate-800 rounded-xl p-5 text-center">
              <p class="text-xs font-bold text-white">No Squad Linked</p>
              <p class="text-[11px] text-slate-400 mt-1">
                Join or register a squad for an upcoming tournament to see teammates and lobby assignments here.
              </p>
            </div>
          </div>

          <!-- Participation Requests Card -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
              <h3 class="text-sm font-bold text-white">Participation Applications</h3>
              <Link href="/player/requests" class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1">
                View All <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>

            <div v-if="recentApplications.length > 0" class="space-y-3">
              <div
                v-for="app in recentApplications"
                :key="app.id"
                class="p-3 bg-slate-950/50 border border-slate-800/70 rounded-xl space-y-2"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[10px] font-mono text-cyan-300 bg-cyan-950/40 border border-cyan-500/20 px-1.5 py-0.5 rounded">{{ app.referenceCode }}</span>
                  <span :class="['text-[10px] font-extrabold uppercase px-2 py-0.5 rounded border', applicationStatusClass(app.status)]">
                    {{ app.statusLabel || app.status }}
                  </span>
                </div>

                <Link
                  v-if="app.tournament?.url"
                  :href="app.tournament.url"
                  class="text-xs font-bold text-white hover:text-cyan-400 block truncate"
                >
                  {{ app.tournament.name }}
                </Link>
                <p class="text-[11px] text-slate-400">
                  Team: <span class="text-slate-200 font-semibold">{{ app.teamName }}</span>
                  <span v-if="app.playerCount"> &middot; {{ app.playerCount }} players</span>
                  <span v-if="app.createdAt"> &middot; {{ app.createdAt }}</span>
                </p>
                <p v-if="app.status === 'rejected' && app.rejectionReason" class="text-[11px] text-rose-400">
                  Reason: {{ app.rejectionReason }}
                </p>
                <Link
                  v-if="app.resubmitUrl"
                  :href="app.resubmitUrl"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-[11px] font-bold text-rose-300 transition-colors"
                >
                  <i class="bi bi-arrow-repeat"></i> Re-submit Application
                </Link>
              </div>
            </div>

            <p v-else class="text-xs text-slate-400">
              No participation applications submitted yet. Visit any public tournament to apply with your squad.
            </p>
          </div>

          <!-- Recent Scrim Bookings -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
              <h3 class="text-sm font-bold text-white">Scrim Bookings</h3>
              <Link href="/player/scrims" class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1">
                View All <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>

            <div v-if="recentScrimBookings.length > 0" class="space-y-3">
              <Link
                v-for="row in recentScrimBookings"
                :key="row.id"
                :href="row.url"
                class="block p-3 bg-slate-950/50 border border-slate-800/70 hover:border-slate-700 rounded-xl space-y-2 transition-colors"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[10px] font-mono text-cyan-300 bg-cyan-950/40 border border-cyan-500/20 px-1.5 py-0.5 rounded">
                    {{ row.referenceCode || 'SX' }}
                  </span>
                  <span :class="['text-[10px] font-extrabold uppercase px-2 py-0.5 rounded border', applicationStatusClass(row.status)]">
                    {{ row.statusLabel || row.status }}
                  </span>
                </div>
                <p class="text-xs font-bold text-white truncate">{{ row.seriesName }}</p>
                <p class="text-[11px] text-slate-400">
                  {{ row.teamName }}
                  <span v-if="row.sessionDate"> · {{ row.sessionDate }}</span>
                  <span v-if="row.slotLabel"> · {{ row.slotLabel }}</span>
                </p>
              </Link>
            </div>

            <p v-else class="text-xs text-slate-400">
              No scrim bookings yet. Open Scrims to book a daily slot for your squad.
            </p>
          </div>

          <!-- My Gaming Identity (IGN / UID / Role for Autofill) -->
          <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-5 sm:p-6 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
              <h4 class="font-extrabold text-white text-xs uppercase tracking-wider flex items-center gap-1.5">
                <i class="bi bi-controller text-cyan-400"></i>
                <span>My Gaming Identity</span>
              </h4>
              <Link href="/player/profile#game-profiles" class="text-[11px] font-bold text-cyan-400 hover:text-cyan-300">
                {{ gameProfiles.length > 0 ? 'Edit' : 'Add' }} <i class="bi bi-arrow-right text-[10px]"></i>
              </Link>
            </div>

            <div v-if="gameProfiles.length > 0" class="space-y-2">
              <div
                v-for="gp in gameProfiles"
                :key="gp.id"
                class="p-3 rounded-xl bg-slate-950/70 border border-slate-800/80 flex items-center justify-between gap-2"
              >
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="text-[10px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
                      {{ gp.game_name }}
                    </span>
                    <span v-if="gp.preferred_role" class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                      {{ gp.preferred_role }}
                    </span>
                  </div>
                  <p class="text-xs font-bold text-white truncate mt-1">{{ gp.in_game_name }}</p>
                  <p class="text-[10px] font-mono text-slate-400 truncate">UID: {{ gp.game_uid }}</p>
                </div>
              </div>
              <p class="text-[10px] text-slate-500 leading-relaxed">
                Auto-fills your IGN, Game UID &amp; Role when joining tournaments or building squad presets.
              </p>
            </div>

            <div v-else class="space-y-3">
              <p class="text-[11px] text-slate-400 leading-relaxed">
                Save your own <strong class="text-slate-200">In-Game Name (IGN)</strong>, <strong class="text-slate-200">Game UID</strong>, and <strong class="text-slate-200">In-Game Role</strong> once to autofill squad presets and tournament entries automatically.
              </p>
              <Link
                href="/player/profile#game-profiles"
                class="w-full py-2.5 px-3 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/35 text-xs font-bold text-cyan-300 inline-flex items-center justify-center gap-1.5 transition-colors"
              >
                <i class="bi bi-person-badge"></i>
                <span>Set Up IGN, UID &amp; Role</span>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import MatchRoomVault from '../../Components/Player/MatchRoomVault.vue';

const props = defineProps({
  dashboard: {
    type: Object,
    default: () => ({
      kpis: {
        activeTournaments: 0,
        matchesPlayed: 0,
        totalKills: 0,
        totalDamage: 0,
        avgFinish: null,
        pendingApplications: 0,
        approvedApplications: 0,
      },
      nextMatch: null,
      joinedTournaments: [],
      squads: [],
      recentApplications: [],
      recentScrimBookings: [],
      gameProfiles: [],
    }),
  },
  focusedTournamentId: {
    type: Number,
    default: null,
  },
});

const selectedSquadIdx = ref(0);
const checkingInTournamentId = ref(null);
const focusedTid = ref(props.focusedTournamentId || null);

watch(
  () => props.focusedTournamentId,
  (next) => {
    focusedTid.value = next || null;
  },
);

function clearFocusedTournament() {
  focusedTid.value = null;
  if (typeof window !== 'undefined' && window.history?.replaceState) {
    window.history.replaceState({}, '', '/player/dashboard');
  }
}

function checkInTournament(item) {
  if (!item?.id || !item?.teamId || checkingInTournamentId.value) return;
  checkingInTournamentId.value = item.id;
  router.post(
    '/player/tournaments/check-in',
    { tournament_id: item.id, team_id: item.teamId },
    {
      preserveScroll: true,
      onFinish: () => {
        checkingInTournamentId.value = null;
      },
    },
  );
}

const kpis = computed(() => props.dashboard?.kpis ?? {});
const nextMatch = computed(() => props.dashboard?.nextMatch ?? null);
const joinedTournaments = computed(() => props.dashboard?.joinedTournaments ?? []);
const visibleJoinedTournaments = computed(() => {
  if (!focusedTid.value) return joinedTournaments.value;
  return joinedTournaments.value.filter((item) => item.id === focusedTid.value);
});
const squads = computed(() => props.dashboard?.squads ?? []);
const recentApplications = computed(() => props.dashboard?.recentApplications ?? []);
const recentScrimBookings = computed(() => props.dashboard?.recentScrimBookings ?? []);
const gameProfiles = computed(() => props.dashboard?.gameProfiles ?? []);

const activeSquad = computed(() => squads.value[selectedSquadIdx.value] ?? squads.value[0] ?? null);

const kpiCards = computed(() => [
  {
    label: 'Active Tournaments',
    value: String(kpis.value.activeTournaments ?? 0),
    tag: 'Published & Live Events',
    tagColor: 'text-cyan-400',
    icon: 'bi bi-trophy',
    iconBg: 'bg-cyan-950/50',
    iconColor: 'text-cyan-400',
  },
  {
    label: 'Matches Played',
    value: String(kpis.value.matchesPlayed ?? 0),
    tag: 'Verified Match Results',
    tagColor: 'text-blue-400',
    icon: 'bi bi-controller',
    iconBg: 'bg-blue-950/50',
    iconColor: 'text-blue-400',
  },
  {
    label: 'Total Kills',
    value: String(kpis.value.totalKills ?? 0),
    tag: kpis.value.avgFinish !== null && kpis.value.avgFinish !== undefined
      ? `Avg Finish: #${kpis.value.avgFinish}`
      : 'Avg Finish: N/A',
    tagColor: 'text-emerald-400',
    icon: 'bi bi-crosshair',
    iconBg: 'bg-emerald-950/50',
    iconColor: 'text-emerald-400',
  },
  {
    label: 'Pending Applications',
    value: String(kpis.value.pendingApplications ?? 0),
    tag: `${kpis.value.approvedApplications ?? 0} Approved Entries`,
    tagColor: 'text-amber-400',
    icon: 'bi bi-hourglass-split',
    iconBg: 'bg-amber-950/50',
    iconColor: 'text-amber-400',
  },
]);

function tournamentStatusClass(status) {
  if (status === 'live') {
    return 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400';
  }
  if (status === 'published') {
    return 'bg-cyan-500/10 border-cyan-500/30 text-cyan-400';
  }
  return 'bg-slate-800/80 border-slate-700 text-slate-400';
}

function applicationStatusClass(status) {
  if (status === 'approved' || status === 'confirmed') {
    return 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400';
  }
  if (status === 'rejected' || status === 'cancelled') {
    return 'bg-rose-500/10 border-rose-500/30 text-rose-400';
  }
  if (status === 'waitlisted') {
    return 'bg-sky-500/10 border-sky-500/30 text-sky-400';
  }
  return 'bg-amber-500/10 border-amber-500/30 text-amber-400';
}
</script>
