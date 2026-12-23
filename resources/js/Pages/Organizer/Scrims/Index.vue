<template>
  <OrganizerLayout>
    <template #title>Scrims</template>

    <div class="space-y-4 sm:space-y-5 max-w-[1440px] mx-auto pb-24 md:pb-6">
      <!-- TOP COMMAND HEADER -->
      <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <h2 class="text-lg sm:text-2xl font-display font-extrabold tracking-tight tx-ink truncate">
              Scrim Series
            </h2>
            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-600/15 text-blue-500 border border-blue-500/25">
              {{ totalSeriesCount }} Total
            </span>
          </div>
          <p class="text-[11px] sm:text-xs tx-muted mt-0.5 line-clamp-2 sm:line-clamp-none">
            Manage recurring weekday lobbies, review squad booking requests, and publish daily standings.
          </p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
          <!-- Desktop / Tablet Primary CTA -->
          <Link
            href="/organizer/scrims/create"
            class="hidden md:inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition-colors whitespace-nowrap"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Scrim Series</span>
          </Link>
        </div>
      </header>

      <!-- RESPONSIVE KPI OVERVIEW STRIP (2x2 Mobile, 4x1 Tablet & Desktop) -->
      <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5" aria-label="Scrim KPIs">
        <button
          v-for="kpi in kpiCards"
          :key="kpi.key"
          type="button"
          @click="kpi.onClick()"
          :class="[
            'group text-left rounded-2xl p-3 sm:p-4 tx-panel tx-panel-hover transition-all cursor-pointer relative overflow-hidden',
            kpi.active ? 'ring-2 ring-blue-500/60' : '',
          ]"
        >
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

      <!-- COMMAND TOOLBAR -->
      <section class="tx-panel rounded-2xl p-2.5 sm:p-3.5 space-y-2.5 sm:space-y-3">
        <div class="flex items-center justify-between gap-2.5">
          <!-- Single-row swipeable Status Tabs with mobile edge fade cue -->
          <div class="relative min-w-0 flex-1">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pr-6 md:pr-0">
              <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                @click="setStatus(tab.value)"
                :class="[
                  'inline-flex items-center gap-1.5 px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer border whitespace-nowrap shrink-0',
                  activeStatus === tab.value
                    ? 'bg-blue-600 border-blue-500 text-white shadow-sm'
                    : 'tx-well tx-muted hover:tx-ink',
                ]"
              >
                <span v-if="tab.dot && activeStatus !== tab.value" :class="['w-1.5 h-1.5 rounded-full', tab.dot]"></span>
                <span>{{ tab.label }}</span>
                <span
                  :class="[
                    'text-[10px] font-bold px-1.5 py-0.5 rounded-md tabular-nums leading-none',
                    activeStatus === tab.value
                      ? 'bg-white/20 text-white'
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

          <!-- View Switcher (Tablet & Desktop only) -->
          <div class="hidden md:inline-flex items-center p-1 rounded-xl tx-well shrink-0">
            <button
              type="button"
              @click="setViewMode('table')"
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
                viewMode === 'table'
                  ? 'bg-blue-600 text-white shadow-sm'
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
                  ? 'bg-blue-600 text-white shadow-sm'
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
            <div class="relative flex-1 lg:col-span-6">
              <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 tx-subtle text-xs pointer-events-none"></i>
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Search scrim series, game, or mode..."
                class="w-full h-9 sm:h-10 tx-well rounded-xl pl-9 pr-9 text-xs tx-ink placeholder:text-[var(--tx-ink-subtle)] focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-all"
              />
              <button
                v-if="searchQuery"
                type="button"
                @click="searchQuery = ''"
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
                mobileFiltersOpen || gameFilter || sortBy !== 'latest'
                  ? 'bg-blue-600/15 border-blue-500/40 text-blue-500'
                  : 'tx-well tx-ink',
              ]"
            >
              <i class="bi bi-sliders"></i>
              <span>Filter</span>
              <span
                v-if="secondaryFilterCount > 0"
                class="w-4 h-4 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center"
              >
                {{ secondaryFilterCount }}
              </span>
            </button>

            <!-- Tablet & Desktop Game Filter -->
            <div class="hidden md:block lg:col-span-3">
              <select
                v-model="gameFilter"
                aria-label="Filter by game"
                class="w-full h-10 tx-well rounded-xl px-3 text-xs font-medium tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 cursor-pointer"
              >
                <option value="">All Games</option>
                <option v-for="gameName in availableGames" :key="gameName" :value="gameName">
                  {{ gameName }}
                </option>
              </select>
            </div>

            <!-- Tablet & Desktop Sort + Reset -->
            <div class="hidden md:flex lg:col-span-3 items-center gap-2">
              <select
                v-model="sortBy"
                aria-label="Sort scrim series"
                class="w-full h-10 tx-well rounded-xl px-3 text-xs font-medium tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 cursor-pointer"
              >
                <option value="latest">Sort: Default Order</option>
                <option value="requests">Sort: Most Requests</option>
                <option value="slots">Sort: Most Lobbies</option>
                <option value="name">Sort: Name (A–Z)</option>
              </select>

              <button
                v-if="hasActiveClientFilters || activeStatus !== 'all'"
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
              v-model="gameFilter"
              aria-label="Filter by game"
              class="w-full h-9 tx-well rounded-xl px-2.5 text-xs font-medium tx-ink focus:outline-none focus:border-blue-500 cursor-pointer"
            >
              <option value="">All Games</option>
              <option v-for="gameName in availableGames" :key="gameName" :value="gameName">
                {{ gameName }}
              </option>
            </select>

            <select
              v-model="sortBy"
              aria-label="Sort scrim series"
              class="w-full h-9 tx-well rounded-xl px-2.5 text-xs font-medium tx-ink focus:outline-none focus:border-blue-500 cursor-pointer"
            >
              <option value="latest">Default Order</option>
              <option value="requests">Most Requests</option>
              <option value="slots">Most Lobbies</option>
              <option value="name">Name (A–Z)</option>
            </select>

            <button
              v-if="hasActiveClientFilters || activeStatus !== 'all'"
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
        v-if="filteredRows.length === 0"
        class="tx-panel rounded-2xl p-6 sm:p-10 text-center max-w-xl mx-auto space-y-3"
      >
        <div class="w-12 h-12 rounded-2xl tx-elevated tx-muted text-2xl flex items-center justify-center mx-auto">
          <i class="bi bi-controller"></i>
        </div>

        <div>
          <h3 class="text-base font-bold tx-ink mb-1">
            {{ hasActiveClientFilters || activeStatus !== 'all' ? 'No scrim series match these filters' : 'No scrim series yet' }}
          </h3>
          <p class="text-xs tx-muted max-w-md mx-auto">
            {{
              hasActiveClientFilters || activeStatus !== 'all'
                ? 'Try clearing your search keyword, game filter, or status tab to see your other scrim series.'
                : 'Create a recurring scrim series to schedule daily BGMI or Free Fire lobbies with instant standings.'
            }}
          </p>
        </div>

        <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
          <button
            v-if="hasActiveClientFilters || activeStatus !== 'all'"
            type="button"
            @click="resetAllFilters"
            class="inline-flex items-center gap-1.5 tx-elevated hover:opacity-90 tx-ink text-xs font-semibold px-4 py-2.5 rounded-xl transition-opacity cursor-pointer"
          >
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Filters</span>
          </button>
          <Link
            v-else
            href="/organizer/scrims/create"
            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-colors"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Your First Scrim Series</span>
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
          aria-label="Scrim Series Cards"
        >
          <article
            v-for="item in filteredRows"
            :key="`scrim-card-${item.id}`"
            :class="[
              'group tx-panel tx-panel-hover rounded-2xl overflow-hidden flex flex-col justify-between transition-all relative',
              pendingCount(item) > 0 ? 'ring-1 ring-amber-500/45' : '',
            ]"
          >
            <!-- Subtle game-colored left accent stripe -->
            <span
              aria-hidden="true"
              class="absolute left-0 top-0 bottom-0 w-[3px] z-10"
              :style="{ backgroundColor: gameTheme(item.game?.name).accent }"
            ></span>

            <!-- Compact Artwork Header Banner -->
            <div class="relative h-24 sm:h-28 overflow-hidden">
              <img
                :src="getScrimBgUrl(item.id)"
                alt=""
                class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-300"
              />
              <div
                aria-hidden="true"
                class="absolute inset-0"
                style="background: linear-gradient(180deg, rgba(15,17,23,0.28) 0%, rgba(15,17,23,0.88) 100%);"
              ></div>

              <!-- Top Badges -->
              <div class="absolute inset-x-3 top-2.5 flex items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                  <span
                    v-if="item.game?.name"
                    :class="[
                      'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border backdrop-blur-sm truncate max-w-[130px]',
                      gameTheme(item.game?.name).bannerBadge,
                    ]"
                  >
                    {{ item.game.name }}
                  </span>
                  <span class="text-[10px] font-mono font-semibold uppercase px-2 py-0.5 rounded-full bg-black/45 border border-white/15 text-white backdrop-blur-sm">
                    {{ formatMode(item.mode) }}
                  </span>
                </div>

                <span
                  :class="[
                    'inline-flex items-center gap-1 text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border backdrop-blur-sm shrink-0',
                    statusBannerClass(item.status),
                  ]"
                >
                  <span :class="['w-1.5 h-1.5 rounded-full', statusDotClass(item.status)]"></span>
                  <span>{{ item.status }}</span>
                </span>
              </div>

              <!-- Title at bottom of banner -->
              <div class="absolute inset-x-3 bottom-2.5">
                <Link
                  :href="seriesHref(item)"
                  class="block text-sm sm:text-base font-display font-bold text-white hover:text-blue-300 transition-colors truncate drop-shadow-sm"
                >
                  {{ item.name }}
                </Link>
              </div>
            </div>

            <!-- Card Body -->
            <div class="p-3.5 sm:p-4 space-y-3 flex-1 flex flex-col justify-between">
              <div class="space-y-3">
                <!-- Metrics Box -->
                <div class="grid grid-cols-3 gap-2 p-2.5 sm:p-3 rounded-xl tx-well text-[10px]">
                  <div class="min-w-0">
                    <span class="tx-subtle block uppercase tracking-wider">Lobbies</span>
                    <span class="text-xs font-mono font-bold tx-ink">{{ slotCount(item) }}</span>
                  </div>
                  <div class="min-w-0">
                    <span class="tx-subtle block uppercase tracking-wider">Matches</span>
                    <span class="text-xs font-mono font-bold tx-ink">{{ item.matches_per_session ?? 0 }}/day</span>
                  </div>
                  <div class="min-w-0 text-right">
                    <span class="tx-subtle block uppercase tracking-wider">Capacity</span>
                    <span class="text-xs font-mono font-bold tx-ink">{{ item.max_teams_per_slot ?? '—' }}</span>
                  </div>
                </div>

                <!-- Weekday Schedule Pills -->
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between text-[10px]">
                    <span class="tx-subtle font-bold uppercase tracking-wider">Weekly Schedule</span>
                    <Link
                      v-if="pendingCount(item) > 0"
                      :href="`/organizer/scrims/${item.id}?tab=requests`"
                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/35 text-amber-500 font-bold"
                    >
                      <i class="bi bi-inbox-fill text-[9px]"></i>
                      <span>{{ pendingCount(item) }} pending</span>
                    </Link>
                  </div>
                  <div v-if="(item.days_of_week || []).length > 0" class="flex flex-wrap gap-1">
                    <span
                      v-for="day in item.days_of_week"
                      :key="day"
                      class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-md tx-well tx-ink uppercase"
                    >
                      {{ day }}
                    </span>
                  </div>
                  <p v-else class="text-[11px] tx-subtle italic">No recurring weekdays configured.</p>
                </div>
              </div>

              <!-- Footer Quick Actions -->
              <div class="flex items-center justify-between gap-2 pt-3 border-t tx-divider">
                <div class="flex items-center gap-1">
                  <Link
                    :href="`/organizer/scrims/${item.id}?tab=requests`"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors relative"
                    title="Review Requests"
                  >
                    <i class="bi bi-inbox text-xs"></i>
                    <span
                      v-if="pendingCount(item) > 0"
                      class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-amber-500 text-slate-950 text-[9px] font-black flex items-center justify-center"
                    >
                      {{ pendingCount(item) }}
                    </span>
                  </Link>
                  <Link
                    :href="`/organizer/scrims/${item.id}?tab=standings`"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="Standings"
                  >
                    <i class="bi bi-bar-chart-line text-xs"></i>
                  </Link>
                  <a
                    v-if="item.slug && item.status === 'active'"
                    :href="`/scrims/${item.slug}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                    title="View Public Page"
                  >
                    <i class="bi bi-box-arrow-up-right text-xs"></i>
                  </a>
                </div>

                <Link
                  :href="seriesHref(item)"
                  class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-colors whitespace-nowrap"
                >
                  <span>{{ pendingCount(item) > 0 ? 'Review' : 'Open Hub' }}</span>
                  <i class="bi bi-chevron-right text-[10px]"></i>
                </Link>
              </div>
            </div>
          </article>
        </section>

        <!-- DESKTOP / TABLET TABLE VIEW -->
        <section
          v-if="viewMode === 'table'"
          class="hidden md:block tx-panel rounded-2xl overflow-hidden"
          aria-label="Scrim Series Table"
        >
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[820px]">
              <thead>
                <tr class="tx-well border-x-0 border-t-0 text-[10px] font-bold uppercase tracking-wider tx-subtle">
                  <th class="py-3.5 px-4">Scrim Series &amp; Game</th>
                  <th class="py-3.5 px-3">Status</th>
                  <th class="py-3.5 px-3">Weekly Schedule</th>
                  <th class="py-3.5 px-3">Lobbies &amp; Matches</th>
                  <th class="py-3.5 px-3">Requests</th>
                  <th class="py-3.5 px-4 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y tx-divider text-xs">
                <tr
                  v-for="item in filteredRows"
                  :key="`scrim-row-${item.id}`"
                  class="group hover:bg-[var(--tx-elevated)]/60 transition-colors"
                >
                  <!-- Series Thumbnail + Game Badge -->
                  <td class="relative py-3.5 pl-4 pr-3 max-w-[300px]">
                    <span
                      aria-hidden="true"
                      class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full"
                      :style="{ backgroundColor: gameTheme(item.game?.name).accent }"
                    ></span>
                    <div class="flex items-center gap-3 min-w-0">
                      <img
                        :src="getScrimBgUrl(item.id)"
                        alt=""
                        class="w-11 h-11 rounded-xl object-cover shrink-0 border tx-divider"
                      />
                      <div class="min-w-0 space-y-1">
                        <Link
                          :href="seriesHref(item)"
                          class="block text-sm font-display font-bold tx-ink hover:text-blue-500 transition-colors truncate"
                        >
                          {{ item.name }}
                        </Link>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] tx-muted">
                          <span
                            v-if="item.game?.name"
                            :class="[
                              'px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider',
                              gameTheme(item.game?.name).softBadge,
                            ]"
                          >
                            {{ item.game.name }}
                          </span>
                          <span class="capitalize">{{ formatMode(item.mode) }}</span>
                        </div>
                      </div>
                    </div>
                  </td>

                  <!-- Status Pill -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <span
                      :class="[
                        'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-bold uppercase tracking-wider',
                        statusSoftClass(item.status),
                      ]"
                    >
                      <span :class="['w-1.5 h-1.5 rounded-full', statusDotClass(item.status)]"></span>
                      <span>{{ item.status }}</span>
                    </span>
                  </td>

                  <!-- Days of Week -->
                  <td class="py-3.5 px-3">
                    <div v-if="(item.days_of_week || []).length > 0" class="flex flex-wrap gap-1 max-w-[220px]">
                      <span
                        v-for="day in item.days_of_week"
                        :key="day"
                        class="text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded tx-well tx-ink uppercase"
                      >
                        {{ day }}
                      </span>
                    </div>
                    <span v-else class="text-[11px] tx-subtle italic">Not set</span>
                  </td>

                  <!-- Lobbies & Matches -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <div class="space-y-0.5 text-[11px]">
                      <p class="font-bold tx-ink tabular-nums">{{ slotCount(item) }} lobbies</p>
                      <p class="tx-muted tabular-nums">{{ item.matches_per_session ?? 0 }} matches / lobby</p>
                    </div>
                  </td>

                  <!-- Pending Requests -->
                  <td class="py-3.5 px-3 whitespace-nowrap">
                    <Link
                      :href="`/organizer/scrims/${item.id}?tab=requests`"
                      :class="[
                        'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-colors',
                        pendingCount(item) > 0
                          ? 'bg-amber-500/15 border-amber-500/35 text-amber-500 hover:bg-amber-500/25'
                          : 'tx-well tx-muted hover:tx-ink',
                      ]"
                    >
                      <i class="bi bi-inbox text-[11px]"></i>
                      <span>{{ pendingCount(item) }} pending</span>
                    </Link>
                  </td>

                  <!-- Quick Actions -->
                  <td class="py-3.5 px-4 whitespace-nowrap text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <Link
                        :href="`/organizer/scrims/${item.id}?tab=standings`"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="Standings"
                      >
                        <i class="bi bi-bar-chart-line text-xs"></i>
                      </Link>
                      <a
                        v-if="item.slug && item.status === 'active'"
                        :href="`/scrims/${item.slug}`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-8 h-8 rounded-lg tx-well tx-muted hover:tx-ink flex items-center justify-center transition-colors"
                        title="View Public Page"
                      >
                        <i class="bi bi-box-arrow-up-right text-xs"></i>
                      </a>
                      <Link
                        :href="seriesHref(item)"
                        class="inline-flex items-center gap-1 h-8 px-3 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-colors"
                      >
                        <span>{{ pendingCount(item) > 0 ? 'Review' : 'Hub' }}</span>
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
          of <span class="font-bold tx-ink">{{ paginationMeta.total }}</span> scrim series
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
          <template v-for="(link, idx) in paginationLinks" :key="`scrim-pg-${idx}`">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              preserve-state
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors',
                link.active
                  ? 'bg-blue-600 border-blue-500 text-white'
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
          <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Scrim Console</p>
          <p class="text-xs font-semibold tx-ink truncate tabular-nums">
            {{ statusCounts.active ?? 0 }} Active · {{ totalPendingRequests }} Pending
          </p>
        </div>
        <Link
          href="/organizer/scrims/create"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 active:scale-[0.98] text-white text-xs font-bold shadow-lg shadow-blue-600/25 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-plus-lg"></i>
          <span>Create Scrim</span>
        </Link>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';
