<template>
  <Head title="Match Lobbies & Slot Cards" />

  <PlayerLayout>
    <template #title>Match Lobbies &amp; Slot Tracker</template>
    <template #subtitle>Check your Stage → Round → Group assignment, lobby slot numbers, start countdowns, and completed scorecards.</template>

    <template #actions>
      <Link
        href="/player/stats"
        class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
      >
        <i class="bi bi-bar-chart-line text-cyan-400"></i>Career Stats
      </Link>
    </template>

    <div class="space-y-5">
      <!-- Summary KPI Strip -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Live Now</p>
            <p class="text-xl font-bold text-emerald-400 mt-0.5 tabular-nums">{{ summary.liveCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
            <i class="bi bi-broadcast"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Upcoming Lobbies</p>
            <p class="text-xl font-bold text-cyan-400 mt-0.5 tabular-nums">{{ summary.upcomingCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center">
            <i class="bi bi-clock-history"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 flex items-center justify-between">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Completed Matches</p>
            <p class="text-xl font-bold text-white mt-0.5 tabular-nums">{{ summary.completedCount }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl bg-slate-800 border border-slate-700 text-slate-300 flex items-center justify-center">
            <i class="bi bi-check2-all"></i>
          </div>
        </div>
      </div>

      <!-- Filter Tabs & Search -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3.5 space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              v-for="tab in tabs"
              :key="tab.key"
              type="button"
              @click="setStatus(tab.key)"
              :class="[
                'px-3 py-1.5 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer inline-flex items-center gap-1.5',
                activeFilter === tab.key
                  ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                  : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'
              ]"
            >
              <span>{{ tab.label }}</span>
              <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[9px] tabular-nums">{{ tab.count }}</span>
            </button>
          </div>

          <div class="relative w-full lg:w-64">
            <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-[10px]"></i>
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search tournament, scrim, map..."
              class="w-full bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-lg pl-8 pr-3 py-1.5 text-[11px] text-white placeholder-slate-500"
              @keyup.enter="applySearch"
            />
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 pt-2 border-t border-slate-800/70">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-500 mr-0.5">Type</span>
            <button
              v-for="opt in typeOptions"
              :key="opt.key"
              type="button"
              @click="setType(opt.key)"
              :class="[
                'px-2.5 py-1 rounded-lg text-[10px] font-bold border transition-colors cursor-pointer',
                activeType === opt.key
                  ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                  : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'
              ]"
            >
              {{ opt.label }}
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-1.5 sm:ml-auto">
            <label class="sr-only" for="match-game-filter">Game</label>
            <select
              id="match-game-filter"
              :value="activeGame ?? ''"
              @change="setGame($event.target.value)"
              class="bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-lg px-2.5 py-1.5 text-[10px] font-semibold text-slate-200 cursor-pointer min-w-[8.5rem]"
            >
              <option value="">All games</option>
              <option v-for="game in gameOptions" :key="game.id" :value="game.id">{{ game.name }}</option>
            </select>

            <label class="sr-only" for="match-action-filter">Action needed</label>
            <select
              id="match-action-filter"
              :value="activeAction"
              @change="setAction($event.target.value)"
              class="bg-slate-950/80 border border-slate-800 focus:border-cyan-500/50 focus:outline-none rounded-lg px-2.5 py-1.5 text-[10px] font-semibold text-slate-200 cursor-pointer min-w-[9.5rem]"
            >
              <option v-for="opt in actionOptions" :key="opt.key" :value="opt.key">{{ opt.label }}</option>
            </select>

            <button
              v-if="hasSecondaryFilters"
              type="button"
              @click="clearSecondaryFilters"
              class="px-2.5 py-1.5 rounded-lg text-[10px] font-bold border border-slate-700 bg-slate-950 text-slate-300 hover:text-white cursor-pointer"
            >
              Clear filters
            </button>
          </div>
        </div>
      </div>

      <!-- Focused Notification Match Banner -->
      <div
        v-if="focusedId"
        class="bg-cyan-950/35 border border-cyan-500/40 rounded-2xl p-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3"
      >
        <p class="text-xs font-semibold text-cyan-200 flex items-center gap-2">
          <i class="bi bi-bullseye text-cyan-400"></i>
          <span>Opened from alert — showing only the selected match.</span>
        </p>
        <button
          type="button"
          @click="clearFocusedMatch"
          class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-white cursor-pointer"
        >
          Show All Matches
        </button>
      </div>

      <!-- Matches List — 2 cards per row on md+ -->
      <div v-if="visibleMatches.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <article
          v-for="match in visibleMatches"
          :key="match.id"
          :class="[
            'bg-slate-900/60 border rounded-xl p-3 space-y-2.5 transition-colors min-w-0',
            match.isLive ? 'border-emerald-500/40' : 'border-slate-800/80 hover:border-slate-700/80'
          ]"
        >
          <!-- Header Row -->
          <div class="flex items-start justify-between gap-2">
            <div class="space-y-1 min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span
                  v-if="match.isLive"
                  class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-emerald-500/15 border border-emerald-500/35 text-[9px] font-black uppercase tracking-wider text-emerald-300"
                >
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                  LIVE
                </span>
                <span
                  v-else-if="match.isCompleted"
                  class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-[9px] font-bold uppercase tracking-wider text-slate-300"
                >
                  Done
                </span>
                <span
                  v-else
                  class="px-1.5 py-0.5 rounded bg-cyan-950/60 border border-cyan-500/25 text-[9px] font-bold uppercase tracking-wider text-cyan-300"
                >
                  Soon
                </span>

                <span v-if="match.tournament?.game" class="text-[10px] font-semibold text-slate-500 truncate">
                  {{ match.tournament.game }}
                </span>

                <Link
                  v-if="match.tournament?.url"
                  :href="match.tournament.url"
                  class="text-[10px] font-bold text-cyan-400 hover:text-cyan-300 truncate max-w-[10rem]"
                >
                  {{ match.tournament.name }}
                </Link>
              </div>

              <h3 class="text-sm font-bold text-white truncate">
                {{ match.name }}
              </h3>

              <p class="text-[10px] text-slate-400 flex flex-wrap items-center gap-1">
                <span class="font-medium">{{ match.hierarchy.stage }}</span>
                <i class="bi bi-chevron-right text-[8px] text-slate-600"></i>
                <span class="font-medium">{{ match.hierarchy.round }}</span>
                <i class="bi bi-chevron-right text-[8px] text-slate-600"></i>
                <span class="font-semibold text-cyan-300">{{ match.hierarchy.group }}</span>
              </p>
            </div>

            <div class="flex flex-col items-end gap-0.5 shrink-0 text-right">
              <span class="text-[10px] font-semibold text-slate-300 leading-tight">{{ match.scheduledLabel }}</span>
              <span
                v-if="!match.isCompleted"
                :class="[
                  'text-[10px] font-mono font-bold',
                  match.isLive ? 'text-emerald-400' : 'text-cyan-400'
                ]"
              >
                {{ match.isLive ? 'Active' : formatCountdown(match.scheduledAt, match.relativeTime) }}
              </span>
            </div>
          </div>

          <!-- Slot Card Details Grid -->
          <div class="grid grid-cols-2 gap-1.5">
            <div class="bg-slate-950/70 border border-slate-800 rounded-lg px-2 py-1.5">
              <p class="text-[9px] font-bold uppercase tracking-wider text-slate-500">Slot</p>
              <p class="text-xs font-black text-cyan-400 mt-0.5 truncate">
                {{ match.team?.slot !== null && match.team?.slot !== undefined ? `#${match.team.slot}` : 'TBD' }}
                <span v-if="match.team?.lane" class="text-[9px] font-normal text-slate-500"> {{ match.team.lane }}</span>
              </p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-lg px-2 py-1.5">
              <p class="text-[9px] font-bold uppercase tracking-wider text-slate-500">Map</p>
              <p class="text-xs font-bold text-white mt-0.5 truncate">{{ match.map }}</p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-lg px-2 py-1.5">
              <p class="text-[9px] font-bold uppercase tracking-wider text-slate-500">Squad</p>
              <p class="text-xs font-bold text-white mt-0.5 truncate">
                {{ match.team?.shortName || match.team?.name || 'Squad' }}
              </p>
            </div>

            <div class="bg-slate-950/70 border border-slate-800 rounded-lg px-2 py-1.5">
              <p class="text-[9px] font-bold uppercase tracking-wider text-slate-500">Standing</p>
              <p v-if="match.groupStanding" class="text-xs font-bold text-emerald-400 mt-0.5 tabular-nums truncate">
                #{{ match.groupStanding.rank }} · {{ match.groupStanding.points }}p
              </p>
              <p v-else class="text-[10px] font-semibold text-slate-500 mt-0.5 truncate">
                {{ match.teamsCount }} teams
              </p>
            </div>
          </div>

          <!-- Secure Lobby Room Vault & Check-In Gate -->
          <MatchRoomVault
            compact
            :room-access="match.roomAccess"
            :tournament-id="match.tournament?.id ?? null"
            :team-id="match.team?.id ?? null"
            :is-completed="match.isCompleted"
          />

          <!-- Action & Completed Scorecard Toggle -->
          <div class="pt-2 border-t border-slate-800/70 flex flex-wrap items-center justify-between gap-1.5">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
              <Link
                v-if="match.tournament?.url"
                :href="match.tournament.url"
                class="text-[10px] font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-0.5"
              >
                Bracket <i class="bi bi-arrow-right text-[8px]"></i>
              </Link>

              <span
                v-if="match.proofSubmission && !match.proofSubmission.canSubmit && match.proofSubmission.lockReason"
                class="inline-flex items-center gap-1 text-[9px] text-slate-500 bg-slate-950/70 border border-slate-800 px-1.5 py-0.5 rounded max-w-full truncate"
                :title="match.proofSubmission.lockReason"
              >
                <i class="bi bi-lock-fill text-slate-600 text-[8px] shrink-0"></i>
                <span class="truncate">{{ match.proofSubmission.lockReason }}</span>
              </span>
            </div>

            <div class="flex flex-wrap items-center gap-1">
              <button
                v-if="match.proofSubmission?.canSubmit"
                type="button"
                @click="proofModalMatch = match"
                :class="[
                  'inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[10px] font-bold cursor-pointer transition-colors',
                  match.isCompleted && match.scorecard?.hasSummary
                    ? 'bg-amber-500/10 hover:bg-amber-500/20 border-amber-500/35 text-amber-300'
                    : 'bg-cyan-500/10 hover:bg-cyan-500/20 border-cyan-500/35 text-cyan-300',
                ]"
              >
                <i class="bi text-[10px]" :class="match.isCompleted && match.scorecard?.hasSummary ? 'bi-flag-fill' : 'bi-camera-fill'"></i>
                <span>{{ match.isCompleted && match.scorecard?.hasSummary ? 'Proof / Dispute' : 'Upload Proof' }}</span>
              </button>

              <button
                v-if="match.isCompleted && match.scorecard"
                type="button"
                @click="toggleScorecard(match.id)"
                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-700 text-[10px] font-bold text-white cursor-pointer transition-colors"
              >
                <i class="text-[10px]" :class="expandedMatchId === match.id ? 'bi bi-chevron-up' : 'bi bi-bar-chart-fill text-cyan-400'"></i>
                <span>{{ expandedMatchId === match.id ? 'Hide' : 'Scorecard' }}</span>
              </button>
            </div>
          </div>

          <!-- Submitted Proof & Dispute History for this Squad -->
          <div
            v-if="match.proofSubmission?.submissions?.length > 0"
            class="bg-slate-950/70 border border-slate-800 rounded-lg p-2 space-y-1.5"
          >
            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1">
              <i class="bi bi-images text-cyan-400 text-[10px]"></i>
              Proofs ({{ match.proofSubmission.submissions.length }})
            </span>

            <div class="space-y-1.5">
              <div
                v-for="sub in match.proofSubmission.submissions"
                :key="sub.id"
                class="p-2 rounded-lg bg-slate-900/90 border border-slate-800 space-y-1.5"
              >
                <div class="flex flex-wrap items-center justify-between gap-1">
                  <div class="flex flex-wrap items-center gap-1">
                    <span
                      :class="[
                        'text-[8px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded border',
                        sub.type === 'dispute'
                          ? 'bg-amber-500/15 border-amber-500/35 text-amber-300'
                          : 'bg-cyan-500/15 border-cyan-500/35 text-cyan-300',
                      ]"
                    >
                      {{ sub.type === 'dispute' ? 'Dispute' : 'Proof' }}
                    </span>
                    <span
                      :class="[
                        'text-[8px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded border',
                        sub.status === 'approved'
                          ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300'
                          : sub.status === 'rejected'
                            ? 'bg-red-500/15 border-red-500/35 text-red-300'
                            : 'bg-slate-800 border-slate-700 text-slate-300',
                      ]"
                    >
                      {{ sub.status === 'approved' ? 'OK' : (sub.status === 'rejected' ? 'No' : 'Pending') }}
                    </span>
                    <span v-if="sub.claimedRank !== null" class="text-[9px] text-slate-400 font-semibold">
                      #{{ sub.claimedRank }}
                    </span>
                    <span v-if="sub.claimedKills !== null" class="text-[9px] text-slate-400 font-semibold">
                      · {{ sub.claimedKills }}K
                    </span>
                  </div>
                  <span class="text-[8px] text-slate-600 truncate max-w-[6rem]">
                    {{ sub.createdAt }}
                  </span>
                </div>

                <p v-if="sub.reason" class="text-[10px] text-slate-400 line-clamp-2">
                  {{ sub.reason }}
                </p>

                <p
                  v-if="sub.organizerNote"
                  class="text-[9px] text-cyan-200 bg-cyan-950/30 border border-cyan-500/25 rounded px-1.5 py-1 line-clamp-2"
                >
                  <strong>Note:</strong> {{ sub.organizerNote }}
                </p>

                <div v-if="sub.images?.length > 0" class="flex flex-wrap gap-1">
                  <button
                    v-for="img in sub.images"
                    :key="img.index"
                    type="button"
                    @click="previewImageUrl = img.url"
                    class="w-12 h-9 rounded overflow-hidden border border-slate-700 hover:border-cyan-400 transition cursor-pointer shrink-0"
                  >
                    <img :src="img.url" alt="Match proof screenshot" class="w-full h-full object-cover" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Expandable Completed Scorecard -->
          <div
            v-if="match.isCompleted && match.scorecard && expandedMatchId === match.id"
            class="bg-slate-950/80 border border-slate-800 rounded-lg p-2.5 space-y-2.5"
          >
            <div class="grid grid-cols-3 gap-1.5">
              <div class="p-1.5 rounded bg-slate-900 border border-slate-800">
                <p class="text-[8px] uppercase tracking-wider text-slate-500 font-bold">Place</p>
                <p class="text-sm font-black text-amber-400 tabular-nums">
                  {{ match.scorecard.placement !== null ? `#${match.scorecard.placement}` : '—' }}
                </p>
              </div>
              <div class="p-1.5 rounded bg-slate-900 border border-slate-800">
                <p class="text-[8px] uppercase tracking-wider text-slate-500 font-bold">Kills</p>
                <p class="text-sm font-black text-white tabular-nums">{{ match.scorecard.kills }}</p>
              </div>
              <div class="p-1.5 rounded bg-cyan-950/40 border border-cyan-500/25">
                <p class="text-[8px] uppercase tracking-wider text-cyan-300 font-bold">Total</p>
                <p class="text-sm font-black text-cyan-400 tabular-nums">{{ match.scorecard.totalPoints }}</p>
              </div>
            </div>

            <div v-if="match.scorecard.players.length > 0" class="overflow-x-auto">
              <table class="w-full text-left text-[10px]">
                <thead>
                  <tr class="border-b border-slate-800 text-[8px] uppercase tracking-wider text-slate-500">
                    <th class="py-1 pr-2">Player</th>
                    <th class="py-1 px-1 text-right">K</th>
                    <th class="py-1 px-1 text-right">A</th>
                    <th class="py-1 px-1 text-right">Dmg</th>
                    <th class="py-1 pl-1 text-right">HS</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-900">
                  <tr v-for="p in match.scorecard.players" :key="p.id">
                    <td class="py-1.5 pr-2">
                      <span class="font-semibold text-white">{{ p.name }}</span>
                      <span v-if="p.isCurrentUser" class="ml-1 text-[8px] text-cyan-400">(You)</span>
                    </td>
                    <td class="py-1.5 px-1 text-right font-bold text-emerald-400 tabular-nums">{{ p.kills }}</td>
                    <td class="py-1.5 px-1 text-right text-slate-400 tabular-nums">{{ p.assists }}</td>
                    <td class="py-1.5 px-1 text-right text-slate-400 tabular-nums">{{ p.damage }}</td>
                    <td class="py-1.5 pl-1 text-right text-slate-400 tabular-nums">{{ p.headshots }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p v-else class="text-[10px] text-slate-500">No player breakdown for this match.</p>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 text-center space-y-2">
        <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-calendar2-week"></i>
        </div>
        <h3 class="text-base font-extrabold text-white">No Match Lobbies Found</h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto">
          Once your team is seeded into a tournament stage or confirmed for a scrim session, every live, upcoming, and completed match appears here.
        </p>
        <Link
          href="/tournaments"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold transition-colors"
        >
          Find Open Tournaments <i class="bi bi-arrow-right"></i>
        </Link>
      </div>

      <div
        v-if="!focusedId && pagination.last_page > 1"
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
    </div>

    <MatchProofModal
      :match="proofModalMatch"
      @close="proofModalMatch = null"
      @submitted="handleProofSubmitted"
    />

    <!-- Screenshot Lightbox -->
    <div
      v-if="previewImageUrl"
      @click="previewImageUrl = ''"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/90 backdrop-blur-sm"
    >
      <img :src="previewImageUrl" alt="Match proof preview" class="max-w-full max-h-[88vh] rounded-xl border border-slate-700 shadow-2xl" />
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import MatchRoomVault from '../../Components/Player/MatchRoomVault.vue';
import MatchProofModal from '../../Components/Player/MatchProofModal.vue';

const props = defineProps({
  matchCenter: {
    type: Object,
    default: () => ({
      summary: { liveCount: 0, upcomingCount: 0, completedCount: 0, totalCount: 0 },
      matches: [],
      liveMatches: [],
      upcomingMatches: [],
      completedMatches: [],
      allMatches: [],
      filterOptions: { games: [], types: [], actions: [] },
      pagination: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
    }),
  },
  filters: {
    type: Object,
    default: () => ({ status: 'all', type: 'all', action: 'all', game: null, q: '', page: 1 }),
  },
  initialFilter: {
    type: String,
    default: 'all',
  },
  focusedMatchId: {
    type: Number,
    default: null,
  },
});

const activeFilter = ref(props.initialFilter || props.filters?.status || 'all');
const activeType = ref(props.filters?.type || 'all');
const activeAction = ref(props.filters?.action || 'all');
const activeGame = ref(props.filters?.game || null);
const focusedId = ref(props.focusedMatchId || null);
const searchQuery = ref(props.filters?.q || '');
const expandedMatchId = ref(null);
const proofModalMatch = ref(null);
const previewImageUrl = ref('');
const nowMs = ref(Date.now());
let timer = null;
let searchTimer = null;

function handleProofSubmitted() {
  proofModalMatch.value = null;
  router.reload({ only: ['matchCenter'], preserveScroll: true });
}

function applyInitialExpanded() {
  if (!focusedId.value) return;
  const target = (props.matchCenter?.matches ?? props.matchCenter?.allMatches ?? []).find((m) => m.id === focusedId.value);
  if (target?.isCompleted) {
    expandedMatchId.value = target.id;
  }
}

watch(
  () => [props.focusedMatchId, props.initialFilter, props.filters?.q, props.filters?.type, props.filters?.action, props.filters?.game],
  ([nextFocus, nextFilter, nextQ, nextType, nextAction, nextGame]) => {
    focusedId.value = nextFocus || null;
    activeFilter.value = nextFilter || 'all';
    searchQuery.value = nextQ || '';
    activeType.value = nextType || 'all';
    activeAction.value = nextAction || 'all';
    activeGame.value = nextGame || null;
    applyInitialExpanded();
  },
);

watch(searchQuery, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => applySearch(), 400);
});

