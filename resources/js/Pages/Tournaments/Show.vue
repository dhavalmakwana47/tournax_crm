<template>
  <Head :title="`${tournament.name} — ${tournament.game?.name || 'Esports'} Tournament & Standings | TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full overflow-x-hidden">
      <!-- Top Hero Header -->
      <section class="relative overflow-hidden border-b border-line bg-surface/40">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
          <img
            :src="getTournamentBgUrl(tournament.id)"
            alt=""
            class="w-full h-full object-cover object-center opacity-20"
          />
          <div class="absolute inset-0 bg-gradient-to-b from-canvas/75 via-surface/85 to-canvas"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-10 space-y-5 sm:space-y-6 min-w-0">
          <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3">
            <Link
              href="/tournaments"
              class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-medium text-zinc-300 transition-colors"
            >
              <i class="bi bi-arrow-left"></i>
              <span>All Tournaments</span>
            </Link>

            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
              <span :class="statusBadgeClass(tournament.status)">
                <span :class="statusDotClass(tournament.status)"></span>
                <span>{{ statusBadgeText(tournament.status) }}</span>
              </span>
              <span
                v-if="tournament.game?.name"
                class="px-2.5 py-1 rounded-lg bg-elevated border border-line text-[11px] font-semibold text-zinc-200"
              >
                {{ tournament.game.name }}
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-canvas border border-line text-[11px] font-mono uppercase text-zinc-300">
                {{ tournament.mode }}
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-canvas border border-line text-[11px] capitalize text-zinc-400">
                {{ formatLabel(tournament.tournament_type) }}
              </span>
            </div>
          </div>

          <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5 sm:gap-6">
            <div class="space-y-2.5 sm:space-y-3 max-w-3xl min-w-0">
              <h1 class="text-xl sm:text-3xl lg:text-4xl font-bold text-zinc-100 tracking-tight break-words">
                {{ tournament.name }}
              </h1>
              <p class="text-xs sm:text-base text-zinc-400 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]">
                {{ tournament.description || 'Competitive esports tournament hosted on TournaX with configured stages, lobby groups, and verified scoring.' }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto flex-shrink-0">
              <template v-if="tournament.registration?.is_open && tournament.registration?.public_register_url">
                <Link
                  v-if="isPlayerUser"
                  :href="tournament.registration.public_register_url"
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-3 bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-semibold rounded-xl transition-colors"
                >
                  <i class="bi bi-pencil-square"></i>
                  <span>Register Team</span>
                  <i class="bi bi-arrow-right"></i>
                </Link>
                <Link
                  v-else-if="!authUser"
                  :href="`/portal/login?role=player&redirect=${encodeURIComponent(tournament.registration.public_register_url)}`"
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-3 bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-semibold rounded-xl transition-colors"
                >
                  <i class="bi bi-box-arrow-in-right"></i>
                  <span>Sign in as Player to Register</span>
                </Link>
                <span
                  v-else
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
                >
                  <i class="bi bi-shield-lock"></i>
                  <span>Registration Open (Players Only)</span>
                </span>
              </template>
              <span
                v-else-if="tournament.status === 'published'"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
              >
                <i :class="['bi', tournament.registration?.state === 'upcoming' ? 'bi-clock-history text-amber-300' : 'bi-lock-fill']"></i>
                <span>{{ tournament.registration?.public_label || 'Registration Closed' }}</span>
              </span>
              <span
                v-else-if="tournament.status === 'live'"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-semibold"
              >
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Matches Live Now</span>
              </span>
              <span
                v-else
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-semibold"
              >
                <i class="bi bi-flag-fill"></i>
                <span>Event Completed</span>
              </span>
            </div>
          </div>

          <!-- Key Telemetry Strip -->
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 pt-2">
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Participants</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ participantsList.length }} / {{ tournament.max_teams || '∞' }} Teams
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Squad Size</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ tournament.max_players_per_team }} Players
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Stages</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ stagesList.length }} {{ stagesList.length === 1 ? 'Stage' : 'Stages' }}
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Scoring Mode</p>
              <p class="text-xs sm:text-sm font-semibold text-zinc-100 mt-1 capitalize truncate">
                {{ formatLabel(tournament.settings?.leaderboard_type || 'Points') }}
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Start Date</p>
              <p class="text-xs font-mono font-semibold text-zinc-200 mt-1.5 truncate">
                {{ formatDate(tournament.start_date) }}
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">End Date</p>
              <p class="text-xs font-mono font-semibold text-zinc-200 mt-1.5 truncate">
                {{ formatDate(tournament.end_date) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Body -->
      <section class="max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-10 min-w-0">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
          <!-- Left Main Content (Format & Participants Tabs) -->
          <div id="tournament-tabs-bar" class="lg:col-span-8 min-w-0 space-y-5 sm:space-y-6">
            <!-- View Selector Tabs -->
            <div class="bg-surface border border-line rounded-2xl p-2 flex flex-wrap items-center gap-1.5 sm:gap-2">
              <button
                type="button"
                @click="activeTab = 'format'"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'format'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-diagram-3"></i>
                <span>Format &amp; Schedule</span>
                <span class="px-1.5 py-0.5 rounded-md bg-elevated text-[10px] font-mono text-zinc-300">
                  {{ stagesList.length }}
                </span>
              </button>

              <button
                type="button"
                @click="activeTab = 'standings'"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'standings'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-trophy"></i>
                <span>Standings</span>
                <span class="px-1.5 py-0.5 rounded-md bg-elevated text-[10px] font-mono text-zinc-300">
                  {{ standingsRows.length }}
                </span>
              </button>

              <button
                type="button"
                @click="activeTab = 'participants'"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'participants'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-people"></i>
                <span>Participants</span>
                <span class="px-1.5 py-0.5 rounded-md bg-elevated text-[10px] font-mono text-zinc-300">
                  {{ participantsList.length }}
                </span>
              </button>

              <button
                type="button"
                @click="switchPublicTab('polls')"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'polls'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-check2-square"></i>
                <span>Polls</span>
                <span
                  v-if="pollsList.length > 0"
                  :class="[
                    'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                    activePollsCount > 0 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-elevated text-zinc-300'
                  ]"
                >
                  {{ activePollsCount > 0 ? `${activePollsCount} Live` : pollsList.length }}
                </span>
              </button>

              <button
                type="button"
                @click="activeTab = 'rules'"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'rules'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-shield-check"></i>
                <span>Rules &amp; Settings</span>
              </button>

              <button
                type="button"
                @click="activeTab = 'organiser'"
                :class="[
                  'inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap flex-shrink-0',
                  activeTab === 'organiser'
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
                ]"
              >
                <i class="bi bi-building"></i>
                <span>Organiser</span>
              </button>
            </div>

            <!-- TAB 1: CONFIGURED FORMAT & SCHEDULE -->
            <div v-if="activeTab === 'format'" class="space-y-5 min-w-0">
              <!-- Live Poll Banner inside Summary -->
              <div
                v-if="activePollsCount > 0"
                class="bg-surface border border-accent/40 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
              >
                <div class="space-y-1 min-w-0">
                  <div class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Live Community Polls ({{ activePollsCount }})</span>
                  </div>
                  <p class="text-xs sm:text-sm font-bold text-zinc-100 truncate">
                    {{ firstActivePoll?.title }}
                  </p>
                </div>
                <button
                  type="button"
                  @click="switchPublicTab('polls')"
                  class="px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold transition-colors shrink-0 cursor-pointer"
                >
                  Open Polls →
                </button>
              </div>

              <!-- Easy Stage Roadmap Flow -->
              <div
                v-if="stagesList.length > 0"
                class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                    Tournament Format Flow
                  </h2>
                  <span class="text-[11px] text-zinc-500">
                    {{ totalRoundsCount }} Rounds · {{ totalGroupsCount }} Groups · {{ totalMatchesCount }} Matches
                  </span>
                </div>

                <div class="flex flex-wrap items-center gap-2 min-w-0">
                  <template v-for="(stage, idx) in stagesList" :key="`step-${stage.id}`">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-canvas border border-line max-w-full min-w-0">
                      <span class="w-5 h-5 rounded-md bg-accent/15 border border-blue-500/25 text-blue-300 text-[10px] font-mono font-bold flex items-center justify-center flex-shrink-0">
                        {{ idx + 1 }}
                      </span>
                      <div class="min-w-0">
                        <p class="text-xs font-semibold text-zinc-100 truncate">{{ stage.name }}</p>
                        <p class="text-[10px] text-zinc-500 capitalize truncate">
                          {{ formatLabel(stage.stage_type) }} · {{ stage.rounds?.length || 0 }} rounds
                        </p>
                      </div>
                    </div>
                    <i v-if="idx < stagesList.length - 1" class="hidden sm:inline bi bi-arrow-right text-zinc-600 text-xs"></i>
                  </template>
                </div>
              </div>

              <!-- Stage Cards -->
              <div v-if="stagesList.length > 0" class="space-y-4">
                <div
                  v-for="(stage, stageIndex) in stagesList"
                  :key="stage.id"
                  class="bg-surface border border-line rounded-2xl overflow-hidden"
                >
                  <div class="px-4 sm:px-5 py-4 border-b border-line flex flex-wrap items-center justify-between gap-3 bg-elevated/30">
                    <div class="flex items-center gap-3 min-w-0">
                      <span class="w-7 h-7 rounded-xl bg-accent/15 border border-blue-500/25 text-blue-300 text-xs font-mono font-bold flex items-center justify-center flex-shrink-0">
                        S{{ stageIndex + 1 }}
                      </span>
                      <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-bold text-zinc-100 truncate">
                          {{ stage.name }}
                        </h3>
                        <p class="text-[11px] text-zinc-400 capitalize">
                          {{ formatLabel(stage.stage_type) }}
                        </p>
                      </div>
                    </div>

                    <span class="px-2.5 py-1 rounded-lg bg-canvas border border-line text-[10px] font-semibold uppercase tracking-wider text-zinc-300">
                      {{ formatLabel(stage.status) }}
                    </span>
                  </div>

                  <div class="p-4 sm:p-5 space-y-4">
                    <!-- Qualification Rules Banner -->
                    <div
                      v-if="stage.qualification_rules?.length"
                      class="p-3 rounded-xl bg-accent/10 border border-blue-500/20 flex flex-wrap items-center gap-2 text-xs text-blue-200"
                    >
                      <i class="bi bi-arrow-up-right-circle text-blue-400"></i>
                      <span class="font-semibold">Advancement:</span>
                      <span
                        v-for="rule in stage.qualification_rules"
                        :key="rule.id"
                        class="px-2 py-0.5 rounded-lg bg-canvas/80 border border-blue-500/20 text-[11px]"
                      >
                        {{ formatQualificationRule(rule) }}
                      </span>
                    </div>

                    <!-- Rounds inside Stage -->
                    <div v-if="stage.rounds?.length" class="space-y-4">
                      <div
                        v-for="round in stage.rounds"
                        :key="round.id"
                        class="rounded-xl bg-canvas border border-line p-3.5 sm:p-4 space-y-3"
                      >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                          <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-zinc-100">
                              {{ round.name || `Round ${round.round_number}` }}
                            </span>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-elevated border border-line text-zinc-400">
                              {{ round.groups?.length || 0 }} {{ (round.groups?.length || 0) === 1 ? 'Group' : 'Groups' }}
                            </span>
                          </div>

                          <span class="text-[10px] uppercase tracking-wider text-zinc-500">
                            {{ formatLabel(round.status) }}
                          </span>
                        </div>

                        <!-- Groups Grid -->
                        <div
                          v-if="round.groups?.length"
                          class="grid grid-cols-1 md:grid-cols-2 gap-3"
                        >
                          <div
                            v-for="group in round.groups"
                            :key="group.id"
                            class="p-3.5 rounded-xl bg-surface border border-line space-y-3 min-w-0"
                          >
                            <div class="flex items-center justify-between gap-2">
                              <h4 class="text-xs font-bold text-zinc-100 truncate">
                                {{ group.name }}
                              </h4>
                              <span class="text-[10px] font-mono text-zinc-400 flex-shrink-0">
                                {{ group.teams_count }} Squads · {{ group.matches?.length || 0 }} Matches
                              </span>
                            </div>

                            <!-- Assigned Teams Badges -->
                            <div v-if="group.teams?.length" class="flex flex-wrap gap-1.5">
                              <span
                                v-for="team in group.teams"
                                :key="team.id"
                                class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] font-medium text-zinc-300"
                              >
                                {{ team.short_name || team.name }}
                              </span>
                            </div>

                            <!-- Matches Schedule -->
                            <div v-if="group.matches?.length" class="space-y-1.5 pt-1 border-t border-line">
                              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Matches</p>
                              <div
                                v-for="match in group.matches"
                                :key="match.id"
                                class="flex items-center justify-between gap-2 text-[11px] px-2.5 py-1.5 rounded-lg bg-canvas border border-line"
                              >
                                <div class="flex items-center gap-2 min-w-0">
                                  <span class="font-mono text-zinc-400">#{{ match.match_number }}</span>
                                  <span class="text-zinc-200 font-medium truncate">
                                    {{ match.name || `Match ${match.match_number}` }}
                                  </span>
                                  <span v-if="match.map" class="text-[10px] text-zinc-500 truncate">
                                    · {{ match.map }}
                                  </span>
                                </div>
                                <span class="text-[10px] capitalize text-zinc-400 flex-shrink-0">
                                  {{ formatLabel(match.status) }}
                                </span>
                              </div>
                            </div>

                            <!-- Point System Summary -->
                            <div v-if="group.point_system" class="pt-1 border-t border-line space-y-1.5">
                              <div class="flex items-center justify-between gap-2 text-[10px]">
                                <span class="uppercase tracking-wider text-zinc-500">
                                  Scoring: {{ group.point_system.name }}
                                </span>
                                <span class="font-mono font-semibold text-blue-300">
                                  +{{ group.point_system.kill_point }} / Kill
                                </span>
                              </div>
                              <div v-if="group.point_system.rules?.length" class="flex flex-wrap gap-1">
                                <span
                                  v-for="rule in group.point_system.rules.slice(0, 8)"
                                  :key="rule.placement"
                                  class="px-1.5 py-0.5 rounded bg-canvas border border-line text-[10px] font-mono text-zinc-300"
                                >
                                  #{{ rule.placement }}: {{ rule.placement_points }}pt
                                </span>
                                <span
                                  v-if="group.point_system.rules.length > 8"
                                  class="px-1.5 py-0.5 rounded bg-canvas border border-line text-[10px] text-zinc-500"
                                >
                                  +{{ group.point_system.rules.length - 8 }} more
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>

                        <p v-else class="text-xs text-zinc-500 italic">
                          Groups will be published for this round soon.
                        </p>
                      </div>
                    </div>

                    <p v-else class="text-xs text-zinc-500 italic">
                      Rounds for this stage are being configured.
                    </p>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2"
              >
                <i class="bi bi-diagram-3 text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-bold text-zinc-200">Bracket Format Pending</h3>
                <p class="text-xs text-zinc-400">
                  The organiser has not published stage and round lobbies yet. Check back closer to the start date.
                </p>
              </div>
            </div>

            <!-- TAB 2: OFFICIAL SUBMITTED STANDINGS -->
            <div v-else-if="activeTab === 'standings'" class="space-y-4 min-w-0">
              <!-- Scope Selector Bar -->
              <div class="bg-surface border border-line rounded-2xl p-4 space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-elevated border border-line text-[10px] font-bold uppercase tracking-wider text-zinc-300">
                        Official Standings
                      </span>
                      <h2 class="text-sm font-bold text-zinc-100 truncate">
                        {{ currentScopeTitle }}
                      </h2>
                    </div>
                    <p class="text-[11px] text-zinc-500 mt-1">
                      {{ standingsRows.length }} {{ standingsRows.length === 1 ? 'Squad' : 'Squads' }} Ranked
                    </p>
                  </div>

                  <div class="relative w-full sm:w-64">
                    <i class="bi bi-search text-zinc-500 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                      id="standings-search"
                      v-model="standingsSearch"
                      type="text"
                      placeholder="Filter teams in standings..."
                      class="w-full pl-8 pr-3 py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent"
                    />
                  </div>
                </div>

                <!-- Cascading Overall -> Stage -> Round -> Group -> Match Pill Strips -->
                <div v-if="stagesList.length > 0" class="pt-3 border-t border-line space-y-2.5">
                  <!-- Stage Row -->
                  <div class="flex flex-col sm:flex-row sm:items-start gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Stage
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectStandingsStage('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsStageId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        Overall
                      </button>

                      <button
                        v-for="stage in stagesList"
                        :key="stage.id"
                        type="button"
                        @click="selectStandingsStage(stage.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsStageId === String(stage.id)
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ stage.name }}
                      </button>
                    </div>
                  </div>

                  <!-- Round Row -->
                  <div
                    v-if="standingsStageId !== 'all' && availableStandingsRounds.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-2"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Round
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectStandingsRound('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsRoundId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Rounds
                      </button>

                      <button
                        v-for="round in availableStandingsRounds"
                        :key="round.id"
                        type="button"
                        @click="selectStandingsRound(round.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsRoundId === round.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ round.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Group Row -->
                  <div
                    v-if="standingsStageId !== 'all' && availableStandingsGroups.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-2"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Group
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectStandingsGroup('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsGroupId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Groups
                      </button>

                      <button
                        v-for="grp in availableStandingsGroups"
                        :key="grp.id"
                        type="button"
                        @click="selectStandingsGroup(grp.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsGroupId === grp.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ grp.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Match Row -->
                  <div
                    v-if="standingsGroupId !== 'all' && availableStandingsMatches.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-2"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Match
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="standingsMatchId = 'all'"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsMatchId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Matches
                      </button>

                      <button
                        v-for="m in availableStandingsMatches"
                        :key="m.id"
                        type="button"
                        @click="standingsMatchId = m.id"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          standingsMatchId === m.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ m.label }}
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Top 3 Podium Strip -->
              <div
                v-if="podiumRows.length > 0"
                class="grid grid-cols-1 sm:grid-cols-3 gap-3"
              >
                <div
                  v-for="row in podiumRows"
                  :key="`podium-${row.team_id}`"
                  :class="[
                    'rounded-2xl border p-3.5 flex items-center justify-between gap-2.5 min-w-0',
                    row.rank === 1
                      ? 'bg-amber-500/10 border-amber-400/40'
                      : 'bg-surface border-line',
                  ]"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span
                      :class="[
                        'w-8 h-8 rounded-xl flex items-center justify-center font-mono text-xs font-bold flex-shrink-0',
                        row.rank === 1
                          ? 'bg-amber-400 text-slate-950'
                          : row.rank === 2
                            ? 'bg-slate-200 text-slate-950'
                            : 'bg-amber-700 text-white',
                      ]"
                    >
                      #{{ row.rank }}
                    </span>
                    <div class="min-w-0">
                      <p class="text-xs font-bold text-zinc-100 truncate">{{ row.team_name }}</p>
                      <p class="text-[10px] font-mono text-zinc-400 mt-0.5">
                        W:{{ row.wins }} · P:{{ row.placement_points }} · K:{{ row.kills }}
                      </p>
                    </div>
                  </div>
                  <div class="text-right flex-shrink-0">
                    <p class="text-base font-mono font-black text-zinc-100">{{ row.points }}</p>
                    <p class="text-[9px] uppercase text-zinc-500">PTS</p>
                  </div>
                </div>
              </div>

              <!-- Official Standings Table (Unified Desktop & Mobile Table View) -->
              <div
                v-if="filteredStandingsRows.length > 0"
                class="bg-surface border border-line rounded-2xl overflow-hidden min-w-0"
              >
                <div class="overflow-x-auto max-w-full">
                  <table class="w-full min-w-[480px] sm:min-w-0 text-left border-collapse">
                    <thead>
                      <tr class="bg-canvas border-b border-line text-[10px] font-bold uppercase tracking-wider text-zinc-500">
                        <th class="py-3 px-3 sm:px-4 text-center w-12 whitespace-nowrap">#</th>
                        <th class="py-3 px-3 sm:px-4 whitespace-nowrap">Squad</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">M / W</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Place</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Kills</th>
                        <th class="py-3 px-3 sm:px-4 text-right whitespace-nowrap">Pts</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-line text-xs">
                      <tr
                        v-for="row in filteredStandingsRows"
                        :key="row.team_id"
                        :class="[
                          'transition-colors',
                          row.rank === 1 ? 'bg-accent/10' : 'hover:bg-elevated/40',
                        ]"
                      >
                        <td
                          class="py-3 px-3 sm:px-4 text-center font-mono font-bold tabular-nums whitespace-nowrap"
                          :class="row.rank === 1 ? 'text-amber-300' : 'text-zinc-300'"
                        >
                          #{{ row.rank }}
                        </td>
                        <td class="py-3 px-3 sm:px-4 whitespace-nowrap">
                          <div class="flex items-center gap-2">
                            <span
                              v-if="row.team_short_name"
                              class="px-1.5 py-0.5 rounded bg-elevated border border-line text-[10px] font-mono font-semibold text-blue-300 flex-shrink-0"
                            >
                              {{ row.team_short_name }}
                            </span>
                            <span class="font-semibold text-zinc-100">
                              {{ row.team_name }}
                            </span>
                          </div>
                        </td>
                        <td class="py-3 px-3 text-center font-mono text-[11px] text-zinc-300 tabular-nums whitespace-nowrap">
                          {{ row.matches ?? 1 }} / <span class="text-amber-300">{{ row.wins ?? 0 }}</span>
                        </td>
                        <td class="py-3 px-3 text-right font-mono text-zinc-300 tabular-nums whitespace-nowrap">
                          {{ row.placement_points ?? 0 }}
                        </td>
                        <td class="py-3 px-3 text-right font-mono text-zinc-200 tabular-nums whitespace-nowrap">
                          {{ row.kills ?? 0 }}
                        </td>
                        <td
                          class="py-3 px-3 sm:px-4 text-right font-mono text-sm font-bold tabular-nums whitespace-nowrap"
                          :class="row.rank === 1 ? 'text-amber-300' : 'text-zinc-100'"
                        >
                          {{ row.points ?? 0 }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <div
                v-else
                class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2"
              >
                <i class="bi bi-trophy text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-bold text-zinc-200">
                  {{ standingsSearch ? 'No squads match your filter' : 'No official results submitted yet' }}
                </h3>
                <p class="text-xs text-zinc-400">
                  {{ standingsSearch ? 'Try clearing the squad search input above.' : 'Official standings appear here once match results are finalized by the organiser.' }}
                </p>
              </div>
            </div>

            <!-- TAB 3: PARTICIPANTS (SQUADS & ROSTERS) -->
            <div v-else-if="activeTab === 'participants'" class="space-y-4 min-w-0">
              <div class="bg-surface border border-line rounded-2xl p-4 space-y-3.5">
                <!-- Title + Search -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                  <div class="min-w-0">
                    <h2 class="text-sm font-bold text-zinc-100 truncate">
                      {{ participantsScopeHeading }} ({{ scopedParticipants.length }})
                    </h2>
                    <p class="text-xs text-zinc-500">
                      {{ participantsScopeSubtitle }}
                    </p>
                  </div>

                  <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <button
                      v-if="canToggleGroupWise"
                      type="button"
                      @click="groupWiseParticipants = !groupWiseParticipants"
                      :class="[
                        'px-3 py-2 rounded-xl text-xs font-semibold border transition-colors cursor-pointer inline-flex items-center gap-1.5 flex-shrink-0',
                        groupWiseParticipants
                          ? 'bg-accent/15 border-accent text-zinc-100'
                          : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                      ]"
                      title="Organize squads into separate sections per group"
                    >
                      <i class="bi bi-collection"></i>
                      <span>Group-wise</span>
                    </button>

                    <div class="relative flex-1 sm:w-64">
                      <i class="bi bi-search text-zinc-500 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input
                        id="participants-search"
                        v-model="participantSearch"
                        type="text"
                        placeholder="Search team or player..."
                        class="w-full pl-8 pr-3 py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent transition-colors"
                      />
                    </div>
                  </div>
                </div>

                <!-- Cascading All -> Stage -> Round -> Group Pill Strips -->
                <div v-if="stagesList.length > 0" class="pt-3 border-t border-line space-y-2.5">
                  <!-- Stage Row -->
                  <div class="flex flex-col sm:flex-row sm:items-start gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Stage
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectStageFilter('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedStageId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Squads ({{ participantsList.length }})
                      </button>

                      <button
                        v-for="stage in participantStageOptions"
                        :key="stage.id"
                        type="button"
                        @click="selectStageFilter(stage.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedStageId === stage.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ stage.name }}
                        <span class="ml-1 text-[10px] font-mono text-zinc-400">({{ stage.teamsCount }})</span>
                      </button>
                    </div>
                  </div>

                  <!-- Round Row -->
                  <div
                    v-if="selectedStageId !== 'all' && availableParticipantRounds.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-2"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Round
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectRoundFilter('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedRoundId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Rounds
                      </button>

                      <button
                        v-for="round in availableParticipantRounds"
                        :key="round.id"
                        type="button"
                        @click="selectRoundFilter(round.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedRoundId === round.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ round.label }}
                        <span class="ml-1 text-[10px] font-mono text-zinc-400">({{ round.teamsCount }})</span>
                      </button>
                    </div>
                  </div>

                  <!-- Group Row -->
                  <div
                    v-if="selectedStageId !== 'all' && availableParticipantGroups.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-2"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Group
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="selectGroupFilter('all')"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedGroupId === 'all'
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        All Groups
                      </button>

                      <button
                        v-for="grp in availableParticipantGroups"
                        :key="grp.id"
                        type="button"
                        @click="selectGroupFilter(grp.id)"
                        :class="[
                          'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                          selectedGroupId === grp.id
                            ? 'bg-accent/15 border-accent text-zinc-100'
                            : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                        ]"
                      >
                        {{ grp.label }}
                        <span class="ml-1 text-[10px] font-mono text-zinc-400">({{ grp.teamsCount }})</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="displayParticipantSections.length > 0" class="space-y-5">
                <div
                  v-for="section in displayParticipantSections"
                  :key="section.id"
                  class="space-y-3"
                >
                  <div
                    v-if="section.title"
                    class="flex items-center justify-between px-3.5 py-2 rounded-xl bg-surface border border-line"
                  >
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-2 h-2 rounded-full bg-accent flex-shrink-0"></span>
                      <h3 class="text-xs font-bold text-zinc-100 truncate">
                        {{ section.title }}
                      </h3>
                      <span v-if="section.roundName" class="text-[11px] text-zinc-500 truncate">
                        · {{ section.roundName }}
                      </span>
                    </div>
                    <span class="text-[11px] font-mono text-zinc-400 flex-shrink-0">
                      {{ section.teams.length }} {{ section.teams.length === 1 ? 'Squad' : 'Squads' }}
                    </span>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                      v-for="(team, index) in section.teams"
                      :key="`${section.id}-${team.id}`"
                      class="bg-surface border border-line rounded-2xl p-4 space-y-3 min-w-0"
                    >
                      <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                          <div class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center text-xs font-mono font-bold text-blue-300 flex-shrink-0 overflow-hidden">
                            <span>#{{ team.display_seed || team.seed || index + 1 }}</span>
                          </div>
                          <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                              <h3 class="text-sm font-bold text-zinc-100 truncate">
                                {{ team.name }}
                              </h3>
                              <span
                                v-if="team.short_name"
                                class="px-1.5 py-0.5 rounded-md bg-elevated border border-line text-[10px] font-mono font-semibold text-blue-300 flex-shrink-0"
                              >
                                {{ team.short_name }}
                              </span>
                            </div>
                            <p class="text-[11px] text-zinc-500 mt-0.5 truncate">
                              <span v-if="team.country">{{ team.country }} · </span>
                              <span>{{ team.players?.length || 0 }} Players</span>
                            </p>
                            <div v-if="team.group_badges?.length && !section.title" class="flex flex-wrap gap-1 mt-1.5">
                              <span
                                v-for="(badge, bIdx) in team.group_badges"
                                :key="bIdx"
                                class="px-1.5 py-0.5 rounded bg-accent/10 border border-accent/25 text-[10px] font-medium text-blue-200"
                              >
                                {{ badge }}
                              </span>
                            </div>
                          </div>
                        </div>

                        <span :class="participantStatusClass(team.status)">
                          {{ formatLabel(team.status || 'registered') }}
                        </span>
                      </div>

                      <div v-if="team.players?.length" class="pt-2 border-t border-line grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                        <div
                          v-for="player in team.players"
                          :key="player.id"
                          class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-xs min-w-0"
                        >
                          <span class="text-zinc-200 font-medium truncate">{{ player.name }}</span>
                          <span
                            v-if="player.role"
                            class="text-[10px] px-1.5 py-0.5 rounded bg-elevated text-zinc-400 uppercase flex-shrink-0"
                          >
                            {{ formatLabel(player.role) }}
                          </span>
                        </div>
                      </div>
                      <p v-else class="text-[11px] text-zinc-500 italic pt-1 border-t border-line">
                        Roster players will appear once finalized by team captain.
                      </p>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2"
              >
                <i class="bi bi-people text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-bold text-zinc-200">
                  {{
                    participantSearch
                      ? 'No matching participants'
                      : selectedStageId === 'all'
                        ? 'No squads registered yet'
                        : 'No squads seeded in this selection yet'
                  }}
                </h3>
                <p class="text-xs text-zinc-400">
                  {{
                    participantSearch
                      ? 'Try clearing your search filter.'
                      : selectedStageId === 'all'
                        ? 'Teams joining this tournament will be listed here.'
                        : 'Teams will appear here once assigned to lobby groups by the organiser.'
                  }}
                </p>
              </div>
            </div>

            <!-- TAB 4: RULES & SETTINGS -->
            <div v-else-if="activeTab === 'rules'" class="space-y-4 min-w-0">
              <div class="bg-surface border border-line rounded-2xl p-5 space-y-4">
                <h2 class="text-sm font-bold text-zinc-100">Configuration &amp; Eligibility</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div class="p-3.5 rounded-xl bg-canvas border border-line">
                    <p class="text-[10px] uppercase tracking-wider text-zinc-500">Registration Window</p>
                    <p class="text-xs font-medium text-zinc-200 mt-1">
                      {{ formatDate(tournament.settings?.registration_start) }} — {{ formatDate(tournament.settings?.registration_end) }}
                    </p>
                  </div>
                  <div class="p-3.5 rounded-xl bg-canvas border border-line">
                    <p class="text-[10px] uppercase tracking-wider text-zinc-500">Lobby Options</p>
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                      <span class="px-2 py-0.5 rounded bg-elevated border border-line text-[10px] text-zinc-300">
                        Check-in: {{ tournament.settings?.check_in_enabled ? 'Enabled' : 'Disabled' }}
                      </span>
                      <span class="px-2 py-0.5 rounded bg-elevated border border-line text-[10px] text-zinc-300">
                        Substitutes: {{ tournament.settings?.allow_substitute ? 'Allowed' : 'No' }}
                      </span>
                      <span class="px-2 py-0.5 rounded bg-elevated border border-line text-[10px] text-zinc-300">
                        Auto-Qualify: {{ tournament.settings?.auto_qualify ? 'Yes' : 'Manual' }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="pt-2 border-t border-line space-y-2">
                  <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                    Official Rules
                  </h3>
                  <p
                    v-if="tournament.settings?.rules"
                    class="text-xs sm:text-sm text-zinc-300 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere] bg-canvas border border-line rounded-xl p-4"
                  >
                    {{ tournament.settings.rules }}
                  </p>
                  <p v-else class="text-xs text-zinc-500 italic">
                    Standard TournaX fair-play guidelines apply. Contact the organiser for specific match room instructions.
                  </p>
                </div>
              </div>
            </div>

            <!-- TAB 5: ORGANISER & FULL DESCRIPTION -->
            <div v-else-if="activeTab === 'organiser'" class="space-y-4 min-w-0">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5 min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-line min-w-0">
                  <div class="flex items-center gap-3.5 min-w-0 flex-1">
                    <div class="w-12 h-12 rounded-xl bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0">
                      <img
                        v-if="tournament.organizer?.organization?.logo_url"
                        :src="tournament.organizer.organization.logo_url"
                        :alt="organizerDisplayName"
                        class="w-full h-full object-cover"
                      />
                      <span v-else class="text-sm font-bold text-blue-300 uppercase">
                        {{ organizerInitials }}
                      </span>
                    </div>
                    <div class="min-w-0 flex-1">
                      <h2 class="text-base sm:text-lg font-bold text-zinc-100 truncate">
                        {{ organizerDisplayName }}
                      </h2>
                      <p class="text-xs text-zinc-400 truncate">
                        Hosted &amp; Managed by {{ tournament.organizer?.name || 'TournaX Host' }}
                      </p>
                    </div>
                  </div>

                  <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <a
                      v-if="tournament.organizer?.organization?.contact_email"
                      :href="`mailto:${tournament.organizer.organization.contact_email}`"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-xs text-zinc-200 transition-colors max-w-full min-w-0"
                    >
                      <i class="bi bi-envelope text-accent flex-shrink-0"></i>
                      <span class="truncate">{{ tournament.organizer.organization.contact_email }}</span>
                    </a>
                    <a
                      v-for="(link, idx) in (tournament.organizer?.organization?.links || [])"
                      :key="idx"
                      :href="link.url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-xs font-medium text-zinc-200 transition-colors max-w-full min-w-0"
                    >
                      <span class="truncate">{{ link.title }}</span>
                      <i class="bi bi-box-arrow-up-right text-[10px] text-zinc-400 flex-shrink-0"></i>
                    </a>
                  </div>
                </div>

                <RichTextContent
                  :content="tournament.organizer?.organization?.description"
                  show-toc
                  empty-text="Official tournament organiser on the TournaX esports platform."
                />
              </div>
            </div>

            <!-- TAB 6: COMMUNITY POLLS (LIVE & CLOSED SUB-TABS) -->
            <div v-else-if="activeTab === 'polls'" class="space-y-4 min-w-0">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div>
                    <h2 class="text-sm sm:text-base font-bold text-zinc-100 flex items-center gap-2">
                      <i class="bi bi-check2-square text-accent"></i>
                      <span>Community Polls</span>
                    </h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                      Participate in live tournament, stage, round, and match polls or review closed poll results.
                    </p>
                  </div>

                  <!-- Two Sub-Tabs: Live vs Closed -->
                  <div class="w-full sm:w-auto grid grid-cols-2 sm:inline-flex items-center gap-1.5 p-1 rounded-xl bg-canvas border border-line self-start sm:self-auto">
                    <button
                      type="button"
                      @click="pollStatusTab = 'live'"
                      :class="[
                        'px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5',
                        pollStatusTab === 'live'
                          ? 'bg-emerald-500/15 border border-emerald-500/35 text-emerald-300'
                          : 'border border-transparent text-zinc-400 hover:text-zinc-200'
                      ]"
                    >
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                      <span>Live</span>
                      <span class="px-1.5 py-0.2 rounded bg-elevated text-[10px] font-mono text-zinc-200">
                        {{ activePollsCount }}
                      </span>
                    </button>

                    <button
                      type="button"
                      @click="pollStatusTab = 'closed'"
                      :class="[
                        'px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5',
                        pollStatusTab === 'closed'
                          ? 'bg-accent/15 border border-accent text-zinc-100'
                          : 'border border-transparent text-zinc-400 hover:text-zinc-200'
                      ]"
                    >
                      <i class="bi bi-lock text-[11px]"></i>
                      <span>Closed</span>
                      <span class="px-1.5 py-0.2 rounded bg-elevated text-[10px] font-mono text-zinc-300">
                        {{ closedPollsCount }}
                      </span>
                    </button>
                  </div>
                </div>

                <div v-if="statusFilteredPolls.length > 1" class="flex flex-wrap gap-1.5 pt-3 border-t border-line">
                  <button
                    v-for="filter in pollScopeFilters"
                    :key="filter.id"
                    type="button"
                    @click="pollScopeFilter = filter.id"
                    :class="[
                      'px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer',
                      pollScopeFilter === filter.id
                        ? 'bg-accent/15 border-accent text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200'
                    ]"
                  >
                    {{ filter.label }}
                  </button>
                </div>
              </div>

              <div
                v-if="voteError"
                class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-xs flex items-center gap-2"
              >
                <i class="bi bi-exclamation-triangle-fill text-rose-400 shrink-0"></i>
                <span>{{ voteError }}</span>
              </div>

              <div v-if="filteredPolls.length > 0" class="space-y-4">
                <div
                  v-for="poll in filteredPolls"
                  :key="poll.id"
                  class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4"
                >
                  <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                    <div class="space-y-1">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[10px] font-semibold text-zinc-300">
                          {{ poll.scope_label }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] text-zinc-400">
                          {{ poll.voter_scope_label }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] text-blue-300">
                          {{
                            poll.allow_multiple
                              ? (poll.max_selections ? `Multi-Select (up to ${poll.max_selections})` : 'Multi-Select')
                              : 'Single Choice'
                          }}
                        </span>
                        <span
                          :class="[
                            'px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase',
                            poll.is_open
                              ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300'
                              : 'bg-zinc-800 border-zinc-700 text-zinc-400'
                          ]"
                        >
                          {{ poll.is_open ? 'Voting Open' : 'Closed' }}
                        </span>
                      </div>
                      <h3 class="text-sm sm:text-base font-bold text-zinc-100 break-words [overflow-wrap:anywhere]">{{ poll.title }}</h3>
                      <p v-if="poll.description" class="text-xs text-zinc-400 break-words [overflow-wrap:anywhere]">{{ poll.description }}</p>
                    </div>

                    <div class="text-xs font-mono text-zinc-400 shrink-0">
                      {{ poll.total_votes }} total {{ poll.total_votes === 1 ? 'vote' : 'votes' }}
                    </div>
                  </div>

                  <div class="space-y-2.5">
                    <button
                      v-for="option in poll.options"
                      :key="option.id"
                      type="button"
                      :disabled="!poll.can_vote || votingPollId === poll.id"
                      @click="toggleOptionSelection(poll, option.id)"
                      :class="[
                        'w-full text-left relative overflow-hidden rounded-xl border px-4 py-3 transition-all',
                        hasUserVotedForOption(poll, option.id) || isOptionSelected(poll.id, option.id)
                          ? 'bg-accent/15 border-accent text-white'
                          : poll.can_vote
                            ? 'bg-canvas border-line hover:border-accent text-zinc-200 cursor-pointer'
                            : 'bg-canvas border-line text-zinc-300 cursor-default'
                      ]"
                    >
                      <div
                        class="absolute inset-y-0 left-0 bg-accent/15 transition-all duration-300"
                        :style="{ width: `${option.percentage}%` }"
                      ></div>
                      <div class="relative flex items-center justify-between gap-3 text-xs sm:text-sm">
                        <span class="font-semibold flex items-center gap-2.5 min-w-0">
                          <i
                            v-if="hasUserVotedForOption(poll, option.id)"
                            class="bi bi-check-circle-fill text-emerald-400 shrink-0"
                          ></i>
                          <template v-else-if="poll.can_vote">
                            <i
                              v-if="poll.allow_multiple"
                              :class="[
                                'bi shrink-0',
                                isOptionSelected(poll.id, option.id) ? 'bi-check-square-fill text-accent' : 'bi-square text-zinc-500'
                              ]"
                            ></i>
                            <i
                              v-else
                              :class="[
                                'bi shrink-0',
                                isOptionSelected(poll.id, option.id) ? 'bi-record-circle-fill text-accent' : 'bi-circle text-zinc-500'
                              ]"
                            ></i>
                          </template>
                          <span class="truncate">{{ option.label }}</span>
                          <span
                            v-if="option.team_tag"
                            class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-elevated text-zinc-400 shrink-0"
                          >
                            {{ option.team_tag }}
                          </span>
                        </span>

                        <span class="font-mono text-xs text-zinc-300 shrink-0">
                          {{ option.percentage }}% ({{ option.votes_count }})
                        </span>
                      </div>
                    </button>
                  </div>

                  <!-- Explicit Submit Vote Footer -->
                  <div
                    v-if="poll.can_vote"
                    class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-line"
                  >
                    <span class="text-[11px] text-zinc-400">
                      {{
                        getSelectedOptions(poll.id).length > 0
                          ? `${getSelectedOptions(poll.id).length} option(s) selected`
                          : (poll.allow_multiple
                              ? (poll.max_selections ? `Choose up to ${poll.max_selections} options, then submit` : 'Choose one or more options, then submit')
                              : 'Choose an option, then click Submit Vote')
                      }}
                    </span>

                    <button
                      type="button"
                      :disabled="getSelectedOptions(poll.id).length === 0 || votingPollId === poll.id"
                      @click="submitVote(poll)"
                      class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-45 disabled:cursor-not-allowed text-white text-xs font-semibold transition-colors cursor-pointer"
                    >
                      <span
                        v-if="votingPollId === poll.id"
                        class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"
                      ></span>
                      <i v-else class="bi bi-check2-circle"></i>
                      <span>
                        {{
                          votingPollId === poll.id
                            ? 'Submitting...'
                            : (poll.allow_multiple && getSelectedOptions(poll.id).length > 1
                                ? `Submit Vote (${getSelectedOptions(poll.id).length})`
                                : 'Submit Vote')
                        }}
                      </span>
                    </button>
                  </div>

                  <div
                    v-if="poll.cannot_vote_reason"
                    class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-zinc-400"
                  >
                    <span class="inline-flex items-center gap-1.5">
                      <i class="bi bi-info-circle text-accent"></i>
                      <span>{{ poll.cannot_vote_reason }}</span>
                    </span>
                    <Link
                      v-if="!page.props.auth?.user && poll.voter_scope !== 'public'"
                      href="/portal/login"
                      class="text-accent hover:underline font-semibold"
                    >
                      Sign in to vote →
                    </Link>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2.5"
              >
                <i class="bi bi-check2-square text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-semibold text-zinc-200">
                  {{ pollStatusTab === 'live' ? 'No Live Polls Right Now' : 'No Closed Polls' }}
                </h3>
                <p class="text-xs text-zinc-400">
                  {{
                    pollStatusTab === 'live'
                      ? 'There are currently no open polls for this tournament.'
                      : 'Closed or completed polls will appear here once ended.'
                  }}
                </p>
                <button
                  v-if="pollStatusTab === 'live' && closedPollsCount > 0"
                  type="button"
                  @click="pollStatusTab = 'closed'"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer"
                >
                  <span>View Closed Polls ({{ closedPollsCount }})</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Right Sidebar: Hosted By Organisation -->
          <aside class="lg:col-span-4 min-w-0 space-y-4">
            <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                  Hosted By Organisation
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-elevated border border-line text-[10px] text-zinc-300">
                  Organizer
                </span>
              </div>

              <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-xl bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0">
                  <img
                    v-if="tournament.organizer?.organization?.logo_url"
                    :src="tournament.organizer.organization.logo_url"
                    :alt="organizerDisplayName"
                    class="w-full h-full object-cover"
                  />
                  <span v-else class="text-sm font-bold text-blue-300 uppercase">
                    {{ organizerInitials }}
                  </span>
                </div>

                <div class="min-w-0 flex-1">
                  <h3 class="text-sm font-bold text-zinc-100 truncate">
                    {{ organizerDisplayName }}
                  </h3>
                  <p class="text-xs text-zinc-500 truncate">
                    Managed by {{ tournament.organizer?.name || 'TournaX Host' }}
                  </p>
                </div>
              </div>

              <a
                v-if="tournament.organizer?.organization?.contact_email"
                :href="`mailto:${tournament.organizer.organization.contact_email}`"
                class="flex items-center gap-2 px-3 py-2 rounded-xl bg-canvas hover:bg-elevated border border-line text-xs text-zinc-200 transition-colors min-w-0"
              >
                <i class="bi bi-envelope text-accent flex-shrink-0"></i>
                <span class="truncate">{{ tournament.organizer.organization.contact_email }}</span>
              </a>

              <div class="rounded-xl bg-canvas border border-line overflow-hidden">
                <div
                  :class="[
                    'p-3.5 overflow-hidden relative transition-all',
                    !isOrgBioExpanded && hasLongOrgBio ? 'max-h-52' : '',
                  ]"
                >
                  <RichTextContent
                    :content="tournament.organizer?.organization?.description"
                    compact
                    empty-text="Official tournament organiser on the TournaX esports platform."
                  />
                  <div
                    v-if="!isOrgBioExpanded && hasLongOrgBio"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-canvas via-canvas/85 to-transparent"
                  ></div>
                </div>

                <div
                  v-if="tournament.organizer?.organization?.description"
                  class="px-3.5 py-2.5 bg-surface/60 border-t border-line/80 flex flex-wrap items-center justify-between gap-2"
                >
                  <button
                    type="button"
                    @click="openOrganiserTab"
                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-blue-400 hover:text-blue-300 transition-colors cursor-pointer"
                  >
                    <span>Read Full Organiser Info</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                  </button>

                  <div class="flex items-center gap-1.5">
                    <button
                      v-if="hasLongOrgBio"
                      type="button"
                      @click="isOrgBioExpanded = !isOrgBioExpanded"
                      class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-400 hover:text-zinc-200 px-2 py-1 rounded-lg hover:bg-elevated transition-colors cursor-pointer"
                    >
                      <span>{{ isOrgBioExpanded ? 'Less' : 'Expand' }}</span>
                    </button>
                    <button
                      type="button"
                      @click="showOrgBioModal = true"
                      class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-300 hover:text-zinc-100 px-2 py-1 rounded-lg bg-elevated hover:bg-canvas border border-line transition-colors cursor-pointer"
                      title="Open comfortable full-screen reader view"
                    >
                      <i class="bi bi-arrows-angle-expand text-[10px]"></i>
                      <span>Reader View</span>
                    </button>
                  </div>
                </div>
              </div>

              <div
                v-if="tournament.organizer?.organization?.links?.length"
                class="space-y-2 pt-1"
              >
                <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
                  Official Links
                </p>
                <div class="flex flex-wrap gap-2">
                  <a
                    v-for="(link, idx) in tournament.organizer.organization.links"
                    :key="idx"
                    :href="link.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-xs font-medium text-zinc-200 transition-colors max-w-full min-w-0"
                  >
                    <span class="truncate">{{ link.title }}</span>
                    <i class="bi bi-box-arrow-up-right text-[10px] text-zinc-400 flex-shrink-0"></i>
                  </a>
                </div>
              </div>
            </div>
          </aside>
        </div>
      </section>
    </div>

    <!-- Comfortable Organisation Reader Modal -->
    <div
      v-if="showOrgBioModal"
      @click.self="showOrgBioModal = false"
      class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4"
    >
      <div class="w-full max-w-3xl max-h-[85vh] bg-surface border border-line rounded-2xl flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0">
              <img
                v-if="tournament.organizer?.organization?.logo_url"
                :src="tournament.organizer.organization.logo_url"
                :alt="organizerDisplayName"
                class="w-full h-full object-cover"
              />
              <span v-else class="text-xs font-bold text-blue-300 uppercase">
                {{ organizerInitials }}
              </span>
            </div>
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-zinc-100 truncate">
                {{ organizerDisplayName }}
              </h3>
              <p class="text-[11px] text-zinc-400 truncate">
                Hosted By Organisation · Managed by {{ tournament.organizer?.name || 'TournaX Host' }}
              </p>
            </div>
          </div>

          <button
            type="button"
            @click="showOrgBioModal = false"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-elevated hover:bg-canvas border border-line text-zinc-400 hover:text-zinc-100 transition-colors cursor-pointer flex-shrink-0"
          >
            <i class="bi bi-x-lg text-xs"></i>
          </button>
        </div>

        <div class="p-5 sm:p-6 overflow-y-auto bg-canvas/50 space-y-5">
          <RichTextContent
            :content="tournament.organizer?.organization?.description"
            show-toc
          />

          <div
            v-if="tournament.organizer?.organization?.contact_email || tournament.organizer?.organization?.links?.length"
            class="pt-4 border-t border-line flex flex-wrap items-center gap-2"
          >
            <a
              v-if="tournament.organizer?.organization?.contact_email"
              :href="`mailto:${tournament.organizer.organization.contact_email}`"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-elevated hover:bg-canvas border border-line text-xs text-zinc-200 transition-colors"
            >
              <i class="bi bi-envelope text-accent"></i>
              <span>{{ tournament.organizer.organization.contact_email }}</span>
            </a>

            <a
              v-for="(link, idx) in (tournament.organizer?.organization?.links || [])"
              :key="idx"
              :href="link.url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-elevated hover:bg-canvas border border-line text-xs font-medium text-zinc-200 transition-colors"
            >
              <span>{{ link.title }}</span>
              <i class="bi bi-box-arrow-up-right text-[10px] text-zinc-400"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import RichTextContent from '../../Components/Common/RichTextContent.vue';
