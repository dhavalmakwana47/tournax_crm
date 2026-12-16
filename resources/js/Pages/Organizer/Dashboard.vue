<template>
  <OrganizerLayout>
    <template #title>Organizer Hub</template>

    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Top Action & Scope Bar -->
      <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0 max-w-2xl">
          <div class="flex flex-wrap items-center gap-2 mb-1.5">
            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-accent/15 text-blue-400 border border-blue-500/25">
              <i class="bi bi-broadcast"></i>
              Organizer Operations
            </span>
            <span
              v-if="organizationSummary?.configured && organizationSummary?.name"
              class="text-xs font-medium text-zinc-400 truncate"
            >
              {{ organizationSummary.name }}
            </span>
          </div>
          <h3 class="text-base sm:text-lg font-bold text-zinc-100 mb-1">
            {{ statsSummaryHeadline }}
          </h3>
          <p class="text-xs text-zinc-400 leading-relaxed">
            Manage tournament stages, review incoming squad applications, launch live match scoring, and keep your public organisation branding up to date.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
          <Link
            href="/organizer/tournaments/create"
            data-tour="dashboard-create-btn"
            class="bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer inline-flex items-center gap-1.5"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Tournament</span>
          </Link>
          <Link
            href="/organizer/participation-requests"
            data-tour="dashboard-requests-btn"
            class="bg-elevated hover:bg-line/70 border border-line text-zinc-200 text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer inline-flex items-center gap-2"
          >
            <i class="bi bi-inbox"></i>
            <span>Requests Queue</span>
            <span
              v-if="pendingCount > 0"
              class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30"
            >
              {{ pendingCount }}
            </span>
          </Link>
          <Link
            href="/organizer/organization"
            data-tour="dashboard-org-btn"
            class="bg-elevated hover:bg-line/70 border border-line text-zinc-300 text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-colors cursor-pointer inline-flex items-center gap-1.5"
          >
            <i class="bi bi-building"></i>
            <span>Organisation</span>
          </Link>
        </div>
      </div>

      <!-- Interactive Step-by-Step Organizer Tutorial Guide -->
      <TournamentTutorialGuide
        context="dashboard"
        :progress="tutorialProgress"
      />

      <!-- Scoped KPI Widgets -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div
          v-for="stat in displayStats"
          :key="stat.label"
          class="bg-surface border border-line rounded-2xl p-4 sm:p-5 flex flex-col justify-between"
        >
          <div class="flex items-center justify-between gap-2 mb-3">
            <span class="text-[11px] font-semibold text-zinc-400 uppercase tracking-wider truncate">
              {{ stat.label }}
            </span>
            <div
              :class="[
                'w-8 h-8 rounded-lg border flex items-center justify-center text-sm flex-shrink-0',
                stat.highlight
                  ? 'bg-amber-500/10 border-amber-500/30 text-amber-300'
                  : 'bg-elevated border-line text-zinc-300',
              ]"
            >
              <i :class="['bi', stat.icon]"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-zinc-100 mb-0.5">{{ stat.value }}</div>
          <div class="text-[11px] text-zinc-400 leading-snug">{{ stat.sub }}</div>
        </div>
      </div>

      <!-- Tournament Status Scope Strip -->
      <div
        data-tour="dashboard-status-strip"
        class="bg-surface border border-line rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3"
      >
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mr-1">
            Events by Stage:
          </span>
          <span
            v-for="pill in tournamentStatusPills"
            :key="pill.key"
            class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-lg bg-canvas border border-line text-zinc-300"
          >
            <span :class="['w-1.5 h-1.5 rounded-full', pill.dot]"></span>
            <span>{{ pill.label }}</span>
            <span class="font-bold text-zinc-100">{{ pill.count }}</span>
          </span>
        </div>
        <Link
          href="/organizer/tournaments"
          class="text-xs font-semibold text-accent hover:underline inline-flex items-center gap-1"
        >
          <span>Open All Tournaments</span>
          <i class="bi bi-arrow-right text-[11px]"></i>
        </Link>
      </div>

      <!-- Main Layout Body -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column (2/3): Match Operations & Recent Tournaments -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Live & Upcoming Matches -->
          <div data-tour="dashboard-matches-card" class="bg-surface border border-line rounded-2xl p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
              <div>
                <h4 class="text-sm font-bold text-zinc-100 flex items-center gap-2">
                  <i class="bi bi-controller text-accent"></i>
                  <span>Live & Scheduled Match Lobbies</span>
                </h4>
                <p class="text-[11px] text-zinc-500 mt-0.5">
                  Jump directly into live lobby scoring or stage setup across your active events.
                </p>
              </div>
              <div class="flex items-center gap-2 text-[11px] text-zinc-400">
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-300 border border-emerald-500/20 font-semibold">
                  {{ matchStats.live }} Live
                </span>
                <span class="px-2 py-0.5 rounded-md bg-elevated border border-line font-semibold">
                  {{ matchStats.scheduled }} Scheduled
                </span>
              </div>
            </div>

            <div v-if="actionableMatches.length > 0" class="space-y-3">
              <div
                v-for="match in actionableMatches"
                :key="match.id"
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:p-4 bg-canvas border border-line rounded-xl hover:border-zinc-700 transition-colors"
              >
                <div class="min-w-0 space-y-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span
                      :class="[
                        'inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md border',
                        match.status === 'live'
                          ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                          : 'bg-elevated text-zinc-300 border-line',
                      ]"
                    >
                      <span
                        :class="[
                          'w-1.5 h-1.5 rounded-full',
                          match.status === 'live' ? 'bg-emerald-400 animate-pulse' : 'bg-blue-400',
                        ]"
                      ></span>
                      {{ match.status }}
                    </span>
                    <span class="text-sm font-semibold text-zinc-100 truncate">
                      {{ match.name }}
                    </span>
                    <span
                      v-if="match.map"
                      class="text-[11px] px-2 py-0.5 rounded bg-elevated border border-line text-zinc-400"
                    >
                      {{ match.map }}
                    </span>
                  </div>

                  <p class="text-xs text-zinc-400 truncate">
                    {{ match.tournament_name }}
                    <span v-if="match.stage_name"> &middot; {{ match.stage_name }}</span>
                    <span v-if="match.group_name"> &middot; {{ match.group_name }}</span>
                  </p>

                  <div class="flex flex-wrap items-center gap-3 text-[11px] text-zinc-500">
                    <span>
                      <i class="bi bi-people mr-1"></i>
                      {{ match.teams_count }} squad(s) assigned
                    </span>
                    <span v-if="match.scheduled_at">
                      <i class="bi bi-clock mr-1"></i>
                      {{ formatShortDate(match.scheduled_at) }}
                    </span>
                  </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-line">
                  <Link
                    :href="match.live_url"
                    :class="[
                      'text-xs font-semibold px-3 py-2 rounded-lg transition-colors inline-flex items-center gap-1.5',
                      match.status === 'live'
                        ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                        : 'bg-accent hover:bg-accent-hover text-white',
                    ]"
                  >
                    <i class="bi bi-broadcast"></i>
                    <span>{{ match.status === 'live' ? 'Live Scorer' : 'Open Scorer' }}</span>
                  </Link>
                  <Link
                    :href="match.workspace_url"
                    class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors"
                    title="Open Tournament Workspace"
                  >
                    <i class="bi bi-gear text-xs"></i>
                  </Link>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-8 bg-canvas rounded-xl border border-line px-4 space-y-2.5">
              <i class="bi bi-calendar2-check text-2xl text-zinc-600 block"></i>
              <p class="text-xs text-zinc-400">
                No live or scheduled match lobbies queued right now.
              </p>
              <Link
                href="/organizer/tournaments"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent hover:underline"
              >
                <span>Open a tournament to create stages & matches</span>
                <i class="bi bi-arrow-right text-[11px]"></i>
              </Link>
            </div>
          </div>

          <!-- Recent Tournaments -->
          <div data-tour="dashboard-recent-tournaments" class="bg-surface border border-line rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-5">
              <div>
                <h4 class="text-sm font-bold text-zinc-100">Recent Tournaments</h4>
                <p class="text-[11px] text-zinc-500 mt-0.5">
                  Slot capacity, registration state, and quick workspace access.
                </p>
              </div>
              <Link href="/organizer/tournaments" class="text-xs font-semibold text-accent hover:underline">
                View All ({{ stats?.totalTournaments ?? recentTournaments.length }})
              </Link>
            </div>

            <div v-if="recentTournaments.length > 0" class="space-y-3">
              <div
                v-for="t in recentTournaments"
                :key="t.id"
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:p-4 bg-canvas border border-line rounded-xl hover:border-zinc-700 transition-colors"
              >
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                  <div class="w-9 h-9 bg-elevated border border-line rounded-xl flex items-center justify-center text-sm text-zinc-300 flex-shrink-0">
                    <i class="bi bi-trophy"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <h5 class="text-sm font-semibold text-zinc-100 truncate">{{ t.name }}</h5>
                      <span
                        v-if="t.registration?.is_open"
                        class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/25"
                      >
                        Reg Open
                      </span>
                    </div>
                    <p class="text-xs text-zinc-400 mt-0.5 truncate">
                      <span v-if="t.game?.name">{{ t.game.name }} &middot; </span>
                      <span class="capitalize">{{ t.mode }}</span> &middot; {{ formatType(t.tournament_type) }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-3 sm:gap-4 flex-shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-line">
                  <div class="sm:text-right flex sm:block items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-md bg-elevated border border-line text-zinc-300">
                      <span
                        :class="[
                          'w-1.5 h-1.5 rounded-full',
                          t.status === 'live'
                            ? 'bg-emerald-400'
                            : t.status === 'published'
                              ? 'bg-accent'
                              : t.status === 'completed'
                                ? 'bg-zinc-400'
                                : 'bg-zinc-500',
                        ]"
                      ></span>
                      {{ t.status }}
                    </span>
                    <p class="text-[11px] text-zinc-400 sm:mt-1 tabular-nums">
                      {{ t.registration?.joined_teams_count ?? 0 }} / {{ t.max_teams }} squads
                    </p>
                  </div>

                  <div class="flex items-center gap-1.5">
                    <button
                      v-if="t.registration?.public_register_url && t.registration?.is_open"
                      type="button"
                      @click="copyUrl(t.registration.public_register_url, `t-${t.id}`)"
                      class="p-2 text-zinc-400 hover:text-emerald-300 bg-elevated border border-line rounded-lg transition-colors cursor-pointer"
                      :title="copiedKey === `t-${t.id}` ? 'Copied Registration Link!' : 'Copy Registration Link'"
                    >
                      <i :class="['bi text-xs', copiedKey === `t-${t.id}` ? 'bi-check-lg text-emerald-400' : 'bi-link-45deg']"></i>
                    </button>
                    <a
                      v-if="t.slug && (t.status === 'published' || t.status === 'live' || t.status === 'completed')"
                      :href="`/tournaments/${t.slug}`"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors"
                      title="View Public Tournament Page"
                    >
                      <i class="bi bi-box-arrow-up-right text-xs"></i>
                    </a>
                    <Link
                      :href="`/organizer/tournaments/${t.id}/edit`"
                      class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors cursor-pointer"
                      title="Edit Tournament"
                    >
                      <i class="bi bi-pencil text-xs"></i>
                    </Link>
                    <Link
                      :href="`/organizer/tournaments/${t.id}`"
                      class="p-2 text-zinc-400 hover:text-zinc-100 bg-elevated border border-line rounded-lg transition-colors cursor-pointer"
                      title="Manage Workspace"
                    >
                      <i class="bi bi-gear text-xs"></i>
                    </Link>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-10 bg-canvas rounded-xl border border-line p-6 space-y-3">
              <i class="bi bi-trophy text-2xl text-zinc-600 block"></i>
              <p class="text-xs text-zinc-400">No tournaments created yet.</p>
              <Link
                href="/organizer/tournaments/create"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent hover:underline"
              >
                <i class="bi bi-plus-lg"></i> Create your first tournament
              </Link>
            </div>
          </div>
        </div>

        <!-- Right Column (1/3): Requests Queue, Open Signups, Organisation Completeness -->
        <div class="space-y-6">
          <!-- Real Pending Participation Requests -->
          <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 mb-3.5">
              <div class="flex items-center gap-2">
                <h4 class="text-sm font-bold text-zinc-100">Pending Requests</h4>
                <span
                  v-if="pendingCount > 0"
                  class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30"
                >
                  {{ pendingCount }}
                </span>
              </div>
              <Link href="/organizer/participation-requests" class="text-xs font-semibold text-accent hover:underline">
                Manage All
              </Link>
            </div>

            <div v-if="pendingRequestsList.length > 0" class="space-y-3">
              <div
                v-for="req in pendingRequestsList"
                :key="req.id"
                class="p-3 bg-canvas border border-line rounded-xl space-y-2.5"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <p class="text-xs font-semibold text-zinc-100 truncate">{{ req.team_name }}</p>
                      <span
                        v-if="req.short_name"
                        class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-elevated border border-line text-zinc-400"
                      >
                        {{ req.short_name }}
                      </span>
                    </div>
                    <p class="text-[11px] text-zinc-400 truncate mt-0.5">
                      {{ req.tournament?.name || 'Tournament' }}
                    </p>
                    <p class="text-[10px] text-zinc-500 mt-0.5">
                      {{ req.reference_code }} &middot; Capt. {{ req.captain_name }} &middot; {{ req.players?.length ?? 0 }} players
                    </p>
                  </div>

                  <span
                    v-if="isTournamentFull(req)"
                    class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-500/15 text-red-300 border border-red-500/25 flex-shrink-0"
                  >
                    Full
                  </span>
                </div>

                <!-- Quick inline reject reason box -->
                <div v-if="rejectingId === req.id" class="space-y-2 pt-1 border-t border-line">
                  <input
                    v-model="rejectionReason"
                    type="text"
                    placeholder="Reason for rejection (optional)"
                    class="w-full px-2.5 py-1.5 text-xs bg-elevated border border-line rounded-lg text-zinc-200 placeholder-zinc-500 focus:outline-none focus:border-accent"
                  />
                  <div class="flex items-center justify-end gap-1.5">
                    <button
                      type="button"
                      @click="cancelReject"
                      class="px-2.5 py-1 text-[11px] font-medium rounded-lg bg-elevated text-zinc-400 hover:text-zinc-200 border border-line cursor-pointer"
                    >
                      Cancel
                    </button>
                    <button
                      type="button"
                      :disabled="processingId === req.id"
                      @click="submitReject(req.id)"
                      class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-red-600 hover:bg-red-500 text-white disabled:opacity-50 cursor-pointer"
                    >
                      {{ processingId === req.id ? 'Rejecting...' : 'Confirm Reject' }}
                    </button>
                  </div>
                </div>

                <!-- Action Buttons -->
                <div v-else class="flex items-center gap-2 pt-1 border-t border-line">
                  <button
                    type="button"
                    :disabled="processingId === req.id || isTournamentFull(req)"
                    @click="approveRequest(req.id)"
                    class="flex-1 py-1.5 px-2.5 rounded-lg bg-emerald-600/15 hover:bg-emerald-600/25 text-emerald-300 border border-emerald-500/30 text-[11px] font-semibold transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer inline-flex items-center justify-center gap-1"
                  >
                    <i class="bi bi-check-lg"></i>
                    <span>{{ processingId === req.id ? 'Adding...' : 'Accept & Add' }}</span>
                  </button>
                  <button
                    type="button"
                    :disabled="processingId === req.id"
                    @click="openReject(req.id)"
                    class="py-1.5 px-2.5 rounded-lg bg-elevated hover:bg-red-500/10 text-zinc-400 hover:text-red-300 border border-line hover:border-red-500/30 text-[11px] font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1"
                  >
                    <i class="bi bi-x-lg"></i>
                    <span>Reject</span>
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-6 bg-canvas border border-line rounded-xl px-4 space-y-2">
              <i class="bi bi-check2-circle text-xl text-emerald-400 block"></i>
              <p class="text-xs text-zinc-400">No pending squad requests right now.</p>
              <Link
                href="/organizer/participation-requests"
                class="inline-block text-[11px] font-semibold text-accent hover:underline"
              >
                Manage registration forms
              </Link>
            </div>
          </div>

          <!-- Open Public Registration Links -->
          <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
              <h4 class="text-sm font-bold text-zinc-100">Open Registration Links</h4>
              <span class="text-[11px] font-semibold text-zinc-400">
                {{ stats?.openRegistrationsCount ?? openRegistrationTournaments.length }} live
              </span>
            </div>

            <div v-if="openRegistrationTournaments.length > 0" class="space-y-2.5">
              <div
                v-for="item in openRegistrationTournaments"
                :key="item.id"
                class="p-3 bg-canvas border border-line rounded-xl space-y-2"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-zinc-100 truncate">{{ item.name }}</p>
                    <p class="text-[11px] text-zinc-400 mt-0.5 tabular-nums">
                      {{ item.joined_teams_count }} / {{ item.max_teams }} squads &middot; {{ item.remaining_slots }} left
                    </p>
                  </div>
                  <span
                    v-if="item.registration_end"
                    class="text-[10px] text-zinc-400 bg-elevated border border-line px-1.5 py-0.5 rounded flex-shrink-0"
                  >
                    Closes {{ formatShortDate(item.registration_end) }}
                  </span>
                </div>

                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    @click="copyUrl(item.public_register_url, `open-${item.id}`)"
                    class="flex-1 py-1.5 px-2.5 text-[11px] font-semibold rounded-lg bg-elevated hover:bg-line/70 border border-line text-zinc-200 transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5"
                  >
                    <i :class="['bi', copiedKey === `open-${item.id}` ? 'bi-check-lg text-emerald-400' : 'bi-clipboard']"></i>
                    <span>{{ copiedKey === `open-${item.id}` ? 'Copied Link!' : 'Copy Signup URL' }}</span>
                  </button>
                  <a
                    :href="item.public_register_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="py-1.5 px-2.5 text-[11px] font-semibold rounded-lg bg-elevated hover:bg-line/70 border border-line text-zinc-300 transition-colors"
                    title="Open Public Form"
                  >
                    <i class="bi bi-box-arrow-up-right"></i>
                  </a>
                </div>
              </div>
            </div>

            <div v-else class="p-3.5 bg-canvas border border-line rounded-xl space-y-2">
              <p class="text-xs text-zinc-400 leading-relaxed">
                No tournament signup forms are currently open. Publish a tournament with a registration window to share a team join link.
              </p>
              <Link
                href="/organizer/participation-requests"
                class="inline-flex items-center gap-1 text-[11px] font-semibold text-accent hover:underline"
              >
                <span>Toggle signup links</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
            </div>
          </div>

          <!-- Organisation Profile Status -->
          <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3.5">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <img
                  v-if="organizationSummary?.logoUrl"
                  :src="organizationSummary.logoUrl"
                  alt="Organisation logo"
                  class="w-10 h-10 rounded-xl object-cover border border-line flex-shrink-0"
                />
                <div
                  v-else
                  class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center text-zinc-400 flex-shrink-0"
                >
                  <i class="bi bi-building"></i>
                </div>
                <div class="min-w-0">
                  <h4 class="text-sm font-bold text-zinc-100 truncate">
                    {{ organizationSummary?.name || 'Organisation Profile' }}
                  </h4>
                  <p class="text-[11px] text-zinc-400">
                    {{ organizationSummary?.completionPercent ?? 0 }}% complete
                    <span v-if="(organizationSummary?.linksCount ?? 0) > 0">
                      &middot; {{ organizationSummary.linksCount }} social link(s)
                    </span>
                  </p>
                </div>
              </div>
            </div>

            <div class="w-full h-1.5 bg-canvas rounded-full overflow-hidden border border-line">
              <div
                class="h-full bg-accent transition-all duration-300"
                :style="{ width: `${organizationSummary?.completionPercent ?? 0}%` }"
              ></div>
            </div>

            <div class="grid grid-cols-2 gap-1.5 text-[11px]">
              <div
                v-for="check in orgChecklist"
                :key="check.label"
                class="flex items-center gap-1.5 text-zinc-400"
              >
                <i
                  :class="[
                    'bi',
                    check.done ? 'bi-check-circle-fill text-emerald-400' : 'bi-circle text-zinc-600',
                  ]"
                ></i>
                <span :class="check.done ? 'text-zinc-200' : 'text-zinc-500'">{{ check.label }}</span>
              </div>
            </div>

            <Link
              href="/organizer/organization"
              class="w-full py-2 px-3 rounded-xl bg-elevated hover:bg-line/70 border border-line text-zinc-200 text-xs font-semibold transition-colors inline-flex items-center justify-center gap-1.5"
            >
              <i class="bi bi-pencil-square"></i>
              <span>{{ organizationSummary?.configured ? 'Update Organisation Info' : 'Set Up Organisation' }}</span>
            </Link>
          </div>
        </div>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../Layouts/OrganizerLayout.vue';
