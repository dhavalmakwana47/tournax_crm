<template>
  <OrganizerLayout>
    <template #title>My Tournaments</template>

    <div class="space-y-4 sm:space-y-5 max-w-[1440px] mx-auto pb-24 md:pb-6">
      <!-- TOP COMMAND HEADER -->
      <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <h2 class="text-lg sm:text-2xl font-display font-extrabold tracking-tight tx-ink truncate">
              Championships &amp; Events
            </h2>
            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gold/15 text-gold-light border border-gold/25">
              {{ totalTournamentsCount }} Total
            </span>
          </div>
          <p class="text-[11px] sm:text-xs tx-muted mt-0.5 line-clamp-2 sm:line-clamp-none">
            Monitor squad fill, review pending applications, manage signup links, and launch live event hubs.
          </p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
          <!-- Requests Queue Button -->
          <Link
            href="/organizer/participation-requests"
            class="inline-flex items-center gap-1.5 h-9 px-3 sm:px-3.5 rounded-xl tx-panel tx-panel-hover tx-ink text-xs font-semibold transition-all whitespace-nowrap"
          >
            <i class="bi bi-inbox text-sm"></i>
            <span>Requests</span>
            <span
              v-if="totalPendingRequests > 0"
              class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-amber-500/20 text-amber-500 border border-amber-500/30"
            >
              {{ totalPendingRequests }}
            </span>
          </Link>

          <!-- Desktop / Tablet Primary CTA -->
          <Link
            href="/organizer/tournaments/create"
            class="hidden md:inline-flex items-center gap-2 h-9 px-4 rounded-xl tx-gold-btn-flat text-xs font-bold shadow-sm transition-colors whitespace-nowrap"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Tournament</span>
          </Link>
        </div>
      </header>

      <!-- RESPONSIVE KPI OVERVIEW STRIP (2x2 Mobile, 4x1 Tablet & Desktop) -->
      <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5" aria-label="Tournament KPIs">
        <button
          v-for="kpi in kpiCards"
          :key="kpi.key"
          type="button"
          @click="kpi.onClick()"
          :class="[
            'group text-left rounded-2xl p-3 sm:p-4 tx-panel tx-panel-hover transition-all cursor-pointer relative overflow-hidden',
            kpi.active ? 'ring-1 ring-gold/60' : '',
          ]"
        >
          <span
            aria-hidden="true"
            class="absolute inset-x-0 top-0 h-[2px] opacity-80"
            :class="kpi.accentBar"
          ></span>
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider tx-subtle truncate">
                {{ kpi.label }}
              </p>
              <p class="text-xl sm:text-2xl font-display font-extrabold tabular-nums tx-ink mt-1 leading-none">
                {{ kpi.value }}
              </p>
              <p class="text-[10px] sm:text-[11px] tx-muted mt-1.5 truncate">
                {{ kpi.hint }}
              </p>
            </div>
            <span
              :class="[
                'w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center text-sm shrink-0 border transition-transform group-hover:scale-105',
                kpi.iconClass,
              ]"
            >
              <i :class="['bi', kpi.icon]"></i>
            </span>
          </div>
        </button>
      </section>

      <!-- COMMAND TOOLBAR (Status Tabs + View Switcher + Search/Filter/Sort) -->
      <section class="tx-panel rounded-2xl p-2.5 sm:p-3.5 space-y-2.5 sm:space-y-3">
        <div class="flex items-center justify-between gap-2.5">
          <!-- Single-row swipeable Status Tabs with mobile edge fade cue -->
          <div class="relative min-w-0 flex-1">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pr-6 md:pr-0">
              <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                @click="setStatusFilter(tab.value)"
                :class="[
                  'inline-flex items-center gap-1.5 px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer border whitespace-nowrap shrink-0',
                  localFilters.status === tab.value
                    ? 'tx-gold-btn-flat border border-gold/60 shadow-sm'
                    : 'tx-well tx-muted hover:tx-ink',
                ]"
              >
                <span v-if="tab.dot && localFilters.status !== tab.value" :class="['w-1.5 h-1.5 rounded-full', tab.dot]"></span>
                <span>{{ tab.label }}</span>
                <span
                  :class="[
                    'text-[10px] font-bold px-1.5 py-0.5 rounded-md tabular-nums leading-none',
                    localFilters.status === tab.value
                      ? 'bg-zinc-950/20 text-zinc-950'
                      : 'tx-elevated tx-muted',
                  ]"
                >
                  {{ tab.count }}
                </span>
              </button>
            </div>
            <div
              aria-hidden="true"
              class="md:hidden pointer-events-none absolute inset-y-0 right-0 w-7"
              style="background: linear-gradient(to left, var(--tx-surface), transparent);"
            ></div>
          </div>

          <!-- View Switcher (Tablet & Desktop only — mobile always renders purpose-built cards) -->
          <div class="hidden md:inline-flex items-center p-1 rounded-xl tx-well shrink-0">
            <button
              type="button"
              @click="setViewMode('table')"
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
                viewMode === 'table'
                  ? 'tx-gold-btn-flat shadow-sm'
                  : 'tx-muted hover:tx-ink',
              ]"
              title="Operations Table View"
            >
              <i class="bi bi-table"></i>
              <span>Table</span>
            </button>
            <button
              type="button"
              @click="setViewMode('cards')"
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
                viewMode === 'cards'
                  ? 'tx-gold-btn-flat shadow-sm'
                  : 'tx-muted hover:tx-ink',
              ]"
              title="Esports Card Grid View"
            >
              <i class="bi bi-grid-3x2-gap"></i>
              <span>Cards</span>
            </button>
          </div>
        </div>

        <!-- Search + Game + Sort Controls -->
        <div class="pt-2.5 border-t tx-divider space-y-2.5">
          <div class="flex items-center gap-2 lg:grid lg:grid-cols-12 lg:gap-2.5">
            <!-- Search Input -->
            <div class="relative flex-1 lg:col-span-6">
              <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 tx-subtle text-xs pointer-events-none"></i>
              <input
                v-model="localFilters.search"
                type="text"
                placeholder="Search tournament name, slug, or game..."
                class="w-full h-9 sm:h-10 tx-well rounded-xl pl-9 pr-9 text-xs tx-ink placeholder:text-[var(--tx-ink-subtle)] focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold transition-all"
              />
              <button
                v-if="localFilters.search"
                type="button"
                @click="clearSearch"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 tx-subtle hover:tx-ink cursor-pointer p-1"
                aria-label="Clear search"
              >
                <i class="bi bi-x-circle-fill text-xs"></i>
              </button>
            </div>

            <!-- Mobile Filter Drawer Toggle -->
            <button
              type="button"
              @click="mobileFiltersOpen = !mobileFiltersOpen"
              :class="[
                'md:hidden inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold border transition-colors cursor-pointer shrink-0',
                mobileFiltersOpen || localFilters.game_id || localFilters.sort !== 'latest'
                  ? 'bg-gold/15 border-gold/40 text-gold-light'
                  : 'tx-well tx-ink',
              ]"
            >
              <i class="bi bi-sliders"></i>
              <span>Filter</span>
              <span
                v-if="activeSecondaryFilterCount > 0"
                class="w-4 h-4 rounded-full tx-gold-btn-flat text-[10px] font-bold flex items-center justify-center"
              >
                {{ activeSecondaryFilterCount }}
              </span>
            </button>

            <!-- Tablet & Desktop Game Filter -->
            <div class="hidden md:block lg:col-span-3">
              <select
                v-model="localFilters.game_id"
                @change="fetchTournaments()"
                aria-label="Filter by game"
                class="w-full h-10 tx-well rounded-xl px-3 text-xs font-medium tx-ink focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold cursor-pointer"
              >
                <option value="">All Games</option>
                <option v-for="game in games" :key="game.id" :value="String(game.id)">
                  {{ game.name }}
                </option>
              </select>
            </div>

            <!-- Tablet & Desktop Sort + Reset -->
            <div class="hidden md:flex lg:col-span-3 items-center gap-2">
              <select
                v-model="localFilters.sort"
                @change="fetchTournaments()"
                aria-label="Sort tournaments"
                class="w-full h-10 tx-well rounded-xl px-3 text-xs font-medium tx-ink focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold cursor-pointer"
              >
                <option value="latest">Sort: Newest First</option>
                <option value="start_date">Sort: Upcoming Start</option>
                <option value="capacity">Sort: Most Squads</option>
                <option value="name">Sort: Name (A–Z)</option>
              </select>

              <button
                v-if="hasActiveFilters"
                type="button"
                @click="resetAllFilters"
                class="h-10 px-3 rounded-xl tx-well tx-muted hover:tx-ink text-xs font-semibold whitespace-nowrap cursor-pointer transition-colors"
                title="Reset all filters"
              >
                Reset
              </button>
            </div>
          </div>

          <!-- Collapsible Mobile Filters Panel -->
          <div v-if="mobileFiltersOpen" class="md:hidden grid grid-cols-2 gap-2 pt-1">
            <select
              v-model="localFilters.game_id"
              @change="fetchTournaments()"
              aria-label="Filter by game"
              class="w-full h-9 tx-well rounded-xl px-2.5 text-xs font-medium tx-ink focus:outline-none focus:border-gold cursor-pointer"
            >
              <option value="">All Games</option>
              <option v-for="game in games" :key="game.id" :value="String(game.id)">
                {{ game.name }}
              </option>
            </select>

            <select
              v-model="localFilters.sort"
              @change="fetchTournaments()"
              aria-label="Sort tournaments"
              class="w-full h-9 tx-well rounded-xl px-2.5 text-xs font-medium tx-ink focus:outline-none focus:border-gold cursor-pointer"
            >
              <option value="latest">Newest First</option>
              <option value="start_date">Upcoming Start</option>
              <option value="capacity">Most Squads</option>
              <option value="name">Name (A–Z)</option>
            </select>

            <button
              v-if="hasActiveFilters"
              type="button"
              @click="resetAllFilters"
              class="col-span-2 h-9 rounded-xl tx-well tx-muted hover:tx-ink text-xs font-semibold cursor-pointer inline-flex items-center justify-center gap-1.5"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
              <span>Reset All Filters</span>
            </button>
          </div>
        </div>
      </section>

      <!-- EMPTY STATE -->
      <div
        v-if="tournamentList.length === 0"
        class="tx-panel rounded-2xl p-6 sm:p-10 text-center max-w-xl mx-auto space-y-3"
      >
        <div class="w-12 h-12 rounded-2xl tx-elevated tx-muted text-2xl flex items-center justify-center mx-auto">
          <i class="bi bi-trophy"></i>
        </div>

        <div>
          <h3 class="text-base font-bold tx-ink mb-1">
            {{ hasActiveFilters ? 'No tournaments match these filters' : 'No tournaments created yet' }}
          </h3>
          <p class="text-xs tx-muted max-w-md mx-auto">
            {{
              hasActiveFilters
                ? 'Try clearing your search keyword, game filter, or status tab to see your other events.'
                : 'Get started by creating your first BGMI or Free Fire championship, then add stages, lobbies, and squads.'
            }}
          </p>
        </div>

        <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetAllFilters"
            class="inline-flex items-center gap-1.5 tx-elevated hover:opacity-90 tx-ink text-xs font-semibold px-4 py-2.5 rounded-xl transition-opacity cursor-pointer"
          >
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Filters</span>
          </button>
          <Link
            v-else
            href="/organizer/tournaments/create"
            data-tour="tournaments-empty-create"
            class="inline-flex items-center gap-2 tx-gold-btn-flat text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Your First Tournament</span>
          </Link>
        </div>
      </div>

      <template v-else>
        <!-- MOBILE & CARDS VIEW (Single-col mobile, 2-col tablet, 3-col desktop, 4-col 2xl) -->
        <section
          :class="[
            'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4',
            viewMode === 'table' ? 'md:hidden' : '',
          ]"
          aria-label="Tournament Cards"
        >
          <article
            v-for="(t, idx) in tournamentList"
            :key="`card-${t.id}`"
            class="group tx-panel tx-panel-hover rounded-2xl overflow-hidden flex flex-col justify-between transition-all relative"
          >
            <!-- Subtle game-colored left accent stripe -->
            <span
              aria-hidden="true"
              class="absolute left-0 top-0 bottom-0 w-[3px] z-10"
              :style="{ backgroundColor: gameTheme(t.game?.name).accent }"
            ></span>

            <!-- Compact Artwork Header Banner -->
            <div class="relative h-24 sm:h-28 overflow-hidden">
              <img
                :src="getTournamentBgUrl(t.id)"
                alt=""
                class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-300"
              />
              <div
                aria-hidden="true"
                class="absolute inset-0"
                style="background: linear-gradient(180deg, rgba(15,17,23,0.28) 0%, rgba(15,17,23,0.88) 100%);"
              ></div>

              <!-- Top Badges inside Banner -->
              <div class="absolute inset-x-3 top-2.5 flex items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                  <span
                    v-if="t.game?.name"
                    :class="[
                      'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border backdrop-blur-sm truncate max-w-[130px]',
                      gameTheme(t.game?.name).bannerBadge,
                    ]"
                  >
                    {{ t.game.name }}
                  </span>
                  <span class="text-[10px] font-mono font-semibold uppercase px-2 py-0.5 rounded-full bg-black/45 border border-white/15 text-white backdrop-blur-sm">
                    {{ formatMode(t.mode) }}
                  </span>
                </div>

                <!-- Inline Status Switcher -->
                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-black/55 border border-white/15 backdrop-blur-sm shrink-0">
                  <span
                    v-if="updatingId === t.id"
                    class="w-2.5 h-2.5 border-2 border-white/30 border-t-white rounded-full animate-spin"
                  ></span>
                  <span
                    v-else
                    :class="['w-1.5 h-1.5 rounded-full', statusDotClass(t.status)]"
                  ></span>
                  <select
                    :value="t.status"
                    :disabled="updatingId === t.id"
                    @change="updateStatus(t.id, $event.target.value)"
                    aria-label="Update tournament status"
                    class="bg-transparent text-[10px] font-bold uppercase tracking-wider text-white focus:outline-none cursor-pointer disabled:opacity-50"
                  >
                    <option value="draft" class="bg-slate-900 text-white">Draft</option>
                    <option value="published" class="bg-slate-900 text-white">Published</option>
                    <option value="live" class="bg-slate-900 text-white">Live</option>
                    <option value="completed" class="bg-slate-900 text-white">Completed</option>
                  </select>
                </div>
              </div>

              <!-- Title docked cleanly at bottom of banner -->
              <div class="absolute inset-x-3 bottom-2.5">
                <Link
                  :href="`/organizer/tournaments/${t.id}`"
                  class="block text-sm sm:text-base font-display font-bold text-white hover:text-gold-light transition-colors truncate drop-shadow-sm"
                >
                  {{ t.name }}
                </Link>
              </div>
            </div>

            <!-- Card Body -->
            <div class="p-3.5 sm:p-4 space-y-3 flex-1 flex flex-col justify-between">
              <div class="space-y-3">
                <p class="text-[11px] sm:text-xs tx-muted line-clamp-2 min-h-[32px]">
                  {{ t.description || 'Configured esports event with stages, lobby seeding, and live scoring.' }}
                </p>

                <!-- Squad Fill Box -->
                <div class="p-2.5 sm:p-3 rounded-xl tx-well space-y-2">
                  <div class="flex items-center justify-between text-[11px]">
                    <span class="tx-muted font-medium">Squad Capacity</span>
                    <span class="font-mono font-bold tx-ink tabular-nums">
                      {{ joinedCount(t) }}/{{ t.max_teams }}
                      <span class="tx-subtle font-normal">({{ fillPercentage(t) }}%)</span>
                    </span>
                  </div>
                  <div class="w-full h-1.5 rounded-full tx-elevated overflow-hidden">
                    <div
                      :class="['h-full rounded-full transition-all duration-300', fillBarClass(t)]"
                      :style="{ width: `${fillPercentage(t)}%` }"
                    ></div>
                  </div>
                  <div class="grid grid-cols-3 gap-2 pt-1.5 border-t tx-divider text-[10px]">
                    <div class="min-w-0">
                      <span class="tx-subtle block uppercase tracking-wider">Format</span>
                      <span class="font-semibold tx-ink truncate block">{{ formatType(t.tournament_type) }}</span>
                    </div>
                    <div class="min-w-0">
                      <span class="tx-subtle block uppercase tracking-wider">Start</span>
                      <span class="font-semibold tx-ink truncate block">{{ formatDateShort(t.start_date) }}</span>
                    </div>
                    <div class="min-w-0 text-right">
                      <span class="tx-subtle block uppercase tracking-wider">Stages</span>
                      <span class="font-mono font-semibold tx-ink">{{ t.stages?.completed ?? 0 }}/{{ t.stages?.total ?? 0 }}</span>
                    </div>
                  </div>
                </div>

                <!-- Registration + Pending Requests Strip -->
                <div class="flex items-center justify-between gap-2 text-[11px]">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span
                      :class="[
                        'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border truncate',
                        registrationBadgeClass(t.registration?.state),
                      ]"
                    >
                      {{ t.registration?.organizer_label || 'Not Set' }}
                    </span>

                    <button
                      v-if="canToggleRegistration(t)"
                      type="button"
                      :disabled="togglingId === t.id"
                      @click="toggleRegistration(t)"
                      class="w-7 h-7 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50 shrink-0"
                      :title="t.registration?.form_enabled ? 'Pause Public Signup Link' : 'Enable Public Signup Link'"
                    >
                      <i
                        :class="[
                          'bi text-xs',
                          togglingId === t.id
                            ? 'bi-arrow-repeat animate-spin'
                            : t.registration?.form_enabled
                              ? 'bi-pause-fill text-amber-500'
                              : 'bi-play-fill text-emerald-500',
                        ]"
                      ></i>
                    </button>

                    <button
                      v-if="t.registration?.is_open && t.registration?.public_register_url"
                      type="button"
                      @click="copySignupUrl(t)"
                      class="w-7 h-7 rounded-lg tx-well tx-muted hover:text-emerald-500 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                      :title="copiedId === t.id ? 'Copied!' : 'Copy Signup Link'"
                    >
                      <i :class="['bi text-xs', copiedId === t.id ? 'bi-check-lg text-emerald-500' : 'bi-link-45deg']"></i>
                    </button>
                  </div>

                  <Link
                    :href="`/organizer/participation-requests?tournament_id=${t.id}`"
                    :class="[
                      'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border shrink-0 transition-colors',
                      Number(t.pending_requests_count ?? 0) > 0
                        ? 'bg-amber-500/15 border-amber-500/30 text-amber-500'
                        : 'tx-well tx-muted',
                    ]"
                  >
                    <i class="bi bi-inbox text-[10px]"></i>
                    <span>{{ t.pending_requests_count ?? 0 }}</span>
                  </Link>
                </div>
              </div>

              <!-- Footer Quick Actions -->
              <div class="flex items-center justify-between gap-2 pt-3 border-t tx-divider">
                <div class="flex items-center gap-1">
                  <Link
                    :href="`/organizer/tournaments/${t.id}?tab=teams`"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="Squads & Rosters"
                  >
                    <i class="bi bi-people text-xs"></i>
                  </Link>
                  <Link
                    :href="`/organizer/tournaments/${t.id}?tab=leaderboards`"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="Leaderboards & OBS"
                  >
                    <i class="bi bi-bar-chart-line text-xs"></i>
                  </Link>
                  <a
                    v-if="isPubliclyViewable(t)"
                    :href="`/tournaments/${t.slug}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="Public Page"
                  >
                    <i class="bi bi-box-arrow-up-right text-xs"></i>
                  </a>
                  <Link
                    :href="`/organizer/tournaments/${t.id}/edit`"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="Edit Settings"
                  >
                    <i class="bi bi-pencil text-xs"></i>
                  </Link>
                </div>

                <Link
                  :href="`/organizer/tournaments/${t.id}`"
                  :data-tour="idx === 0 ? 'tournaments-first-hub' : undefined"
                  class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-lg tx-gold-btn-flat text-xs font-bold transition-colors whitespace-nowrap"
                >
                  <span>Open Hub</span>
                  <i class="bi bi-chevron-right text-[10px]"></i>
                </Link>
              </div>
            </div>
          </article>
        </section>

        <!-- DESKTOP / TABLET TABLE VIEW (Pro Esports Operations Console) -->
        <section
          v-if="viewMode === 'table'"
          class="hidden md:block tx-panel rounded-2xl overflow-hidden"
          aria-label="Tournament Operations Table"
        >
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
              <thead>
                <tr class="tx-well border-x-0 border-t-0 text-[10px] font-bold uppercase tracking-wider tx-subtle">
                  <th class="py-3.5 px-4">Tournament &amp; Game</th>
                  <th class="py-3.5 px-3">Status</th>
                  <th class="py-3.5 px-3">Squad Fill</th>
                  <th class="py-3.5 px-3">Requests</th>
                  <th class="py-3.5 px-3">Signup Window</th>
                  <th class="py-3.5 px-3">Schedule &amp; Progress</th>
                  <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y tx-divider text-xs">
                <tr
                  v-for="(t, idx) in tournamentList"
                  :key="`row-${t.id}`"
                  class="group hover:bg-[var(--tx-elevated)]/60 transition-colors"
                >
                  <!-- Tournament Thumbnail + Metadata with Game Accent -->
                  <td class="relative py-3.5 pl-4 pr-3 max-w-[300px]">
                    <span
                      aria-hidden="true"
                      class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full"
                      :style="{ backgroundColor: gameTheme(t.game?.name).accent }"
                    ></span>
                    <div class="flex items-center gap-3 min-w-0">
                      <img
                        :src="getTournamentBgUrl(t.id)"
                        alt=""
                        class="w-11 h-11 rounded-xl object-cover shrink-0 border tx-divider"
                      />
                      <div class="min-w-0 space-y-1">
                        <Link
                          :href="`/organizer/tournaments/${t.id}`"
                          class="block text-sm font-display font-bold tx-ink hover:text-gold-light transition-colors truncate"
                        >
                          {{ t.name }}
                        </Link>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] tx-muted">
                          <span
                            v-if="t.game?.name"
                            :class="[
                              'px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider',
                              gameTheme(t.game?.name).softBadge,
                            ]"
                          >
                            {{ t.game.name }}
                          </span>
                          <span class="capitalize">{{ formatMode(t.mode) }}</span>
                          <span class="tx-subtle">&middot;</span>
                          <span class="truncate">{{ formatType(t.tournament_type) }}</span>
                        </div>
                      </div>
                    </div>
                  </td>

                  <!-- Inline Status Switcher -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full tx-well">
                      <span
                        v-if="updatingId === t.id"
                        class="w-2.5 h-2.5 border-2 border-gold/30 border-t-gold rounded-full animate-spin shrink-0"
                      ></span>
                      <span
                        v-else
                        :class="['w-1.5 h-1.5 rounded-full shrink-0', statusDotClass(t.status)]"
                      ></span>
                      <select
                        :value="t.status"
                        :disabled="updatingId === t.id"
                        @change="updateStatus(t.id, $event.target.value)"
                        aria-label="Update tournament status"
                        class="bg-transparent text-[11px] font-bold uppercase tracking-wider tx-ink focus:outline-none cursor-pointer disabled:opacity-50"
                      >
                        <option value="draft" class="bg-[var(--tx-surface)] tx-ink">Draft</option>
                        <option value="published" class="bg-[var(--tx-surface)] tx-ink">Published</option>
                        <option value="live" class="bg-[var(--tx-surface)] tx-ink">Live</option>
                        <option value="completed" class="bg-[var(--tx-surface)] tx-ink">Completed</option>
                      </select>
                    </div>
                  </td>

                  <!-- Squad Fill Bar -->
                  <td class="py-3.5 px-3 min-w-[155px]">
                    <div class="space-y-1.5">
                      <div class="flex items-center justify-between text-[11px] tabular-nums">
                        <span class="font-bold tx-ink">{{ joinedCount(t) }} / {{ t.max_teams }}</span>
                        <span class="font-mono text-[10px] tx-subtle">{{ fillPercentage(t) }}% · {{ t.max_players_per_team }}P</span>
                      </div>
                      <div class="w-full h-1.5 rounded-full tx-elevated overflow-hidden">
                        <div
                          :class="['h-full rounded-full transition-all duration-300', fillBarClass(t)]"
                          :style="{ width: `${fillPercentage(t)}%` }"
                        ></div>
                      </div>
                    </div>
                  </td>

                  <!-- Pending Participation Requests -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <Link
                      :href="`/organizer/participation-requests?tournament_id=${t.id}`"
                      :class="[
                        'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors',
                        Number(t.pending_requests_count ?? 0) > 0
                          ? 'bg-amber-500/15 border-amber-500/30 text-amber-500 hover:bg-amber-500/25'
                          : 'tx-well tx-muted hover:tx-ink',
                      ]"
                    >
                      <i class="bi bi-inbox text-[11px]"></i>
                      <span>{{ t.pending_requests_count ?? 0 }} pending</span>
                    </Link>
                  </td>

                  <!-- Registration State & Controls -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                      <span
                        :class="[
                          'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border',
                          registrationBadgeClass(t.registration?.state),
                        ]"
                      >
                        {{ t.registration?.organizer_label || 'Not Set' }}
                      </span>

                      <button
                        v-if="canToggleRegistration(t)"
                        type="button"
                        :disabled="togglingId === t.id"
                        @click="toggleRegistration(t)"
                        class="w-7 h-7 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50"
                        :title="t.registration?.form_enabled ? 'Pause Public Signup Link' : 'Enable Public Signup Link'"
                      >
                        <i
                          :class="[
                            'bi text-xs',
                            togglingId === t.id
                              ? 'bi-arrow-repeat animate-spin'
                              : t.registration?.form_enabled
                                ? 'bi-pause-fill text-amber-500'
                                : 'bi-play-fill text-emerald-500',
                          ]"
                        ></i>
                      </button>

                      <button
                        v-if="t.registration?.is_open && t.registration?.public_register_url"
                        type="button"
                        @click="copySignupUrl(t)"
                        class="w-7 h-7 rounded-lg tx-well tx-muted hover:text-emerald-500 flex items-center justify-center transition-colors cursor-pointer"
                        :title="copiedId === t.id ? 'Copied!' : 'Copy Public Signup Link'"
                      >
                        <i :class="['bi text-xs', copiedId === t.id ? 'bi-check-lg text-emerald-500' : 'bi-link-45deg']"></i>
                      </button>
                    </div>
                  </td>

                  <!-- Start Date & Stage Progress -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <div class="space-y-1 text-[11px] min-w-[110px]">
                      <p class="font-semibold tx-ink">{{ formatDate(t.start_date) }}</p>
                      <div class="flex items-center gap-2">
                        <div class="flex-1 h-1 rounded-full tx-elevated overflow-hidden">
                          <div
                            class="h-full rounded-full bg-gold"
                            :style="{ width: `${stageProgressPercent(t)}%` }"
                          ></div>
                        </div>
                        <span class="font-mono text-[10px] tx-subtle">
                          {{ t.stages?.completed ?? 0 }}/{{ t.stages?.total ?? 0 }}
                        </span>
                      </div>
                    </div>
                  </td>

                  <!-- Quick Actions -->
                  <td class="py-3.5 px-4 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <Link
                        :href="`/organizer/tournaments/${t.id}?tab=teams`"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="Squads & Rosters"
                      >
                        <i class="bi bi-people text-xs"></i>
                      </Link>
                      <Link
                        :href="`/organizer/tournaments/${t.id}?tab=leaderboards`"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="Leaderboards & OBS"
                      >
                        <i class="bi bi-bar-chart-line text-xs"></i>
                      </Link>
                      <a
                        v-if="isPubliclyViewable(t)"
                        :href="`/tournaments/${t.slug}`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="View Public Page"
                      >
                        <i class="bi bi-box-arrow-up-right text-xs"></i>
                      </a>
                      <Link
                        :href="`/organizer/tournaments/${t.id}/edit`"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="Edit Settings"
                      >
                        <i class="bi bi-pencil text-xs"></i>
                      </Link>
                      <Link
                        :href="`/organizer/tournaments/${t.id}`"
                        :data-tour="idx === 0 ? 'tournaments-first-hub' : undefined"
                        class="inline-flex items-center gap-1 h-8 px-3 rounded-lg tx-gold-btn-flat text-xs font-bold transition-colors"
                      >
                        <span>Hub</span>
                        <i class="bi bi-chevron-right text-[10px]"></i>
                      </Link>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>

      <!-- PAGINATION FOOTER -->
      <div
        v-if="paginationMeta && paginationMeta.last_page > 1"
        class="tx-panel rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs tx-muted tabular-nums">
          Showing <span class="font-bold tx-ink">{{ paginationMeta.from }}</span>–<span class="font-bold tx-ink">{{ paginationMeta.to }}</span>
          of <span class="font-bold tx-ink">{{ paginationMeta.total }}</span> tournaments
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
          <template v-for="(link, idx) in paginationLinks" :key="`pg-${idx}`">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              preserve-state
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors',
                link.active
                  ? 'tx-gold-btn-flat border border-gold/60'
                  : 'tx-well tx-muted hover:tx-ink',
              ]"
              v-html="link.label"
            />
            <span
              v-else
              class="px-3 py-1.5 rounded-lg text-xs font-semibold tx-well opacity-45 cursor-not-allowed"
              v-html="link.label"
            />
          </template>
        </div>
      </div>
    </div>

    <!-- MOBILE FLOATING CREATE BAR -->
    <div
      class="md:hidden fixed inset-x-0 bottom-0 z-30 px-3 pt-2.5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-md border-t tx-divider"
      style="background-color: color-mix(in srgb, var(--tx-surface) 92%, transparent);"
    >
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
          <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Organizer Console</p>
          <p class="text-xs font-semibold tx-ink truncate tabular-nums">
            {{ statusCounts?.live ?? 0 }} Live · {{ totalPendingRequests }} Pending
          </p>
        </div>
        <Link
          href="/organizer/tournaments/create"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl tx-gold-btn-flat active:scale-[0.98] text-xs font-bold shadow-lg shadow-gold/20 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Create Event</span>
        </Link>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import { getTournamentBgUrl } from '@/Composables/useTournamentArtwork';