import { getScrimBgUrl } from '@/Composables/useTournamentArtwork';

const VIEW_STORAGE_KEY = 'tournax_org_scrims_view';

const props = defineProps({
  series: { type: Object, required: true },
  statusCounts: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({ status: 'all' }) },
});

const viewMode = ref('cards');
const mobileFiltersOpen = ref(false);
const searchQuery = ref('');
const gameFilter = ref('');
const sortBy = ref('latest');

onMounted(() => {
  try {
    const saved = window.localStorage.getItem(VIEW_STORAGE_KEY);
    if (saved === 'cards' || saved === 'table') {
      viewMode.value = saved;
    } else if (window.innerWidth >= 1024) {
      viewMode.value = 'table';
    }
  } catch {
    viewMode.value = 'cards';
  }
});

const setViewMode = (mode) => {
  viewMode.value = mode;
  try {
    window.localStorage.setItem(VIEW_STORAGE_KEY, mode);
  } catch {
    // Ignore storage issues
  }
};

const rows = computed(() => {
  const data = props.series?.data ?? props.series;
  return Array.isArray(data) ? data : [];
});

const paginationMeta = computed(() => props.series?.meta || (props.series?.last_page ? props.series : null));
const paginationLinks = computed(() => paginationMeta.value?.links || props.series?.links || []);

