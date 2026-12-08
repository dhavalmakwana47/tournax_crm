<template>
  <OrganizerLayout>
    <template #title>My Tournaments</template>

    <div class="space-y-5 max-w-7xl mx-auto">
      <!-- Top Header & Primary CTA -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-xl font-bold text-zinc-100">Championships &amp; Events</h2>
          <p class="text-xs text-zinc-400 mt-1">
            Monitor squad capacity, review pending requests, control signup links, and jump into tournament hubs.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <Link
            href="/organizer/participation-requests"
            class="inline-flex items-center gap-2 bg-elevated hover:bg-line/70 border border-line text-zinc-200 text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-colors"
          >
            <i class="bi bi-inbox"></i>
            <span>Requests Queue</span>
          </Link>
          <Link
            href="/organizer/tournaments/create"
            class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Tournament</span>
          </Link>
        </div>
      </div>

      <!-- Status Scope Tabs with Counts -->
      <div class="bg-surface border border-line rounded-2xl p-3 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              v-for="tab in statusTabs"
              :key="tab.value"
              type="button"
              @click="setStatusFilter(tab.value)"
              :class="[
                'inline-flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer border',
                localFilters.status === tab.value
                  ? 'bg-elevated border-line text-zinc-100'
                  : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/50',
              ]"
            >
              <span v-if="tab.dot" :class="['w-1.5 h-1.5 rounded-full', tab.dot]"></span>
              <span>{{ tab.label }}</span>
              <span
                :class="[
                  'text-[10px] font-bold px-1.5 py-0.5 rounded-md tabular-nums',
                  localFilters.status === tab.value
                    ? 'bg-canvas text-zinc-200 border border-line'
                    : 'bg-canvas/70 text-zinc-400',
                ]"
              >
                {{ tab.count }}
              </span>
            </button>
          </div>

          <!-- View Switcher -->
          <div class="inline-flex items-center p-1 bg-canvas border border-line rounded-xl self-start sm:self-auto">
            <button
              type="button"
              @click="setViewMode('table')"
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
                viewMode === 'table'
                  ? 'bg-elevated text-zinc-100 border border-line'
                  : 'text-zinc-400 hover:text-zinc-200 border border-transparent',
              ]"
              title="Compact Table View"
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
                  ? 'bg-elevated text-zinc-100 border border-line'
                  : 'text-zinc-400 hover:text-zinc-200 border border-transparent',
              ]"
              title="Card Grid View"
            >
              <i class="bi bi-grid-3x2-gap"></i>
              <span>Cards</span>
            </button>
          </div>
        </div>

        <!-- Search, Game Filter & Sort Controls -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-2.5 border-t border-line">
          <div class="relative lg:col-span-6">
            <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-xs"></i>
            <input
              v-model="localFilters.search"
              type="text"
              placeholder="Search by tournament name, slug, or game..."
              class="w-full bg-canvas border border-line rounded-xl pl-9 pr-9 py-2 text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent transition-colors"
            />
            <button
              v-if="localFilters.search"
              type="button"
              @click="clearSearch"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-zinc-200 cursor-pointer"
              aria-label="Clear search"
            >
              <i class="bi bi-x-circle-fill text-xs"></i>
            </button>
          </div>

          <div class="lg:col-span-3">
            <select
              v-model="localFilters.game_id"
              @change="fetchTournaments()"
              aria-label="Filter by game"
              class="w-full bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-200 focus:outline-none focus:border-accent cursor-pointer"
            >
              <option value="">All Games</option>
              <option v-for="game in games" :key="game.id" :value="String(game.id)">
                {{ game.name }}
              </option>
            </select>
          </div>

          <div class="lg:col-span-3 flex items-center gap-2">
            <select
              v-model="localFilters.sort"
              @change="fetchTournaments()"
              aria-label="Sort tournaments"
              class="w-full bg-canvas border border-line rounded-xl px-3 py-2 text-xs text-zinc-200 focus:outline-none focus:border-accent cursor-pointer"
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
              class="px-3 py-2 rounded-xl bg-canvas border border-line text-xs font-semibold text-zinc-400 hover:text-zinc-100 whitespace-nowrap cursor-pointer"
              title="Reset all filters"
            >
              Reset
            </button>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div
        v-if="tournamentList.length === 0"
        class="bg-surface border border-line rounded-2xl p-8 sm:p-14 text-center max-w-xl mx-auto space-y-4"
      >
        <div class="w-12 h-12 rounded-xl bg-elevated border border-line text-zinc-400 text-2xl flex items-center justify-center mx-auto">
          <i class="bi bi-trophy"></i>
        </div>

        <div>
          <h3 class="text-base font-bold text-zinc-100 mb-1">
            {{ hasActiveFilters ? 'No tournaments match these filters' : 'No tournaments created yet' }}
          </h3>
          <p class="text-xs text-zinc-400 max-w-md mx-auto">
            {{
              hasActiveFilters
                ? 'Try clearing your search keyword, game filter, or status tab to see your other events.'
                : 'Get started by creating your first tournament, then set up stages, lobbies, and squads.'
            }}
          </p>
        </div>

        <div class="pt-1">
          <button
            v-if="hasActiveFilters"
            type="button"
            @click="resetAllFilters"
            class="inline-flex items-center gap-1.5 bg-elevated hover:bg-line/70 border border-line text-zinc-100 text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors cursor-pointer"
          >
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Filters</span>
          </button>
          <Link
            v-else
            href="/organizer/tournaments/create"
            data-tour="tournaments-empty-create"
            class="inline-flex items-center gap-2 bg-accent hover:bg-accent-hover text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition-colors"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create Your First Tournament</span>
          </Link>
        </div>
      </div>

      <!-- TABLE VIEW (Pro Organizer Operations Table) -->
      <div
        v-else-if="viewMode === 'table'"
        class="bg-surface border border-line rounded-2xl overflow-hidden"
      >
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse min-w-[920px]">
            <thead>
              <tr class="border-b border-line bg-canvas/70 text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                <th class="py-3.5 px-4">Tournament &amp; Format</th>
                <th class="py-3.5 px-3">Status</th>
                <th class="py-3.5 px-3">Squad Fill</th>
                <th class="py-3.5 px-3">Requests</th>
                <th class="py-3.5 px-3">Signup Window</th>
                <th class="py-3.5 px-3">Schedule &amp; Stages</th>
                <th class="py-3.5 px-4 text-right">Quick Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line text-xs">
              <tr
                v-for="(t, idx) in tournamentList"
                :key="t.id"
                class="hover:bg-elevated/35 transition-colors"
              >
                <!-- Tournament & Format -->
                <td class="py-3.5 px-4 max-w-[270px]">
                  <div class="space-y-1">
                    <div class="flex items-center gap-2">
                      <Link
                        :href="`/organizer/tournaments/${t.id}`"
                        class="text-sm font-bold text-zinc-100 hover:text-accent transition-colors truncate"
                      >
                        {{ t.name }}
                      </Link>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-zinc-400">
                      <span
                        v-if="t.game?.name"
                        class="px-2 py-0.5 rounded bg-elevated border border-line text-zinc-200 font-medium"
                      >
                        {{ t.game.name }}
                      </span>
                      <span class="capitalize">{{ formatMode(t.mode) }}</span>
                      <span>&middot;</span>
                      <span>{{ formatType(t.tournament_type) }}</span>
                    </div>
                  </div>
                </td>

                <!-- Inline Status Switcher -->
                <td class="py-3.5 px-3 whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-canvas border border-line">
                    <span
                      v-if="updatingId === t.id"
                      class="w-2.5 h-2.5 border-2 border-accent/30 border-t-accent rounded-full animate-spin shrink-0"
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
                      class="bg-transparent text-[11px] font-bold uppercase tracking-wider text-zinc-200 focus:outline-none cursor-pointer disabled:opacity-50"
                    >
                      <option value="draft" class="bg-surface text-zinc-100">Draft</option>
                      <option value="published" class="bg-surface text-zinc-100">Published</option>
                      <option value="live" class="bg-surface text-zinc-100">Live</option>
                      <option value="completed" class="bg-surface text-zinc-100">Completed</option>
                    </select>
                  </div>
                </td>

                <!-- Squad Fill Progress -->
                <td class="py-3.5 px-3 min-w-[150px]">
                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] tabular-nums">
                      <span class="font-semibold text-zinc-100">
                        {{ joinedCount(t) }} / {{ t.max_teams }}
                      </span>
                      <span class="text-zinc-500">{{ t.max_players_per_team }}/sq</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-canvas border border-line overflow-hidden">
                      <div
                        :class="['h-full transition-all', fillBarClass(t)]"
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
                      'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors',
                      Number(t.pending_requests_count ?? 0) > 0
                        ? 'bg-amber-500/15 border-amber-500/30 text-amber-300 hover:bg-amber-500/25'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    <i class="bi bi-inbox text-[11px]"></i>
                    <span>{{ t.pending_requests_count ?? 0 }} pending</span>
                  </Link>
                </td>

                <!-- Registration State & Quick Actions -->
                <td class="py-3.5 px-3 whitespace-nowrap">
                  <div class="flex items-center gap-1.5">
                    <span
                      :class="[
                        'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold border',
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
                      class="p-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-300 hover:text-white transition-colors cursor-pointer disabled:opacity-50"
                      :title="t.registration?.form_enabled ? 'Pause Public Signup Link' : 'Enable Public Signup Link'"
                    >
                      <i
                        :class="[
                          'bi text-[11px]',
                          togglingId === t.id
                            ? 'bi-arrow-repeat animate-spin'
                            : t.registration?.form_enabled
                              ? 'bi-pause-fill text-amber-300'
                              : 'bi-play-fill text-emerald-400',
                        ]"
                      ></i>
                    </button>

                    <button
                      v-if="t.registration?.is_open && t.registration?.public_register_url"
                      type="button"
                      @click="copySignupUrl(t)"
                      class="p-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-300 hover:text-emerald-300 transition-colors cursor-pointer"
                      :title="copiedId === t.id ? 'Copied!' : 'Copy Public Signup Link'"
                    >
                      <i :class="['bi text-[11px]', copiedId === t.id ? 'bi-check-lg text-emerald-400' : 'bi-link-45deg']"></i>
                    </button>
                  </div>
                </td>

                <!-- Start Date & Stage Progress -->
                <td class="py-3.5 px-3 whitespace-nowrap">
                  <div class="space-y-0.5 text-[11px]">
                    <p class="font-medium text-zinc-200">{{ formatDate(t.start_date) }}</p>
                    <p class="text-zinc-500">
                      {{ t.stages?.completed ?? 0 }}/{{ t.stages?.total ?? 0 }} stage(s) done
                    </p>
                  </div>
                </td>

                <!-- Quick Actions -->
                <td class="py-3.5 px-4 whitespace-nowrap text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <Link
                      :href="`/organizer/tournaments/${t.id}?tab=teams`"
                      class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                      title="Squads & Rosters"
                    >
                      <i class="bi bi-people text-xs"></i>
                    </Link>
                    <Link
                      :href="`/organizer/tournaments/${t.id}?tab=leaderboards`"
                      class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                      title="Leaderboards & OBS"
                    >
                      <i class="bi bi-bar-chart-line text-xs"></i>
                    </Link>
                    <a
                      v-if="isPubliclyViewable(t)"
                      :href="`/tournaments/${t.slug}`"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                      title="View Public Page"
                    >
                      <i class="bi bi-box-arrow-up-right text-xs"></i>
                    </a>
                    <Link
                      :href="`/organizer/tournaments/${t.id}/edit`"
                      class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                      title="Edit Settings"
                    >
                      <i class="bi bi-pencil text-xs"></i>
                    </Link>
                    <Link
                      :href="`/organizer/tournaments/${t.id}`"
                      :data-tour="idx === 0 ? 'tournaments-first-hub' : undefined"
                      class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-semibold transition-colors"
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
      </div>

      <!-- CARDS VIEW (Responsive 1-2-3 Column Cards) -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
          v-for="(t, idx) in tournamentList"
          :key="t.id"
          class="bg-surface border border-line rounded-2xl p-5 hover:border-zinc-700 transition-colors flex flex-col justify-between gap-4"
        >
          <div>
            <!-- Card Top Metadata -->
            <div class="flex items-center justify-between gap-2 mb-3.5">
              <div class="flex flex-wrap items-center gap-1.5">
                <span
                  v-if="t.game?.name"
                  class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md bg-accent/15 border border-blue-500/25 text-blue-300"
                >
                  {{ t.game.name }}
                </span>
                <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-1 rounded-md bg-canvas border border-line text-zinc-300">
                  {{ formatMode(t.mode) }}
                </span>
              </div>

              <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-elevated border border-line">
                <span
                  v-if="updatingId === t.id"
                  class="w-2.5 h-2.5 border-2 border-accent/30 border-t-accent rounded-full animate-spin shrink-0"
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
                  class="bg-transparent text-[10px] font-bold uppercase tracking-wider text-zinc-200 focus:outline-none cursor-pointer disabled:opacity-50"
                >
                  <option value="draft" class="bg-surface text-zinc-100">Draft</option>
                  <option value="published" class="bg-surface text-zinc-100">Published</option>
                  <option value="live" class="bg-surface text-zinc-100">Live</option>
                  <option value="completed" class="bg-surface text-zinc-100">Completed</option>
                </select>
              </div>
            </div>

            <!-- Title & Description -->
            <Link
              :href="`/organizer/tournaments/${t.id}`"
              class="block text-base font-bold text-zinc-100 hover:text-accent transition-colors mb-1 line-clamp-1"
            >
              {{ t.name }}
            </Link>
            <p class="text-xs text-zinc-400 mb-4 line-clamp-2 min-h-[32px]">
              {{ t.description || 'No description provided.' }}
            </p>

            <!-- Squad Capacity Fill Bar -->
            <div class="p-3 bg-canvas border border-line rounded-xl space-y-2.5 text-xs mb-3">
              <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px]">
                  <span class="text-zinc-400">Squads Enrolled</span>
                  <span class="font-semibold text-zinc-100 tabular-nums">
                    {{ joinedCount(t) }} / {{ t.max_teams }} ({{ t.max_players_per_team }}/sq)
                  </span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-surface border border-line overflow-hidden">
                  <div
                    :class="['h-full transition-all', fillBarClass(t)]"
                    :style="{ width: `${fillPercentage(t)}%` }"
                  ></div>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-line text-[11px]">
                <div>
                  <span class="text-zinc-500 block">Format</span>
                  <span class="font-semibold text-zinc-200">{{ formatType(t.tournament_type) }}</span>
                </div>
                <div>
                  <span class="text-zinc-500 block">Start &amp; Stages</span>
                  <span class="font-semibold text-zinc-200">
                    {{ formatDate(t.start_date) }} &middot; {{ t.stages?.total ?? 0 }} stg
                  </span>
                </div>
              </div>
            </div>

            <!-- Registration + Pending Requests Strip -->
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="flex items-center gap-1.5">
                <span
                  :class="[
                    'inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-semibold border',
                    registrationBadgeClass(t.registration?.state),
                  ]"
                >
                  {{ t.registration?.organizer_label || 'Not Set' }}
                </span>
                <button
                  v-if="t.registration?.is_open && t.registration?.public_register_url"
                  type="button"
                  @click="copySignupUrl(t)"
                  class="px-2 py-0.5 rounded-md bg-canvas hover:bg-elevated border border-line text-zinc-300 hover:text-emerald-300 cursor-pointer"
                  :title="copiedId === t.id ? 'Copied!' : 'Copy Signup Link'"
                >
                  <i :class="['bi', copiedId === t.id ? 'bi-check-lg text-emerald-400' : 'bi-link-45deg']"></i>
                </button>
              </div>

              <Link
                :href="`/organizer/participation-requests?tournament_id=${t.id}`"
                :class="[
                  'inline-flex items-center gap-1 font-semibold hover:underline',
                  Number(t.pending_requests_count ?? 0) > 0 ? 'text-amber-300' : 'text-zinc-400',
                ]"
              >
                <i class="bi bi-inbox"></i>
                <span>{{ t.pending_requests_count ?? 0 }} pending</span>
              </Link>
            </div>
          </div>

          <!-- Card Footer Actions -->
          <div class="flex items-center justify-between gap-2 pt-3 border-t border-line">
            <div class="flex items-center gap-1.5">
              <Link
                :href="`/organizer/tournaments/${t.id}?tab=teams`"
                class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                title="Squads & Rosters"
              >
                <i class="bi bi-people text-xs"></i>
              </Link>
              <Link
                :href="`/organizer/tournaments/${t.id}?tab=leaderboards`"
                class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                title="Leaderboards"
              >
                <i class="bi bi-bar-chart-line text-xs"></i>
              </Link>
              <a
                v-if="isPubliclyViewable(t)"
                :href="`/tournaments/${t.slug}`"
                target="_blank"
                rel="noopener noreferrer"
                class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                title="Public Page"
              >
                <i class="bi bi-box-arrow-up-right text-xs"></i>
              </a>
              <Link
                :href="`/organizer/tournaments/${t.id}/edit`"
                class="p-2 rounded-lg bg-canvas hover:bg-elevated border border-line text-zinc-400 hover:text-zinc-100 transition-colors"
                title="Edit Tournament"
              >
                <i class="bi bi-pencil text-xs"></i>
              </Link>
            </div>

            <Link
              :href="`/organizer/tournaments/${t.id}`"
              :data-tour="idx === 0 ? 'tournaments-first-hub' : undefined"
              class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-semibold transition-colors"
            >
              <span>Open Hub</span>
              <i class="bi bi-chevron-right text-[10px]"></i>
            </Link>
          </div>
        </div>
      </div>

      <!-- Pagination Footer -->
      <div
        v-if="paginationMeta && paginationMeta.last_page > 1"
        class="bg-surface border border-line rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs text-zinc-400 tabular-nums">
          Showing <span class="font-semibold text-zinc-200">{{ paginationMeta.from }}</span>–<span class="font-semibold text-zinc-200">{{ paginationMeta.to }}</span>
          of <span class="font-semibold text-zinc-200">{{ paginationMeta.total }}</span> tournaments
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
                  ? 'bg-accent border-accent text-white'
                  : 'bg-canvas border-line text-zinc-300 hover:bg-elevated',
              ]"
              v-html="link.label"
            />
            <span
              v-else
              class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-line bg-canvas/40 text-zinc-600 cursor-not-allowed"
              v-html="link.label"
            />
          </template>
        </div>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';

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
const updatingId = ref(null);
const togglingId = ref(null);
const copiedId = ref(null);
let searchTimer = null;