const VIEW_STORAGE_KEY = 'tournax_org_tournaments_view';

const props = defineProps({
  tournaments: {
    type: Object,
    default: () => ({ data: [] }),
  },
  filters: {
    type: Object,
    default: () => ({
      status: 'all',
      search: '',
      game_id: '',
      sort: 'latest',
    }),
  },
  statusCounts: {
    type: Object,
    default: () => ({
      all: 0,
      live: 0,
      published: 0,
      draft: 0,
      completed: 0,
    }),
  },
  games: {
    type: Array,
    default: () => [],
  },
  currentStatus: {
    type: String,
    default: null,
  },
  metadata: {
    type: Object,
    default: () => ({}),
  },
});

const localFilters = reactive({
  status: props.filters?.status || props.currentStatus || 'all',
  search: props.filters?.search || '',
  game_id: props.filters?.game_id || '',
  sort: props.filters?.sort || 'latest',
});

watch(
  () => props.filters,
  (next) => {
    if (!next) return;
    localFilters.status = next.status || 'all';
    localFilters.search = next.search || '';
    localFilters.game_id = next.game_id || '';
    localFilters.sort = next.sort || 'latest';
  },
);

const viewMode = ref('table');
const mobileFiltersOpen = ref(false);
const updatingId = ref(null);
const togglingId = ref(null);
const copiedId = ref(null);
let searchTimer = null;