const activeStatus = computed(() => props.filters?.status || 'all');

const totalSeriesCount = computed(() => Number(props.statusCounts?.all ?? rows.value.length));
const totalPendingRequests = computed(() => rows.value.reduce((sum, item) => sum + pendingCount(item), 0));

const availableGames = computed(() => {
  const set = new Set();
  rows.value.forEach((item) => {
    if (item.game?.name) set.add(item.game.name);
  });
  return Array.from(set).sort();
});

const secondaryFilterCount = computed(() => {
  let count = 0;
  if (gameFilter.value) count++;
  if (sortBy.value !== 'latest') count++;
  return count;
});

const hasActiveClientFilters = computed(() =>
  Boolean(searchQuery.value.trim()) || Boolean(gameFilter.value) || sortBy.value !== 'latest',
);

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  const list = rows.value.filter((item) => {
    if (gameFilter.value && item.game?.name !== gameFilter.value) return false;
    if (!q) return true;
    const text = [item.name, item.game?.name, item.mode, item.status]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();
    return text.includes(q);
  });

  if (sortBy.value === 'requests') {
    return [...list].sort((a, b) => pendingCount(b) - pendingCount(a));
  }
  if (sortBy.value === 'slots') {
    return [...list].sort((a, b) => slotCount(b) - slotCount(a));
  }
  if (sortBy.value === 'name') {
    return [...list].sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
  }
  return list;
});

