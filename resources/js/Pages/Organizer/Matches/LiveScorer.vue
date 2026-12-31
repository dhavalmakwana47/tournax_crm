<template>
  <Head :title="`Live Scorer - ${match.name || `Match ${match.match_number}`}`" />

  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2 min-w-0">
        <Link
          :href="resolvedBackUrl"
          class="text-zinc-400 hover:text-white transition-colors"
        >
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span class="truncate">Live Scorer &middot; {{ match.name || `Match ${match.match_number}` }}</span>
      </div>
    </template>

    <div class="max-w-7xl mx-auto space-y-5 relative">
      <!-- Blocking Submission Loader Overlay during Official Finalization -->
      <div
        v-if="finalizeForm.processing"
        class="fixed inset-0 z-50 bg-canvas/75 flex items-center justify-center p-4"
      >
        <div class="bg-surface border border-line rounded-2xl px-6 py-5 max-w-sm w-full text-center space-y-3 shadow-2xl">
          <div class="w-9 h-9 border-2 border-gold/30 border-t-gold rounded-full animate-spin mx-auto"></div>
          <h4 class="text-sm font-bold text-white">Finalizing Match Results</h4>
          <p class="text-xs text-zinc-400">
            Saving official scoreboard, recalculating 5-level leaderboards, and syncing OBS... Please wait.
          </p>
        </div>
      </div>
      <!-- Top Control & Safety Banner -->
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span
                :class="[
                  'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider border',
                  isMatchLive
                    ? 'bg-rose-500/15 border-rose-500/40 text-rose-400'
                    : match.status === 'completed'
                      ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-400'
                      : 'bg-elevated border-line text-zinc-300'
                ]"
              >
                <span v-if="isMatchLive" class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                {{ matchStatus }}
              </span>
              <span class="text-xs font-semibold text-zinc-300">
                {{ eventTitle }} &middot; {{ subContextName }} &middot; {{ match.map || 'Erangel' }}
              </span>
            </div>
            <p class="text-xs text-zinc-400">
              Official leaderboards stay untouched during live play. Pusher pushes live updates to OBS; official results only lock in when you click <strong class="text-zinc-200">Finalize Official Result</strong>.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              v-if="matchStatus === 'scheduled' || matchStatus === 'completed' || liveRows.length === 0"
              type="button"
              @click="startLive"
              :disabled="Boolean(busyAction) || finalizeForm.processing || staleConflict.locked || isSyncingLatest"
              class="px-3.5 py-2 rounded-xl tx-gold-btn-flat text-xs font-bold transition-colors cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
            >
              <span v-if="busyAction === 'start'" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-broadcast"></i>
              <span>{{ busyAction === 'start' ? 'Starting...' : (matchStatus === 'completed' ? 'Re-open Live Scoring' : 'Go Live Now') }}</span>
            </button>

            <button
              v-if="hasSubmittedState"
              type="button"
              @click="loadSubmitted"
              :disabled="Boolean(busyAction) || finalizeForm.processing || staleConflict.locked || isSyncingLatest"
              class="px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-100 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
            >
              <span v-if="busyAction === 'load_submitted'" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-cloud-download"></i>
              <span>{{ busyAction === 'load_submitted' ? 'Loading Submitted...' : 'Load Submitted Results' }}</span>
            </button>

            <button
              type="button"
              @click="resetLive"
              :disabled="Boolean(busyAction) || finalizeForm.processing || !hasOperatorTeams || actionsRestricted"
              class="px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
            >
              <span v-if="busyAction === 'reset'" class="w-3 h-3 border-2 border-zinc-400/30 border-t-zinc-100 rounded-full animate-spin"></span>
              <i v-else class="bi bi-arrow-counterclockwise"></i>
              <span>{{ busyAction === 'reset' ? 'Resetting...' : 'Reset Live' }}</span>
            </button>

            <button
              type="button"
              @click="finalizeOfficial"
              :disabled="Boolean(busyAction) || finalizeForm.processing || liveRows.length === 0 || actionsRestricted"
              class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
            >
              <span v-if="finalizeForm.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-check2-circle"></i>
              <span>{{ finalizeForm.processing ? 'Finalizing & Syncing...' : 'Finalize Official Result' }}</span>
            </button>
          </div>
        </div>

        <!-- Global Operation Loader Strip -->
        <div
          v-if="busyAction || finalizeForm.processing || isAnyTeamPending"
          class="rounded-xl border border-gold/40 bg-gold/10 px-3.5 py-2.5 text-xs text-zinc-100 flex items-center gap-2.5"
        >
          <span class="w-3.5 h-3.5 border-2 border-gold/30 border-t-gold rounded-full animate-spin shrink-0"></span>
          <span>
            {{
              finalizeForm.processing
                ? 'Saving official match results, recalculating 5-level leaderboards, and syncing OBS...'
                : busyAction === 'load_submitted'
                  ? 'Loading submitted official match results into live scorer...'
                  : busyAction === 'start'
                    ? 'Initializing live match board and broadcasting to OBS...'
                    : busyAction === 'reset'
                      ? 'Resetting live match scoreboard and syncing OBS...'
                      : 'Updating live score & syncing OBS via Pusher...'
            }}
          </span>
        </div>

        <!-- Stale / External Submission Restriction Banner -->
        <div
          v-if="staleConflict.locked"
          class="rounded-xl border border-rose-500/50 bg-rose-500/15 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div class="flex items-start gap-2.5 text-xs text-rose-200 min-w-0">
            <i class="bi bi-shield-lock-fill text-rose-400 text-base shrink-0 mt-0.5"></i>
            <div class="space-y-0.5">
              <p class="font-bold text-rose-100">
                Actions Paused — Newer Match Data Detected
              </p>
              <p class="text-rose-200/90 leading-snug">
                {{ staleConflict.message }}
              </p>
            </div>
          </div>
          <button
            type="button"
            @click="reloadLatestState({ manual: true })"
            :disabled="isSyncingLatest"
            class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition-colors cursor-pointer disabled:opacity-60 flex items-center justify-center gap-1.5 shrink-0"
          >
            <span v-if="isSyncingLatest" class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
            <i v-else class="bi bi-arrow-repeat"></i>
            <span>{{ isSyncingLatest ? 'Loading Latest...' : 'Load Latest Data' }}</span>
          </button>
        </div>

        <!-- Read-only Completed Match Notice -->
        <div
          v-else-if="matchStatus === 'completed'"
          class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-amber-200"
        >
          <div class="flex items-center gap-2">
            <i class="bi bi-lock-fill text-amber-400 shrink-0"></i>
            <span>
              This match is <strong>Completed</strong>. Scoring controls are locked to protect official results. Click <strong>Re-open Live Scoring</strong> to edit.
            </span>
          </div>
          <span class="text-[11px] font-mono text-amber-300/90 shrink-0">Sync v{{ liveVersion }}</span>
        </div>

        <!-- Alerts -->
        <div v-if="statusNotice" class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs text-emerald-300 flex items-center justify-between gap-2">
          <span>{{ statusNotice }}</span>
          <span class="text-[10px] font-mono text-emerald-400/80 shrink-0">v{{ liveVersion }}</span>
        </div>
        <div v-if="errorNotice || pageFlashError" class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-300">
          {{ errorNotice || pageFlashError }}
        </div>

        <!-- Scoring Rule & Pusher Indicator -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-line text-xs">
          <div class="flex flex-wrap items-center gap-3 text-zinc-400">
            <span>Kill Point: <strong class="text-zinc-200">{{ killMultiplier }} pt</strong></span>
            <span class="text-zinc-600">&middot;</span>
            <span>Top Placements: <strong class="text-zinc-200">{{ placementSummary }}</strong></span>
          </div>
          <div class="flex items-center gap-2">
            <span
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold',
                pusherConfig.enabled
                  ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300'
                  : 'border-amber-500/30 bg-amber-500/10 text-amber-300'
              ]"
            >
              <span :class="['w-1.5 h-1.5 rounded-full', pusherConfig.enabled ? 'bg-emerald-400' : 'bg-amber-400']"></span>
              {{ pusherConfig.enabled ? `Pusher Active (${pusherConfig.cluster})` : 'Pusher Not Configured (Polling Fallback Active)' }}
            </span>
          </div>
        </div>
      </div>

      <!-- OBS Browser Source Link Builder (5 Levels + Layout) -->
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
              <i class="bi bi-display text-gold-light"></i>
              OBS Browser Source Overlay Link
            </h3>
            <p class="text-[11px] text-zinc-400">
              Choose which ranking level to broadcast in OBS (`1920x1080` transparent browser source).
            </p>
          </div>
          <button
            type="button"
            @click="showOtherObsLayers = true"
            class="px-3 py-1.5 rounded-xl bg-elevated hover:bg-line border border-amber-400/35 text-amber-200 hover:text-amber-100 text-xs font-bold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 shrink-0"
          >
            <i class="bi bi-layers-fill text-amber-400"></i>
            <span>Other OBS Layers</span>
            <span class="rounded bg-amber-400/20 px-1.5 py-0.5 text-[10px] font-mono leading-none text-amber-300">
              {{ OBS_EXTRA_LAYERS.length }}
            </span>
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
          <select
            v-model="obsScope"
            class="lg:col-span-2 bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
          >
            <option value="match">Match Live</option>
            <option value="group">{{ isScrim ? 'Slot Standings' : 'Group Standings' }}</option>
            <option v-if="!isScrim" value="round">Round Standings</option>
            <option v-if="!isScrim" value="stage">Stage Standings</option>
            <option v-if="!isScrim" value="tournament">Tournament Overall</option>
          </select>

          <select
            v-if="obsScope !== 'tournament'"
            v-model="obsTargetId"
            class="lg:col-span-3 bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
          >
            <option v-for="opt in obsTargetOptions" :key="opt.id" :value="opt.id">
              {{ opt.label }}
            </option>
          </select>

          <select
            v-model="obsLayout"
            class="lg:col-span-2 bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
          >
            <option value="side">Tactical Wing Side HUD</option>
            <option value="side_pro">LAN Crest Side HUD</option>
            <option value="side_winter">Winter Frost Side HUD</option>
            <option value="table_pro">Arena Duel Board (2-Col)</option>
            <option value="table_winter">Winter Summit Board (1-Col)</option>
            <option value="table">Broadcast Table Frame</option>
          </select>

          <select
            v-if="obsLayout === 'side' || obsLayout === 'side_pro' || obsLayout === 'side_winter'"
            v-model="obsSide"
            class="lg:col-span-2 bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-100 focus:outline-none focus:border-gold"
          >
            <option value="right">Dock Right</option>
            <option value="left">Dock Left</option>
          </select>

          <div :class="[obsScope === 'tournament' && obsLayout !== 'side' && obsLayout !== 'side_pro' && obsLayout !== 'side_winter' ? 'lg:col-span-8' : obsScope === 'tournament' || (obsLayout !== 'side' && obsLayout !== 'side_pro' && obsLayout !== 'side_winter') ? 'lg:col-span-6' : 'lg:col-span-3', 'flex items-center gap-2']">
            <button
              type="button"
              @click="copyObsUrl"
              :disabled="!isSelectedObsMatchLive"
              class="flex-1 px-3 py-2 rounded-xl tx-gold-btn-flat text-xs font-semibold transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed flex items-center justify-center gap-1.5"
            >
              <i :class="['bi', copied ? 'bi-check2' : 'bi-clipboard']"></i>
              <span>{{ copied ? 'Copied OBS URL' : 'Copy OBS URL' }}</span>
            </button>
            <a
              v-if="isSelectedObsMatchLive"
              :href="generatedObsUrl"
              target="_blank"
              rel="noopener"
              class="px-3 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors flex items-center gap-1"
            >
              <i class="bi bi-box-arrow-up-right"></i>
              <span>Preview</span>
            </a>
            <button
              v-else
              type="button"
              disabled
              class="px-3 py-2 rounded-xl bg-elevated border border-line text-zinc-500 text-xs font-semibold opacity-45 cursor-not-allowed flex items-center gap-1"
            >
              <i class="bi bi-lock"></i>
              <span>Preview</span>
            </button>
          </div>
        </div>

        <div
          v-if="!isSelectedObsMatchLive"
          class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-[11px] text-amber-300 flex items-center gap-2"
        >
          <i class="bi bi-shield-lock shrink-0"></i>
          <span>
            OBS live overlay link is locked while match status is <strong class="uppercase">{{ selectedObsMatchStatus }}</strong>. Click <strong>Go Live Now</strong> to activate the link.
          </span>
        </div>

        <div
          :class="[
            'rounded-lg bg-canvas border border-line px-3 py-2 font-mono text-[11px] break-all',
            isSelectedObsMatchLive ? 'text-zinc-400' : 'text-zinc-600 select-none'
          ]"
        >
          {{ isSelectedObsMatchLive ? generatedObsUrl : 'Locked until match status is live' }}
        </div>
      </div>

      <!-- Setup Error State -->
      <div v-if="setupError && !hasOperatorTeams" class="bg-surface border border-line rounded-2xl p-8 text-center space-y-3">
        <i class="bi bi-people text-3xl text-zinc-500 block"></i>
        <p class="text-sm font-semibold text-white">{{ setupError }}</p>
        <Link
          :href="`/organizer/tournaments/${tournament.id}?tab=matches`"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl tx-gold-btn-flat text-xs font-bold"
        >
          Assign Squads in Lineup &amp; Slots
        </Link>
      </div>

      <!-- Main Split Workspace: Operator Controls + Real-Time OBS Mirror -->
      <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <!-- Left: Rapid Score Operator Grid -->
        <div class="xl:col-span-8 space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="text-xs font-semibold text-zinc-300">
              Active Squads: <span class="text-emerald-400">{{ previewState.alive_squads }}</span> / {{ previewState.total_squads }}
              &middot; Alive Players: <span class="text-white">{{ previewState.alive_players }}</span>
            </div>
            <input
              v-model="searchTeam"
              type="search"
              placeholder="Search team name..."
              class="w-full sm:w-56 bg-surface border border-line rounded-xl px-3.5 py-2 text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-gold"
            />
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div
              v-for="row in filteredOperatorTeams"
              :key="row.team_id"
              :class="[
                'rounded-2xl border p-4 space-y-3 transition-colors',
                row.is_eliminated
                  ? 'border-line bg-canvas/70 opacity-70'
                  : 'border-line bg-surface'
              ]"
            >
              <!-- Team Header -->
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span
                      :class="[
                        'px-2 py-0.5 rounded text-[10px] font-mono font-bold',
                        row.is_eliminated
                          ? 'bg-zinc-800 text-zinc-400'
                          : row.rank === 1
                            ? 'bg-amber-500/20 text-amber-300'
                            : 'bg-gold/20 text-zinc-100'
                      ]"
                    >
                      {{ row.is_eliminated ? `OUT #${row.eliminated_rank}` : `RANK #${row.rank}` }}
                    </span>
                    <span
                      v-if="row.slot"
                      class="px-1.5 py-0.5 rounded bg-elevated border border-line text-[10px] font-mono text-gold-light"
                    >
                      Slot #{{ row.slot }}
                    </span>
                    <span class="text-xs font-mono text-zinc-400">{{ row.team_short_name }}</span>
                    <span v-if="isTeamPending(row.team_id)" class="inline-flex items-center gap-1 text-[10px] text-gold-light font-semibold">
                      <span class="w-2.5 h-2.5 border-2 border-gold/30 border-t-gold rounded-full animate-spin"></span>
                      Saving...
                    </span>
                  </div>
                  <h4 class="mt-1 text-sm font-bold text-white truncate">
                    {{ row.team_name }}
                  </h4>
                </div>

                <div class="text-right shrink-0">
                  <div class="text-base font-mono font-black text-white">{{ row.points }} pts</div>
                  <div class="text-[10px] font-mono text-zinc-400">
                    Place {{ row.placement_points }} + Kill {{ row.kill_points }}
                  </div>
                </div>
              </div>

              <!-- Quick Controls: Kills + Alive Pips + Wipe/Revive -->
              <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-line">
                <!-- Kills +/- -->
                <div class="flex items-center gap-1.5">
                  <span class="text-[10px] font-bold uppercase text-zinc-500 mr-1">Kills</span>
                  <button
                    type="button"
                    @click="sendAction(row.team_id, 'kill_minus')"
                    :disabled="row.kills <= 0 || isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                    class="w-7 h-7 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-bold disabled:opacity-40 cursor-pointer"
                  >
                    -
                  </button>
                  <span class="w-7 text-center font-mono text-sm font-bold text-white">{{ row.kills }}</span>
                  <button
                    type="button"
                    @click="sendAction(row.team_id, 'kill_plus')"
                    :disabled="isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                    class="w-7 h-7 rounded-lg tx-gold-btn-flat text-xs font-bold disabled:opacity-40 cursor-pointer"
                  >
                    +1
                  </button>
                </div>

                <!-- Alive Squad Pips -->
                <div class="flex items-center gap-1.5">
                  <span class="text-[10px] font-bold uppercase text-zinc-500">Alive</span>
                  <div class="flex items-center gap-1">
                    <button
                      v-for="count in maxPlayers"
                      :key="count"
                      type="button"
                      @click="sendAction(row.team_id, 'set_values', { alive_players: count, is_eliminated: false })"
                      :disabled="isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                      :class="[
                        'w-5 h-6 rounded border text-[10px] font-mono font-bold transition-colors disabled:opacity-40 cursor-pointer',
                        !row.is_eliminated && count <= Math.max(0, row.alive_players - (row.knocked_players || 0))
                          ? 'bg-emerald-500 border-emerald-400 text-slate-950'
                          : !row.is_eliminated && count <= row.alive_players
                            ? 'bg-rose-500 border-rose-400 text-white'
                            : 'bg-elevated border-line text-zinc-500 hover:text-zinc-200'
                      ]"
                    >
                      {{ count }}
                    </button>
                  </div>
                </div>

                <!-- Knock / Revive Bar Control -->
                <div class="flex items-center gap-1">
                  <span class="text-[10px] font-bold uppercase text-zinc-500 mr-0.5">Knock</span>
                  <button
                    type="button"
                    @click="sendAction(row.team_id, 'knock_minus')"
                    :disabled="row.is_eliminated || (row.knocked_players || 0) <= 0 || isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                    class="w-6 h-7 rounded-lg bg-elevated hover:bg-line border border-line text-emerald-300 text-xs font-bold disabled:opacity-40 cursor-pointer"
                    title="Revive 1 knocked player back to standing"
                  >
                    -
                  </button>
                  <span
                    :class="[
                      'w-6 text-center font-mono text-xs font-bold',
                      !row.is_eliminated && (row.knocked_players || 0) > 0 ? 'text-rose-400' : 'text-zinc-400'
                    ]"
                  >
                    {{ row.is_eliminated ? 0 : (row.knocked_players || 0) }}
                  </span>
                  <button
                    type="button"
                    @click="sendAction(row.team_id, 'knock_plus')"
                    :disabled="row.is_eliminated || (row.knocked_players || 0) >= Math.max(0, row.alive_players - 1) || isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                    class="w-6 h-7 rounded-lg bg-rose-600/25 hover:bg-rose-600/40 border border-rose-500/40 text-rose-300 text-xs font-bold disabled:opacity-40 cursor-pointer"
                    title="Knock 1 player (max alive - 1; at least 1 standing player required)"
                  >
                    +1
                  </button>
                </div>

                <!-- Wipe / WWCD Winner / Revive -->
                <span
                  v-if="isLastSurvivor(row)"
                  class="px-2.5 py-1.5 rounded-lg bg-amber-500/20 border border-amber-400/50 text-amber-300 text-[11px] font-bold flex items-center gap-1"
                  title="Last surviving squad cannot be wiped"
                >
                  <i class="bi bi-trophy-fill text-[10px]"></i>
                  <span>#1 WWCD Winner</span>
                </span>
                <button
                  v-else-if="!row.is_eliminated"
                  type="button"
                  @click="sendAction(row.team_id, 'wipe')"
                  :disabled="isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                  class="px-2.5 py-1.5 rounded-lg bg-rose-600/20 hover:bg-rose-600/35 border border-rose-500/40 text-rose-300 text-[11px] font-bold disabled:opacity-40 cursor-pointer"
                >
                  Wipe Team
                </button>
                <button
                  v-else
                  type="button"
                  @click="sendAction(row.team_id, 'revive')"
                  :disabled="isTeamPending(row.team_id) || finalizeForm.processing || actionsRestricted"
                  class="px-2.5 py-1.5 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/40 text-emerald-300 text-[11px] font-bold disabled:opacity-40 cursor-pointer"
                >
                  Revive
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Right: Real-Time OBS Broadcast Mirror -->
        <div class="xl:col-span-4 xl:sticky xl:top-20 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-400">
              OBS Live Mirror
            </h3>
            <span class="text-[11px] text-gold-light font-semibold flex items-center gap-1.5">
              <span v-if="mirrorLoading" class="w-2.5 h-2.5 border-2 border-gold/30 border-t-gold rounded-full animate-spin"></span>
              <span>{{ obsScopeLabel }} &middot; {{ obsLayoutLabel }}</span>
            </span>
          </div>
          <div class="flex justify-center xl:justify-end">
            <BgmiSideStandings v-if="obsLayout === 'side'" :data="mirrorData" :limit="20" />
            <BgmiSideProStandings v-else-if="obsLayout === 'side_pro'" :data="mirrorData" :limit="20" />
            <WinterSideStandings v-else-if="obsLayout === 'side_winter'" :data="mirrorData" :limit="20" />
            <div v-else class="w-full space-y-2">
              <BgmiProBoard v-if="obsLayout === 'table_pro'" :data="mirrorData" />
              <WinterBoard v-else-if="obsLayout === 'table_winter'" :data="mirrorData" />
              <div v-else class="rounded-xl border border-white/15 bg-[#0d1118]/95 overflow-hidden text-zinc-100">
                <div class="bg-[#151b26] border-b border-white/10 px-4 py-2.5 flex items-center justify-between">
                  <span class="text-xs font-black uppercase tracking-wider text-white">{{ mirrorData.scope_label }}</span>
                  <span class="text-[10px] font-mono text-emerald-400">{{ mirrorData.alive_squads }}/{{ mirrorData.total_squads }} ALIVE</span>
                </div>
                <div class="divide-y divide-white/[0.06] text-[11px]">
                  <div
                    v-for="r in (mirrorData.standings || [])"
                    :key="r.team_id"
                    :class="['grid grid-cols-12 items-center px-3 py-1.5', r.is_eliminated ? 'opacity-40' : '']"
                  >
                    <span class="col-span-2 font-mono font-bold">#{{ r.rank }}</span>
                    <span class="col-span-6 font-bold truncate">{{ r.team_name }}</span>
                    <span class="col-span-2 text-right font-mono text-zinc-400">{{ r.kills }}K</span>
                    <span class="col-span-2 text-right font-mono font-black text-white">{{ r.points }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <OtherObsLayersModal
      :open="showOtherObsLayers"
      :obs-token="obsToken"
      :match-id="match.id"
      :match-status="matchStatus"
      :is-match-live="isMatchLive"
      :event-data="previewState"
      @close="showOtherObsLayers = false"
    />
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';
import BgmiSideStandings from '@/Components/Obs/BgmiSideStandings.vue';
import BgmiSideProStandings from '@/Components/Obs/BgmiSideProStandings.vue';
import BgmiProBoard from '@/Components/Obs/BgmiProBoard.vue';
import WinterSideStandings from '@/Components/Obs/WinterSideStandings.vue';
import WinterBoard from '@/Components/Obs/WinterBoard.vue';
import OtherObsLayersModal from '@/Components/Obs/OtherObsLayersModal.vue';
import { OBS_EXTRA_LAYERS } from '@/Components/Obs/obsLayers';
import { ensureObsBroadcastFonts } from '@/Components/Obs/obsTheme';
import { usePusherLiveOverlay } from '@/Composables/usePusherLiveOverlay';

const props = defineProps({
  match: { type: Object, required: true },
  tournament: { type: Object, default: null },
  scrimSeries: { type: Object, default: null },
  isScrim: { type: Boolean, default: false },
  backUrl: { type: String, default: '' },
  obsToken: { type: String, required: true },
  maxPlayers: { type: Number, default: 4 },
  killMultiplier: { type: Number, default: 1 },
  placementRules: { type: Object, default: () => ({}) },
  liveScores: { type: Array, default: () => [] },
  preview: { type: Object, default: () => ({ standings: [] }) },
  hasSubmittedResults: { type: Boolean, default: false },
  liveVersion: { type: Number, default: 0 },
  setupError: { type: String, default: null },
  pusherConfig: { type: Object, default: () => ({ enabled: false }) },
});

const page = usePage();
const pageFlashError = computed(() => page.props.flash?.error);

const resolvedBackUrl = computed(() => {
  if (props.backUrl) return props.backUrl;
  if (props.isScrim && props.scrimSeries?.id) {
    return `/organizer/scrims/${props.scrimSeries.id}?tab=matches`;
  }
  return props.tournament?.id ? `/organizer/tournaments/${props.tournament.id}?tab=matches` : '/organizer/dashboard';
});

const eventTitle = computed(() => (props.isScrim ? props.scrimSeries?.name : props.tournament?.name) || 'Event');
const currentScrimSession = computed(() => {
  const sessions = props.scrimSeries?.sessions || [];
  return sessions.find((s) => Number(s.id) === Number(props.match.scrim_session_id)) || sessions[0] || null;
});
const subContextName = computed(() => {
  if (props.isScrim) {
    return currentScrimSession.value?.slot_template?.label || 'Scrim Slot';
  }
  return props.match.group?.name || 'Group';
});

const liveRows = ref(props.liveScores);
const previewState = ref(props.preview);
const mirrorData = ref(props.preview);
const mirrorLoading = ref(false);
const matchStatus = ref(props.match.status);
const hasSubmittedState = ref(Boolean(props.hasSubmittedResults));
const liveVersion = ref(Number(props.liveVersion ?? props.match.live_version ?? 0));
const isSyncingLatest = ref(false);
const staleConflict = ref({
  locked: false,
  reason: '',
  message: '',
  incomingVersion: null,
  incomingStatus: '',
});
const isMatchLive = computed(() => matchStatus.value === 'live');
const actionsRestricted = computed(
  () => Boolean(staleConflict.value.locked) || isSyncingLatest.value || matchStatus.value === 'completed'
);
const busyAction = ref('');
const pendingTeams = ref({});
const isTeamPending = (teamId) => Boolean(pendingTeams.value[teamId]);
const isAnyTeamPending = computed(() => Object.values(pendingTeams.value).some(Boolean));
const hasOperatorTeams = computed(() => (previewState.value?.standings || []).length > 0);
const aliveTeamsCount = computed(() => (previewState.value?.standings || []).filter((r) => !r.is_eliminated).length);
const isLastSurvivor = (row) => !row.is_eliminated && aliveTeamsCount.value <= 1;
const statusNotice = ref('');
const errorNotice = ref('');
const searchTeam = ref('');
const copied = ref(false);

const obsScope = ref('match');
const obsTargetId = ref(String(props.match.id));
const obsLayout = ref('side');
const obsSide = ref('right');
const showOtherObsLayers = ref(false);

const finalizeForm = useForm({
  expected_version: Number(props.liveVersion ?? props.match.live_version ?? 0),
});

const tabChannelName = `tournax-live-match-${props.match.id}`;
const tabOriginId = typeof crypto !== 'undefined' && crypto.randomUUID
  ? crypto.randomUUID()
  : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
let tabChannel = null;

const broadcastToLocalTabs = (action, version, status) => {
  if (!tabChannel) return;
  try {
    tabChannel.postMessage({
      match_id: Number(props.match.id),
      action,
      live_version: Number(version),
      match_status: status,
      origin: tabOriginId,
    });
  } catch {
    // Ignore channel errors on restricted browsers
  }
};

const clearStaleConflict = () => {
  staleConflict.value = {
    locked: false,
    reason: '',
    message: '',
    incomingVersion: null,
    incomingStatus: '',
  };
};

const lockForStaleData = (message, reason = 'stale_state', incomingVersion = null, incomingStatus = '') => {
  staleConflict.value = {
    locked: true,
    reason,
    message,
    incomingVersion,
    incomingStatus,
  };
  errorNotice.value = message;
};

const applyFreshState = (payload, notice = '') => {
  if (Array.isArray(payload.live_scores)) {
    liveRows.value = payload.live_scores;
  }
  if (payload.preview) {
    previewState.value = payload.preview;
  }
  if (payload.match_status) {
    matchStatus.value = payload.match_status;
  }
  if (typeof payload.has_submitted_results === 'boolean') {
    hasSubmittedState.value = payload.has_submitted_results;
  }
  if (typeof payload.live_version === 'number') {
    liveVersion.value = payload.live_version;
  }
  clearStaleConflict();
  errorNotice.value = '';
  if (notice) {
    statusNotice.value = notice;
  }
};

const reloadLatestState = async ({ manual = false, notice = '' } = {}) => {
  if (isSyncingLatest.value) return;
  isSyncingLatest.value = true;
  try {
    const response = await axios.get(`/organizer/matches/${props.match.id}/live/state`);
    applyFreshState(
      response.data,
      notice || (manual ? 'Latest match data loaded cleanly.' : 'Synced latest match data from another tab/device.')
    );
    await refreshObsMirror();
  } catch (err) {
    errorNotice.value = err.response?.data?.message || 'Could not load latest match data. Retry Load Latest Data.';
  } finally {
    isSyncingLatest.value = false;
  }
};

const handleExternalSyncEvent = async (payload) => {
  if (!payload || Number(payload.match_id) !== Number(props.match.id)) return;
  if (payload.origin && payload.origin === tabOriginId) return;

  const incomingVersion = typeof payload.live_version === 'number' ? payload.live_version : null;
  if (incomingVersion !== null && incomingVersion <= liveVersion.value) {
    return;
  }

  const action = String(payload.action || 'updated');
  const isSubmission = action === 'finalized' || action === 'official_updated';

  if (isSubmission) {
    lockForStaleData(
      'Someone submitted or finalized results from another tab/device. Actions are restricted while loading the latest data.',
      action === 'finalized' ? 'already_completed' : 'stale_state',
      incomingVersion,
      payload.match_status || ''
    );
    await reloadLatestState({
      notice: action === 'finalized'
        ? 'Match was finalized in another tab/device. Latest official state loaded (read-only).'
        : 'Official results were updated in another tab/device. Latest data loaded.',
    });
    return;
  }

  lockForStaleData(
    'Another tab or device updated live scores. Loading latest match data...',
    'stale_state',
    incomingVersion,
    payload.match_status || ''
  );
  await reloadLatestState({
    notice: 'Live scores synced automatically from another tab/device.',
  });
};

const handleConflictError = (err, fallbackMsg) => {
  const status = err.response?.status;
  const data = err.response?.data || {};
  if (status === 409 || data.conflict) {
    lockForStaleData(
      data.message || 'Someone submitted or updated scores from another tab/device. Load latest data before continuing.',
      data.reason || 'stale_state',
      typeof data.live_version === 'number' ? data.live_version : null,
      data.match_status || ''
    );
    return true;
  }
  errorNotice.value = data.message || fallbackMsg;
  return false;
};

const checkVersionOnFocus = async () => {
  if (document.visibilityState === 'hidden' || isSyncingLatest.value || busyAction.value || finalizeForm.processing) {
    return;
  }
  try {
    const response = await axios.get(`/organizer/matches/${props.match.id}/live/state`);
    const serverVersion = Number(response.data.live_version ?? 0);
    const serverStatus = String(response.data.match_status || '');
    if (serverVersion !== liveVersion.value || serverStatus !== matchStatus.value) {
      applyFreshState(
        response.data,
        serverStatus === 'completed'
          ? 'Match was finalized in another tab/device. Latest state loaded (read-only).'
          : 'Synced latest scores after returning to this tab.'
      );
      await refreshObsMirror();
    }
  } catch {
    // Ignore transient background focus checks
  }
};

const liveChannelName = computed(() =>
  props.isScrim
    ? (props.scrimSeries?.id ? `obs.scrim.${props.scrimSeries.id}` : '')
    : (props.tournament?.id ? `obs.tournament.${props.tournament.id}` : '')
);

usePusherLiveOverlay({
  channelName: liveChannelName.value,
  pusherConfig: props.pusherConfig,
  onScoreEvent: handleExternalSyncEvent,
});

onMounted(() => {
  ensureObsBroadcastFonts();
  if (typeof BroadcastChannel !== 'undefined') {
    tabChannel = new BroadcastChannel(tabChannelName);
    tabChannel.onmessage = (event) => {
      handleExternalSyncEvent(event.data);
    };
  }
  window.addEventListener('focus', checkVersionOnFocus);
  document.addEventListener('visibilitychange', checkVersionOnFocus);
});

onUnmounted(() => {
  if (tabChannel) {
    tabChannel.close();
    tabChannel = null;
  }
  window.removeEventListener('focus', checkVersionOnFocus);
  document.removeEventListener('visibilitychange', checkVersionOnFocus);
});

const placementSummary = computed(() => {
  const entries = Object.entries(props.placementRules || {}).slice(0, 4);
  if (entries.length === 0) return 'Default Rules';
  return entries.map(([pos, pts]) => `#${pos}=${pts}`).join(', ');
});

const filteredOperatorTeams = computed(() => {
  const rows = previewState.value?.standings || [];
  const q = searchTeam.value.trim().toLowerCase();
  const base = !q
    ? rows
    : rows.filter(
        (r) =>
          (r.team_name || '').toLowerCase().includes(q) ||
          (r.team_short_name || '').toLowerCase().includes(q) ||
          (r.slot !== null && r.slot !== undefined && String(r.slot).includes(q))
      );

  // Lock operator cards strictly to assigned match slot order so cards never jump during live score updates
  return [...base].sort((a, b) => {
    const slotA = a.slot !== null && a.slot !== undefined ? Number(a.slot) : Number.MAX_SAFE_INTEGER;
    const slotB = b.slot !== null && b.slot !== undefined ? Number(b.slot) : Number.MAX_SAFE_INTEGER;
    if (slotA !== slotB) {
      return slotA - slotB;
    }
    return Number(a.team_id) - Number(b.team_id);
  });
});

const currentMatchHierarchy = computed(() => {
  const matchId = Number(props.match.id);
  const directGroupId = props.match.group_id ? Number(props.match.group_id) : null;
  const directRoundId = props.match.group?.round_id ? Number(props.match.group.round_id) : null;
  const directStageId = props.match.group?.round?.stage_id ? Number(props.match.group.round.stage_id) : null;

  if (!props.isScrim) {
    for (const stage of props.tournament?.stages || []) {
      for (const round of stage.rounds || []) {
        for (const group of round.groups || []) {
          const found = (group.matches || []).find((m) => Number(m.id) === matchId);
          if (found) {
            return {
              stageId: Number(stage.id),
              stageName: stage.name,
              roundId: Number(round.id),
              roundName: round.name,
              groupId: Number(group.id),
              groupName: group.name,
              match: found,
            };
          }
        }
      }
    }
  }

  return {
    stageId: directStageId,
    stageName: props.match.group?.round?.stage?.name || '',
    roundId: directRoundId,
    roundName: props.match.group?.round?.name || '',
    groupId: directGroupId,
    groupName: props.match.group?.name || '',
    match: props.match,
  };
});

const obsTargetOptions = computed(() => {
  if (props.isScrim) {
    const sessions = props.scrimSeries?.sessions || [];
    const currentSessionId = Number(props.match.scrim_session_id || 0);
    if (obsScope.value === 'group') {
      const matched = sessions.find((s) => Number(s.id) === currentSessionId);
      if (matched) {
        return [{
          id: String(matched.id),
          label: matched.slot_template?.label || `Slot #${matched.id}`,
        }];
      }
      return currentSessionId
        ? [{ id: String(currentSessionId), label: `Slot #${currentSessionId}` }]
        : [];
    }
    const matchedSession = sessions.find((s) => Number(s.id) === currentSessionId);
    const slotLabel = matchedSession?.slot_template?.label || 'Slot';
    return [{
      id: String(props.match.id),
      label: `${slotLabel} → M${props.match.match_number} (${props.match.map || 'Erangel'})`,
    }];
  }

  const hierarchy = currentMatchHierarchy.value;
  if (obsScope.value === 'stage' && hierarchy.stageId) {
    return [{ id: String(hierarchy.stageId), label: hierarchy.stageName || `Stage #${hierarchy.stageId}` }];
  }
  if (obsScope.value === 'round' && hierarchy.roundId) {
    const prefix = hierarchy.stageName ? `${hierarchy.stageName} → ` : '';
    return [{ id: String(hierarchy.roundId), label: `${prefix}${hierarchy.roundName || `Round #${hierarchy.roundId}`}` }];
  }
  if (obsScope.value === 'group' && hierarchy.groupId) {
    const prefix = [hierarchy.stageName, hierarchy.roundName].filter(Boolean).join(' → ');
    return [{
      id: String(hierarchy.groupId),
      label: `${prefix ? `${prefix} → ` : ''}${hierarchy.groupName || `Group #${hierarchy.groupId}`}`,
    }];
  }
  if (obsScope.value === 'match') {
    const groupPrefix = hierarchy.groupName ? `${hierarchy.groupName} → ` : '';
    return [{
      id: String(props.match.id),
      label: `${groupPrefix}M${props.match.match_number} (${props.match.map || 'Erangel'})`,
    }];
  }
  return [{ id: String(props.tournament?.id || props.match.id), label: props.tournament?.name || '' }];
});

const resolvedTargetId = computed(() => {
  if (!props.isScrim && obsScope.value === 'tournament') return String(props.tournament?.id || '');
  const exists = obsTargetOptions.value.some((o) => o.id === obsTargetId.value);
  return exists ? obsTargetId.value : (obsTargetOptions.value[0]?.id || String(props.match.id));
});

const selectedObsMatchStatus = computed(() => {
  const targetMatchId = obsScope.value === 'match' ? Number(resolvedTargetId.value) : Number(props.match.id);
  if (targetMatchId === Number(props.match.id)) {
    return matchStatus.value;
  }
  if (props.isScrim) {
    for (const session of props.scrimSeries?.sessions || []) {
      const found = (session.matches || []).find((m) => Number(m.id) === targetMatchId);
      if (found) return found.status;
    }
    return matchStatus.value;
  }
  for (const stage of props.tournament?.stages || []) {
    for (const round of stage.rounds || []) {
      for (const group of round.groups || []) {
        const found = (group.matches || []).find((m) => Number(m.id) === targetMatchId);
        if (found) return found.status;
      }
    }
  }
  return matchStatus.value;
});

const isSelectedObsMatchLive = computed(() => selectedObsMatchStatus.value === 'live');

const obsScopeLabel = computed(() => {
  if (obsScope.value === 'match') return 'Match Live';
  if (obsScope.value === 'group') return props.isScrim ? 'Slot Standings' : 'Group Standings';
  if (obsScope.value === 'round') return 'Round Standings';
  if (obsScope.value === 'stage') return 'Stage Standings';
  return 'Tournament Overall';
});

const obsLayoutLabel = computed(() => {
  if (obsLayout.value === 'side_winter') return 'Winter Frost Side';
  if (obsLayout.value === 'table_winter') return 'Winter Summit Board';
  if (obsLayout.value === 'side_pro') return 'LAN Crest Side';
  if (obsLayout.value === 'table_pro') return 'Arena Duel Board';
  if (obsLayout.value === 'table') return 'Broadcast Table';
  return 'Tactical Wing Side';
});

const refreshObsMirror = async () => {
  if (obsScope.value === 'match' && resolvedTargetId.value === String(props.match.id)) {
    mirrorData.value = previewState.value;
    return;
  }

  if (!isSelectedObsMatchLive.value) {
    mirrorData.value = previewState.value;
    return;
  }

  mirrorLoading.value = true;
  try {
    const response = await axios.get(`/obs/${props.obsToken}/data`, {
      params: {
        scope: obsScope.value,
        target_id: resolvedTargetId.value,
        match_id: props.match.id,
      },
    });
    mirrorData.value = response.data;
  } catch (err) {
    console.error('Failed to load OBS mirror standings', err);
  } finally {
    mirrorLoading.value = false;
  }
};

watch(obsScope, (newScope) => {
  const hierarchy = currentMatchHierarchy.value;
  if (newScope === 'match') {
    obsTargetId.value = String(props.match.id);
  } else if (newScope === 'group') {
    obsTargetId.value = String(props.isScrim ? (props.match.scrim_session_id || '') : (hierarchy.groupId || ''));
  } else if (newScope === 'round' && hierarchy.roundId) {
    obsTargetId.value = String(hierarchy.roundId);
  } else if (newScope === 'stage' && hierarchy.stageId) {
    obsTargetId.value = String(hierarchy.stageId);
  } else if (newScope === 'tournament' && props.tournament?.id) {
    obsTargetId.value = String(props.tournament.id);
  }

  if (!obsTargetOptions.value.some((o) => o.id === obsTargetId.value)) {
    obsTargetId.value = obsTargetOptions.value[0]?.id || String(props.tournament?.id || props.match.id);
  }
});

watch([obsScope, resolvedTargetId], () => {
  refreshObsMirror();
});

const generatedObsUrl = computed(() => {
  const origin = typeof window !== 'undefined' ? window.location.origin : '';
  const params = new URLSearchParams({
    scope: obsScope.value,
    target_id: resolvedTargetId.value,
    layout: obsLayout.value,
  });
  if (obsScope.value !== 'match') {
    params.set('match_id', String(props.match.id));
  }
  if (obsLayout.value === 'side' || obsLayout.value === 'side_pro' || obsLayout.value === 'side_winter') {
    params.set('side', obsSide.value);
  }
  return `${origin}/obs/${props.obsToken}?${params.toString()}`;
});

const copyObsUrl = async () => {
  if (!isSelectedObsMatchLive.value) return;
  try {
    await navigator.clipboard.writeText(generatedObsUrl.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    errorNotice.value = 'Clipboard copy failed; copy the URL shown below directly.';
  }
};

const sendAction = async (teamId, action, extra = {}) => {
  if (actionsRestricted.value) {
    errorNotice.value = staleConflict.value.message || 'Load latest data or re-open live scoring before editing.';
    return;
  }
  errorNotice.value = '';
  pendingTeams.value = { ...pendingTeams.value, [teamId]: true };
  try {
    const response = await axios.post(`/organizer/matches/${props.match.id}/live/update`, {
      team_id: teamId,
      action,
      expected_version: liveVersion.value,
      ...extra,
    });
    applyFreshState(response.data);
    broadcastToLocalTabs(action, liveVersion.value, matchStatus.value);
    await refreshObsMirror();
  } catch (err) {
    handleConflictError(err, 'Could not update live score.');
  } finally {
    const next = { ...pendingTeams.value };
    delete next[teamId];
    pendingTeams.value = next;
  }
};

const startLive = async () => {
  busyAction.value = 'start';
  errorNotice.value = '';
  try {
    const response = await axios.post(`/organizer/matches/${props.match.id}/live/start`, {
      expected_version: liveVersion.value,
    });
    applyFreshState(response.data, 'Match is now LIVE and broadcasting to OBS.');
    broadcastToLocalTabs('initialized', liveVersion.value, matchStatus.value);
    await refreshObsMirror();
  } catch (err) {
    handleConflictError(err, 'Unable to start live scoring.');
  } finally {
    busyAction.value = '';
  }
};

const loadSubmitted = async () => {
  if (staleConflict.value.locked) {
    await reloadLatestState({ manual: true });
    return;
  }
  busyAction.value = 'load_submitted';
  errorNotice.value = '';
  try {
    const response = await axios.post(`/organizer/matches/${props.match.id}/live/load-submitted`, {
      expected_version: liveVersion.value,
    });
    applyFreshState(response.data, 'Loaded submitted official results into live scorer.');
    broadcastToLocalTabs('loaded_submitted', liveVersion.value, matchStatus.value);
    await refreshObsMirror();
  } catch (err) {
    handleConflictError(err, 'Unable to load submitted match results.');
  } finally {
    busyAction.value = '';
  }
};

const resetLive = async () => {
  if (actionsRestricted.value) {
    errorNotice.value = staleConflict.value.message || 'Load latest data before resetting live scores.';
    return;
  }
  if (!window.confirm('Reset all live kills and eliminations for this match? Official results remain untouched.')) return;
  busyAction.value = 'reset';
  errorNotice.value = '';
  try {
    const response = await axios.post(`/organizer/matches/${props.match.id}/live/reset`, {
      expected_version: liveVersion.value,
    });
    applyFreshState(response.data, 'Live match scores reset cleanly.');
    broadcastToLocalTabs('reset', liveVersion.value, matchStatus.value);
    await refreshObsMirror();
  } catch (err) {
    handleConflictError(err, 'Unable to reset live scores.');
  } finally {
    busyAction.value = '';
  }
};

const finalizeOfficial = () => {
  if (actionsRestricted.value) {
    errorNotice.value = staleConflict.value.message || 'Load latest data before finalizing official results.';
    return;
  }
  if (!window.confirm('Commit these live scores as the FINAL official match results and recalculate all 5-level leaderboards?')) {
    return;
  }
  errorNotice.value = '';
  finalizeForm.expected_version = liveVersion.value;
  finalizeForm.post(`/organizer/matches/${props.match.id}/live/finalize`, {
    onSuccess: () => {
      broadcastToLocalTabs('finalized', liveVersion.value + 1, 'completed');
    },
    onError: () => {
      reloadLatestState();
    },
  });
};
</script>