onMounted(() => {
  try {
    const saved = window.localStorage.getItem(VIEW_STORAGE_KEY);
    if (saved === 'cards' || saved === 'table') {
      viewMode.value = saved;
    } else if (window.innerWidth < 1024) {
      viewMode.value = 'cards';
    }
  } catch {
    viewMode.value = 'table';
  }
});

const setViewMode = (mode) => {
  viewMode.value = mode;
  try {
    window.localStorage.setItem(VIEW_STORAGE_KEY, mode);
  } catch {
    // Ignore storage quota issues
  }
};

const tournamentList = computed(() => props.tournaments?.data || []);
const paginationMeta = computed(() => props.tournaments?.meta || null);
const paginationLinks = computed(() => paginationMeta.value?.links || props.tournaments?.links || []);

const totalTournamentsCount = computed(() =>
  Number(props.statusCounts?.all ?? tournamentList.value.length),
);

const totalPendingRequests = computed(() =>
  tournamentList.value.reduce((sum, t) => sum + Number(t.pending_requests_count ?? 0), 0),
);

const statusTabs = computed(() => [
  { label: 'All', value: 'all', count: totalTournamentsCount.value, dot: null },
  { label: 'Live', value: 'live', count: Number(props.statusCounts?.live ?? 0), dot: 'bg-emerald-500' },
  { label: 'Published', value: 'published', count: Number(props.statusCounts?.published ?? 0), dot: 'bg-gold' },
  { label: 'Draft', value: 'draft', count: Number(props.statusCounts?.draft ?? 0), dot: 'bg-zinc-400' },
  { label: 'Completed', value: 'completed', count: Number(props.statusCounts?.completed ?? 0), dot: 'bg-amber-500' },
]);