onMounted(() => {
  applyInitialExpanded();
  timer = setInterval(() => {
    nowMs.value = Date.now();
  }, 1000);
});

onBeforeUnmount(() => {
  if (timer) clearInterval(timer);
  clearTimeout(searchTimer);
});

const summary = computed(() => props.matchCenter?.summary ?? { liveCount: 0, upcomingCount: 0, completedCount: 0, totalCount: 0 });

const pagination = computed(() => {
  const source = props.matchCenter?.pagination ?? {};
  return {
    current_page: Number(source.current_page ?? 1),
    last_page: Number(source.last_page ?? 1),
    per_page: Number(source.per_page ?? 10),
    total: Number(source.total ?? 0),
    from: source.from ?? null,
    to: source.to ?? null,
  };
});

const tabs = computed(() => [
  { key: 'all', label: 'All Matches', count: summary.value.totalCount ?? 0 },
  { key: 'live', label: 'Live Now', count: summary.value.liveCount ?? 0 },
  { key: 'upcoming', label: 'Upcoming', count: summary.value.upcomingCount ?? 0 },
  { key: 'completed', label: 'Completed', count: summary.value.completedCount ?? 0 },
]);

const typeOptions = computed(() => props.matchCenter?.filterOptions?.types ?? [
  { key: 'all', label: 'All types' },
  { key: 'tournament', label: 'Tournaments' },
  { key: 'scrim', label: 'Scrims' },
]);