onMounted(() => {
  try {
    const saved = window.localStorage.getItem(VIEW_STORAGE_KEY);
    if (saved === 'cards' || saved === 'table') {
      viewMode.value = saved;
    } else if (window.innerWidth < 768) {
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

const statusTabs = computed(() => [
  { label: 'All', value: 'all', count: Number(props.statusCounts?.all ?? tournamentList.value.length), dot: null },
  { label: 'Live', value: 'live', count: Number(props.statusCounts?.live ?? 0), dot: 'bg-emerald-400' },
  { label: 'Published', value: 'published', count: Number(props.statusCounts?.published ?? 0), dot: 'bg-accent' },
  { label: 'Draft', value: 'draft', count: Number(props.statusCounts?.draft ?? 0), dot: 'bg-zinc-500' },
  { label: 'Completed', value: 'completed', count: Number(props.statusCounts?.completed ?? 0), dot: 'bg-amber-400' },
]);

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

const joinedCount = (t) => Number(t.registration?.joined_teams_count ?? 0);

const fillPercentage = (t) => {
  const max = Number(t.max_teams ?? 0);
  if (max <= 0) return 0;
  return Math.min(100, Math.round((joinedCount(t) / max) * 100));
};

const fillBarClass = (t) => {
  const pct = fillPercentage(t);
  if (pct >= 100) return 'bg-emerald-400';
  if (pct >= 65) return 'bg-accent';
  return 'bg-zinc-400';
};

const statusDotClass = (status) => {
  if (status === 'live') return 'bg-emerald-400';
  if (status === 'published') return 'bg-accent';
  if (status === 'completed') return 'bg-amber-400';
  return 'bg-zinc-500';
};

const registrationBadgeClass = (state) => {
  switch (state) {
    case 'open':
      return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300';
    case 'upcoming':
      return 'bg-blue-500/15 border-blue-500/30 text-blue-300';
    case 'full':
      return 'bg-amber-500/15 border-amber-500/30 text-amber-300';
    case 'expired':
    case 'deactivated':
      return 'bg-red-500/10 border-red-500/25 text-red-300';
    default:
      return 'bg-canvas border-line text-zinc-400';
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
</script>