const kpiCards = computed(() => [
  {
    key: 'all',
    label: 'Total Events',
    value: totalTournamentsCount.value,
    hint: `${Number(props.statusCounts?.draft ?? 0)} drafts saved`,
    icon: 'bi-trophy',
    iconClass: 'bg-amber-500/15 border-amber-400/30 text-amber-300',
    accentBar: 'bg-gradient-to-r from-amber-400 via-amber-500/70 to-transparent',
    active: localFilters.status === 'all',
    onClick: () => setStatusFilter('all'),
  },
  {
    key: 'live',
    label: 'Live Now',
    value: Number(props.statusCounts?.live ?? 0),
    hint: 'Active match lobbies',
    icon: 'bi-broadcast',
    iconClass: 'bg-emerald-500/15 border-emerald-400/30 text-emerald-400',
    accentBar: 'bg-gradient-to-r from-emerald-400 via-emerald-500/70 to-transparent',
    active: localFilters.status === 'live',
    onClick: () => setStatusFilter('live'),
  },
  {
    key: 'published',
    label: 'Published',
    value: Number(props.statusCounts?.published ?? 0),
    hint: 'Visible on TournaX',
    icon: 'bi-eye',
    iconClass: 'bg-violet-500/15 border-violet-400/30 text-violet-300',
    accentBar: 'bg-gradient-to-r from-violet-400 via-violet-500/70 to-transparent',
    active: localFilters.status === 'published',
    onClick: () => setStatusFilter('published'),
  },
  {
    key: 'requests',
    label: 'Pending Requests',
    value: totalPendingRequests.value,
    hint: 'On current page',
    icon: 'bi-hourglass-split',
    iconClass: 'bg-sky-500/15 border-sky-400/30 text-sky-300',
    accentBar: 'bg-gradient-to-r from-sky-400 via-sky-500/70 to-transparent',
    active: false,
    onClick: () => router.visit('/organizer/participation-requests'),
  },
]);