import TournamentTutorialGuide from '../../Components/Organizer/TournamentTutorialGuide.vue';
import { useOrganizerTour } from '../../Composables/useOrganizerTour';

const props = defineProps({
  tournaments: {
    type: Object,
    default: () => ({ data: [] }),
  },
  pendingRequests: {
    type: Object,
    default: () => ({ data: [] }),
  },
  actionableMatches: {
    type: Array,
    default: () => [],
  },
  openRegistrationTournaments: {
    type: Array,
    default: () => [],
  },
  organizationSummary: {
    type: Object,
    default: () => ({
      configured: false,
      name: null,
      logoUrl: null,
      hasLogo: false,
      hasContactEmail: false,
      hasBio: false,
      linksCount: 0,
      completionPercent: 0,
    }),
  },
  stats: {
    type: Object,
    default: () => ({}),
  },
});

const recentTournaments = computed(() => props.tournaments?.data || []);
const pendingRequestsList = computed(() => props.pendingRequests?.data || []);
const matchStats = computed(() => ({
  live: Number(props.stats?.matchStats?.live ?? 0),
  scheduled: Number(props.stats?.matchStats?.scheduled ?? 0),
  completed: Number(props.stats?.matchStats?.completed ?? 0),
  total: Number(props.stats?.matchStats?.total ?? 0),
}));