import { extractPlainText } from '../../Utils/richText';
import { getTournamentBgUrl } from '@/Composables/useTournamentArtwork';

const props = defineProps({
  tournament: {
    type: Object,
    required: true,
  },
  leaderboards: {
    type: Object,
    default: () => ({ tournament: [], stages: {}, rounds: {}, groups: {}, matches: {} }),
  },
  polls: {
    type: Array,
    default: () => [],
  },
  initialTab: {
    type: String,
    default: 'format',
  },
});

const page = usePage();
const validPublicTabs = ['format', 'standings', 'participants', 'polls', 'rules', 'organiser'];
const normalizedInitialTab = props.initialTab === 'voting' ? 'polls' : props.initialTab;
const activeTab = ref(validPublicTabs.includes(normalizedInitialTab) ? normalizedInitialTab : 'format');

const pollsList = ref([...(props.polls || [])]);
const pollStatusTab = ref('live');
const pollScopeFilter = ref('all');
const votingPollId = ref(null);
const voteError = ref('');
const selectedPollOptions = ref({});

const getSelectedOptions = (pollId) => selectedPollOptions.value[pollId] || [];

const isOptionSelected = (pollId, optionId) => getSelectedOptions(pollId).includes(optionId);

const hasUserVotedForOption = (poll, optionId) => {
  const ids = Array.isArray(poll.user_voted_option_ids) ? poll.user_voted_option_ids : [];
  if (ids.length > 0) return ids.includes(optionId);
  return poll.user_voted_option_id === optionId;
};