const activeSecondaryFilterCount = computed(() => {
  let count = 0;
  if (localFilters.game_id) count++;
  if (localFilters.sort !== 'latest') count++;
  return count;
});

const hasActiveFilters = computed(() =>
  localFilters.status !== 'all'
  || Boolean(localFilters.search.trim())
  || Boolean(localFilters.game_id)
  || localFilters.sort !== 'latest',
);

const fetchTournaments = () => {
  const query = {};
  if (localFilters.status && localFilters.status !== 'all') query.status = localFilters.status;
  if (localFilters.search.trim()) query.search = localFilters.search.trim();
  if (localFilters.game_id) query.game_id = localFilters.game_id;
  if (localFilters.sort && localFilters.sort !== 'latest') query.sort = localFilters.sort;

  router.get('/organizer/tournaments', query, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

watch(
  () => localFilters.search,
  (nextVal, prevVal) => {
    if (nextVal === prevVal) return;
    if (searchTimer) window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
      fetchTournaments();
    }, 300);
  },
);

const setStatusFilter = (val) => {
  localFilters.status = val;
  fetchTournaments();
};

const clearSearch = () => {
  localFilters.search = '';
  if (searchTimer) window.clearTimeout(searchTimer);
  fetchTournaments();
};

const resetAllFilters = () => {
  if (searchTimer) window.clearTimeout(searchTimer);
  localFilters.status = 'all';
  localFilters.search = '';
  localFilters.game_id = '';
  localFilters.sort = 'latest';
  mobileFiltersOpen.value = false;
  fetchTournaments();
};

