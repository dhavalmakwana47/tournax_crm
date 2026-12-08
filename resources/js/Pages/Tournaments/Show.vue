<template>
  <Head :title="`${tournament.name} - Tournaments - TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full overflow-x-hidden">
      <!-- Top Hero Header -->
      <section class="border-b border-line bg-surface/40">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-10 space-y-5 sm:space-y-6 min-w-0">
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
              <Link
                v-if="tournament.registration?.is_open && tournament.registration?.public_register_url"
                :href="tournament.registration.public_register_url"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-3 bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-semibold rounded-xl transition-colors"
              >
                <i class="bi bi-pencil-square"></i>
                <span>Register Team</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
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
            <div class="bg-surface border border-line rounded-2xl p-2 flex items-center gap-1.5 sm:gap-2 overflow-x-auto sm:flex-wrap">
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
              <div class="bg-surface border border-line rounded-2xl p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-elevated border border-line text-[10px] font-bold uppercase tracking-wider text-zinc-300">
                      Official Standings
                    </span>
                    <h2 class="text-sm font-bold text-zinc-100 truncate">
                      {{ currentScopeTitle }}
                    </h2>
                  </div>

                  <span class="text-[11px] text-zinc-500 font-mono">
                    {{ standingsRows.length }} {{ standingsRows.length === 1 ? 'Squad' : 'Squads' }} Ranked
                  </span>
                </div>

                <!-- Scope Tabs & Target Dropdown -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                  <button
                    v-for="item in availableScopes"
                    :key="item.value"
                    type="button"
                    @click="selectStandingsScope(item.value)"
                    :class="[
                      'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                      standingsScope === item.value
                        ? 'bg-accent/15 border-accent text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    {{ item.label }}
                  </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                  <div v-if="standingsScope !== 'tournament'" class="min-w-0">
                    <label for="standings-target" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500 mb-1">
                      Select {{ standingsScope }}
                    </label>
                    <select
                      id="standings-target"
                      v-model="standingsTargetId"
                      class="w-full px-3 py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 focus:outline-none focus:border-accent"
                    >
                      <option v-for="opt in scopeTargetOptions" :key="opt.id" :value="opt.id">
                        {{ opt.label }}
                      </option>
                    </select>
                  </div>

                  <div :class="standingsScope === 'tournament' ? 'sm:col-span-2' : ''" class="min-w-0">
                    <label for="standings-search" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500 mb-1">
                      Find Squad
                    </label>
                    <div class="relative">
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
              <div class="bg-surface border border-line rounded-2xl p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                  <div>
                    <h2 class="text-sm font-bold text-zinc-100">
                      {{ participantsScopeHeading }} ({{ scopedParticipants.length }})
                    </h2>
                    <p class="text-xs text-zinc-500">
                      {{ participantsScopeSubtitle }}
                    </p>
                  </div>

                  <span
                    v-if="participantsScope !== 'all'"
                    class="text-[11px] text-zinc-400 font-mono"
                  >
                    {{ filteredParticipants.length }} of {{ participantsList.length }} Registered
                  </span>
                </div>

                <!-- View By Scope Pills: All / Stage / Round / Group -->
                <div v-if="participantScopeTabs.length > 1" class="flex flex-wrap items-center gap-1.5 pt-0.5">
                  <button
                    v-for="tab in participantScopeTabs"
                    :key="tab.value"
                    type="button"
                    @click="selectParticipantsScope(tab.value)"
                    :class="[
                      'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                      participantsScope === tab.value
                        ? 'bg-accent/15 border-accent text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    {{ tab.label }}
                  </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-0.5">
                  <div v-if="participantsScope !== 'all'" class="min-w-0">
                    <label for="participants-target" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500 mb-1">
                      Select {{ participantsScope }}
                    </label>
                    <select
                      id="participants-target"
                      v-model="participantsTargetId"
                      class="w-full px-3 py-2 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 focus:outline-none focus:border-accent"
                    >
                      <option v-for="opt in participantTargetOptions" :key="opt.id" :value="opt.id">
                        {{ opt.label }}
                      </option>
                    </select>
                  </div>

                  <div :class="participantsScope === 'all' ? 'sm:col-span-2' : ''" class="min-w-0">
                    <label
                      v-if="participantsScope !== 'all'"
                      for="participants-search"
                      class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500 mb-1"
                    >
                      Find Squad or Player
                    </label>
                    <div class="relative">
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
              </div>

              <div
                v-if="filteredParticipants.length > 0"
                class="grid grid-cols-1 md:grid-cols-2 gap-4"
              >
                <div
                  v-for="(team, index) in filteredParticipants"
                  :key="team.id"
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
                        <div v-if="team.group_badges?.length" class="flex flex-wrap gap-1 mt-1.5">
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

              <div
                v-else
                class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2"
              >
                <i class="bi bi-people text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-bold text-zinc-200">
                  {{
                    participantSearch
                      ? 'No matching participants'
                      : participantsScope === 'all'
                        ? 'No squads registered yet'
                        : `No squads seeded in this ${participantsScope} yet`
                  }}
                </h3>
                <p class="text-xs text-zinc-400">
                  {{
                    participantSearch
                      ? 'Try clearing your search filter.'
                      : participantsScope === 'all'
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
import PublicLayout from '../../Layouts/PublicLayout.vue';
import RichTextContent from '../../Components/Common/RichTextContent.vue';
import { extractPlainText } from '../../Utils/richText';

const props = defineProps({
  tournament: {
    type: Object,
    required: true,
  },
  leaderboards: {
    type: Object,
    default: () => ({ tournament: [], stages: {}, rounds: {}, groups: {}, matches: {} }),
  },
});

const page = usePage();
const activeTab = ref('format');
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

const standingsScope = ref('tournament');
const standingsTargetId = ref(String(props.tournament.id));
const standingsSearch = ref('');

const participantsScope = ref('all');
const participantsTargetId = ref('');

const stagesList = computed(() => props.tournament?.stages || []);
const participantsList = computed(() => props.tournament?.participants || []);

const scopeOptionsByLevel = computed(() => {
  const stageOpts = [];
  const roundOpts = [];
  const groupOpts = [];
  const matchOpts = [];

  stagesList.value.forEach((stage) => {
    stageOpts.push({ id: String(stage.id), label: stage.name });
    (stage.rounds || []).forEach((round) => {
      roundOpts.push({ id: String(round.id), label: `${stage.name} → ${round.name || `Round ${round.round_number}`}` });
      (round.groups || []).forEach((group) => {
        groupOpts.push({ id: String(group.id), label: `${stage.name} → ${round.name || `R${round.round_number}`} → ${group.name}` });
        (group.matches || []).forEach((match) => {
          matchOpts.push({
            id: String(match.id),
            label: `${group.name} → M${match.match_number} (${match.map || 'Erangel'})`,
          });
        });
      });
    });
  });

  return {
    tournament: [{ id: String(props.tournament.id), label: 'Overall Standings' }],
    stage: stageOpts,
    round: roundOpts,
    group: groupOpts,
    match: matchOpts,
  };
});

const availableScopes = computed(() => {
  const scopes = [{ value: 'tournament', label: 'Overall' }];
  if (scopeOptionsByLevel.value.stage.length) scopes.push({ value: 'stage', label: 'Stage' });
  if (scopeOptionsByLevel.value.round.length) scopes.push({ value: 'round', label: 'Round' });
  if (scopeOptionsByLevel.value.group.length) scopes.push({ value: 'group', label: 'Group' });
  if (scopeOptionsByLevel.value.match.length) scopes.push({ value: 'match', label: 'Match' });
  return scopes;
});

const scopeTargetOptions = computed(() => scopeOptionsByLevel.value[standingsScope.value] || []);

const currentScopeTitle = computed(() => {
  if (standingsScope.value === 'tournament') {
    return 'Tournament Overall Standings';
  }
  const match = scopeTargetOptions.value.find((opt) => opt.id === String(standingsTargetId.value));
  return match?.label || 'Official Standings';
});

const selectStandingsScope = (newScope) => {
  standingsScope.value = newScope;
  const options = scopeOptionsByLevel.value[newScope] || [];
  standingsTargetId.value = options[0]?.id || String(props.tournament.id);
};

const standingsRows = computed(() => {
  const lb = props.leaderboards || {};
  const target = String(standingsTargetId.value);

  if (standingsScope.value === 'tournament') return lb.tournament || [];
  if (standingsScope.value === 'stage') return lb.stages?.[target] || [];
  if (standingsScope.value === 'round') return lb.rounds?.[target] || [];
  if (standingsScope.value === 'group') return lb.groups?.[target] || [];
  if (standingsScope.value === 'match') return lb.matches?.[target] || [];
  return [];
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

const filteredParticipants = computed(() => {
  const query = participantSearch.value.trim().toLowerCase();
  if (!query) return scopedParticipants.value;

  return scopedParticipants.value.filter((team) => {
    const matchesTeam =
      (team.name || '').toLowerCase().includes(query) ||
      (team.short_name || '').toLowerCase().includes(query);

    const matchesPlayer = (team.players || []).some((player) =>
      (player.name || '').toLowerCase().includes(query),
    );

    return matchesTeam || matchesPlayer;
  });
});

const participantScopeTabs = computed(() => {
  const tabs = [{ value: 'all', label: 'All' }];
  if (scopeOptionsByLevel.value.stage.length) tabs.push({ value: 'stage', label: 'Stage' });
  if (scopeOptionsByLevel.value.round.length) tabs.push({ value: 'round', label: 'Round' });
  if (scopeOptionsByLevel.value.group.length) tabs.push({ value: 'group', label: 'Group' });
  return tabs;
});

const participantTargetOptions = computed(() =>
  participantsScope.value === 'all' ? [] : scopeOptionsByLevel.value[participantsScope.value] || [],
);

const selectParticipantsScope = (newScope) => {
  participantsScope.value = newScope;
  if (newScope === 'all') {
    participantsTargetId.value = '';
    return;
  }
  const options = scopeOptionsByLevel.value[newScope] || [];
  participantsTargetId.value = options[0]?.id || '';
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

const scopedParticipants = computed(() => {
  if (participantsScope.value === 'all') {
    return participantsList.value;
  }

  const targetId = String(participantsTargetId.value);
  const groupEntries = [];

  if (participantsScope.value === 'stage') {
    const stage = stagesList.value.find((s) => String(s.id) === targetId);
    (stage?.rounds || []).forEach((round) => {
      const rName = round.name || `Round ${round.round_number}`;
      (round.groups || []).forEach((group) => {
        groupEntries.push({ roundName: rName, group });
      });
    });
    return collectTeamsFromGroups(groupEntries, true, false);
  }

  if (participantsScope.value === 'round') {
    for (const stage of stagesList.value) {
      const round = (stage.rounds || []).find((r) => String(r.id) === targetId);
      if (round) {
        const rName = round.name || `Round ${round.round_number}`;
        (round.groups || []).forEach((group) => {
          groupEntries.push({ roundName: rName, group });
        });
        break;
      }
    }
    return collectTeamsFromGroups(groupEntries, false, false);
  }

  if (participantsScope.value === 'group') {
    for (const stage of stagesList.value) {
      for (const round of stage.rounds || []) {
        const group = (round.groups || []).find((g) => String(g.id) === targetId);
        if (group) {
          groupEntries.push({ roundName: round.name || `Round ${round.round_number}`, group });
          return collectTeamsFromGroups(groupEntries, false, true);
        }
      }
    }
  }

  return [];
});

const participantsScopeHeading = computed(() => {
  if (participantsScope.value === 'all') {
    return 'Registered Squads';
  }
  const selected = participantTargetOptions.value.find((opt) => opt.id === String(participantsTargetId.value));
  return selected ? `${selected.label} — Squads` : 'Competing Squads';
});

const participantsScopeSubtitle = computed(() => {
  if (participantsScope.value === 'all') {
    return 'Competing teams and active player rosters entered in this tournament.';
  }
  if (participantsScope.value === 'group') {
    return 'Teams seeded into this lobby group.';
  }
  return `Unique teams evaluated across lobby groups in this ${participantsScope.value}.`;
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