const statusTabs = computed(() => [
  { value: 'all', label: 'All', count: totalSeriesCount.value, dot: null },
  { value: 'active', label: 'Active', count: Number(props.statusCounts?.active ?? 0), dot: 'bg-emerald-500' },
  { value: 'draft', label: 'Draft', count: Number(props.statusCounts?.draft ?? 0), dot: 'bg-zinc-400' },
  { value: 'paused', label: 'Paused', count: Number(props.statusCounts?.paused ?? 0), dot: 'bg-amber-500' },
  { value: 'closed', label: 'Closed', count: Number(props.statusCounts?.closed ?? 0), dot: 'bg-rose-500' },
]);

const kpiCards = computed(() => [
  {
    key: 'all',
    label: 'Total Series',
    value: totalSeriesCount.value,
    hint: `${Number(props.statusCounts?.draft ?? 0)} drafts saved`,
    icon: 'bi-controller',
    iconClass: 'bg-blue-600/15 border-blue-500/25 text-blue-500',
    active: activeStatus.value === 'all',
    onClick: () => setStatus('all'),
  },
  {
    key: 'active',
    label: 'Active Now',
    value: Number(props.statusCounts?.active ?? 0),
    hint: 'Open for bookings',
    icon: 'bi-broadcast',
    iconClass: 'bg-emerald-500/15 border-emerald-500/25 text-emerald-500',
    active: activeStatus.value === 'active',
    onClick: () => setStatus('active'),
  },
  {
    key: 'paused',
    label: 'Paused / Closed',
    value: Number(props.statusCounts?.paused ?? 0) + Number(props.statusCounts?.closed ?? 0),
    hint: `${Number(props.statusCounts?.paused ?? 0)} paused · ${Number(props.statusCounts?.closed ?? 0)} closed`,
    icon: 'bi-pause-circle',
    iconClass: 'bg-indigo-500/15 border-indigo-500/25 text-indigo-500',
    active: activeStatus.value === 'paused' || activeStatus.value === 'closed',
    onClick: () => setStatus('paused'),
  },
  {
    key: 'requests',
    label: 'Pending Requests',
    value: totalPendingRequests.value,
    hint: 'Awaiting approval',
    icon: 'bi-inbox',
    iconClass: totalPendingRequests.value > 0
      ? 'bg-amber-500/15 border-amber-500/30 text-amber-500'
      : 'tx-well tx-muted',
    active: false,
    onClick: () => { sortBy.value = 'requests'; },
  },
]);