const updateStatus = (tournamentId, nextStatus) => {
  updatingId.value = tournamentId;
  router.patch(
    `/organizer/tournaments/${tournamentId}/status`,
    { status: nextStatus },
    {
      preserveScroll: true,
      preserveState: true,
      onFinish: () => {
        updatingId.value = null;
      },
    },
  );
};

const canToggleRegistration = (t) =>
  t.status === 'published' && Boolean(t.registration?.has_window);

const toggleRegistration = (t) => {
  togglingId.value = t.id;
  router.patch(
    `/organizer/tournaments/${t.id}/registration-toggle`,
    { enabled: !Boolean(t.registration?.form_enabled) },
    {
      preserveScroll: true,
      preserveState: true,
      onFinish: () => {
        togglingId.value = null;
      },
    },
  );
};

const copySignupUrl = async (t) => {
  const path = t.registration?.public_register_url;
  if (!path) return;
  const fullUrl = path.startsWith('http') ? path : `${window.location.origin}${path}`;

  try {
    await navigator.clipboard.writeText(fullUrl);
    copiedId.value = t.id;
    window.setTimeout(() => {
      if (copiedId.value === t.id) copiedId.value = null;
    }, 2000);
  } catch {
    window.prompt('Copy registration link:', fullUrl);
  }
};

