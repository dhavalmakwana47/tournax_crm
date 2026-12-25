<template>
  <Head :title="pageTitle" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full overflow-x-hidden">
      <!-- Tactical Esports Header -->
      <section class="relative overflow-hidden border-b border-line bg-surface/40">
        <div
          aria-hidden="true"
          class="pointer-events-none absolute inset-0"
        >
          <img
            :src="activeType === 'scrims' ? getScrimBgUrl(1) : getTournamentBgUrl(1)"
            alt=""
            class="w-full h-full object-cover object-center opacity-20"
          />
          <div class="absolute inset-0 bg-gradient-to-b from-canvas/80 via-surface/85 to-canvas"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-12">
          <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 sm:gap-6">
            <div class="space-y-2.5 sm:space-y-3 max-w-2xl min-w-0">
              <div class="inline-flex items-center gap-2 px-2.5 sm:px-3 py-1 bg-elevated border border-line text-zinc-300 text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Esports Tournament Directory
              </div>

              <h1 class="text-2xl sm:text-4xl font-bold text-zinc-100 tracking-tight break-words">
                {{ activeGame ? `${activeGame.name} ` : 'Active & Upcoming ' }}
                <span class="text-gold-light">{{ activeType === 'scrims' ? 'Scrims' : 'Tournaments' }}</span>
              </h1>

              <p class="text-zinc-400 text-xs sm:text-base leading-relaxed">
                {{ activeType === 'scrims'
                  ? (activeGame
                    ? `Book ${activeGame.name} daily scrim lobbies, register your squad, and compete for instant lobby standings.`
                    : 'Browse active scrim series, book daily lobbies, and register your squad the same way you join tournaments.')
                  : (activeGame
                    ? `Explore live, upcoming, and completed ${activeGame.name} lobbies, register your squad roster online, and track verified points tables.`
                    : 'Explore published BGMI, Free Fire MAX, COD Mobile & Valorant lobbies open for squad registration, follow live brackets, or check completed standings.')
                }}
              </p>
            </div>

            <!-- Circuit Status Summary Chips (tournaments only) -->
            <div v-if="activeType === 'tournaments'" class="grid grid-cols-3 gap-2 sm:gap-3 w-full lg:w-auto lg:min-w-[340px]">
              <button
                type="button"
                @click="selectStatusAndApply('published')"
                :class="[
                  'p-2.5 sm:p-3 rounded-xl border text-left transition-colors cursor-pointer min-w-0',
                  activeStatus === 'published'
                    ? 'bg-gold/15 border-gold/60 text-zinc-100'
                    : 'bg-surface border-line hover:border-zinc-600 text-zinc-300',
                ]"
              >
                <div class="flex items-center gap-1 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-blue-300 min-w-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-gold shrink-0"></span>
                  <span class="truncate">Published</span>
                </div>
                <div class="text-lg sm:text-2xl font-bold font-mono mt-1 tabular-nums">
                  {{ counts.published ?? 0 }}
                </div>
              </button>

              <button
                type="button"
                @click="selectStatusAndApply('live')"
                :class="[
                  'p-2.5 sm:p-3 rounded-xl border text-left transition-colors cursor-pointer min-w-0',
                  activeStatus === 'live'
                    ? 'bg-emerald-500/15 border-emerald-500/50 text-zinc-100'
                    : 'bg-surface border-line hover:border-zinc-600 text-zinc-300',
                ]"
              >
                <div class="flex items-center gap-1 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-emerald-400 min-w-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                  <span class="truncate">Live</span>
                </div>
                <div class="text-lg sm:text-2xl font-bold font-mono mt-1 tabular-nums">
                  {{ counts.live ?? 0 }}
                </div>
              </button>

              <button
                type="button"
                @click="selectStatusAndApply('completed')"
                :class="[
                  'p-2.5 sm:p-3 rounded-xl border text-left transition-colors cursor-pointer min-w-0',
                  activeStatus === 'completed'
                    ? 'bg-elevated border-zinc-500 text-zinc-100'
                    : 'bg-surface border-line hover:border-zinc-600 text-zinc-300',
                ]"
              >
                <div class="flex items-center gap-1 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-zinc-400 min-w-0">
                  <i class="bi bi-flag-fill text-[9px] shrink-0"></i>
                  <span class="truncate">Completed</span>
                </div>
                <div class="text-lg sm:text-2xl font-bold font-mono mt-1 tabular-nums">
                  {{ counts.completed ?? 0 }}
                </div>
              </button>
            </div>

            <div v-else class="grid grid-cols-2 gap-2 sm:gap-3 w-full lg:w-auto lg:min-w-[280px]">
              <div class="p-2.5 sm:p-3 rounded-xl border bg-surface border-line text-zinc-300 min-w-0">
                <div class="flex items-center gap-1.5 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-emerald-400">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                  <span class="truncate">Active Scrims</span>
                </div>
                <div class="text-lg sm:text-2xl font-bold font-mono mt-1 tabular-nums">
                  {{ scrimCounts.active ?? scrims.length }}
                </div>
              </div>
              <div class="p-2.5 sm:p-3 rounded-xl border bg-surface border-line text-zinc-300 min-w-0">
                <div class="flex items-center gap-1.5 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-zinc-400">
                  <i class="bi bi-calendar2-week text-[10px] shrink-0"></i>
                  <span class="truncate">Open Lobbies</span>
                </div>
                <div class="text-lg sm:text-2xl font-bold font-mono mt-1 tabular-nums">
                  {{ openSlotsTotal }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Filter Bar & Grid -->
      <section class="max-w-7xl mx-auto px-3.5 sm:px-6 py-5 sm:py-10 space-y-4 sm:space-y-6">
        <!-- Type Tabs: Tournaments | Scrims -->
        <div class="grid grid-cols-2 sm:inline-flex items-center gap-1.5 p-1 rounded-2xl bg-surface border border-line w-full sm:w-auto">
          <button
            v-for="tab in typeTabs"
            :key="tab.value"
            type="button"
            @click="selectTypeAndApply(tab.value)"
            :class="[
              'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold border transition-colors cursor-pointer min-h-[40px]',
              activeType === tab.value
                ? 'bg-gold/15 border-gold text-zinc-100'
                : 'border-transparent text-zinc-400 hover:text-zinc-200 hover:bg-elevated/60',
            ]"
          >
            <i :class="['bi', tab.icon]"></i>
            <span>{{ tab.label }}</span>
          </button>
        </div>

        <!-- Filter Toolbar -->
        <form
          @submit.prevent="applyFilters"
          class="bg-surface border border-line rounded-2xl p-3.5 sm:p-5 space-y-3.5 sm:space-y-4"
        >
          <div v-if="activeType === 'tournaments'" class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 sm:gap-3 pb-3 border-b border-line">
            <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar sm:flex-wrap pb-0.5 sm:pb-0">
              <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                @click="selectStatusAndApply(tab.value)"
                :class="[
                  'inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors cursor-pointer shrink-0 whitespace-nowrap min-h-[38px]',
                  activeStatus === tab.value
                    ? 'bg-gold/15 border-gold text-zinc-100'
                    : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200 hover:border-zinc-600',
                ]"
              >
                <span :class="['w-1.5 h-1.5 rounded-full', tab.dotClass]"></span>
                <span>{{ tab.label }}</span>
                <span class="px-1.5 py-0.5 rounded-md bg-elevated text-[10px] font-mono text-zinc-300 tabular-nums">
                  {{ counts[tab.value] ?? 0 }}
                </span>
              </button>
            </div>

            <span class="text-[11px] text-zinc-500 shrink-0">
              Showing <span class="text-zinc-200 font-semibold">{{ statusLabel(activeStatus) }}</span>
              <span v-if="meta.total !== undefined"> · {{ meta.total }} {{ meta.total === 1 ? 'tournament' : 'tournaments' }}</span>
            </span>
          </div>
          <div v-else class="pb-3 border-b border-line">
            <span class="text-[11px] text-zinc-500">
              Showing <span class="text-zinc-200 font-semibold">Active Scrims</span>
              · {{ scrims.length }} {{ scrims.length === 1 ? 'series' : 'series' }}
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 sm:gap-3 items-end">
            <div class="sm:col-span-8 lg:col-span-9 min-w-0">
              <label for="filter-search" class="block text-[11px] font-medium text-zinc-400 mb-1.5">
                {{ activeType === 'scrims' ? 'Search Scrim Series' : 'Search Tournament or Organisation' }}
              </label>
              <div class="relative">
                <i class="bi bi-search text-zinc-500 text-xs absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                  id="filter-search"
                  v-model="formFilters.search"
                  type="text"
                  maxlength="100"
                  placeholder="e.g. BGMI Pro Series or TournaX..."
                  class="w-full pl-9 pr-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold transition-colors min-h-[42px]"
                />
              </div>
            </div>

            <div class="sm:col-span-4 lg:col-span-3 flex items-center gap-2">
              <button
                type="submit"
                :disabled="isLoading"
                class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 tx-gold-btn disabled:opacity-50 text-xs font-semibold rounded-xl transition-colors cursor-pointer min-h-[42px]"
              >
                <i v-if="isLoading" class="bi bi-arrow-repeat animate-spin"></i>
                <i v-else class="bi bi-search"></i>
                <span>Search</span>
              </button>

              <button
                v-if="hasNonDefaultFilter"
                type="button"
                @click="resetFilters"
                class="px-3.5 py-2.5 bg-elevated hover:bg-line border border-line text-zinc-300 text-xs font-medium rounded-xl transition-colors cursor-pointer min-h-[42px]"
                title="Reset filters to Published"
              >
                <i class="bi bi-arrow-counterclockwise"></i>
              </button>
            </div>
          </div>

          <!-- Crawlable SEO Game Directory Pills -->
          <div v-if="games.length > 0" class="pt-2.5 border-t border-line/70 space-y-1.5 sm:space-y-0 sm:flex sm:flex-wrap sm:items-center sm:gap-1.5">
            <span class="block sm:inline text-[11px] font-medium text-zinc-500 sm:mr-1">Browse by Game:</span>
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 sm:pb-0 sm:flex-wrap">
              <Link
                :href="gamePillHref(null)"
                preserve-scroll
                :class="[
                  'px-3 py-1.5 sm:px-2.5 sm:py-1 rounded-lg text-[11px] font-semibold border transition-colors shrink-0 whitespace-nowrap',
                  !activeGame && !filters.game_id
                    ? 'bg-gold/15 border-gold/50 text-zinc-100'
                    : 'bg-canvas border-line text-zinc-400 hover:text-zinc-100 hover:border-zinc-600',
                ]"
              >
                All Games
              </Link>
              <Link
                v-for="game in games"
                :key="`seo-pill-${game.id}`"
                :href="gamePillHref(game)"
                preserve-scroll
                :class="[
                  'px-3 py-1.5 sm:px-2.5 sm:py-1 rounded-lg text-[11px] font-semibold border transition-colors shrink-0 whitespace-nowrap',
                  Number(activeGame?.id ?? filters.game_id) === Number(game.id)
                    ? 'bg-gold/15 border-gold/50 text-zinc-100'
                    : 'bg-canvas border-line text-zinc-400 hover:text-zinc-100 hover:border-zinc-600',
                ]"
              >
                {{ game.name }}
              </Link>
            </div>
          </div>
        </form>

        <!-- Scrims Grid -->
        <div
          v-if="activeType === 'scrims' && scrims.length > 0"
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5"
        >
          <article
            v-for="scrim in scrims"
            :key="scrim.id"
            class="group bg-surface border border-line hover:border-gold/50 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors min-w-0"
          >
            <div class="min-w-0">
              <div class="relative h-28 sm:h-36 overflow-hidden bg-elevated border-b border-line/80">
                <img
                  :src="getScrimBgUrl(scrim.id)"
                  :alt="scrim.name"
                  loading="lazy"
                  class="w-full h-full object-cover object-center opacity-80 group-hover:scale-105 transition-transform duration-500"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/45 to-black/35"></div>
                <div class="absolute top-2.5 sm:top-3 inset-x-2.5 sm:inset-x-3 flex items-center justify-between gap-2">
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border backdrop-blur-sm bg-emerald-950/75 border-emerald-500/40 text-emerald-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Active
                  </span>
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span
                      v-if="scrim.game?.name"
                      class="px-2 py-0.5 rounded-lg bg-canvas/80 backdrop-blur-sm border border-line text-[10px] font-semibold text-zinc-200 truncate max-w-[110px]"
                    >
                      {{ scrim.game.name }}
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-canvas/80 backdrop-blur-sm border border-line text-[10px] font-mono uppercase text-zinc-300 flex-shrink-0">
                      {{ scrim.mode }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="p-4 pb-3.5 sm:p-5 sm:pb-4 space-y-3 sm:space-y-4 min-w-0">

              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0">
                  <img
                    v-if="scrim.organizer?.organization?.logo_url"
                    :src="scrim.organizer.organization.logo_url"
                    :alt="scrimOrganizerName(scrim)"
                    class="w-full h-full object-cover"
                  />
                  <span v-else class="text-[11px] font-bold text-zinc-400 uppercase">
                    {{ scrimOrganizerInitials(scrim) }}
                  </span>
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-[11px] font-medium text-zinc-300 truncate">{{ scrimOrganizerName(scrim) }}</p>
                  <p class="text-[10px] text-zinc-500 uppercase tracking-wider truncate">Daily Scrim Series</p>
                </div>
              </div>

              <div class="space-y-1.5 min-w-0">
                <Link
                  :href="scrim.detail_url"
                  class="block text-base font-bold text-zinc-100 hover:text-gold-light leading-snug line-clamp-2 break-words transition-colors"
                >
                  {{ scrim.name }}
                </Link>
                <p class="text-xs text-zinc-400 leading-relaxed line-clamp-2 break-words">
                  {{ scrim.description || 'Recurring scrim lobbies with instant booking and standings.' }}
                </p>
              </div>

                <div class="p-3 rounded-xl bg-canvas border border-line">
                  <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="min-w-0">
                      <p class="text-[10px] uppercase tracking-wider text-zinc-500">Cap / Lobby</p>
                      <p class="text-xs font-mono font-bold text-zinc-100 mt-0.5">{{ scrim.max_teams_per_slot }}</p>
                    </div>
                    <div class="border-x border-line min-w-0 px-1">
                      <p class="text-[10px] uppercase tracking-wider text-zinc-500">Roster</p>
                      <p class="text-xs font-mono font-bold text-zinc-100 mt-0.5">{{ scrim.max_players_per_team }}P</p>
                    </div>
                    <div class="min-w-0">
                      <p class="text-[10px] uppercase tracking-wider text-zinc-500">Open</p>
                      <p class="text-xs font-mono font-semibold text-zinc-200 mt-0.5">{{ scrim.open_sessions_count || 0 }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="px-4 sm:px-5 py-3 sm:py-3.5 border-t border-line flex flex-wrap items-center justify-between gap-2">
              <Link
                :href="scrim.detail_url"
                class="flex-1 min-w-[100px] inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
              >
                <i class="bi bi-info-circle"></i>
                <span>Details</span>
              </Link>
              <Link
                v-if="isPlayerUser"
                :href="scrim.register_url"
                class="flex-1 min-w-[120px] inline-flex items-center justify-center gap-1.5 px-3 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
              >
                <span>Register</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
              <Link
                v-else-if="!authUser"
                :href="`/portal/login?role=player&redirect=${encodeURIComponent(scrim.register_url)}`"
                class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-1.5 px-3 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
              >
                <span>Login to Register</span>
              </Link>
              <span
                v-else
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-canvas border border-line text-zinc-400 text-xs font-medium whitespace-nowrap min-h-[38px]"
              >
                <i class="bi bi-shield-lock"></i>
                <span>Players Only</span>
              </span>

              <WhatsAppChatButton
                v-if="scrim.whatsapp_number"
                :whatsapp-number="scrim.whatsapp_number"
                event-type="scrim"
                :event-name="scrim.name"
                :page-path="scrim.detail_url"
                variant="compact"
                class="w-full"
              />
            </div>
          </article>
        </div>

        <!-- Tournaments Grid -->
        <div
          v-else-if="activeType === 'tournaments' && tournamentItems.length > 0"
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5"
        >
          <article
            v-for="tournament in tournamentItems"
            :key="tournament.id"
            class="group bg-surface border border-line hover:border-gold/50 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors min-w-0"
          >
            <div class="min-w-0">
              <!-- Card Backdrop Artwork & Status Strip -->
              <div class="relative h-28 sm:h-36 overflow-hidden bg-elevated border-b border-line/80">
                <img
                  :src="getTournamentBgUrl(tournament.id)"
                  :alt="tournament.name"
                  loading="lazy"
                  class="w-full h-full object-cover object-center opacity-80 group-hover:scale-105 transition-transform duration-500"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/45 to-black/35"></div>
                <div class="absolute top-2.5 sm:top-3 inset-x-2.5 sm:inset-x-3 flex items-center justify-between gap-2">
                  <span :class="[statusBadgeClass(tournament.status), 'backdrop-blur-sm']">
                    <span :class="statusDotClass(tournament.status)"></span>
                    <span>{{ statusBadgeText(tournament.status) }}</span>
                  </span>

                  <div class="flex items-center gap-1.5 min-w-0">
                    <span
                      v-if="tournament.game?.name"
                      class="px-2 py-0.5 rounded-lg bg-canvas/80 backdrop-blur-sm border border-line text-[10px] font-semibold text-zinc-200 truncate max-w-[110px]"
                    >
                      {{ tournament.game.name }}
                    </span>
                    <span class="px-2 py-0.5 rounded-lg bg-canvas/80 backdrop-blur-sm border border-line text-[10px] font-mono uppercase text-zinc-300 flex-shrink-0">
                      {{ tournament.mode }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="p-4 pb-3.5 sm:p-5 sm:pb-4 space-y-3 sm:space-y-4 min-w-0">

              <!-- Organizer Identity -->
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0">
                  <img
                    v-if="tournament.organizer?.organization?.logo_url"
                    :src="tournament.organizer.organization.logo_url"
                    :alt="organizerDisplayName(tournament)"
                    class="w-full h-full object-cover"
                  />
                  <span v-else class="text-[11px] font-bold text-zinc-400 uppercase">
                    {{ organizerInitials(tournament) }}
                  </span>
                </div>

                <div class="min-w-0 flex-1">
                  <p class="text-[11px] font-medium text-zinc-300 truncate">
                    {{ organizerDisplayName(tournament) }}
                  </p>
                  <p class="text-[10px] text-zinc-500 uppercase tracking-wider truncate">
                    {{ formatTournamentType(tournament.tournament_type) }}
                  </p>
                </div>
              </div>

              <!-- Tournament Title & Summary -->
              <div class="space-y-1.5 min-w-0">
                <Link
                  :href="`/tournaments/${tournament.slug}`"
                  class="block text-base font-bold text-zinc-100 hover:text-gold-light leading-snug line-clamp-2 break-words transition-colors"
                >
                  {{ tournament.name }}
                </Link>
                <p class="text-xs text-zinc-400 leading-relaxed line-clamp-2 break-words">
                  {{ tournament.description || 'Competitive esports event hosted on TournaX with structured brackets and verified scoring.' }}
                </p>
              </div>

              <!-- Telemetry Stats Box -->
              <div class="p-3 rounded-xl bg-canvas border border-line space-y-2.5">
                <div class="grid grid-cols-3 gap-2 text-center">
                  <div class="min-w-0">
                    <p class="text-[10px] uppercase tracking-wider text-zinc-500">Teams</p>
                    <p class="text-xs font-mono font-bold text-zinc-100 mt-0.5">
                      {{ tournament.registered_teams_count }} / {{ tournament.max_teams || '∞' }}
                    </p>
                  </div>
                  <div class="border-x border-line min-w-0 px-1">
                    <p class="text-[10px] uppercase tracking-wider text-zinc-500">Roster</p>
                    <p class="text-xs font-mono font-bold text-zinc-100 mt-0.5">
                      {{ tournament.max_players_per_team }}P
                    </p>
                  </div>
                  <div class="min-w-0">
                    <p class="text-[10px] uppercase tracking-wider text-zinc-500">Starts</p>
                    <p class="text-xs font-mono font-semibold text-zinc-200 mt-0.5 truncate">
                      {{ formatShortDate(tournament.start_date) }}
                    </p>
                  </div>
                </div>

                <div v-if="tournament.max_teams > 0" class="w-full h-1 bg-elevated rounded-full overflow-hidden">
                  <div
                    class="h-full bg-gold rounded-full transition-all"
                    :style="{ width: `${slotFillPercent(tournament)}%` }"
                  ></div>
                </div>
                </div>
              </div>
            </div>

            <!-- Card Footer Actions -->
            <div class="px-4 sm:px-5 py-3 sm:py-3.5 border-t border-line flex flex-wrap items-center justify-between gap-2">
              <Link
                :href="`/tournaments/${tournament.slug}`"
                class="flex-1 min-w-[100px] inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
              >
                <i class="bi bi-info-circle"></i>
                <span>Details</span>
              </Link>

              <template v-if="tournament.registration?.is_open && tournament.registration?.public_register_url">
                <Link
                  v-if="isPlayerUser"
                  :href="tournament.registration.public_register_url"
                  class="flex-1 min-w-[120px] inline-flex items-center justify-center gap-1.5 px-3 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
                >
                  <span>Register</span>
                  <i class="bi bi-arrow-right"></i>
                </Link>
                <Link
                  v-else-if="!authUser"
                  :href="`/portal/login?role=player&redirect=${encodeURIComponent(tournament.registration.public_register_url)}`"
                  class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-1.5 px-3 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors whitespace-nowrap min-h-[38px]"
                >
                  <span>Login to Register</span>
                </Link>
                <span
                  v-else
                  class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-canvas border border-line text-zinc-400 text-xs font-medium whitespace-nowrap min-h-[38px]"
                >
                  <i class="bi bi-shield-lock"></i>
                  <span>Players Only</span>
                </span>
              </template>
              <span
                v-else-if="tournament.status === 'published'"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-canvas border border-line text-zinc-400 text-xs font-medium whitespace-nowrap min-h-[38px]"
              >
                <i :class="['bi', tournament.registration?.state === 'upcoming' ? 'bi-clock-history text-amber-300' : 'bi-lock-fill']"></i>
                <span>{{ tournament.registration?.public_label || 'Registration Closed' }}</span>
              </span>
              <span
                v-else-if="tournament.status === 'live'"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold whitespace-nowrap min-h-[38px]"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>In Progress</span>
              </span>
              <span
                v-else
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-canvas border border-line text-zinc-400 text-xs font-medium whitespace-nowrap min-h-[38px]"
              >
                <i class="bi bi-check2-all"></i>
                <span>Finished</span>
              </span>

              <WhatsAppChatButton
                v-if="tournament.whatsapp_number"
                :whatsapp-number="tournament.whatsapp_number"
                event-type="tournament"
                :event-name="tournament.name"
                :page-path="`/tournaments/${tournament.slug}`"
                variant="compact"
                class="w-full"
              />
            </div>
          </article>
        </div>

        <!-- Empty State -->
        <div
          v-else
          class="bg-surface border border-line rounded-2xl p-10 sm:p-14 text-center space-y-4"
        >
          <div class="w-14 h-14 rounded-2xl bg-elevated border border-line flex items-center justify-center text-gold-light text-2xl mx-auto">
            <i :class="['bi', activeType === 'scrims' ? 'bi-joystick' : 'bi-trophy']"></i>
          </div>

          <div class="space-y-1.5 max-w-md mx-auto">
            <h3 class="text-base font-bold text-zinc-100">
              {{ activeType === 'scrims'
                ? 'No active scrims found'
                : `No ${statusLabel(activeStatus).toLowerCase()} tournaments found` }}
            </h3>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              {{ activeType === 'scrims'
                ? 'Try clearing your search or check back when organizers publish new daily lobbies.'
                : 'Try switching the status filter above or clearing your search to explore other circuits.' }}
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
            <button
              v-if="activeType === 'tournaments' && activeStatus !== 'all'"
              type="button"
              @click="selectStatusAndApply('all')"
              class="px-4 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors cursor-pointer"
            >
              Show All Public Tournaments
            </button>
            <button
              v-if="activeType === 'scrims'"
              type="button"
              @click="selectTypeAndApply('tournaments')"
              class="px-4 py-2 tx-gold-btn text-xs font-semibold rounded-xl transition-colors cursor-pointer"
            >
              Browse Tournaments
            </button>
            <button
              v-if="hasNonDefaultFilter"
              type="button"
              @click="resetFilters"
              class="px-4 py-2 bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold rounded-xl transition-colors cursor-pointer"
            >
              Reset Filters
            </button>
          </div>
        </div>

        <!-- Pagination -->
        <nav
          v-if="activeType === 'tournaments' && paginationLinks.length > 3"
          aria-label="Tournaments Pagination"
          class="flex flex-wrap items-center justify-center gap-1.5 pt-4"
        >
          <template v-for="(link, index) in paginationLinks" :key="index">
            <Link
              v-if="link.url"
              :href="link.url"
              preserve-scroll
              :class="[
                'px-3 py-2 rounded-xl text-xs font-semibold border transition-colors',
                link.active
                  ? 'tx-gold-btn border-gold font-bold'
                  : 'bg-surface border-line text-zinc-300 hover:bg-elevated',
              ]"
              v-html="link.label"
            />
            <span
              v-else
              class="px-3 py-2 rounded-xl text-xs font-semibold border border-line bg-surface/50 text-zinc-600 cursor-not-allowed"
              v-html="link.label"
            />
          </template>
        </nav>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { getScrimBgUrl, getTournamentBgUrl } from '@/Composables/useTournamentArtwork';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';

const props = defineProps({
  type: {
    type: String,
    default: 'tournaments',
  },
  tournaments: {
    type: Object,
    default: () => ({ data: [], meta: { links: [], total: 0 } }),
  },
  scrims: {
    type: Array,
    default: () => [],
  },
  scrimCounts: {
    type: Object,
    default: () => ({ active: 0, all: 0 }),
  },
  counts: {
    type: Object,
    default: () => ({ published: 0, live: 0, completed: 0, all: 0 }),
  },
  games: {
    type: Array,
    default: () => [],
  },
  activeGame: {
    type: Object,
    default: null,
  },
  filters: {
    type: Object,
    default: () => ({ type: 'tournaments', status: 'published', search: '', game_id: '' }),
  },
});

const page = usePage();
const isLoading = ref(false);

const formFilters = reactive({
  type: props.filters?.type || props.type || 'tournaments',
  status: props.filters?.status || 'published',
  search: props.filters?.search || '',
  game_id: props.filters?.game_id || '',
});

watch(
  () => props.filters,
  (next) => {
    formFilters.type = next?.type || 'tournaments';
    formFilters.status = next?.status || 'published';
    formFilters.search = next?.search || '';
    formFilters.game_id = next?.game_id || '';
  },
  { deep: true },
);

const typeTabs = [
  { value: 'tournaments', label: 'Tournaments', icon: 'bi-trophy' },
  { value: 'scrims', label: 'Scrims', icon: 'bi-joystick' },
];

const statusTabs = [
  { value: 'published', label: 'Published', dotClass: 'bg-gold' },
  { value: 'live', label: 'Live', dotClass: 'bg-emerald-400 animate-pulse' },
  { value: 'completed', label: 'Completed', dotClass: 'bg-zinc-400' },
  { value: 'all', label: 'All Events', dotClass: 'bg-zinc-200' },
];

const activeType = computed(() => props.filters?.type || props.type || 'tournaments');
const activeStatus = computed(() => props.filters?.status || 'published');
const pageTitle = computed(() =>
  props.activeGame
    ? `${props.activeGame.name} Tournaments & Scrims — TournaX`
    : 'BGMI & Free Fire Tournaments, Scrims & Live Brackets — TournaX',
);
const tournamentItems = computed(() => props.tournaments?.data || []);
const meta = computed(() => props.tournaments?.meta || {});
const paginationLinks = computed(() => meta.value?.links || []);
const openSlotsTotal = computed(() =>
  props.scrims.reduce((n, s) => n + (s.open_sessions_count || 0), 0),
);

const hasNonDefaultFilter = computed(() =>
  activeType.value !== 'tournaments' ||
  activeStatus.value !== 'published' ||
  Boolean(props.filters?.search) ||
  Boolean(props.filters?.game_id) ||
  formFilters.status !== 'published' ||
  Boolean(formFilters.search) ||
  Boolean(formFilters.game_id),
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

const gamePillHref = (game = null) => {
  const params = new URLSearchParams();
  let path = '/tournaments';

  if (game?.slug) {
    path = `/tournaments/game/${game.slug}`;
  } else if (game?.id) {
    params.set('game_id', String(game.id));
  }

  if (activeType.value === 'scrims') {
    params.set('type', 'scrims');
  } else if (activeStatus.value && activeStatus.value !== 'published') {
    params.set('status', activeStatus.value);
  }

  const queryString = params.toString();
  return queryString ? `${path}?${queryString}` : path;
};

const applyFilters = () => {
  isLoading.value = true;
  const query = {
    type: formFilters.type || 'tournaments',
  };

  if (formFilters.type !== 'scrims' && formFilters.status) {
    query.status = formFilters.status;
  }
  if (formFilters.search?.trim()) {
    query.search = formFilters.search.trim();
  }
  if (formFilters.game_id) {
    query.game_id = formFilters.game_id;
  }

  const targetUrl = props.activeGame && String(formFilters.game_id) === String(props.activeGame.id)
    ? `/tournaments/game/${props.activeGame.slug}`
    : '/tournaments';

  if (targetUrl !== '/tournaments') {
    delete query.game_id;
  }

  router.get(targetUrl, query, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => {
      isLoading.value = false;
    },
  });
};

const selectTypeAndApply = (type) => {
  formFilters.type = type;
  applyFilters();
};

const selectStatusAndApply = (status) => {
  formFilters.type = 'tournaments';
  formFilters.status = status;
  applyFilters();
};

const resetFilters = () => {
  formFilters.type = 'tournaments';
  formFilters.status = 'published';
  formFilters.search = '';
  formFilters.game_id = '';
  applyFilters();
};

const scrimOrganizerName = (scrim) =>
  scrim?.organizer?.organization?.name || scrim?.organizer?.name || 'TournaX Organizer';

const scrimOrganizerInitials = (scrim) => {
  const name = scrimOrganizerName(scrim).trim();
  const words = name.split(/\s+/);
  if (words.length > 1) {
    return (words[0][0] + words[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
};

const statusLabel = (status) => {
  if (status === 'live') return 'Live';
  if (status === 'completed') return 'Completed';
  if (status === 'all') return 'All Public';
  return 'Published';
};

const statusBadgeText = (status) => {
  if (status === 'live') return 'LIVE NOW';
  if (status === 'completed') return 'COMPLETED';
  return 'PUBLISHED';
};

const statusBadgeClass = (status) => {
  const base = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border flex-shrink-0';
  if (status === 'live') {
    return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-300`;
  }
  if (status === 'completed') {
    return `${base} bg-elevated border-line text-zinc-400`;
  }
  return `${base} bg-gold/15 border-gold/25 text-blue-300`;
};

const statusDotClass = (status) => {
  if (status === 'live') return 'w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse';
  if (status === 'completed') return 'w-1.5 h-1.5 rounded-full bg-zinc-400';
  return 'w-1.5 h-1.5 rounded-full bg-gold';
};

const organizerDisplayName = (tournament) =>
  tournament?.organizer?.organization?.name || tournament?.organizer?.name || 'TournaX Organizer';

const organizerInitials = (tournament) => {
  const name = organizerDisplayName(tournament).trim();
  const words = name.split(/\s+/);
  if (words.length > 1) {
    return (words[0][0] + words[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
};

const formatTournamentType = (type) => {
  if (!type) return 'Competitive Circuit';
  return String(type).replace(/_/g, ' ');
};

const formatShortDate = (isoDate) => {
  if (!isoDate) return 'TBA';
  const date = new Date(isoDate);
  if (Number.isNaN(date.getTime())) return 'TBA';
  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};

const slotFillPercent = (tournament) => {
  if (!tournament?.max_teams) return 0;
  return Math.min(100, Math.round(((tournament.registered_teams_count || 0) / tournament.max_teams) * 100));
};
</script>

