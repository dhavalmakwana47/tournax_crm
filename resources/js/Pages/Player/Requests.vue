<template>
  <Head title="My Requests" />

  <PlayerLayout>
    <template #title>My Requests</template>
    <template #subtitle>
      Track tournament applications and scrim lobby bookings in one place.
    </template>

    <template #actions>
      <div class="flex flex-wrap items-center gap-2.5">
        <Link
          v-if="activeType === 'scrims'"
          href="/player/scrims"
          class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-joystick text-xs"></i>
          Book Lobbies
        </Link>
        <Link
          :href="activeType === 'scrims' ? '/tournaments?type=scrims' : '/tournaments'"
          class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
        >
          <i class="bi bi-search text-xs"></i>
          {{ activeType === 'scrims' ? 'Find Scrims' : 'Find Tournaments' }}
        </Link>
      </div>
    </template>

    <div class="space-y-4">
      <!-- Type switcher -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-2 flex flex-wrap gap-2">
        <button
          v-for="tab in typeTabs"
          :key="tab.key"
          type="button"
          class="flex-1 min-w-[10rem] px-4 py-2.5 rounded-xl text-xs font-bold border transition-all cursor-pointer inline-flex items-center justify-center gap-2"
          :class="activeType === tab.key
            ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
            : 'bg-slate-950/60 border-transparent text-slate-400 hover:text-white hover:border-slate-700'"
          @click="setType(tab.key)"
        >
          <i :class="tab.icon"></i>
          <span>{{ tab.label }}</span>
          <span
            class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold tabular-nums"
            :class="activeType === tab.key ? 'bg-cyan-500/20 text-cyan-200' : 'bg-slate-800 text-slate-400'"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Status + search -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="tab in statusTabs"
            :key="tab.key"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-all cursor-pointer inline-flex items-center gap-2"
            :class="activeStatus === tab.key
              ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
              : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white hover:border-slate-700'"
            @click="setStatus(tab.key)"
          >
            <span>{{ tab.label }}</span>
            <span
              class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold tabular-nums"
              :class="activeStatus === tab.key ? 'bg-cyan-500/20 text-cyan-200' : 'bg-slate-800 text-slate-400'"
            >
              {{ tab.count }}
            </span>
          </button>
        </div>

        <div class="relative w-full lg:w-72">
          <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
          <input
            v-model="searchQuery"
            type="search"
            :placeholder="activeType === 'scrims' ? 'Search SX code, team, series…' : 'Search TX code, team, tournament…'"
            class="w-full bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-xl pl-9 pr-4 py-2 text-xs text-slate-200 placeholder-slate-500"
            @keyup.enter="applySearch"
          />
        </div>
      </div>

      <!-- Tournament requests -->
      <template v-if="activeType === 'tournaments'">
        <div v-if="tournamentRequests.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <article
            v-for="req in tournamentRequests"
            :key="`t-${req.id}`"
            class="bg-slate-900/60 border border-slate-800/80 hover:border-slate-700/80 rounded-2xl p-4 sm:p-5 transition-colors flex flex-col justify-between gap-4"
          >
            <div class="space-y-3.5">
              <div class="flex items-start justify-between gap-3">
                <div class="space-y-1.5 min-w-0">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-500/40 text-[11px] font-mono font-bold text-cyan-300 cursor-pointer transition-colors"
                      title="Copy reference code"
                      @click="copyCode(req.referenceCode)"
                    >
                      <span>{{ req.referenceCode }}</span>
                      <i :class="copiedCode === req.referenceCode ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy text-slate-500 text-[10px]'"></i>
                    </button>
                    <span v-if="req.tournament?.game" class="text-[11px] font-semibold text-slate-400">{{ req.tournament.game }}</span>
                    <span v-if="req.tournament?.mode" class="text-[10px] text-slate-500 uppercase">· {{ req.tournament.mode }}</span>
                  </div>
                  <Link
                    v-if="req.tournament?.url"
                    :href="req.tournament.url"
                    class="text-base font-extrabold text-white hover:text-cyan-400 transition-colors leading-snug block"
                  >
                    {{ req.tournament.name }}
                  </Link>
                  <span v-else class="text-base font-extrabold text-white leading-snug">Tournament Unavailable</span>
                  <p class="text-xs text-slate-400">
                    Squad: <span class="text-white font-bold">{{ req.teamName }}</span>
                    <span v-if="req.shortName" class="ml-1 text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">{{ req.shortName }}</span>
                  </p>
                </div>
                <div class="flex flex-col items-end gap-1.5 shrink-0">
                  <span :class="['inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-lg border whitespace-nowrap', tournamentStatusBadge(req.status)]">
                    <i :class="tournamentStatusIcon(req.status)"></i>
                    {{ req.statusLabel }}
                  </span>
                  <span class="text-[10px] text-slate-500 whitespace-nowrap">
                    {{ req.reviewedAtHuman ? `Reviewed ${req.reviewedAtHuman}` : req.createdAt }}
                  </span>
                </div>
              </div>

              <div
                v-if="req.status === 'rejected'"
                class="bg-rose-950/30 border border-rose-500/30 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
              >
                <div class="space-y-0.5 min-w-0">
                  <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-400">Organizer Feedback</p>
                  <p class="text-xs text-rose-100/90">{{ req.rejectionReason || 'No specific reason was provided.' }}</p>
                </div>
                <Link
                  v-if="req.resubmitUrl"
                  :href="req.resubmitUrl"
                  class="bg-rose-500 hover:bg-rose-400 text-slate-950 font-bold text-xs px-3 py-2 rounded-xl inline-flex items-center gap-1.5 shrink-0"
                >
                  <i class="bi bi-arrow-repeat"></i> Re-submit
                </Link>
              </div>

              <div
                v-else-if="req.status === 'approved'"
                class="bg-emerald-950/25 border border-emerald-500/25 rounded-xl px-3.5 py-2.5 text-xs text-emerald-200"
              >
                <i class="bi bi-patch-check-fill text-emerald-400 mr-1.5"></i>
                <strong class="text-white">{{ req.approvedTeam?.name || req.teamName }}</strong> enrolled.
              </div>
            </div>

            <div class="space-y-2 pt-3 border-t border-slate-800/70">
              <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                Roster ({{ req.playerCount }} Players)
              </h4>
              <div v-if="req.players?.length" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div
                  v-for="(player, idx) in req.players"
                  :key="`${req.id}-p-${idx}`"
                  class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-950/60 border border-slate-800/80 rounded-xl"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-200 truncate">{{ player.name }}</p>
                    <p class="text-[10px] text-slate-500 truncate">{{ player.gameUid ? `UID: ${player.gameUid}` : 'UID not provided' }}</p>
                  </div>
                  <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded shrink-0 bg-slate-800/70 border border-slate-700 text-slate-400">
                    {{ player.role }}
                  </span>
                </div>
              </div>
            </div>
          </article>
        </div>

        <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 text-center space-y-2">
          <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
            <i class="bi bi-trophy"></i>
          </div>
          <h3 class="text-base font-extrabold text-white">
            {{ emptyTournamentTitle }}
          </h3>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            {{ emptyTournamentSubtitle }}
          </p>
          <Link
            v-if="(tournamentCounts.all ?? 0) === 0"
            href="/tournaments"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold mt-2"
          >
            Browse Tournaments
          </Link>
          <button
            v-else
            type="button"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white cursor-pointer mt-2"
            @click="resetFilters"
          >
            Reset Filters
          </button>
        </div>

        <div
          v-if="pagination.last_page > 1"
          class="bg-slate-900/60 border border-slate-800/80 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <p class="text-xs text-slate-400 tabular-nums">
            Page <span class="font-semibold text-slate-200">{{ pagination.current_page }}</span>
            of <span class="font-semibold text-slate-200">{{ pagination.last_page }}</span>
            · Showing <span class="font-semibold text-slate-200">{{ pagination.from || 0 }}</span>–<span class="font-semibold text-slate-200">{{ pagination.to || 0 }}</span>
            of <span class="font-semibold text-slate-200">{{ pagination.total }}</span>
          </p>
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              :disabled="pagination.current_page <= 1"
              @click="goToPage(pagination.current_page - 1)"
            >
              Prev
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              :disabled="pagination.current_page >= pagination.last_page"
              @click="goToPage(pagination.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </template>

      <!-- Scrim requests -->
      <template v-else>
        <div v-if="scrimBookings.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <article
            v-for="booking in scrimBookings"
            :key="`s-${booking.id}`"
            :id="`booking-${booking.id}`"
            class="bg-slate-900/60 border border-slate-800/80 hover:border-slate-700/80 rounded-2xl p-4 sm:p-5 transition-colors flex flex-col gap-4"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <button
                    v-if="booking.reference_code"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-500/40 text-[11px] font-mono font-bold text-cyan-300 cursor-pointer"
                    title="Copy reference code"
                    @click="copyCode(booking.reference_code)"
                  >
                    <span>{{ booking.reference_code }}</span>
                    <i :class="copiedCode === booking.reference_code ? 'bi bi-check2 text-emerald-400' : 'bi bi-copy text-slate-500 text-[10px]'"></i>
                  </button>
                  <span class="text-[9px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded bg-violet-500/10 border border-violet-500/30 text-violet-300">
                    Scrim
                  </span>
                  <span v-if="booking.game" class="text-[11px] font-semibold text-slate-400">{{ booking.game }}</span>
                </div>
                <a
                  v-if="booking.series_url"
                  :href="booking.series_url"
                  class="text-base font-extrabold text-white hover:text-cyan-400 block leading-snug"
                >
                  {{ booking.series_name }}
                </a>
                <p v-else class="text-base font-extrabold text-white">{{ booking.series_name || 'Scrim' }}</p>
                <p class="text-xs text-slate-400">
                  Squad: <span class="text-white font-bold">{{ booking.team_name }}</span>
                  · {{ booking.session_date_label || booking.session_date }}
                  · {{ booking.slot_label || booking.starts_at }}
                </p>
              </div>
              <div class="flex flex-col items-end gap-1.5 shrink-0">
                <span :class="['inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-lg border whitespace-nowrap', scrimStatusBadge(booking.status)]">
                  <i :class="scrimStatusIcon(booking.status)"></i>
                  {{ booking.status_label || booking.status }}
                </span>
                <span class="text-[10px] text-slate-500">
                  {{ booking.reviewed_at ? `Reviewed ${booking.reviewed_at}` : booking.created_at }}
                </span>
              </div>
            </div>

            <div
              v-if="booking.status === 'rejected'"
              class="bg-rose-950/30 border border-rose-500/30 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-400">Organizer Feedback</p>
                <p class="text-xs text-rose-100/90">{{ booking.rejection_reason || 'No specific reason was provided.' }}</p>
              </div>
              <a
                v-if="booking.register_url"
                :href="booking.register_url"
                class="bg-rose-500 hover:bg-rose-400 text-slate-950 font-bold text-xs px-3 py-2 rounded-xl inline-flex items-center gap-1.5 shrink-0"
              >
                <i class="bi bi-arrow-repeat"></i> Re-book
              </a>
            </div>

            <div
              v-else-if="booking.status === 'confirmed'"
              class="bg-emerald-950/25 border border-emerald-500/25 rounded-xl px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2"
            >
              <p class="text-xs text-emerald-200">
                <i class="bi bi-patch-check-fill text-emerald-400 mr-1.5"></i>
                Confirmed for this lobby.
                <span v-if="booking.my_standing">
                  Rank #{{ booking.my_standing.rank }} · {{ booking.my_standing.points }} pts
                </span>
              </p>
              <div class="flex flex-wrap gap-2">
                <button
                  v-if="booking.has_standings"
                  type="button"
                  class="text-[11px] font-bold text-emerald-300 hover:text-emerald-200 cursor-pointer"
                  @click="togglePanel(booking.id, 'standings')"
                >
                  Standings
                </button>
                <a
                  v-if="booking.leaderboard_url"
                  :href="booking.leaderboard_url"
                  class="text-[11px] font-bold text-cyan-300 hover:text-cyan-200"
                >
                  Full board
                </a>
                <button
                  v-if="booking.has_published_room || booking.rooms?.length"
                  type="button"
                  class="text-[11px] font-bold text-cyan-300 hover:text-cyan-200 cursor-pointer"
                  @click="togglePanel(booking.id, 'rooms')"
                >
                  Room IDs
                </button>
              </div>
            </div>

            <div
              v-else-if="booking.status === 'waitlisted'"
              class="bg-amber-950/25 border border-amber-500/25 rounded-xl px-3.5 py-2.5 text-xs text-amber-100"
            >
              Waitlisted — you may be promoted if a confirmed team drops.
            </div>

            <div v-if="openPanels[booking.id] === 'standings' && booking.standings?.length" class="overflow-x-auto rounded-xl border border-slate-800">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 text-[10px] uppercase text-slate-500">
                  <tr>
                    <th class="px-3 py-2">#</th>
                    <th class="px-3 py-2">Team</th>
                    <th class="px-3 py-2 text-right">Pts</th>
                    <th class="px-3 py-2 text-right">Kills</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="row in booking.standings"
                    :key="`${booking.id}-s-${row.team_id}`"
                    :class="row.is_mine ? 'bg-cyan-500/10 text-cyan-100' : 'text-slate-300'"
                  >
                    <td class="px-3 py-1.5 font-bold">{{ row.rank }}</td>
                    <td class="px-3 py-1.5 font-semibold truncate max-w-[10rem]">{{ row.team_name }}</td>
                    <td class="px-3 py-1.5 text-right">{{ row.points }}</td>
                    <td class="px-3 py-1.5 text-right">{{ row.kills }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="openPanels[booking.id] === 'rooms'" class="space-y-2">
              <div
                v-for="room in booking.rooms"
                :key="room.id"
                class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
              >
                <div>
                  <p class="text-xs font-bold text-white">{{ room.name }}</p>
                  <p class="text-[10px] text-slate-500 uppercase">{{ room.status }}</p>
                </div>
                <div v-if="room.room_published" class="flex flex-wrap gap-2 text-xs">
                  <span class="font-mono bg-slate-900 border border-slate-700 px-2 py-1 rounded-lg text-cyan-300">ID: {{ room.room_id || '—' }}</span>
                  <span class="font-mono bg-slate-900 border border-slate-700 px-2 py-1 rounded-lg text-amber-300">PW: {{ room.room_password || '—' }}</span>
                </div>
                <span v-else class="text-[11px] text-slate-500">Room not published yet</span>
              </div>
            </div>

            <div class="space-y-2 pt-3 border-t border-slate-800/70">
              <div class="flex items-center justify-between gap-2">
                <h4 class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                  Roster ({{ booking.player_count }} Players)
                </h4>
                <button
                  v-if="booking.can_cancel"
                  type="button"
                  class="px-3 py-1.5 rounded-lg border border-slate-700 text-[11px] font-bold text-slate-300 hover:text-white cursor-pointer"
                  @click="cancelBooking(booking.id)"
                >
                  Cancel booking
                </button>
              </div>
              <div v-if="booking.players?.length" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div
                  v-for="player in booking.players"
                  :key="`${booking.id}-p-${player.id}`"
                  class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-950/60 border border-slate-800/80 rounded-xl"
                >
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-200 truncate">{{ player.name }}</p>
                    <p class="text-[10px] text-slate-500 truncate">{{ player.game_uid ? `UID: ${player.game_uid}` : 'UID not provided' }}</p>
                  </div>
                  <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded shrink-0 bg-slate-800/70 border border-slate-700 text-slate-400">
                    {{ player.role || 'player' }}
                  </span>
                </div>
              </div>
            </div>
          </article>
        </div>

        <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 text-center space-y-2">
          <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
            <i class="bi bi-joystick"></i>
          </div>
          <h3 class="text-base font-extrabold text-white">
            {{ emptyScrimTitle }}
          </h3>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            {{ emptyScrimSubtitle }}
          </p>
          <Link
            v-if="(scrimCounts.all ?? 0) === 0"
            href="/player/scrims"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold mt-2"
          >
            Book a Slot
          </Link>
          <button
            v-else
            type="button"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white cursor-pointer mt-2"
            @click="resetFilters"
          >
            Reset Filters
          </button>
        </div>

        <div
          v-if="pagination.last_page > 1"
          class="bg-slate-900/60 border border-slate-800/80 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <p class="text-xs text-slate-400 tabular-nums">
            Page <span class="font-semibold text-slate-200">{{ pagination.current_page }}</span>
            of <span class="font-semibold text-slate-200">{{ pagination.last_page }}</span>
            · Showing <span class="font-semibold text-slate-200">{{ pagination.from || 0 }}</span>–<span class="font-semibold text-slate-200">{{ pagination.to || 0 }}</span>
            of <span class="font-semibold text-slate-200">{{ pagination.total }}</span>
          </p>
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              :disabled="pagination.current_page <= 1"
              @click="goToPage(pagination.current_page - 1)"
            >
              Prev
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              :disabled="pagination.current_page >= pagination.last_page"
              @click="goToPage(pagination.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </template>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';

const props = defineProps({
  type: { type: String, default: 'tournaments' },
  tracker: {
    type: Object,
    default: () => ({
      counts: { all: 0, pending: 0, approved: 0, rejected: 0 },
      requests: [],
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
    }),
  },
  scrimTracker: {
    type: Object,
    default: () => ({
      counts: { all: 0, pending: 0, confirmed: 0, waitlisted: 0, rejected: 0, cancelled: 0 },
      bookings: [],
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
    }),
  },
  filters: {
    type: Object,
    default: () => ({ status: 'pending', q: '', page: 1 }),
  },
  initialStatus: { type: String, default: 'pending' },
  initialSearch: { type: String, default: '' },
});

const activeType = ref(props.type === 'scrims' ? 'scrims' : 'tournaments');
const activeStatus = ref(props.initialStatus || props.filters?.status || 'pending');
const searchQuery = ref(props.initialSearch || props.filters?.q || '');
const copiedCode = ref(null);
const openPanels = reactive({});
let searchTimer = null;

watch(
  () => [props.type, props.initialStatus, props.initialSearch],
  ([nextType, nextStatus, nextSearch]) => {
    activeType.value = nextType === 'scrims' ? 'scrims' : 'tournaments';
    activeStatus.value = nextStatus || 'pending';
    searchQuery.value = nextSearch || '';
  },
);

watch(searchQuery, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => applySearch(), 400);
});