const gameTheme = (gameName) => {
  const key = String(gameName || '').toLowerCase();
  if (key.includes('bgmi') || key.includes('battlegrounds') || key.includes('pubg')) {
    return {
      accent: '#f59e0b',
      bannerBadge: 'bg-amber-500/25 border-amber-400/40 text-amber-200',
      softBadge: 'bg-amber-500/12 border-amber-500/30 text-amber-500',
    };
  }
  if (key.includes('free fire') || key.includes('ff')) {
    return {
      accent: '#f97316',
      bannerBadge: 'bg-orange-500/25 border-orange-400/40 text-orange-200',
      softBadge: 'bg-orange-500/12 border-orange-500/30 text-orange-500',
    };
  }
  if (key.includes('valorant')) {
    return {
      accent: '#f43f5e',
      bannerBadge: 'bg-rose-500/25 border-rose-400/40 text-rose-200',
      softBadge: 'bg-rose-500/12 border-rose-500/30 text-rose-500',
    };
  }
  if (key.includes('cod') || key.includes('call of duty')) {
    return {
      accent: '#10b981',
      bannerBadge: 'bg-emerald-500/25 border-emerald-400/40 text-emerald-200',
      softBadge: 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500',
    };
  }
  return {
    accent: '#d4a853',
    bannerBadge: 'bg-gold/25 border-gold-light/40 text-gold-light',
    softBadge: 'bg-gold/15 border-gold/30 text-gold-light',
  };
};