const pendingCount = computed(() =>
  Number(props.stats?.pendingRequestsCount ?? pendingRequestsList.value.length),
);

const byStatus = computed(() => ({
  live: Number(props.stats?.byStatus?.live ?? 0),
  published: Number(props.stats?.byStatus?.published ?? 0),
  draft: Number(props.stats?.byStatus?.draft ?? 0),
  completed: Number(props.stats?.byStatus?.completed ?? 0),
}));

const primaryTournament = computed(() => recentTournaments.value[0] || null);
const tutorialProgress = computed(() => ({
  orgConfigured: Boolean(props.organizationSummary?.configured),
  hasTournament: Number(props.stats?.totalTournaments ?? recentTournaments.value.length) > 0,
  tournamentId: primaryTournament.value?.id ?? null,
  tournamentName: primaryTournament.value?.name ?? null,
  hasPublished: (byStatus.value.published + byStatus.value.live + byStatus.value.completed) > 0,
  hasGroups: recentTournaments.value.some((t) => Array.isArray(t.stages) && t.stages.length > 0)
    || matchStats.value.total > 0,
  hasTeams: Number(props.stats?.totalEnrolledTeams ?? 0) > 0,
  teamsCount: Number(props.stats?.totalEnrolledTeams ?? 0),
  hasSeededTeams: matchStats.value.total > 0
    || (Number(props.stats?.totalEnrolledTeams ?? 0) > 0 && byStatus.value.live > 0),
  hasMatches: matchStats.value.total > 0,
  matchesCount: matchStats.value.total,
  hasCompletedMatch: matchStats.value.completed > 0,
  hasCompletedTournament: byStatus.value.completed > 0,
}));