const tournamentRequests = computed(() => props.tracker?.requests ?? []);
const tournamentCounts = computed(() => props.tracker?.counts ?? {});
const scrimBookings = computed(() => props.scrimTracker?.bookings ?? []);
const scrimCounts = computed(() => props.scrimTracker?.counts ?? {});

const pagination = computed(() => {
  const source = activeType.value === 'scrims' ? props.scrimTracker?.pagination : props.tracker?.pagination;
  return {
    current_page: Number(source?.current_page ?? 1),
    last_page: Number(source?.last_page ?? 1),
    per_page: Number(source?.per_page ?? 10),
    total: Number(source?.total ?? 0),
    from: source?.from ?? null,
    to: source?.to ?? null,
  };
});

const typeTabs = computed(() => [
  { key: 'tournaments', label: 'Tournament Requests', icon: 'bi bi-trophy', count: tournamentCounts.value.all ?? 0 },
  { key: 'scrims', label: 'Scrim Requests', icon: 'bi bi-joystick', count: scrimCounts.value.all ?? 0 },
]);

const statusTabs = computed(() => {
  if (activeType.value === 'scrims') {
    return [
      { key: 'pending', label: 'Pending', count: scrimCounts.value.pending ?? 0 },
      { key: 'confirmed', label: 'Confirmed', count: scrimCounts.value.confirmed ?? 0 },
      { key: 'waitlisted', label: 'Waitlist', count: scrimCounts.value.waitlisted ?? 0 },
      { key: 'rejected', label: 'Rejected', count: scrimCounts.value.rejected ?? 0 },
      { key: 'cancelled', label: 'Cancelled', count: scrimCounts.value.cancelled ?? 0 },
      { key: 'all', label: 'All', count: scrimCounts.value.all ?? 0 },
    ];
  }

  return [
    { key: 'pending', label: 'Pending', count: tournamentCounts.value.pending ?? 0 },
    { key: 'approved', label: 'Accepted', count: tournamentCounts.value.approved ?? 0 },
    { key: 'rejected', label: 'Rejected', count: tournamentCounts.value.rejected ?? 0 },
    { key: 'all', label: 'All', count: tournamentCounts.value.all ?? 0 },
  ];
});