const joinedCount = (t) => Number(t.registration?.joined_teams_count ?? 0);

const fillPercentage = (t) => {
  const max = Number(t.max_teams ?? 0);
  if (max <= 0) return 0;
  return Math.min(100, Math.round((joinedCount(t) / max) * 100));
};

const fillBarClass = (t) => {
  const pct = fillPercentage(t);
  if (pct >= 100) return 'bg-emerald-500';
  if (pct >= 65) return 'bg-gold';
  return 'bg-slate-400';
};

const stageProgressPercent = (t) => {
  const total = Number(t.stages?.total ?? 0);
  if (total <= 0) return 0;
  return Math.min(100, Math.round((Number(t.stages?.completed ?? 0) / total) * 100));
};

const statusDotClass = (status) => {
  if (status === 'live') return 'bg-emerald-400';
  if (status === 'published') return 'bg-gold';
  if (status === 'completed') return 'bg-amber-400';
  return 'bg-zinc-400';
};

const registrationBadgeClass = (state) => {
  switch (state) {
    case 'open':
      return 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500';
    case 'upcoming':
      return 'bg-gold/15 border-gold/30 text-gold-light';
    case 'full':
      return 'bg-amber-500/12 border-amber-500/30 text-amber-500';
    case 'expired':
    case 'deactivated':
      return 'bg-rose-500/12 border-rose-500/30 text-rose-500';
    default:
      return 'tx-well tx-muted';
  }
};

const isPubliclyViewable = (t) =>
  Boolean(t.slug) && ['published', 'live', 'completed'].includes(t.status);

const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
};

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

const formatDate = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatDateShort = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
};
</script>