const toggleOptionSelection = (poll, optionId) => {
  if (!poll.can_vote || votingPollId.value === poll.id) return;
  voteError.value = '';
  const current = [...getSelectedOptions(poll.id)];

  if (!poll.allow_multiple) {
    selectedPollOptions.value = {
      ...selectedPollOptions.value,
      [poll.id]: current.includes(optionId) ? [] : [optionId],
    };
    return;
  }

  const idx = current.indexOf(optionId);
  if (idx >= 0) {
    current.splice(idx, 1);
  } else {
    if (poll.max_selections && current.length >= poll.max_selections) {
      voteError.value = `You can select up to ${poll.max_selections} options in "${poll.title}".`;
      return;
    }
    current.push(optionId);
  }

  selectedPollOptions.value = {
    ...selectedPollOptions.value,
    [poll.id]: current,
  };
};

const pollScopeFilters = [
  { id: 'all', label: 'All Polls' },
  { id: 'tournament', label: 'Tournament' },
  { id: 'stage', label: 'Stage' },
  { id: 'round', label: 'Round' },
  { id: 'match', label: 'Match' },
];

const activePollsCount = computed(() => pollsList.value.filter((p) => p.is_open).length);
const closedPollsCount = computed(() => pollsList.value.filter((p) => !p.is_open).length);
const firstActivePoll = computed(() => pollsList.value.find((p) => p.is_open) || null);
const statusFilteredPolls = computed(() =>
  pollsList.value.filter((p) => (pollStatusTab.value === 'live' ? Boolean(p.is_open) : !p.is_open))
);
const filteredPolls = computed(() => {
  if (pollScopeFilter.value === 'all') return statusFilteredPolls.value;
  return statusFilteredPolls.value.filter((p) => p.scope === pollScopeFilter.value);
});