const statsSummaryHeadline = computed(() => {
  if (matchStats.value.live > 0) {
    return `${matchStats.value.live} live match lobby active right now`;
  }
  if (pendingCount.value > 0) {
    return `${pendingCount.value} team application${pendingCount.value === 1 ? '' : 's'} awaiting your review`;
  }
  if (Number(props.stats?.totalTournaments ?? 0) > 0) {
    return 'Tournament & Match Operations Overview';
  }
  return 'Host your next Championship';
});

const displayStats = computed(() => [
  {
    label: 'Active Events',
    value: String(props.stats?.activeTournaments ?? byStatus.value.live + byStatus.value.published),
    sub: `${byStatus.value.live} live · ${byStatus.value.published} published`,
    icon: 'bi-trophy',
    highlight: false,
  },
  {
    label: 'Enrolled Squads',
    value: String(props.stats?.totalEnrolledTeams ?? 0),
    sub: `Across ${props.stats?.totalTournaments ?? recentTournaments.value.length} event(s)`,
    icon: 'bi-people',
    highlight: false,
  },
  {
    label: 'Match Lobbies',
    value: String(matchStats.value.total),
    sub: `${matchStats.value.live} live · ${matchStats.value.scheduled} next · ${matchStats.value.completed} done`,
    icon: 'bi-controller',
    highlight: false,
  },
  {
    label: 'Pending Requests',
    value: String(pendingCount.value),
    sub: `${props.stats?.openRegistrationsCount ?? 0} open signup link(s)`,
    icon: 'bi-inbox',
    highlight: pendingCount.value > 0,
  },
]);

