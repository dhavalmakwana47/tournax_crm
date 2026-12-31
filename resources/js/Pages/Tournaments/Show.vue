<template>
  <Head :title="`${tournament.name} — ${tournament.game?.name || 'Esports'} Tournament & Standings | TournaX`" />

  <PublicLayout>
    <div :class="['bg-canvas text-zinc-100 min-h-full overflow-x-clip', showMobileRegisterBar ? 'pb-24 sm:pb-0' : '']">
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
        <div class="relative max-w-7xl mx-auto px-2.5 sm:px-6 py-4 sm:py-10 space-y-3.5 sm:space-y-6 min-w-0">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <Link
              href="/tournaments"
              class="inline-flex items-center gap-1.5 px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl bg-surface hover:bg-elevated border border-line text-[11px] sm:text-xs font-medium text-zinc-300 transition-colors"
            >
              <i class="bi bi-arrow-left"></i>
              <span>All Tournaments</span>
            </Link>

            <div class="flex flex-wrap items-center gap-1 sm:gap-2">
              <span :class="statusBadgeClass(tournament.status)">
                <span :class="statusDotClass(tournament.status)"></span>
                <span>{{ statusBadgeText(tournament.status) }}</span>
              </span>
              <span
                v-if="countdownLabel"
                class="inline-flex items-center gap-1 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-amber-500/15 border border-amber-500/30 text-[10px] sm:text-[11px] font-semibold text-amber-300"
              >
                <i class="bi bi-clock"></i>
                <span>{{ countdownLabel }}</span>
              </span>
              <span
                v-if="tournament.game?.name"
                class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-elevated border border-line text-[10px] sm:text-[11px] font-semibold text-zinc-200"
              >
                {{ tournament.game.name }}
              </span>
              <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-canvas border border-line text-[10px] sm:text-[11px] font-mono uppercase text-zinc-300">
                {{ tournament.mode }}
              </span>
              <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg bg-canvas border border-line text-[11px] capitalize text-zinc-400">
                {{ formatLabel(tournament.tournament_type) }}
              </span>
              <button
                type="button"
                @click="shareTournament"
                class="inline-flex items-center gap-1 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-surface hover:bg-elevated border border-line text-[10px] sm:text-[11px] font-semibold text-zinc-200 transition-colors cursor-pointer"
                :title="shareCopied ? 'Link copied!' : 'Share tournament link'"
              >
                <i :class="['bi', shareCopied ? 'bi-check2 text-emerald-400' : 'bi-share']"></i>
                <span>{{ shareCopied ? 'Copied' : 'Share' }}</span>
              </button>
            </div>
          </div>

          <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3 sm:gap-6">
            <div class="space-y-1.5 sm:space-y-2.5 max-w-3xl min-w-0">
              <h1 class="text-lg sm:text-3xl lg:text-4xl font-bold text-zinc-100 tracking-tight break-words leading-snug">
                {{ tournament.name }}
              </h1>
              <div class="space-y-1">
                <p
                  :class="[
                    'text-xs sm:text-sm text-zinc-400 leading-snug sm:leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]',
                    !isDescriptionExpanded ? 'line-clamp-2 sm:line-clamp-none' : '',
                  ]"
                >
                  {{ tournament.description || 'Competitive esports tournament hosted on TournaX with configured stages, lobby groups, and verified scoring.' }}
                </p>
                <button
                  v-if="hasLongDescription"
                  type="button"
                  @click="isDescriptionExpanded = !isDescriptionExpanded"
                  class="sm:hidden text-[11px] font-semibold text-gold-light hover:text-gold-light-hover cursor-pointer"
                >
                  {{ isDescriptionExpanded ? 'Show less' : 'Read full description' }}
                </button>
              </div>
            </div>

            <div :class="['flex flex-wrap items-center gap-2 w-full lg:w-auto flex-shrink-0', showMobileRegisterBar ? 'hidden sm:flex' : '']">
              <template v-if="tournament.registration?.is_open && tournament.registration?.public_register_url">
                <Link
                  v-if="isPlayerUser"
                  :href="tournament.registration.public_register_url"
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 sm:px-5 py-2 sm:py-3 tx-gold-btn text-xs sm:text-sm font-semibold rounded-xl transition-colors"
                >
                  <i class="bi bi-pencil-square"></i>
                  <span>Register Team</span>
                  <i class="bi bi-arrow-right"></i>
                </Link>
                <Link
                  v-else-if="!authUser"
                  :href="`/portal/login?role=player&redirect=${encodeURIComponent(tournament.registration.public_register_url)}`"
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 sm:px-5 py-2 sm:py-3 tx-gold-btn text-xs sm:text-sm font-semibold rounded-xl transition-colors"
                >
                  <i class="bi bi-box-arrow-in-right"></i>
                  <span>Sign in as Player to Register</span>
                </Link>
                <span
                  v-else
                  class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-3.5 py-2 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
                >
                  <i class="bi bi-shield-lock"></i>
                  <span>Registration Open (Players Only)</span>
                </span>
              </template>
              <span
                v-else-if="tournament.status === 'published'"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-3.5 py-2 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
              >
                <i :class="['bi', tournament.registration?.state === 'upcoming' ? 'bi-clock-history text-amber-300' : 'bi-lock-fill']"></i>
                <span>{{ tournament.registration?.public_label || 'Registration Closed' }}</span>
              </span>
              <span
                v-else-if="tournament.status === 'live'"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-3.5 py-2 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-semibold"
              >
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Matches Live Now</span>
              </span>
              <span
                v-else
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-3.5 py-2 rounded-xl bg-elevated border border-line text-zinc-300 text-xs font-semibold"
              >
                <i class="bi bi-flag-fill"></i>
                <span>Event Completed</span>
              </span>

              <WhatsAppChatButton
                v-if="tournament.whatsapp_number"
                :whatsapp-number="tournament.whatsapp_number"
                event-type="tournament"
                :event-name="tournament.name"
                :page-path="`/tournaments/${tournament.slug}`"
                variant="hero"
              />
            </div>
          </div>

          <!-- Key Telemetry Strip (Dense 3x2 grid on mobile, 6x1 on desktop) -->
          <div class="grid grid-cols-3 lg:grid-cols-6 gap-1.5 sm:gap-3 pt-1">
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Participants</p>
              <p class="text-[11px] sm:text-sm font-mono font-bold text-zinc-100 mt-0.5 sm:mt-1 truncate">
                {{ participantsList.length }}/{{ tournament.max_teams || '∞' }}
              </p>
            </div>
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Squad</p>
              <p class="text-[11px] sm:text-sm font-mono font-bold text-zinc-100 mt-0.5 sm:mt-1 truncate">
                {{ tournament.max_players_per_team }}P
              </p>
            </div>
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Stages</p>
              <p class="text-[11px] sm:text-sm font-mono font-bold text-zinc-100 mt-0.5 sm:mt-1 truncate">
                {{ stagesList.length }} {{ stagesList.length === 1 ? 'Stage' : 'Stages' }}
              </p>
            </div>
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Scoring</p>
              <p class="text-[11px] sm:text-sm font-semibold text-zinc-100 mt-0.5 sm:mt-1 capitalize truncate">
                {{ formatLabel(tournament.settings?.leaderboard_type || 'Points') }}
              </p>
            </div>
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Starts</p>
              <p class="text-[10px] sm:text-xs font-mono font-semibold text-zinc-200 mt-0.5 sm:mt-1.5 truncate">
                {{ formatDate(tournament.start_date) }}
              </p>
            </div>
            <div class="p-2 sm:p-3.5 rounded-lg sm:rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[9px] sm:text-[10px] uppercase tracking-wider text-zinc-500 truncate">Ends</p>
              <p class="text-[10px] sm:text-xs font-mono font-semibold text-zinc-200 mt-0.5 sm:mt-1.5 truncate">
                {{ formatDate(tournament.end_date) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Body -->
      <section class="max-w-7xl mx-auto px-2.5 sm:px-6 py-4 sm:py-10 min-w-0">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
          <!-- Left Main Content (Format & Participants Tabs) -->
          <div id="tournament-tabs-bar" class="lg:col-span-8 min-w-0 space-y-3.5 sm:space-y-6 scroll-mt-20">
            <!-- Sticky Unified Tab Bar with Mobile Scroll Fade Cue -->
            <div class="sticky top-16 z-30 -mx-1 px-1 py-1 bg-canvas/85 backdrop-blur-md">
              <div class="relative">
                <div class="bg-[#141720] border border-white/[0.08] rounded-2xl p-1 sm:p-1.5 flex items-center gap-1 sm:gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap shadow-lg shadow-black/25 pr-8 sm:pr-1.5">
                  <button
                    type="button"
                    @click="switchPublicTab('format')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'format'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-diagram-3"></i>
                    <span>Format</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'format' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ stagesList.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('standings')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'standings'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-trophy"></i>
                    <span>Standings</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'standings' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ standingsRows.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('statistics')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'statistics'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-bar-chart-steps"></i>
                    <span>Statistics</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'statistics' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ (playerLeaderboards?.tournament || []).length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('participants')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'participants'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-people"></i>
                    <span>Teams</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'participants' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ participantsList.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('polls')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'polls'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-check2-square"></i>
                    <span>Polls</span>
                    <span
                      v-if="pollsList.length > 0"
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'polls'
                          ? 'bg-white/20 text-white'
                          : (activePollsCount > 0 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-[#1c202c] text-zinc-400')
                      ]"
                    >
                      {{ activePollsCount > 0 ? `${activePollsCount} Live` : pollsList.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('rules')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'rules'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-shield-check"></i>
                    <span>Rules</span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('organiser')"
                    :class="[
                      'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
                      activeTab === 'organiser'
                        ? 'tx-gold-btn shadow-md shadow-gold/20'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
                    ]"
                  >
                    <i class="bi bi-building"></i>
                    <span>Organiser</span>
                  </button>
                </div>
                <div
                  aria-hidden="true"
                  class="sm:hidden pointer-events-none absolute inset-y-0 right-0 w-10 rounded-r-2xl bg-gradient-to-l from-[#141720] via-[#141720]/75 to-transparent"
                ></div>
              </div>
            </div>

            <!-- TAB 1: CONFIGURED FORMAT & SCHEDULE -->
            <div v-if="activeTab === 'format'" class="space-y-3 sm:space-y-4 min-w-0">
              <!-- Live Poll Banner inside Summary -->
              <div
                v-if="activePollsCount > 0"
                class="bg-surface border border-gold/40 rounded-xl sm:rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-2.5"
              >
                <div class="space-y-0.5 min-w-0">
                  <div class="inline-flex items-center gap-1.5 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-emerald-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Live Polls ({{ activePollsCount }})</span>
                  </div>
                  <p class="text-xs sm:text-sm font-bold text-zinc-100 truncate">
                    {{ firstActivePoll?.title }}
                  </p>
                </div>
                <button
                  type="button"
                  @click="switchPublicTab('polls')"
                  class="px-3 py-1.5 rounded-lg sm:rounded-xl tx-gold-btn text-[11px] sm:text-xs font-semibold transition-colors shrink-0 cursor-pointer"
                >
                  Vote →
                </button>
              </div>

              <!-- Format Roadmap Header -->
              <div
                v-if="stagesList.length > 0"
                class="space-y-2.5 pt-0.5"
              >
                <div class="px-0.5">
                  <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                    Format Roadmap
                  </h2>
                  <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                    {{ totalRoundsCount }} {{ totalRoundsCount === 1 ? 'Round' : 'Rounds' }} ·
                    {{ totalGroupsCount }} {{ totalGroupsCount === 1 ? 'Group' : 'Groups' }} ·
                    {{ totalMatchesCount }} {{ totalMatchesCount === 1 ? 'Match' : 'Matches' }}
                  </p>
                </div>

                <!-- Compact multi-stage connector strip when >1 stage -->
                <div
                  v-if="stagesList.length > 1"
                  class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap min-w-0 pb-0.5 sm:pb-0"
                >
                  <template v-for="(stage, idx) in stagesList" :key="`step-${stage.id}`">
                    <button
                      type="button"
                      @click="toggleRoadmapStage(stage.id, true)"
                      :class="[
                        'flex items-center gap-2 px-2.5 py-1.5 rounded-xl border shrink-0 min-w-0 transition-colors cursor-pointer text-left',
                        isStageExpanded(stage.id)
                          ? 'bg-gold/15 border-gold/40'
                          : 'bg-[#171a23] border-white/[0.08] hover:border-white/20',
                      ]"
                    >
                      <span class="w-5 h-5 rounded-full tx-gold-btn text-[10px] font-mono font-bold flex items-center justify-center flex-shrink-0">
                        S{{ idx + 1 }}
                      </span>
                      <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-zinc-100 truncate">{{ stage.name }}</p>
                        <p class="text-[9px] text-zinc-500 capitalize truncate">
                          {{ formatLabel(stage.stage_type) }} · {{ stage.rounds?.length || 0 }}R
                        </p>
                      </div>
                    </button>
                    <i v-if="idx < stagesList.length - 1" class="bi bi-arrow-right text-zinc-600 text-[10px] shrink-0"></i>
                  </template>
                </div>
              </div>

              <!-- Stage Cards -->
              <div v-if="stagesList.length > 0" class="space-y-3 sm:space-y-4">
                <div
                  v-for="(stage, stageIndex) in stagesList"
                  :key="stage.id"
                  :id="`roadmap-stage-${stage.id}`"
                  class="space-y-3 sm:space-y-4"
                >
                  <!-- Clickable Stage Summary Card -->
                  <button
                    type="button"
                    @click="toggleRoadmapStage(stage.id)"
                    :aria-expanded="isStageExpanded(stage.id)"
                    :class="[
                      'w-full text-left bg-[#171a23] border rounded-2xl p-3.5 sm:p-5 shadow-lg shadow-black/25 space-y-3 transition-colors cursor-pointer',
                      isStageExpanded(stage.id)
                        ? 'border-gold/40'
                        : 'border-white/[0.08] hover:border-white/20',
                    ]"
                  >
                    <div class="flex items-center justify-between gap-2.5">
                      <div class="flex items-center gap-3 min-w-0">
                        <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-full tx-gold-btn text-xs sm:text-sm font-bold flex items-center justify-center flex-shrink-0 shadow-md shadow-gold/20">
                          S{{ stageIndex + 1 }}
                        </span>
                        <div class="min-w-0">
                          <h3 class="text-sm sm:text-base font-bold text-zinc-100 truncate leading-tight">
                            {{ stage.name }}
                          </h3>
                          <p
                            v-if="stage.stage_type"
                            class="text-[10px] sm:text-[11px] text-zinc-400 capitalize mt-0.5 truncate"
                          >
                            {{ formatLabel(stage.stage_type) }} · {{ stage.rounds?.length || 0 }} {{ (stage.rounds?.length || 0) === 1 ? 'Round' : 'Rounds' }}
                          </p>
                          <p
                            v-if="formatScheduleRange(stage.start_at, stage.end_at)"
                            class="text-[10px] sm:text-[11px] text-zinc-400 mt-1 flex items-center gap-1.5"
                          >
                            <i class="bi bi-calendar3 text-gold-light/80 text-[10px]"></i>
                            <span>{{ formatScheduleRange(stage.start_at, stage.end_at) }}</span>
                          </p>
                        </div>
                      </div>

                      <div class="flex items-center gap-2 shrink-0">
                        <span :class="roadmapStatusPillClass(stage.status, true)">
                          {{ formatLabel(stage.status || 'pending') }}
                        </span>
                        <span
                          class="w-6 h-6 rounded-full bg-[#12151e] border border-white/[0.08] flex items-center justify-center text-zinc-400 transition-transform duration-200"
                          :class="isStageExpanded(stage.id) ? 'rotate-180 text-blue-400 border-gold/30' : ''"
                        >
                          <i class="bi bi-chevron-down text-[11px]"></i>
                        </span>
                      </div>
                    </div>

                    <!-- Stage Progress Bar -->
                    <div class="flex items-center gap-3">
                      <div class="flex-1 h-1.5 rounded-full bg-[#262b38] overflow-hidden">
                        <div
                          class="h-full rounded-full bg-gold transition-all duration-300"
                          :style="{ width: `${getProgressPercent(getStageMatchStats(stage))}%` }"
                        ></div>
                      </div>
                      <span class="text-[11px] font-mono text-zinc-400 whitespace-nowrap shrink-0">
                        {{ getStageMatchStats(stage).completed }}/{{ getStageMatchStats(stage).total }} matches
                      </span>
                    </div>

                    <p
                      v-if="stage.description"
                      class="text-xs text-zinc-300/90 leading-relaxed whitespace-pre-line border-t border-white/[0.06] pt-2.5"
                    >
                      {{ stage.description }}
                    </p>
                  </button>

                  <!-- Lazy-expanded Stage Details (Advancement + Rounds + Groups + Matches) -->
                  <div v-if="isStageExpanded(stage.id)" class="space-y-3 sm:space-y-4">
                    <div
                      v-if="loadingStageIds.includes(String(stage.id))"
                      class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-5 flex items-center justify-center gap-2.5 text-xs text-zinc-400"
                    >
                      <span class="w-4 h-4 border-2 border-gold/30 border-t-blue-500 rounded-full animate-spin"></span>
                      <span>Loading stage rounds &amp; matches...</span>
                    </div>

                    <template v-else>
                    <!-- Qualification Rules Banner -->
                    <div
                      v-if="getDisplayStage(stage).qualification_rules?.length"
                      class="p-2.5 sm:p-3 rounded-xl bg-gold/10 border border-gold/25 flex flex-wrap items-center gap-1.5 text-[11px] text-gold-light"
                    >
                      <i class="bi bi-arrow-up-right-circle text-blue-400"></i>
                      <span class="font-semibold">Advancement:</span>
                      <span
                        v-for="rule in getDisplayStage(stage).qualification_rules"
                        :key="rule.id"
                        class="px-2 py-0.5 rounded-md bg-[#0f1117]/80 border border-gold/20 text-[10px]"
                      >
                        {{ formatQualificationRule(rule) }}
                      </span>
                    </div>

                    <!-- Rounds inside Stage -->
                    <div v-if="getDisplayStage(stage).rounds?.length" class="space-y-3 sm:space-y-4">
                    <div
                      v-for="round in getDisplayStage(stage).rounds"
                      :key="round.id"
                      class="space-y-2.5 sm:space-y-3"
                    >
                      <!-- Round Header -->
                      <div class="space-y-1 px-0.5">
                        <div class="flex items-center justify-between gap-2">
                          <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-sm sm:text-base font-bold text-zinc-100 truncate">
                              {{ round.name || `Round ${round.round_number}` }}
                            </span>
                            <span class="text-sm sm:text-base font-semibold text-zinc-300 shrink-0">
                              · {{ round.groups?.length || 0 }} {{ (round.groups?.length || 0) === 1 ? 'Group' : 'Groups' }}
                            </span>
                          </div>

                          <span :class="roadmapStatusPillClass(round.status, true)">
                            {{ formatLabel(round.status || 'pending') }}
                          </span>
                        </div>
                        <p
                          v-if="formatScheduleRange(round.start_at, round.end_at)"
                          class="text-[10px] sm:text-[11px] text-zinc-400 flex items-center gap-1.5"
                        >
                          <i class="bi bi-calendar3 text-gold-light/80 text-[10px]"></i>
                          <span>{{ formatScheduleRange(round.start_at, round.end_at) }}</span>
                        </p>
                        <p
                          v-if="round.description"
                          class="text-[11px] sm:text-xs text-zinc-400 leading-relaxed whitespace-pre-line"
                        >
                          {{ round.description }}
                        </p>
                      </div>

                      <!-- Groups Stack (1-col mobile, 2-col desktop) -->
                      <div
                        v-if="round.groups?.length"
                        class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4"
                      >
                        <div
                          v-for="group in round.groups"
                          :key="group.id"
                          class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 space-y-3 min-w-0"
                        >
                          <!-- Group Header -->
                          <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                              <h4 class="text-sm sm:text-[15px] font-bold text-zinc-100 truncate">
                                {{ group.name }}
                              </h4>
                              <span class="text-[11px] sm:text-xs font-medium text-zinc-400 flex-shrink-0">
                                {{ group.teams_count || 0 }} {{ (group.teams_count || 0) === 1 ? 'Squad' : 'Squads' }} ·
                                {{ group.matches?.length || 0 }} {{ (group.matches?.length || 0) === 1 ? 'Match' : 'Matches' }}
                              </span>
                            </div>
                            <p
                              v-if="formatScheduleRange(group.start_at, group.end_at)"
                              class="text-[10px] sm:text-[11px] text-zinc-400 flex items-center gap-1.5"
                            >
                              <i class="bi bi-calendar3 text-gold-light/80 text-[10px]"></i>
                              <span>{{ formatScheduleRange(group.start_at, group.end_at) }}</span>
                            </p>
                            <p
                              v-if="group.description"
                              class="text-[11px] text-zinc-400 leading-relaxed whitespace-pre-line"
                            >
                              {{ group.description }}
                            </p>
                          </div>

                          <!-- Group Progress Bar (when matches exist) -->
                          <div
                            v-if="(group.matches?.length || 0) > 0"
                            class="flex items-center gap-2.5"
                          >
                            <div class="flex-1 h-1.5 rounded-full bg-[#262b38] overflow-hidden">
                              <div
                                class="h-full rounded-full bg-gradient-to-r from-gold to-emerald-400 transition-all duration-300"
                                :style="{ width: `${getProgressPercent(getGroupMatchStats(group))}%` }"
                              ></div>
                            </div>
                            <span class="text-[11px] font-mono text-zinc-400 shrink-0">
                              {{ getGroupMatchStats(group).completed }}/{{ getGroupMatchStats(group).total }}
                            </span>
                          </div>

                          <!-- Compact Clickable Match List Rows -->
                          <div v-if="group.matches?.length" class="space-y-2">
                            <button
                              v-for="match in group.matches"
                              :key="match.id"
                              type="button"
                              @click="jumpToMatchStandings(stage.id, round.id, group.id, match.id)"
                              class="group/match w-full text-left relative flex items-center justify-between gap-2 pl-3.5 pr-2.5 py-2 rounded-lg bg-[#12151e] hover:bg-white/[0.04] border border-white/[0.06] hover:border-gold/35 overflow-hidden transition-colors cursor-pointer"
                              :title="`View ${match.name || `Match ${match.match_number}`} standings`"
                            >
                              <span
                                aria-hidden="true"
                                class="absolute left-0 top-0 bottom-0 w-[3px]"
                                :style="{ backgroundColor: getMapAccentColor(match.map) }"
                              ></span>
                              <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 min-w-0 text-xs sm:text-[13px]">
                                  <span class="font-medium text-zinc-100 group-hover/match:text-white truncate">
                                    {{ match.name || `Match ${match.match_number}` }}
                                  </span>
                                  <span v-if="match.map" class="text-zinc-400 truncate">
                                    · {{ match.map }}
                                  </span>
                                </div>
                                <p
                                  v-if="match.top_three?.length"
                                  class="text-[10px] text-amber-300/90 truncate mt-0.5 font-mono"
                                >
                                  <i class="bi bi-trophy-fill mr-1 text-[9px]"></i>{{ match.top_three[0].team_name }} · {{ match.top_three[0].points }} pts
                                </p>
                              </div>
                              <div class="flex items-center gap-1.5 shrink-0">
                                <span :class="roadmapStatusPillClass(match.status, false)">
                                  {{ formatMatchStatusLabel(match.status) }}
                                </span>
                                <i class="bi bi-chevron-right text-[10px] text-zinc-600 group-hover/match:text-blue-400 transition-colors"></i>
                              </div>
                            </button>
                          </div>

                          <p v-else class="text-xs text-zinc-500 italic pt-1">
                            Matches will be scheduled for this group soon.
                          </p>
                        </div>
                      </div>

                      <p v-else class="text-xs text-zinc-500 italic px-1">
                        Groups will be published for this round soon.
                      </p>
                    </div>
                  </div>

                    <p v-else class="text-xs text-zinc-500 italic px-1">
                      Rounds for this stage are being configured.
                    </p>
                    </template>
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
            <div v-else-if="activeTab === 'standings'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <!-- Clean Section Heading -->
              <div class="px-0.5 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                <div>
                  <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                    Official Standings
                  </h2>
                  <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                    {{ currentScopeTitle }} · {{ standingsRows.length }} {{ standingsRows.length === 1 ? 'Squad' : 'Squads' }} Ranked
                  </p>
                </div>
                <button
                  v-if="standingsRows.length > 0"
                  type="button"
                  @click="showPosterModal = true"
                  class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl tx-gold-btn text-xs font-bold cursor-pointer shrink-0 shadow-sm"
                >
                  <i class="bi bi-image"></i>
                  <span>Download Poster</span>
                </button>
              </div>

              <!-- Scope Selector Card -->
              <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 space-y-3">
                <div class="relative w-full">
                  <i class="bi bi-search text-zinc-500 text-xs absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                  <input
                    id="standings-search"
                    v-model="standingsSearch"
                    type="text"
                    placeholder="Filter teams in standings..."
                    class="w-full pl-9 pr-3 py-2 bg-[#12151e] border border-white/[0.06] rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-gold/60 transition-colors"
                  />
                </div>

                <!-- Cascading Overall -> Stage -> Round -> Group -> Match Pill Strips -->
                <div v-if="stagesList.length > 0" class="pt-2.5 border-t border-white/[0.06] space-y-2.5">
                  <!-- Stage Row -->
                  <div class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Stage
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectStandingsStage('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsStageId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsStageId === String(stage.id)
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ stage.name }}
                      </button>
                    </div>
                  </div>

                  <!-- Round Row -->
                  <div
                    v-if="standingsStageId !== 'all' && availableStandingsRounds.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Round
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectStandingsRound('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsRoundId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsRoundId === round.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ round.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Group Row -->
                  <div
                    v-if="standingsStageId !== 'all' && availableStandingsGroups.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Group
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectStandingsGroup('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsGroupId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsGroupId === grp.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ grp.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Match Row -->
                  <div
                    v-if="standingsGroupId !== 'all' && availableStandingsMatches.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Match
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="standingsMatchId = 'all'"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsMatchId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          standingsMatchId === m.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                class="grid grid-cols-3 gap-2 sm:gap-3"
              >
                <div
                  v-for="row in podiumRows"
                  :key="`podium-${row.team_id}`"
                  :class="[
                    'relative overflow-hidden rounded-2xl border p-2.5 sm:p-4 shadow-lg shadow-black/20 flex flex-col sm:flex-row sm:items-center justify-between gap-2 min-w-0',
                    row.rank === 1
                      ? 'bg-[#171a23] border-amber-400/40'
                      : (row.rank === 2 ? 'bg-[#171a23] border-slate-300/25' : 'bg-[#171a23] border-amber-700/35'),
                  ]"
                >
                  <span
                    aria-hidden="true"
                    :class="[
                      'absolute inset-x-0 top-0 h-[3px]',
                      row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
                    ]"
                  ></span>
                  <div class="flex items-center gap-2 sm:gap-3 min-w-0 pt-0.5">
                    <span
                      :class="[
                        'w-7 h-7 sm:w-9 sm:h-9 rounded-full flex items-center justify-center font-mono text-[11px] sm:text-xs font-black flex-shrink-0 shadow-md',
                        row.rank === 1
                          ? 'bg-amber-400 text-slate-950 shadow-amber-400/20'
                          : row.rank === 2
                            ? 'bg-slate-200 text-slate-950 shadow-slate-200/15'
                            : 'bg-amber-700 text-white shadow-amber-700/20',
                      ]"
                    >
                      {{ row.rank }}
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-[11px] sm:text-xs font-bold text-zinc-100 truncate">{{ row.team_name }}</p>
                      <p class="text-[9px] sm:text-[10px] font-mono text-zinc-400 truncate">
                        {{ row.wins }}W · {{ row.kills }}K
                      </p>
                    </div>
                  </div>
                  <div class="flex sm:block items-baseline justify-between border-t sm:border-t-0 border-white/[0.06] pt-1.5 sm:pt-0 text-right flex-shrink-0">
                    <span class="sm:hidden text-[9px] uppercase tracking-wider text-zinc-500">Pts</span>
                    <p
                      :class="[
                        'text-sm sm:text-lg font-mono font-black leading-none',
                        row.rank === 1 ? 'text-amber-300' : 'text-zinc-100',
                      ]"
                    >
                      {{ row.points }}
                    </p>
                    <p class="hidden sm:block text-[9px] uppercase tracking-wider text-zinc-500 mt-1">PTS</p>
                  </div>
                </div>
              </div>

              <!-- Official Standings Table -->
              <div
                v-if="filteredStandingsRows.length > 0"
                class="bg-[#171a23] border border-white/[0.08] rounded-2xl overflow-hidden shadow-lg shadow-black/20 min-w-0"
              >
                <div class="overflow-x-auto max-w-full">
                  <table class="w-full text-left border-collapse">
                    <thead>
                      <tr class="bg-[#12151e] border-b border-white/[0.06] text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-zinc-500">
                        <th class="py-2.5 px-2.5 sm:py-3 sm:px-4 text-center w-9 sm:w-12 whitespace-nowrap">#</th>
                        <th class="py-2.5 px-1.5 sm:py-3 sm:px-4 whitespace-nowrap">Squad</th>
                        <th class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-center whitespace-nowrap">M/W</th>
                        <th class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-right whitespace-nowrap">Plc</th>
                        <th class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-right whitespace-nowrap">Kill</th>
                        <th class="py-2.5 px-2.5 sm:py-3 sm:px-4 text-right whitespace-nowrap">Pts</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.05] text-[11px] sm:text-xs">
                      <template v-for="row in filteredStandingsRows" :key="row.team_id">
                        <tr
                          :class="[
                            'transition-colors',
                            row.rank === 1
                              ? 'bg-amber-500/[0.07] hover:bg-amber-500/[0.11]'
                              : (isQualifiedRow(row.rank) ? 'bg-emerald-500/[0.03] hover:bg-emerald-500/[0.06]' : 'hover:bg-white/[0.03]'),
                          ]"
                        >
                          <td
                            :class="[
                              'relative py-2.5 px-2.5 sm:py-3 sm:px-4 text-center font-mono font-bold tabular-nums whitespace-nowrap',
                              row.rank === 1 ? 'text-amber-300' : (row.rank === 2 ? 'text-slate-200' : (row.rank === 3 ? 'text-amber-500' : 'text-zinc-400')),
                            ]"
                          >
                            <span
                              v-if="row.rank <= 3"
                              aria-hidden="true"
                              :class="[
                                'absolute left-0 top-0 bottom-0 w-[3px]',
                                row.rank === 1 ? 'bg-amber-400' : (row.rank === 2 ? 'bg-slate-300' : 'bg-amber-600'),
                              ]"
                            ></span>
                            <span
                              v-else-if="isQualifiedRow(row.rank)"
                              aria-hidden="true"
                              class="absolute left-0 top-0 bottom-0 w-[3px] bg-emerald-500/60"
                            ></span>
                            #{{ row.rank }}
                          </td>
                          <td class="py-2.5 px-1.5 sm:py-3 sm:px-4 min-w-0 max-w-[140px] sm:max-w-none">
                            <div class="flex items-center gap-2 min-w-0">
                              <span
                                v-if="row.team_short_name"
                                class="hidden sm:inline-block px-1.5 py-0.5 rounded-md bg-[#12151e] border border-white/[0.08] text-[10px] font-mono font-semibold text-blue-300 flex-shrink-0"
                              >
                                {{ row.team_short_name }}
                              </span>
                              <span class="font-semibold text-zinc-100 truncate">
                                {{ row.team_name }}
                              </span>
                            </div>
                          </td>
                          <td class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-center font-mono text-[10px] sm:text-[11px] text-zinc-400 tabular-nums whitespace-nowrap">
                            {{ row.matches ?? 1 }}/<span class="text-amber-300 font-semibold">{{ row.wins ?? 0 }}</span>
                          </td>
                          <td class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-right font-mono text-zinc-300 tabular-nums whitespace-nowrap">
                            {{ row.placement_points ?? 0 }}
                          </td>
                          <td class="py-2.5 px-1.5 sm:py-3 sm:px-3 text-right font-mono text-zinc-200 tabular-nums whitespace-nowrap">
                            {{ row.kills ?? 0 }}
                          </td>
                          <td
                            class="py-2.5 px-2.5 sm:py-3 sm:px-4 text-right font-mono text-xs sm:text-sm font-black tabular-nums whitespace-nowrap"
                            :class="row.rank === 1 ? 'text-amber-300' : 'text-zinc-100'"
                          >
                            {{ row.points ?? 0 }}
                          </td>
                        </tr>
                        <!-- Qualification Cut Line -->
                        <tr v-if="isQualificationCutRow(row.rank)">
                          <td colspan="6" class="px-3 py-1.5 bg-emerald-500/[0.07] border-y border-dashed border-emerald-500/45">
                            <div class="flex items-center justify-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-400">
                              <i class="bi bi-arrow-up-short text-sm"></i>
                              <span>
                                Top {{ activeQualificationCut.top_n }} Qualified
                                <template v-if="activeQualificationCut.to_stage_name">
                                  for {{ activeQualificationCut.to_stage_name }}
                                </template>
                              </span>
                            </div>
                          </td>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>

              <div
                v-else
                class="bg-[#171a23] border border-dashed border-[#2d3345] rounded-2xl p-8 text-center space-y-2"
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

            <!-- TAB: STATISTICS (PLAYER / MVP - 5 SCOPES) -->
            <div v-else-if="activeTab === 'statistics'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <PlayerLeaderboardsTab
                :tournament-id="tournament.id"
                :tournament-name="tournament.name || ''"
                :stages="tournament.stages || []"
                :player-leaderboards="playerLeaderboards"
                :public-mode="true"
              />
            </div>

            <!-- TAB 3: PARTICIPANTS (SQUADS & ROSTERS) -->
            <div v-else-if="activeTab === 'participants'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <!-- Clean Section Heading -->
              <div class="px-0.5 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-1">
                <div>
                  <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                    {{ participantsScopeHeading }} · {{ scopedParticipants.length }}
                  </h2>
                  <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                    {{ participantsScopeSubtitle }}
                  </p>
                </div>
              </div>

              <!-- Search + Filter Card -->
              <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 space-y-3">
                <div class="flex items-center gap-2 w-full">
                  <div class="relative flex-1">
                    <i class="bi bi-search text-zinc-500 text-xs absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                      id="participants-search"
                      v-model="participantSearch"
                      type="text"
                      placeholder="Search team or player..."
                      class="w-full pl-9 pr-3 py-2 bg-[#12151e] border border-white/[0.06] rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-gold/60 transition-colors"
                    />
                  </div>

                  <button
                    v-if="canToggleGroupWise"
                    type="button"
                    @click="groupWiseParticipants = !groupWiseParticipants"
                    :class="[
                      'px-3 py-2 rounded-xl text-[11px] sm:text-xs font-semibold border transition-all cursor-pointer inline-flex items-center gap-1.5 flex-shrink-0',
                      groupWiseParticipants
                        ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                        : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                    ]"
                    title="Organize squads into separate sections per group"
                  >
                    <i class="bi bi-collection"></i>
                    <span>Group-wise</span>
                  </button>
                </div>

                <!-- Cascading All -> Stage -> Round -> Group Pill Strips -->
                <div v-if="stagesList.length > 0" class="pt-2.5 border-t border-white/[0.06] space-y-2.5">
                  <!-- Stage Row -->
                  <div class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Stage
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectStageFilter('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedStageId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedStageId === stage.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ stage.name }}
                        <span class="ml-1 text-[10px] font-mono opacity-80">({{ stage.teamsCount }})</span>
                      </button>
                    </div>
                  </div>

                  <!-- Round Row -->
                  <div
                    v-if="selectedStageId !== 'all' && availableParticipantRounds.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Round
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectRoundFilter('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedRoundId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedRoundId === round.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ round.label }}
                        <span class="ml-1 text-[10px] font-mono opacity-80">({{ round.teamsCount }})</span>
                      </button>
                    </div>
                  </div>

                  <!-- Group Row -->
                  <div
                    v-if="selectedStageId !== 'all' && availableParticipantGroups.length > 0"
                    class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-2.5"
                  >
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 sm:w-14 sm:pt-1.5 flex-shrink-0">
                      Group
                    </span>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
                      <button
                        type="button"
                        @click="selectGroupFilter('all')"
                        :class="[
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedGroupId === 'all'
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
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
                          'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                          selectedGroupId === grp.id
                            ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                            : 'bg-[#12151e] border-white/[0.07] text-zinc-400 hover:text-zinc-200 hover:border-white/20',
                        ]"
                      >
                        {{ grp.label }}
                        <span class="ml-1 text-[10px] font-mono opacity-80">({{ grp.teamsCount }})</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="displayParticipantSections.length > 0" class="space-y-4 sm:space-y-5">
                <div
                  v-for="section in displayParticipantSections"
                  :key="section.id"
                  class="space-y-2.5 sm:space-y-3"
                >
                  <div
                    v-if="section.title"
                    class="flex items-center justify-between pl-3.5 pr-3 py-2 rounded-xl bg-[#171a23] border border-white/[0.08] border-l-[3px] border-l-blue-500"
                  >
                    <div class="flex items-center gap-2 min-w-0">
                      <h3 class="text-xs font-bold text-zinc-100 truncate">
                        {{ section.title }}
                      </h3>
                      <span v-if="section.roundName" class="text-[10px] sm:text-[11px] text-zinc-400 truncate">
                        · {{ section.roundName }}
                      </span>
                    </div>
                    <span class="text-[10px] sm:text-[11px] font-mono text-zinc-400 flex-shrink-0">
                      {{ section.teams.length }} {{ section.teams.length === 1 ? 'Squad' : 'Squads' }}
                    </span>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5">
                    <div
                      v-for="(team, index) in section.teams"
                      :key="`${section.id}-${team.id}`"
                      class="bg-[#171a23] border border-white/[0.08] hover:border-white/15 rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 space-y-3 transition-colors min-w-0"
                    >
                      <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                          <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-gold/15 border border-gold/30 flex items-center justify-center text-[11px] font-mono font-bold text-blue-300 flex-shrink-0">
                            <span>#{{ team.display_seed || team.seed || index + 1 }}</span>
                          </div>
                          <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                              <h3 class="text-xs sm:text-sm font-bold text-zinc-100 truncate">
                                {{ team.name }}
                              </h3>
                              <span
                                v-if="team.short_name"
                                class="px-1.5 py-0.5 rounded-md bg-[#12151e] border border-white/[0.08] text-[9px] sm:text-[10px] font-mono font-semibold text-blue-300 flex-shrink-0"
                              >
                                {{ team.short_name }}
                              </span>
                            </div>
                            <p class="text-[10px] sm:text-[11px] text-zinc-400 mt-0.5 truncate">
                              <span v-if="team.country">{{ team.country }} · </span>
                              <span>{{ team.players?.length || 0 }} Players</span>
                            </p>
                            <div v-if="team.group_badges?.length && !section.title" class="flex flex-wrap gap-1 mt-1.5">
                              <span
                                v-for="(badge, bIdx) in team.group_badges"
                                :key="bIdx"
                                class="px-2 py-0.5 rounded-full bg-gold/10 border border-gold/30 text-[9px] sm:text-[10px] font-medium text-gold-light"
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

                      <div v-if="team.players?.length" class="pt-2.5 border-t border-white/[0.06] grid grid-cols-2 gap-1.5">
                        <div
                          v-for="player in team.players"
                          :key="player.id"
                          class="flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#12151e] border border-white/[0.06] text-[11px] min-w-0"
                        >
                          <span class="text-zinc-200 font-medium truncate">{{ player.name }}</span>
                          <span
                            v-if="player.role"
                            class="text-[9px] px-1.5 py-0.5 rounded bg-white/[0.06] text-zinc-400 uppercase flex-shrink-0"
                          >
                            {{ formatLabel(player.role) }}
                          </span>
                        </div>
                      </div>
                      <p v-else class="text-[10px] sm:text-[11px] text-zinc-500 italic pt-2 border-t border-white/[0.06]">
                        Roster players will appear once finalized by team captain.
                      </p>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="bg-[#171a23] border border-dashed border-[#2d3345] rounded-2xl p-8 text-center space-y-2"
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
            <div v-else-if="activeTab === 'rules'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <div class="px-0.5">
                <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                  Rules &amp; Configuration
                </h2>
                <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                  Tournament eligibility, lobby settings, and official match guidelines.
                </p>
              </div>

              <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-5 shadow-lg shadow-black/20 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div class="p-3 sm:p-3.5 rounded-xl bg-[#12151e] border border-white/[0.06] space-y-1">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 flex items-center gap-1.5">
                      <i class="bi bi-calendar-event text-blue-400"></i>
                      <span>Registration Window</span>
                    </p>
                    <p class="text-xs font-semibold text-zinc-100">
                      {{ formatDate(tournament.settings?.registration_start) }} — {{ formatDate(tournament.settings?.registration_end) }}
                    </p>
                  </div>
                  <div class="p-3 sm:p-3.5 rounded-xl bg-[#12151e] border border-white/[0.06] space-y-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-500 flex items-center gap-1.5">
                      <i class="bi bi-sliders text-blue-400"></i>
                      <span>Lobby Options</span>
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                      <span
                        :class="[
                          'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border',
                          tournament.settings?.check_in_enabled
                            ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400'
                            : 'bg-[#1c202c] border-white/[0.08] text-zinc-400',
                        ]"
                      >
                        Check-in: {{ tournament.settings?.check_in_enabled ? 'Yes' : 'No' }}
                      </span>
                      <span
                        :class="[
                          'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border',
                          tournament.settings?.allow_substitute
                            ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400'
                            : 'bg-[#1c202c] border-white/[0.08] text-zinc-400',
                        ]"
                      >
                        Subs: {{ tournament.settings?.allow_substitute ? 'Yes' : 'No' }}
                      </span>
                      <span
                        :class="[
                          'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border',
                          tournament.settings?.auto_qualify
                            ? 'bg-gold/15 border-gold/35 text-gold-light'
                            : 'bg-[#1c202c] border-white/[0.08] text-zinc-400',
                        ]"
                      >
                        Auto-Qualify: {{ tournament.settings?.auto_qualify ? 'Yes' : 'Manual' }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="pt-3 border-t border-white/[0.06] space-y-2">
                  <h3 class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-1.5">
                    <i class="bi bi-shield-check text-blue-400"></i>
                    <span>Official Rules</span>
                  </h3>
                  <p
                    v-if="tournament.settings?.rules"
                    class="text-xs sm:text-sm text-zinc-200 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere] bg-[#12151e] border border-white/[0.06] border-l-[3px] border-l-blue-500/60 rounded-xl p-3.5 sm:p-4"
                  >
                    {{ tournament.settings.rules }}
                  </p>
                  <div
                    v-else
                    class="rounded-xl border border-dashed border-[#2d3345] bg-[#12151e]/70 p-4 flex flex-wrap items-center justify-between gap-2.5 text-xs text-zinc-400"
                  >
                    <span class="italic">Standard TournaX fair-play guidelines apply. Contact the organiser for specific match room instructions.</span>
                    <button
                      type="button"
                      @click="switchPublicTab('format')"
                      class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-400 hover:text-blue-300 cursor-pointer shrink-0"
                    >
                      <span>Browse Format</span>
                      <i class="bi bi-arrow-right text-[10px]"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 5: ORGANISER & FULL DESCRIPTION -->
            <div v-else-if="activeTab === 'organiser'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <div class="px-0.5">
                <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                  Organiser Profile
                </h2>
                <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                  Official host details, contact information, and linked channels.
                </p>
              </div>

              <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-6 shadow-lg shadow-black/20 space-y-4 sm:space-y-5 min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5 pb-4 border-b border-white/[0.06] min-w-0">
                  <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gold/15 border border-gold/30 flex items-center justify-center overflow-hidden flex-shrink-0">
                      <img
                        v-if="tournament.organizer?.organization?.logo_url"
                        :src="tournament.organizer.organization.logo_url"
                        :alt="organizerDisplayName"
                        class="w-full h-full object-cover"
                      />
                      <span v-else class="text-xs sm:text-sm font-bold text-blue-300 uppercase">
                        {{ organizerInitials }}
                      </span>
                    </div>
                    <div class="min-w-0 flex-1">
                      <h3 class="text-sm sm:text-lg font-bold text-zinc-100 truncate">
                        {{ organizerDisplayName }}
                      </h3>
                      <p class="text-[11px] sm:text-xs text-zinc-400 truncate">
                        Hosted &amp; Managed by {{ tournament.organizer?.name || 'TournaX Host' }}
                      </p>
                    </div>
                  </div>

                  <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <WhatsAppChatButton
                      v-if="tournament.whatsapp_number"
                      :whatsapp-number="tournament.whatsapp_number"
                      event-type="tournament"
                      :event-name="tournament.name"
                      :page-path="`/tournaments/${tournament.slug}`"
                      variant="pill"
                    />
                    <a
                      v-if="tournament.organizer?.organization?.contact_email"
                      :href="`mailto:${tournament.organizer.organization.contact_email}`"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.08] text-[11px] sm:text-xs text-zinc-200 transition-colors max-w-full min-w-0"
                    >
                      <i class="bi bi-envelope text-blue-400 flex-shrink-0"></i>
                      <span class="truncate">{{ tournament.organizer.organization.contact_email }}</span>
                    </a>
                    <a
                      v-for="(link, idx) in (tournament.organizer?.organization?.links || [])"
                      :key="idx"
                      :href="link.url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.08] text-[11px] sm:text-xs font-medium text-zinc-200 transition-colors max-w-full min-w-0"
                    >
                      <span class="truncate">{{ link.title }}</span>
                      <i class="bi bi-box-arrow-up-right text-[10px] text-zinc-400 flex-shrink-0"></i>
                    </a>
                  </div>
                </div>

                <div class="rounded-xl bg-[#12151e] border border-white/[0.06] p-3.5 sm:p-5">
                  <RichTextContent
                    :content="tournament.organizer?.organization?.description"
                    show-toc
                    empty-text="Official tournament organiser on the TournaX esports platform."
                  />
                </div>
              </div>
            </div>

            <!-- TAB 6: COMMUNITY POLLS (LIVE & CLOSED SUB-TABS) -->
            <div v-else-if="activeTab === 'polls'" class="space-y-3.5 sm:space-y-4 min-w-0">
              <!-- Clean Section Header + Segmented Live/Closed Toggle -->
              <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 px-0.5">
                <div>
                  <h2 class="text-[11px] sm:text-xs font-bold uppercase tracking-widest text-zinc-200">
                    Community Polls
                  </h2>
                  <p class="text-[11px] sm:text-xs text-zinc-400 mt-0.5">
                    Vote on live tournament predictions or view closed results.
                  </p>
                </div>

                <div class="w-full sm:w-auto grid grid-cols-2 sm:inline-flex items-center gap-1 p-1 rounded-xl bg-[#141720] border border-white/[0.08] shadow-lg shadow-black/20">
                  <button
                    type="button"
                    @click="pollStatusTab = 'live'"
                    :class="[
                      'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5',
                      pollStatusTab === 'live'
                        ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/35 shadow-sm'
                        : 'border border-transparent text-zinc-400 hover:text-zinc-200'
                    ]"
                  >
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" :class="activePollsCount > 0 ? 'animate-pulse' : ''"></span>
                    <span>Live</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-black/25 text-[10px] font-mono">
                      {{ activePollsCount }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="pollStatusTab = 'closed'"
                    :class="[
                      'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5',
                      pollStatusTab === 'closed'
                        ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                        : 'border border-transparent text-zinc-400 hover:text-zinc-200'
                    ]"
                  >
                    <i class="bi bi-lock text-[11px]"></i>
                    <span>Closed</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-black/25 text-[10px] font-mono">
                      {{ closedPollsCount }}
                    </span>
                  </button>
                </div>
              </div>

              <!-- Optional Scope Filter Strip -->
              <div
                v-if="statusFilteredPolls.length > 1"
                class="flex items-center gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5"
              >
                <button
                  v-for="filter in pollScopeFilters"
                  :key="filter.id"
                  type="button"
                  @click="pollScopeFilter = filter.id"
                  :class="[
                    'px-3 py-1 rounded-full text-[11px] font-semibold border transition-all cursor-pointer shrink-0 whitespace-nowrap',
                    pollScopeFilter === filter.id
                      ? 'tx-gold-btn border border-gold/60 shadow-sm shadow-gold/20'
                      : 'bg-[#171a23] border-white/[0.08] text-zinc-400 hover:text-zinc-200 hover:border-white/20'
                  ]"
                >
                  {{ filter.label }}
                </button>
              </div>

              <div
                v-if="voteError"
                class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-xs flex items-center gap-2"
              >
                <i class="bi bi-exclamation-triangle-fill text-rose-400 shrink-0"></i>
                <span>{{ voteError }}</span>
              </div>

              <div v-if="filteredPolls.length > 0" class="space-y-3.5 sm:space-y-4">
                <div
                  v-for="poll in filteredPolls"
                  :key="poll.id"
                  class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-5 shadow-lg shadow-black/25 space-y-3.5"
                >
                  <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                    <div class="space-y-1.5 min-w-0">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full bg-[#12151e] border border-white/[0.08] text-[10px] font-semibold text-zinc-300">
                          {{ poll.scope_label }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-[#12151e] border border-white/[0.08] text-[10px] text-zinc-400">
                          {{ poll.voter_scope_label }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-gold/10 border border-gold/30 text-[10px] font-medium text-gold-light">
                          {{
                            poll.allow_multiple
                              ? (poll.max_selections ? `Multi · Max ${poll.max_selections}` : 'Multi-Select')
                              : 'Single Choice'
                          }}
                        </span>
                        <span
                          :class="[
                            'px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider inline-flex items-center gap-1',
                            poll.is_open
                              ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400'
                              : 'bg-[#1c202c] border-white/[0.08] text-zinc-400'
                          ]"
                        >
                          <span v-if="poll.is_open" class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                          <span>{{ poll.is_open ? 'Live' : 'Closed' }}</span>
                        </span>
                      </div>
                      <h3 class="text-sm sm:text-base font-bold text-zinc-100 break-words [overflow-wrap:anywhere] leading-snug">
                        {{ poll.title }}
                      </h3>
                      <p v-if="poll.description" class="text-xs text-zinc-400 break-words [overflow-wrap:anywhere]">
                        {{ poll.description }}
                      </p>
                    </div>

                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#12151e] border border-white/[0.06] text-[11px] font-mono text-zinc-300 shrink-0 self-start">
                      <i class="bi bi-bar-chart-fill text-[10px] text-blue-400"></i>
                      <span>{{ poll.total_votes }} {{ poll.total_votes === 1 ? 'vote' : 'votes' }}</span>
                    </div>
                  </div>

                  <div class="space-y-2">
                    <button
                      v-for="option in poll.options"
                      :key="option.id"
                      type="button"
                      :disabled="!poll.can_vote || votingPollId === poll.id"
                      @click="toggleOptionSelection(poll, option.id)"
                      :class="[
                        'w-full text-left relative overflow-hidden rounded-xl border px-3.5 py-2.5 sm:py-3 transition-all',
                        hasUserVotedForOption(poll, option.id)
                          ? 'bg-[#12151e] border-emerald-500/50 text-white'
                          : isOptionSelected(poll.id, option.id)
                            ? 'bg-gold/15 border-gold/60 text-white'
                            : poll.can_vote
                              ? 'bg-[#12151e] border-white/[0.07] hover:border-gold/40 text-zinc-200 cursor-pointer'
                              : 'bg-[#12151e] border-white/[0.06] text-zinc-300 cursor-default'
                      ]"
                    >
                      <div
                        :class="[
                          'absolute inset-y-0 left-0 transition-all duration-500',
                          hasUserVotedForOption(poll, option.id)
                            ? 'bg-emerald-500/15'
                            : 'bg-gold/15',
                        ]"
                        :style="{ width: `${option.percentage}%` }"
                      ></div>
                      <div class="relative flex items-center justify-between gap-3 text-xs sm:text-[13px]">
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
                                isOptionSelected(poll.id, option.id) ? 'bi-check-square-fill text-blue-400' : 'bi-square text-zinc-500'
                              ]"
                            ></i>
                            <i
                              v-else
                              :class="[
                                'bi shrink-0',
                                isOptionSelected(poll.id, option.id) ? 'bi-record-circle-fill text-blue-400' : 'bi-circle text-zinc-500'
                              ]"
                            ></i>
                          </template>
                          <span class="truncate">{{ option.label }}</span>
                          <span
                            v-if="option.team_tag"
                            class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-white/[0.06] text-zinc-400 shrink-0"
                          >
                            {{ option.team_tag }}
                          </span>
                        </span>

                        <span class="font-mono text-[11px] sm:text-xs tabular-nums shrink-0 flex items-center gap-1.5">
                          <span class="font-bold text-zinc-100">{{ option.percentage }}%</span>
                          <span class="text-zinc-500">({{ option.votes_count }})</span>
                        </span>
                      </div>
                    </button>
                  </div>

                  <!-- Explicit Submit Vote Footer -->
                  <div
                    v-if="poll.can_vote"
                    class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-white/[0.06]"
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
                      class="inline-flex items-center gap-2 px-4 py-2 rounded-xl tx-gold-btn disabled:cursor-not-allowed text-xs font-semibold shadow-md shadow-gold/20 transition-all cursor-pointer"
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
                    class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/[0.06] text-[11px] text-zinc-400"
                  >
                    <span class="inline-flex items-center gap-1.5">
                      <i class="bi bi-info-circle text-blue-400"></i>
                      <span>{{ poll.cannot_vote_reason }}</span>
                    </span>
                    <Link
                      v-if="!page.props.auth?.user && poll.voter_scope !== 'public'"
                      href="/portal/login"
                      class="text-blue-400 hover:text-blue-300 font-semibold transition-colors"
                    >
                      Sign in to vote →
                    </Link>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="bg-[#171a23] border border-dashed border-[#2d3345] rounded-2xl p-8 sm:p-10 text-center space-y-2.5 shadow-lg shadow-black/20"
              >
                <div class="w-11 h-11 rounded-2xl bg-[#12151e] border border-white/[0.06] flex items-center justify-center mx-auto">
                  <i class="bi bi-check2-square text-xl text-zinc-500"></i>
                </div>
                <h3 class="text-sm font-bold text-zinc-100">
                  {{ pollStatusTab === 'live' ? 'No Live Polls Right Now' : 'No Closed Polls' }}
                </h3>
                <p class="text-xs text-zinc-400 max-w-xs mx-auto">
                  {{
                    pollStatusTab === 'live'
                      ? 'There are currently no open polls for this tournament.'
                      : 'Closed or completed polls will appear here once ended.'
                  }}
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                  <button
                    v-if="pollStatusTab === 'live' && closedPollsCount > 0"
                    type="button"
                    @click="pollStatusTab = 'closed'"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl tx-gold-btn text-xs font-semibold shadow-md shadow-gold/20 transition-all cursor-pointer"
                  >
                    <span>View Closed Polls ({{ closedPollsCount }})</span>
                  </button>
                  <button
                    type="button"
                    @click="switchPublicTab('standings')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#12151e] hover:bg-white/[0.06] border border-white/[0.08] text-zinc-200 text-xs font-semibold transition-all cursor-pointer"
                  >
                    <span>View Standings</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Sidebar: Hosted By Organisation -->
          <aside class="lg:col-span-4 min-w-0 space-y-3 sm:space-y-4">
            <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-3.5 sm:p-5 shadow-lg shadow-black/20 space-y-3.5 sm:space-y-4 min-w-0">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-zinc-400">
                  Hosted By Organisation
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[10px] font-semibold text-emerald-400">
                  <i class="bi bi-patch-check-fill text-[10px]"></i>
                  <span>Verified Host</span>
                </span>
              </div>

              <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gold/15 border border-gold/30 flex items-center justify-center overflow-hidden flex-shrink-0">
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
                  <p class="text-xs text-zinc-400 truncate">
                    Managed by {{ tournament.organizer?.name || 'TournaX Host' }}
                    <template v-if="hostedEventsCount > 0">
                      · {{ hostedEventsCount }} {{ hostedEventsCount === 1 ? 'Event' : 'Events' }}
                    </template>
                  </p>
                </div>
              </div>

              <WhatsAppChatButton
                v-if="tournament.whatsapp_number"
                :whatsapp-number="tournament.whatsapp_number"
                event-type="tournament"
                :event-name="tournament.name"
                :page-path="`/tournaments/${tournament.slug}`"
                variant="block"
              />

              <a
                v-if="tournament.organizer?.organization?.contact_email"
                :href="`mailto:${tournament.organizer.organization.contact_email}`"
                class="flex items-center gap-2 px-3 py-2 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.06] text-xs text-zinc-200 transition-colors min-w-0"
              >
                <i class="bi bi-envelope text-blue-400 flex-shrink-0"></i>
                <span class="truncate">{{ tournament.organizer.organization.contact_email }}</span>
              </a>

              <div class="rounded-xl bg-[#12151e] border border-white/[0.06] overflow-hidden">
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
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-[#12151e] via-[#12151e]/85 to-transparent"
                  ></div>
                </div>

                <div
                  v-if="tournament.organizer?.organization?.description"
                  class="px-3.5 py-2.5 bg-[#171a23]/80 border-t border-white/[0.06] flex flex-wrap items-center justify-between gap-2"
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
                      class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-400 hover:text-zinc-200 px-2 py-1 rounded-lg hover:bg-white/[0.05] transition-colors cursor-pointer"
                    >
                      <span>{{ isOrgBioExpanded ? 'Less' : 'Expand' }}</span>
                    </button>
                    <button
                      type="button"
                      @click="showOrgBioModal = true"
                      class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-300 hover:text-zinc-100 px-2 py-1 rounded-lg bg-[#12151e] hover:bg-white/[0.06] border border-white/[0.08] transition-colors cursor-pointer"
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
                <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">
                  Official Links
                </p>
                <div class="flex flex-wrap gap-2">
                  <a
                    v-for="(link, idx) in tournament.organizer.organization.links"
                    :key="idx"
                    :href="link.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.06] text-xs font-medium text-zinc-200 transition-colors max-w-full min-w-0"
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

    <!-- Floating Mobile Register Team Bar -->
    <div
      v-if="showMobileRegisterBar"
      class="sm:hidden fixed inset-x-0 bottom-0 z-40 px-3 pt-2.5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] bg-[#0f1117]/92 backdrop-blur-md border-t border-white/[0.08] shadow-[0_-10px_30px_rgba(0,0,0,0.5)]"
    >
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-400">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Registration Open</span>
          </div>
          <p class="text-[11px] font-mono text-zinc-300 truncate mt-0.5">
            {{ participantsList.length }}/{{ tournament.max_teams || '∞' }} Squads Joined
          </p>
        </div>

        <Link
          v-if="isPlayerUser"
          :href="tournament.registration.public_register_url"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl tx-gold-btn active:scale-[0.98] text-xs font-bold shadow-lg shadow-gold/20 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-pencil-square"></i>
          <span>Register Team</span>
          <i class="bi bi-arrow-right"></i>
        </Link>
        <Link
          v-else
          :href="`/portal/login?role=player&redirect=${encodeURIComponent(tournament.registration.public_register_url)}`"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl tx-gold-btn active:scale-[0.98] text-xs font-bold shadow-lg shadow-gold/20 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-box-arrow-in-right"></i>
          <span>Sign in to Register</span>
        </Link>
      </div>
    </div>

    <!-- Comfortable Organisation Reader Modal (Bottom Sheet on Mobile) -->
    <div
      v-if="showOrgBioModal"
      @click.self="showOrgBioModal = false"
      class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
    >
      <div class="w-full sm:max-w-3xl max-h-[88vh] sm:max-h-[85vh] bg-[#171a23] border border-white/[0.08] rounded-t-3xl sm:rounded-2xl flex flex-col overflow-hidden shadow-2xl">
        <div class="sm:hidden pt-2.5 pb-1 flex justify-center">
          <span class="w-10 h-1 rounded-full bg-white/20"></span>
        </div>
        <div class="px-5 py-3.5 sm:py-4 border-b border-white/[0.06] flex items-center justify-between gap-3">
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
            v-if="tournament.whatsapp_number || tournament.organizer?.organization?.contact_email || tournament.organizer?.organization?.links?.length"
            class="pt-4 border-t border-line flex flex-wrap items-center gap-2"
          >
            <WhatsAppChatButton
              v-if="tournament.whatsapp_number"
              :whatsapp-number="tournament.whatsapp_number"
              event-type="tournament"
              :event-name="tournament.name"
              :page-path="`/tournaments/${tournament.slug}`"
              variant="pill"
            />
            <a
              v-if="tournament.organizer?.organization?.contact_email"
              :href="`mailto:${tournament.organizer.organization.contact_email}`"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-elevated hover:bg-canvas border border-line text-xs text-zinc-200 transition-colors"
            >
              <i class="bi bi-envelope text-gold-light"></i>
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
    <TemplatePosterModal
      :show="showPosterModal"
      endpoint="/poster-templates"
      category-type="leaderboard"
      :rows="posterRows"
      :default-organizer-name="organizerDisplayName || 'TOURNAX'"
      :default-tournament-name="tournament.name || 'Tournament Standings'"
      :default-group-name="currentScopeTitle"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import RichTextContent from '../../Components/Common/RichTextContent.vue';
import { extractPlainText } from '../../Utils/richText';
import { getTournamentBgUrl } from '@/Composables/useTournamentArtwork';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';
import PlayerLeaderboardsTab from '@/Components/Organizer/Tournament/PlayerLeaderboardsTab.vue';
import { formatScheduleRange } from '@/Components/Organizer/Tournament/tournamentHelpers';

const props = defineProps({
  tournament: {
    type: Object,
    required: true,
  },
  leaderboards: {
    type: Object,
    default: () => ({ tournament: [], stages: {}, rounds: {}, groups: {}, matches: {} }),
  },
  playerLeaderboards: {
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
  hostedEventsCount: {
    type: Number,
    default: 0,
  },
});

const page = usePage();
const validPublicTabs = ['format', 'standings', 'statistics', 'participants', 'polls', 'rules', 'organiser'];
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
const isDescriptionExpanded = ref(false);
const hasLongDescription = computed(() => String(props.tournament?.description || '').trim().length > 110);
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
const showPosterModal = ref(false);

const posterRows = computed(() =>
  standingsRows.value.map((r, idx) => ({
    rank: r.rank ?? idx + 1,
    team_name: r.team_name || r.name || '',
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    kill_points: r.kill_points ?? r.kills ?? 0,
    points: r.points ?? 0,
  })),
);

const posterFilenamePrefix = computed(() =>
  `${props.tournament?.slug || props.tournament?.name || 'tournament'}-${currentScopeTitle.value}-standings`,
);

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
const showMobileRegisterBar = computed(() =>
  Boolean(
    props.tournament?.registration?.is_open &&
      props.tournament?.registration?.public_register_url &&
      (isPlayerUser.value || !authUser.value)
  )
);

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
  return `${base} bg-gold/15 border-gold/25 text-blue-300`;
};

const statusDotClass = (status) => {
  if (status === 'live') return 'w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse';
  if (status === 'completed') return 'w-1.5 h-1.5 rounded-full bg-zinc-400';
  return 'w-1.5 h-1.5 rounded-full bg-gold';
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

const isMatchCompleted = (status) => {
  const normalized = String(status || '').toLowerCase();
  return normalized === 'completed' || normalized === 'finished' || normalized === 'finalized';
};

const getGroupMatchStats = (group) => {
  const matches = group?.matches || [];
  const completed = matches.filter((m) => isMatchCompleted(m.status)).length;
  return { completed, total: matches.length };
};

const getStageMatchStats = (stage) => {
  let completed = 0;
  let total = 0;
  (stage?.rounds || []).forEach((round) => {
    (round?.groups || []).forEach((group) => {
      const stats = getGroupMatchStats(group);
      completed += stats.completed;
      total += stats.total;
    });
  });
  return { completed, total };
};

const getProgressPercent = ({ completed, total }) => {
  if (!total || total <= 0) return 0;
  return Math.min(100, Math.round((completed / total) * 100));
};

const getMapAccentColor = (mapName) => {
  const key = String(mapName || '').trim().toLowerCase();
  if (key.includes('erangel')) return '#10b981';
  if (key.includes('miramar')) return '#f59e0b';
  if (key.includes('sanhok')) return '#22c55e';
  if (key.includes('vikendi')) return '#38bdf8';
  if (key.includes('livik')) return '#a78bfa';
  if (key.includes('karakin')) return '#fb923c';
  if (key.includes('rondo')) return '#818cf8';
  return '#64748b';
};

const roadmapStatusPillClass = (status, uppercase = false) => {
  const normalized = String(status || 'pending').toLowerCase();
  const base = `inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold tracking-wider border shrink-0 whitespace-nowrap ${
    uppercase ? 'uppercase' : 'capitalize'
  }`;
  if (normalized === 'completed' || normalized === 'finished' || normalized === 'finalized') {
    return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-400`;
  }
  if (normalized === 'live' || normalized === 'in_progress' || normalized === 'ongoing') {
    return `${base} bg-rose-500/15 border-rose-500/30 text-rose-300`;
  }
  if (normalized === 'pending' || normalized === 'upcoming') {
    return `${base} bg-amber-500/12 border-amber-500/35 text-amber-400`;
  }
  return `${base} bg-[#1c202c] border-white/[0.08] text-zinc-400`;
};

const expandedStageIds = ref([]);
const loadedStageDetails = ref({});
const loadingStageIds = ref([]);
const shareCopied = ref(false);
const nowTick = ref(Date.now());
let countdownTimer = null;

const getDisplayStage = (stage) => loadedStageDetails.value[String(stage.id)] || stage;

const fetchStageDetails = async (stageId) => {
  const key = String(stageId);
  if (loadedStageDetails.value[key] || loadingStageIds.value.includes(key)) return;
  loadingStageIds.value = [...loadingStageIds.value, key];
  try {
    const res = await axios.get(`/tournaments/${props.tournament.slug}/stages/${stageId}`);
    if (res.data?.data) {
      loadedStageDetails.value = {
        ...loadedStageDetails.value,
        [key]: res.data.data,
      };
    }
  } catch {
    // Gracefully fall back to initial Inertia payload stage data
  } finally {
    loadingStageIds.value = loadingStageIds.value.filter((id) => id !== key);
  }
};

const isStageExpanded = (stageId) => expandedStageIds.value.includes(String(stageId));

const toggleRoadmapStage = (stageId, scrollIntoView = false) => {
  const key = String(stageId);
  const opening = !expandedStageIds.value.includes(key);
  if (!opening) {
    if (!scrollIntoView) {
      expandedStageIds.value = expandedStageIds.value.filter((id) => id !== key);
    }
  } else {
    expandedStageIds.value = [...expandedStageIds.value, key];
    fetchStageDetails(stageId);
  }

  if (scrollIntoView && typeof document !== 'undefined') {
    document.getElementById(`roadmap-stage-${key}`)?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    });
  }
};

const jumpToMatchStandings = (stageId, roundId, groupId, matchId) => {
  standingsStageId.value = String(stageId);
  standingsRoundId.value = String(roundId);
  standingsGroupId.value = String(groupId);
  standingsMatchId.value = String(matchId);
  standingsSearch.value = '';
  switchPublicTab('standings');
  if (typeof document !== 'undefined') {
    document.getElementById('tournament-tabs-bar')?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    });
  }
};

const activeQualificationCut = computed(() => {
  if (
    standingsStageId.value === 'all' ||
    standingsRoundId.value !== 'all' ||
    standingsGroupId.value !== 'all' ||
    standingsMatchId.value !== 'all' ||
    standingsSearch.value.trim() !== ''
  ) {
    return null;
  }
  const rules = activeStandingsStage.value?.qualification_rules || [];
  return rules.find((r) => Number(r.top_n) > 0) || null;
});

const isQualifiedRow = (rank) =>
  Boolean(activeQualificationCut.value && Number(rank) <= Number(activeQualificationCut.value.top_n));

const isQualificationCutRow = (rank) =>
  Boolean(
    activeQualificationCut.value &&
      Number(rank) === Number(activeQualificationCut.value.top_n) &&
      filteredStandingsRows.value.length > Number(activeQualificationCut.value.top_n)
  );

const formatCountdown = (isoDate, prefix) => {
  if (!isoDate) return '';
  const diffMs = new Date(isoDate).getTime() - nowTick.value;
  if (Number.isNaN(diffMs) || diffMs <= 0) return '';
  const totalMinutes = Math.floor(diffMs / 60000);
  const days = Math.floor(totalMinutes / (60 * 24));
  const hours = Math.floor((totalMinutes % (60 * 24)) / 60);
  const mins = totalMinutes % 60;
  if (days > 0) return `${prefix} ${days}d ${hours}h`;
  if (hours > 0) return `${prefix} ${hours}h ${mins}m`;
  return `${prefix} ${Math.max(1, mins)}m`;
};

const countdownLabel = computed(() => {
  const status = props.tournament?.status;
  if (status === 'completed') return '';
  if (props.tournament?.registration?.is_open && props.tournament?.settings?.registration_end) {
    const label = formatCountdown(props.tournament.settings.registration_end, 'Reg closes in');
    if (label) return label;
  }
  if (status === 'published' && props.tournament?.start_date) {
    return formatCountdown(props.tournament.start_date, 'Starts in');
  }
  return '';
});

const shareTournament = async () => {
  if (typeof window === 'undefined') return;
  const shareUrl = window.location.href;
  const shareTitle = props.tournament?.name || 'TournaX Tournament';
  if (navigator.share) {
    try {
      await navigator.share({ title: shareTitle, url: shareUrl });
      return;
    } catch {
      // User dismissed or share unavailable — fall through to clipboard
    }
  }
  try {
    await navigator.clipboard.writeText(shareUrl);
    shareCopied.value = true;
    setTimeout(() => {
      shareCopied.value = false;
    }, 2000);
  } catch {
    // Ignore clipboard failure
  }
};

onMounted(() => {
  // Auto-expand the first active/live stage for immediate context
  const activeStage = stagesList.value.find((s) =>
    ['active', 'live', 'in_progress', 'ongoing'].includes(String(s.status || '').toLowerCase())
  );
  if (activeStage) {
    expandedStageIds.value = [String(activeStage.id)];
    fetchStageDetails(activeStage.id);
  }
  countdownTimer = setInterval(() => {
    nowTick.value = Date.now();
  }, 60000);
});

onBeforeUnmount(() => {
  if (countdownTimer) clearInterval(countdownTimer);
});

const formatMatchStatusLabel = (status) => {
  const label = formatLabel(status || 'scheduled');
  return label.charAt(0).toUpperCase() + label.slice(1);
};
</script>