function pendingCount(item) {
  return Number(item.pending_requests_count || 0);
}

function slotCount(item) {
  return Number(item.slot_templates_count || item.slots?.length || 0);
}

function seriesHref(item) {
  const base = `/organizer/scrims/${item.id}`;
  return pendingCount(item) > 0 ? `${base}?tab=requests` : base;
}

function setStatus(status) {
  router.get('/organizer/scrims', { status }, { preserveState: true, replace: true });
}

function resetAllFilters() {
  searchQuery.value = '';
  gameFilter.value = '';
  sortBy.value = 'latest';
  mobileFiltersOpen.value = false;
  if (activeStatus.value !== 'all') {
    setStatus('all');
  }
}

function gameTheme(gameName) {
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
    accent: '#2563eb',
    bannerBadge: 'bg-blue-500/25 border-blue-400/40 text-blue-200',
    softBadge: 'bg-blue-500/12 border-blue-500/30 text-blue-500',
  };
}

function statusDotClass(status) {
  return {
    active: 'bg-emerald-400',
    paused: 'bg-amber-400',
    closed: 'bg-rose-400',
    draft: 'bg-zinc-400',
  }[status] || 'bg-zinc-400';
}

function statusBannerClass(status) {
  return {
    active: 'bg-emerald-500/25 border-emerald-400/40 text-emerald-200',
    paused: 'bg-amber-500/25 border-amber-400/40 text-amber-200',
    closed: 'bg-rose-500/25 border-rose-400/40 text-rose-200',
    draft: 'bg-black/55 border-white/20 text-zinc-200',
  }[status] || 'bg-black/55 border-white/20 text-zinc-200';
}

function statusSoftClass(status) {
  return {
    active: 'bg-emerald-500/12 border-emerald-500/30 text-emerald-500',
    paused: 'bg-amber-500/12 border-amber-500/30 text-amber-500',
    closed: 'bg-rose-500/12 border-rose-500/30 text-rose-500',
    draft: 'tx-well tx-muted',
  }[status] || 'tx-well tx-muted';
}

function formatMode(mode) {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
}
</script>