const tournamentStatusPills = computed(() => [
  { key: 'live', label: 'Live', count: byStatus.value.live, dot: 'bg-emerald-400' },
  { key: 'published', label: 'Published', count: byStatus.value.published, dot: 'bg-accent' },
  { key: 'draft', label: 'Draft', count: byStatus.value.draft, dot: 'bg-zinc-500' },
  { key: 'completed', label: 'Completed', count: byStatus.value.completed, dot: 'bg-zinc-300' },
]);

const orgChecklist = computed(() => [
  { label: 'Org Name', done: Boolean(props.organizationSummary?.name) },
  { label: 'Brand Logo', done: Boolean(props.organizationSummary?.hasLogo) },
  { label: 'Contact Email', done: Boolean(props.organizationSummary?.hasContactEmail) },
  { label: 'Public Bio', done: Boolean(props.organizationSummary?.hasBio) },
]);

const processingId = ref(null);
const rejectingId = ref(null);
const rejectionReason = ref('');
const copiedKey = ref(null);

const isTournamentFull = (req) => {
  const maxTeams = Number(req?.tournament?.max_teams ?? 0);
  const joined = Number(req?.tournament?.joined_teams_count ?? 0);
  return maxTeams > 0 && joined >= maxTeams;
};

const approveRequest = (requestId) => {
  processingId.value = requestId;
  router.post(
    '/organizer/participation-requests/approve',
    { request_id: requestId },
    {
      preserveScroll: true,
      onFinish: () => {
        processingId.value = null;
      },
    },
  );
};