const switchPublicTab = (tab) => {
  activeTab.value = tab;
  if (typeof window !== 'undefined') {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url.toString());
  }
};

const submitVote = async (poll) => {
  const selectedIds = getSelectedOptions(poll.id);
  if (!poll.can_vote || votingPollId.value === poll.id || selectedIds.length === 0) return;
  votingPollId.value = poll.id;
  voteError.value = '';

  try {
    const res = await axios.post(`/tournaments/${props.tournament.slug}/polls/${poll.id}/vote`, {
      option_ids: selectedIds,
    });

    if (res.data?.data) {
      pollsList.value = pollsList.value.map((p) => (p.id === poll.id ? res.data.data : p));
      const next = { ...selectedPollOptions.value };
      delete next[poll.id];
      selectedPollOptions.value = next;
    }
  } catch (err) {
    voteError.value = err?.response?.data?.message || 'Unable to submit your vote.';
  } finally {
    votingPollId.value = null;
  }
};
const participantSearch = ref('');
const isOrgBioExpanded = ref(false);
const showOrgBioModal = ref(false);

const openOrganiserTab = () => {
  activeTab.value = 'organiser';
  if (typeof document !== 'undefined') {
    document.getElementById('tournament-tabs-bar')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
};

const hasLongOrgBio = computed(() => {
  const raw = props.tournament?.organizer?.organization?.description || '';
  if (!raw) return false;
  return extractPlainText(raw).length > 260 || /<(h[1-4]|ul|ol|blockquote|hr)/i.test(raw) || raw.includes('\n\n');
});

const standingsStageId = ref('all');
const standingsRoundId = ref('all');
const standingsGroupId = ref('all');
const standingsMatchId = ref('all');
const standingsSearch = ref('');

const selectedStageId = ref('all');
const selectedRoundId = ref('all');
const selectedGroupId = ref('all');
const groupWiseParticipants = ref(false);

const stagesList = computed(() => props.tournament?.stages || []);
const participantsList = computed(() => props.tournament?.participants || []);

const buildRoundsForStage = (stage) => {
  if (!stage) return [];
  return (stage.rounds || []).map((round) => {
    const uniqueIds = new Set();
    (round.groups || []).forEach((group) => {
      (group.teams || []).forEach((t) => uniqueIds.add(Number(t.id)));
    });
    return {
      id: String(round.id),
      label: round.name || `Round ${round.round_number}`,
      teamsCount: uniqueIds.size,
      raw: round,
    };
  });
};

const buildGroupsForRounds = (stage, activeRound) => {
  if (!stage) return [];
  const roundsSource = activeRound ? [activeRound] : stage.rounds || [];
  const multipleRounds = roundsSource.length > 1;
  const items = [];

  roundsSource.forEach((round) => {
    const rName = round.name || `Round ${round.round_number}`;
    (round.groups || []).forEach((group) => {
      items.push({
        id: String(group.id),
        roundId: String(round.id),
        roundName: rName,
        label: multipleRounds ? `${rName} · ${group.name}` : group.name,
        teamsCount: (group.teams || []).length,
        raw: group,
      });
    });
  });

  return items;
};

const activeStandingsStage = computed(() =>
  stagesList.value.find((s) => String(s.id) === standingsStageId.value) || null,
);

const availableStandingsRounds = computed(() => buildRoundsForStage(activeStandingsStage.value));

const activeStandingsRound = computed(() =>
  availableStandingsRounds.value.find((r) => r.id === standingsRoundId.value)?.raw || null,
);

const availableStandingsGroups = computed(() =>
  buildGroupsForRounds(activeStandingsStage.value, activeStandingsRound.value),
);

const activeStandingsGroup = computed(() =>
  availableStandingsGroups.value.find((g) => g.id === standingsGroupId.value)?.raw || null,
);

const availableStandingsMatches = computed(() => {
  if (!activeStandingsGroup.value) return [];
  return (activeStandingsGroup.value.matches || []).map((match) => ({
    id: String(match.id),
    label: `M${match.match_number} · ${match.map || 'Erangel'}`,
    raw: match,
  }));
});

const selectStandingsStage = (stageId) => {
  standingsStageId.value = String(stageId);
  standingsRoundId.value = 'all';
  standingsGroupId.value = 'all';
  standingsMatchId.value = 'all';
};

const selectStandingsRound = (roundId) => {
  standingsRoundId.value = String(roundId);
  standingsGroupId.value = 'all';
  standingsMatchId.value = 'all';
};

const selectStandingsGroup = (groupId) => {
  standingsGroupId.value = String(groupId);
  standingsMatchId.value = 'all';
  if (groupId !== 'all') {
    const match = availableStandingsGroups.value.find((g) => g.id === String(groupId));
    if (match && standingsRoundId.value === 'all' && availableStandingsRounds.value.length > 1) {
      standingsRoundId.value = match.roundId;
    }
  }
};

const currentScopeTitle = computed(() => {
  if (standingsStageId.value === 'all') {
    return 'Tournament Overall Standings';
  }
  const parts = [activeStandingsStage.value?.name].filter(Boolean);
  if (activeStandingsRound.value) {
    parts.push(activeStandingsRound.value.name || `Round ${activeStandingsRound.value.round_number}`);
  }
  if (activeStandingsGroup.value) {
    parts.push(activeStandingsGroup.value.name);
  }
  if (standingsMatchId.value !== 'all') {
    const m = availableStandingsMatches.value.find((opt) => opt.id === standingsMatchId.value);
    if (m) parts.push(m.label);
  }
  return parts.join(' · ');
});

const standingsRows = computed(() => {
  const lb = props.leaderboards || {};

  if (standingsMatchId.value !== 'all') return lb.matches?.[standingsMatchId.value] || [];
  if (standingsGroupId.value !== 'all') return lb.groups?.[standingsGroupId.value] || [];
  if (standingsRoundId.value !== 'all') return lb.rounds?.[standingsRoundId.value] || [];
  if (standingsStageId.value !== 'all') return lb.stages?.[standingsStageId.value] || [];
  return lb.tournament || [];
});

const podiumRows = computed(() => standingsRows.value.slice(0, 3));

const filteredStandingsRows = computed(() => {
  const q = standingsSearch.value.trim().toLowerCase();
  if (!q) return standingsRows.value;

  return standingsRows.value.filter(
    (r) =>
      (r.team_name || '').toLowerCase().includes(q) ||
      (r.team_short_name || '').toLowerCase().includes(q),
  );
});

const matchesParticipantQuery = (team, query) => {
  if (!query) return true;
  const matchesTeam =
    (team.name || '').toLowerCase().includes(query) ||
    (team.short_name || '').toLowerCase().includes(query);
  const matchesPlayer = (team.players || []).some((player) =>
    (player.name || '').toLowerCase().includes(query),
  );
  return matchesTeam || matchesPlayer;
};

const filteredParticipants = computed(() => {
  const query = participantSearch.value.trim().toLowerCase();
  if (!query) return scopedParticipants.value;
  return scopedParticipants.value.filter((team) => matchesParticipantQuery(team, query));
});

const participantStageOptions = computed(() =>
  stagesList.value.map((stage) => {
    const uniqueIds = new Set();
    (stage.rounds || []).forEach((round) => {
      (round.groups || []).forEach((group) => {
        (group.teams || []).forEach((t) => uniqueIds.add(Number(t.id)));
      });
    });
    return {
      id: String(stage.id),
      name: stage.name,
      teamsCount: uniqueIds.size,
      raw: stage,
    };
  }),
);

const activeParticipantStage = computed(() =>
  stagesList.value.find((s) => String(s.id) === selectedStageId.value) || null,
);

const availableParticipantRounds = computed(() => buildRoundsForStage(activeParticipantStage.value));

const activeParticipantRound = computed(() =>
  availableParticipantRounds.value.find((r) => r.id === selectedRoundId.value)?.raw || null,
);

const availableParticipantGroups = computed(() =>
  buildGroupsForRounds(activeParticipantStage.value, activeParticipantRound.value),
);

const selectStageFilter = (stageId) => {
  selectedStageId.value = String(stageId);
  selectedRoundId.value = 'all';
  selectedGroupId.value = 'all';
};

const selectRoundFilter = (roundId) => {
  selectedRoundId.value = String(roundId);
  selectedGroupId.value = 'all';
};

const selectGroupFilter = (groupId) => {
  selectedGroupId.value = String(groupId);
  if (groupId !== 'all') {
    const match = availableParticipantGroups.value.find((g) => g.id === String(groupId));
    if (match && selectedRoundId.value === 'all' && availableParticipantRounds.value.length > 1) {
      selectedRoundId.value = match.roundId;
    }
  }
};

const participantsById = computed(() => {
  const map = new Map();
  participantsList.value.forEach((team) => {
    map.set(Number(team.id), team);
  });
  return map;
});

const collectTeamsFromGroups = (groupEntries, showRoundInBadge = false, useGroupSeedOrder = false) => {
  const evaluated = new Map();

  groupEntries.forEach(({ roundName, group }) => {
    (group.teams || []).forEach((gTeam) => {
      const teamId = Number(gTeam.id);
      const base = participantsById.value.get(teamId) || {};
      const seedLabel = gTeam.seed ? ` · #${gTeam.seed}` : '';
      const badge = showRoundInBadge
        ? `${roundName} · ${group.name}${seedLabel}`
        : `${group.name}${seedLabel}`;

      if (!evaluated.has(teamId)) {
        evaluated.set(teamId, {
          ...base,
          id: teamId,
          name: base.name || gTeam.name,
          short_name: base.short_name || gTeam.short_name,
          status: base.status || 'approved',
          players: base.players || [],
          display_seed: useGroupSeedOrder ? gTeam.seed : base.seed,
          _group_seed: gTeam.seed ?? Number.MAX_SAFE_INTEGER,
          group_badges: [badge],
        });
      } else {
        const existing = evaluated.get(teamId);
        if (!existing.group_badges.includes(badge)) {
          existing.group_badges.push(badge);
        }
      }
    });
  });

  const list = Array.from(evaluated.values());
  if (useGroupSeedOrder) {
    list.sort((a, b) => (a._group_seed - b._group_seed) || String(a.name).localeCompare(String(b.name)));
  }
  return list;
};

const activeTargetGroups = computed(() => {
  if (selectedStageId.value === 'all') return [];
  if (selectedGroupId.value !== 'all') {
    const chosen = availableParticipantGroups.value.find((g) => g.id === selectedGroupId.value);
    return chosen ? [{ roundName: chosen.roundName, group: chosen.raw }] : [];
  }
  return availableParticipantGroups.value.map((g) => ({ roundName: g.roundName, group: g.raw }));
});

const scopedParticipants = computed(() => {
  if (selectedStageId.value === 'all') {
    return participantsList.value;
  }

  const showRoundInBadge = selectedRoundId.value === 'all' && availableParticipantRounds.value.length > 1;
  const isSingleGroup = selectedGroupId.value !== 'all';
  return collectTeamsFromGroups(activeTargetGroups.value, showRoundInBadge, isSingleGroup);
});

const canToggleGroupWise = computed(
  () => selectedStageId.value !== 'all' && selectedGroupId.value === 'all' && availableParticipantGroups.value.length > 1,
);

const displayParticipantSections = computed(() => {
  const query = participantSearch.value.trim().toLowerCase();

  if (canToggleGroupWise.value && groupWiseParticipants.value) {
    return activeTargetGroups.value
      .map(({ roundName, group }) => {
        const groupTeams = collectTeamsFromGroups([{ roundName, group }], false, true)
          .filter((team) => matchesParticipantQuery(team, query));
        return {
          id: `group-${group.id}`,
          title: group.name,
          roundName: availableParticipantRounds.value.length > 1 ? roundName : '',
          teams: groupTeams,
        };
      })
      .filter((section) => section.teams.length > 0);
  }

  if (filteredParticipants.value.length === 0) {
    return [];
  }

  return [
    {
      id: 'all',
      title: null,
      roundName: '',
      teams: filteredParticipants.value,
    },
  ];
});

const participantsScopeHeading = computed(() => {
  if (selectedStageId.value === 'all') {
    return 'Registered Squads';
  }
  const parts = [activeParticipantStage.value?.name].filter(Boolean);
  if (activeParticipantRound.value) {
    parts.push(activeParticipantRound.value.name || `Round ${activeParticipantRound.value.round_number}`);
  }
  if (selectedGroupId.value !== 'all') {
    const grp = availableParticipantGroups.value.find((g) => g.id === selectedGroupId.value);
    if (grp) parts.push(grp.raw.name);
  }
  return parts.join(' · ');
});

const participantsScopeSubtitle = computed(() => {
  if (selectedStageId.value === 'all') {
    return 'Competing teams and active player rosters entered in this tournament.';
  }
  if (selectedGroupId.value !== 'all') {
    return 'Teams seeded into this lobby group ordered by seed.';
  }
  if (selectedRoundId.value !== 'all') {
    return 'Unique squads evaluated across all lobby groups in this round.';
  }
  return 'Unique squads evaluated across all lobby groups in this stage.';
});

const totalRoundsCount = computed(() =>
  stagesList.value.reduce((sum, stage) => sum + (stage.rounds?.length || 0), 0),
);

const totalGroupsCount = computed(() =>
  stagesList.value.reduce(
    (sum, stage) =>
      sum + (stage.rounds || []).reduce((rSum, round) => rSum + (round.groups?.length || 0), 0),
    0,
  ),
);

const totalMatchesCount = computed(() =>
  stagesList.value.reduce(
    (sum, stage) =>
      sum +
      (stage.rounds || []).reduce(
        (rSum, round) =>
          rSum +
          (round.groups || []).reduce((gSum, group) => gSum + (group.matches?.length || 0), 0),
        0,
      ),
    0,
  ),
);

const joinUrl = computed(() => {
  const user = page.props.auth?.user;
  if (!user) return '/portal/register?role=player';
  if (user.roles?.includes('Organizer')) return '/organizer/dashboard';
  if (user.roles?.includes('Player')) return '/player/dashboard';
  return '/dashboard';
});

const authUser = computed(() => page.props.auth?.user || null);
const isPlayerUser = computed(() => Boolean(authUser.value?.roles?.includes('Player')));

const organizerDisplayName = computed(
  () =>
    props.tournament?.organizer?.organization?.name ||
    props.tournament?.organizer?.name ||
    'TournaX Organizer',
);

const organizerInitials = computed(() => {
  const name = organizerDisplayName.value.trim();
  const words = name.split(/\s+/);
  if (words.length > 1) {
    return (words[0][0] + words[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
});

const statusBadgeText = (status) => {
  if (status === 'live') return 'LIVE NOW';
  if (status === 'completed') return 'COMPLETED';
  return 'PUBLISHED';
};

const statusBadgeClass = (status) => {
  const base = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border flex-shrink-0';
  if (status === 'live') return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-300`;
  if (status === 'completed') return `${base} bg-elevated border-line text-zinc-400`;
  return `${base} bg-accent/15 border-blue-500/25 text-blue-300`;
};

const statusDotClass = (status) => {
  if (status === 'live') return 'w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse';
  if (status === 'completed') return 'w-1.5 h-1.5 rounded-full bg-zinc-400';
  return 'w-1.5 h-1.5 rounded-full bg-accent';
};

const participantStatusClass = (status) => {
  const base = 'px-2 py-0.5 rounded-lg text-[10px] font-semibold capitalize border flex-shrink-0';
  if (status === 'checked_in' || status === 'confirmed' || status === 'approved') {
    return `${base} bg-emerald-500/15 border-emerald-500/25 text-emerald-300`;
  }
  if (status === 'eliminated' || status === 'rejected') {
    return `${base} bg-red-500/15 border-red-500/25 text-red-300`;
  }
  return `${base} bg-elevated border-line text-zinc-300`;
};

const formatLabel = (value) => {
  if (!value) return 'Standard';
  return String(value).replace(/_/g, ' ');
};

const formatDate = (isoDate) => {
  if (!isoDate) return 'TBA';
  const date = new Date(isoDate);
  if (Number.isNaN(date.getTime())) return 'TBA';
  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatQualificationRule = (rule) => {
  const parts = [];
  if (rule.top_n) parts.push(`Top ${rule.top_n}`);
  if (rule.minimum_points) parts.push(`Min ${rule.minimum_points} pts`);
  if (rule.minimum_rank) parts.push(`Min Rank #${rule.minimum_rank}`);
  const condition = parts.length > 0 ? parts.join(' / ') : 'Qualifying squads';
  return rule.to_stage_name ? `${condition} → ${rule.to_stage_name}` : condition;
};
</script>