const actionOptions = computed(() => props.matchCenter?.filterOptions?.actions ?? [
  { key: 'all', label: 'Any action' },
  { key: 'check_in', label: 'Needs check-in' },
  { key: 'room_ready', label: 'Room unlocked' },
  { key: 'proof', label: 'Can upload proof' },
  { key: 'dispute', label: 'Open dispute' },
]);

const gameOptions = computed(() => props.matchCenter?.filterOptions?.games ?? []);

const hasSecondaryFilters = computed(() => (
  activeType.value !== 'all'
  || activeAction.value !== 'all'
  || !!activeGame.value
  || !!(searchQuery.value || '').trim()
));

const visibleMatches = computed(() => props.matchCenter?.matches ?? props.matchCenter?.allMatches ?? []);

function navigate(partial = {}) {
  const params = {
    status: activeFilter.value || 'all',
    type: activeType.value || 'all',
    action: activeAction.value || 'all',
    page: 1,
    ...partial,
  };

  const type = params.type || 'all';
  const action = params.action || 'all';
  if (type === 'all') delete params.type;
  else params.type = type;
  if (action === 'all') delete params.action;
  else params.action = action;

  const game = partial.game !== undefined ? partial.game : activeGame.value;
  if (game) params.game = game;
  else delete params.game;

  const q = (partial.q !== undefined ? partial.q : searchQuery.value).trim();
  if (q) params.q = q;
  else delete params.q;

  router.get('/player/matches', params, { preserveState: true, replace: true, preserveScroll: true });
}