const openReject = (requestId) => {
  rejectingId.value = requestId;
  rejectionReason.value = '';
};

const cancelReject = () => {
  rejectingId.value = null;
  rejectionReason.value = '';
};

const submitReject = (requestId) => {
  processingId.value = requestId;
  router.post(
    '/organizer/participation-requests/reject',
    {
      request_id: requestId,
      rejection_reason: rejectionReason.value.trim() || null,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        rejectingId.value = null;
        rejectionReason.value = '';
      },
      onFinish: () => {
        processingId.value = null;
      },
    },
  );
};

const copyUrl = async (relativeUrl, key) => {
  if (!relativeUrl) return;
  const fullUrl = relativeUrl.startsWith('http')
    ? relativeUrl
    : `${window.location.origin}${relativeUrl}`;

  try {
    await navigator.clipboard.writeText(fullUrl);
    copiedKey.value = key;
    window.setTimeout(() => {
      if (copiedKey.value === key) copiedKey.value = null;
    }, 2000);
  } catch {
    window.prompt('Copy this registration link:', fullUrl);
  }
};

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

const formatShortDate = (iso) => {
  if (!iso) return '';
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
};
const { active: tourActive, temporarilyDismissed, hasSeenTour, startTour } = useOrganizerTour();

onMounted(() => {
  if (
    !tourActive.value
    && !temporarilyDismissed.value
    && !hasSeenTour()
    && Number(props.stats?.totalTournaments ?? recentTournaments.value.length) === 0
  ) {
    window.setTimeout(() => {
      startTour('dashboard', { enableAutoPlay: false });
    }, 450);
  }
});
</script>