const emptyTournamentTitle = computed(() => {
  if ((tournamentCounts.value.all ?? 0) === 0) return 'No Tournament Requests Yet';
  if (activeStatus.value === 'pending') return 'No Pending Tournament Requests';
  return 'No Matching Requests';
});

const emptyTournamentSubtitle = computed(() => {
  if ((tournamentCounts.value.all ?? 0) === 0) {
    return 'When you apply to a tournament while signed in, your TX code and review status appear here.';
  }
  return 'Try another status tab or clear your search.';
});

const emptyScrimTitle = computed(() => {
  if ((scrimCounts.value.all ?? 0) === 0) return 'No Scrim Requests Yet';
  if (activeStatus.value === 'pending') return 'No Pending Scrim Requests';
  return 'No Matching Bookings';
});

const emptyScrimSubtitle = computed(() => {
  if ((scrimCounts.value.all ?? 0) === 0) {
    return 'Book an open slot from Scrims. Your SX code and approval status will show here.';
  }
  return 'Try another status tab or clear your search.';
});

onMounted(() => {
  if (activeType.value !== 'scrims' || !searchQuery.value) return;
  nextTick(() => {
    const match = scrimBookings.value.find(
      (b) => String(b.reference_code || '').toUpperCase() === searchQuery.value.toUpperCase(),
    );
    if (!match) return;
    document.getElementById(`booking-${match.id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (match.has_published_room) openPanels[match.id] = 'rooms';
    else if (match.has_standings) openPanels[match.id] = 'standings';
  });
});

function navigate(partial = {}) {
  const params = {
    type: activeType.value,
    status: activeStatus.value || 'pending',
    page: 1,
    ...partial,
  };
  const q = (partial.q !== undefined ? partial.q : searchQuery.value).trim();
  if (q) params.q = q;
  else delete params.q;

  router.get('/player/requests', params, { preserveState: true, replace: true, preserveScroll: true });
}

function setType(type) {
  activeType.value = type;
  activeStatus.value = 'pending';
  searchQuery.value = '';
  navigate({ type, status: 'pending', page: 1, q: '' });
}

function setStatus(status) {
  activeStatus.value = status;
  navigate({ status, page: 1 });
}

function applySearch() {
  navigate({ q: searchQuery.value.trim(), page: 1 });
}

function goToPage(page) {
  if (page < 1 || page > pagination.value.last_page) return;
  navigate({ page });
}

function resetFilters() {
  activeStatus.value = 'pending';
  searchQuery.value = '';
  navigate({ status: 'pending', q: '', page: 1 });
}

function togglePanel(id, panel) {
  openPanels[id] = openPanels[id] === panel ? null : panel;
}

function cancelBooking(bookingId) {
  router.post(`/player/scrims/bookings/${bookingId}/cancel`);
}

async function copyCode(code) {
  if (!code || !navigator?.clipboard) return;
  try {
    await navigator.clipboard.writeText(code);
    copiedCode.value = code;
    setTimeout(() => {
      if (copiedCode.value === code) copiedCode.value = null;
    }, 1800);
  } catch {
    copiedCode.value = null;
  }
}

function tournamentStatusBadge(status) {
  if (status === 'approved') return 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400';
  if (status === 'rejected') return 'bg-rose-500/10 border-rose-500/30 text-rose-400';
  return 'bg-amber-500/10 border-amber-500/30 text-amber-400';
}

function tournamentStatusIcon(status) {
  if (status === 'approved') return 'bi bi-check-circle-fill';
  if (status === 'rejected') return 'bi bi-x-circle-fill';
  return 'bi bi-hourglass-split';
}

function scrimStatusBadge(status) {
  const map = {
    pending: 'bg-amber-500/10 border-amber-500/30 text-amber-300',
    confirmed: 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
    waitlisted: 'bg-sky-500/10 border-sky-500/30 text-sky-300',
    rejected: 'bg-rose-500/10 border-rose-500/30 text-rose-300',
    cancelled: 'bg-slate-800 border-slate-700 text-slate-400',
  };
  return map[status] || 'bg-slate-800 border-slate-700 text-slate-300';
}

function scrimStatusIcon(status) {
  const map = {
    pending: 'bi bi-hourglass-split',
    confirmed: 'bi bi-check-circle-fill',
    waitlisted: 'bi bi-list-ol',
    rejected: 'bi bi-x-circle-fill',
    cancelled: 'bi bi-slash-circle',
  };
  return map[status] || 'bi bi-circle';
}
</script>