function setStatus(status) {
  focusedId.value = null;
  activeFilter.value = status;
  navigate({ status, page: 1 });
}

function setType(type) {
  focusedId.value = null;
  activeType.value = type;
  navigate({ type, page: 1 });
}

function setAction(action) {
  focusedId.value = null;
  activeAction.value = action || 'all';
  navigate({ action: activeAction.value, page: 1 });
}

function setGame(value) {
  focusedId.value = null;
  const parsed = value === '' || value === null || value === undefined ? null : Number(value);
  activeGame.value = Number.isFinite(parsed) && parsed > 0 ? parsed : null;
  navigate({ game: activeGame.value, page: 1 });
}

function clearSecondaryFilters() {
  focusedId.value = null;
  activeType.value = 'all';
  activeAction.value = 'all';
  activeGame.value = null;
  searchQuery.value = '';
  navigate({ type: 'all', action: 'all', game: null, q: '', page: 1 });
}

function applySearch() {
  focusedId.value = null;
  navigate({ q: searchQuery.value.trim(), page: 1 });
}

function goToPage(page) {
  if (page < 1 || page > pagination.value.last_page) return;
  navigate({ page });
}

function toggleScorecard(matchId) {
  expandedMatchId.value = expandedMatchId.value === matchId ? null : matchId;
}

function clearFocusedMatch() {
  focusedId.value = null;
  activeFilter.value = 'all';
  activeType.value = 'all';
  activeAction.value = 'all';
  activeGame.value = null;
  searchQuery.value = '';
  navigate({ status: 'all', type: 'all', action: 'all', game: null, q: '', page: 1 });
}

function formatCountdown(iso, fallback) {
  if (!iso) return fallback || 'Schedule TBD';
  const target = new Date(iso).getTime();
  if (Number.isNaN(target)) return fallback || 'Schedule TBD';
  const diffSec = Math.floor((target - nowMs.value) / 1000);
  if (diffSec <= 0) return 'Starting soon';

  const days = Math.floor(diffSec / 86400);
  const hrs = Math.floor((diffSec % 86400) / 3600);
  const mins = Math.floor((diffSec % 3600) / 60);
  const secs = diffSec % 60;

  if (days > 0) return `Starts in ${days}d ${hrs}h ${mins}m`;
  return `Starts in ${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}
</script>

