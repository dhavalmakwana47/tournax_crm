<template>
  <Head :title="`${series.name} — ${series.game?.name || 'Esports'} Daily Scrims & Standings | TournaX`" />

  <PublicLayout>
    <div :class="['bg-canvas text-zinc-100 min-h-full overflow-x-clip', showMobileRegisterBar ? 'pb-24 sm:pb-0' : '']">
      <!-- Top Hero Header -->
      <section class="relative overflow-hidden border-b border-line bg-surface/40">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
          <img
            :src="getScrimBgUrl(series.id)"
            alt=""
            class="w-full h-full object-cover object-center opacity-20"
          />
          <div class="absolute inset-0 bg-gradient-to-b from-canvas/75 via-surface/85 to-canvas"></div>
        </div>
        <div class="relative max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-10 space-y-5 sm:space-y-6 min-w-0">
          <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3">
            <Link
              href="/tournaments?type=scrims"
              class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-medium text-zinc-300 transition-colors"
            >
              <i class="bi bi-arrow-left"></i>
              <span>Back to Scrims</span>
            </Link>

            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/35 text-[11px] font-semibold text-emerald-300">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                <span>Active Scrim</span>
              </span>
              <span v-if="series.game?.name" class="px-2.5 py-1 rounded-lg bg-elevated border border-line text-[11px] font-semibold text-zinc-200">
                {{ series.game.name }}
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-canvas border border-line text-[11px] font-mono uppercase text-zinc-300">
                {{ series.mode }}
              </span>
              <button
                type="button"
                @click="shareScrim"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface hover:bg-elevated border border-line text-[11px] font-semibold text-zinc-200 transition-colors cursor-pointer"
                :title="shareCopied ? 'Link copied!' : 'Share scrim link'"
              >
                <i :class="['bi', shareCopied ? 'bi-check2 text-emerald-400' : 'bi-share']"></i>
                <span>{{ shareCopied ? 'Copied' : 'Share' }}</span>
              </button>
            </div>
          </div>

          <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5 sm:gap-6">
            <div class="space-y-2.5 sm:space-y-3 max-w-3xl min-w-0">
              <h1 class="text-xl sm:text-3xl lg:text-4xl font-bold text-zinc-100 tracking-tight break-words">
                {{ series.name }}
              </h1>
              <p class="text-xs sm:text-base text-zinc-400 leading-relaxed whitespace-pre-line break-words [overflow-wrap:anywhere]">
                {{ descriptionPreview }}
              </p>
            </div>

            <div :class="['flex flex-wrap items-center gap-3 w-full lg:w-auto flex-shrink-0', showMobileRegisterBar ? 'hidden sm:flex' : '']">
              <Link
                v-if="isPlayerUser"
                :href="series.register_url"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-3 tx-gold-btn text-xs sm:text-sm font-semibold rounded-xl transition-colors"
              >
                <i class="bi bi-calendar2-check"></i>
                <span>Register / Book Lobby</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
              <Link
                v-else-if="!authUser"
                :href="`/portal/login?role=player&redirect=${encodeURIComponent(series.register_url)}`"
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-3 tx-gold-btn text-xs sm:text-sm font-semibold rounded-xl transition-colors"
              >
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Sign in as Player to Book</span>
              </Link>
              <span
                v-else
                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
              >
                <i class="bi bi-shield-lock"></i>
                <span>Players Only</span>
              </span>

              <WhatsAppChatButton
                v-if="series.whatsapp_number"
                :whatsapp-number="series.whatsapp_number"
                event-type="scrim"
                :event-name="series.name"
                :page-path="series.detail_url || `/scrims/${series.slug}`"
                variant="hero"
              />
            </div>
          </div>

          <!-- Key Telemetry Strip -->
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3 pt-2">
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Lobby Capacity</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ series.max_teams_per_slot }} Teams / Lobby
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Squad Size</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ series.max_players_per_team }} Players
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Matches / Lobby</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ series.matches_per_session }} Matches
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Booking Mode</p>
              <p class="text-xs sm:text-sm font-bold text-zinc-100 mt-1 truncate">
                {{ series.auto_confirm_bookings ? 'Instant Auto-Confirm' : 'Manual Approval' }}
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Confirmed Today</p>
              <p class="text-xs sm:text-sm font-mono font-bold text-zinc-100 mt-1 truncate">
                {{ totalParticipantsCount }} Squads
              </p>
            </div>
            <div class="p-3 sm:p-3.5 rounded-xl bg-surface border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Point System</p>
              <p class="text-xs sm:text-sm font-semibold text-zinc-100 mt-1 truncate">
                {{ series.point_system?.name || 'Standard' }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Unified Tabbed Content + Organiser Sidebar -->
      <section class="max-w-7xl mx-auto px-3.5 sm:px-6 py-6 sm:py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
          <div class="lg:col-span-8 min-w-0 space-y-5">
            <!-- Sticky Unified Segmented Tab Bar with Scroll Fade Cue -->
            <div class="sticky top-16 z-30 -mx-1 px-1 py-1 bg-canvas/85 backdrop-blur-md scroll-mt-20">
              <div class="relative">
                <div id="scrim-tabs-bar" class="bg-[#141720] border border-white/[0.08] rounded-2xl p-1 sm:p-1.5 flex items-center gap-1 sm:gap-1.5 overflow-x-auto no-scrollbar sm:flex-wrap shadow-lg shadow-black/25 pr-8 sm:pr-1.5">
                  <button
                    type="button"
                    @click="switchPublicTab('format')"
                    :class="tabButtonClass('format')"
                  >
                    <i class="bi bi-diagram-3"></i>
                    <span>Format</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'format' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ sessions.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('standings')"
                    :class="tabButtonClass('standings')"
                  >
                    <i class="bi bi-trophy"></i>
                    <span>Standings</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'standings' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ cumulativeRows.length }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('participants')"
                    :class="tabButtonClass('participants')"
                  >
                    <i class="bi bi-people"></i>
                    <span>Teams</span>
                    <span
                      :class="[
                        'px-1.5 py-0.5 rounded-md text-[10px] font-mono',
                        activeTab === 'participants' ? 'bg-white/20 text-white' : 'bg-[#1c202c] text-zinc-400',
                      ]"
                    >
                      {{ totalParticipantsCount }}
                    </span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('polls')"
                    :class="tabButtonClass('polls')"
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
                    :class="tabButtonClass('rules')"
                  >
                    <i class="bi bi-shield-check"></i>
                    <span>Rules</span>
                  </button>

                  <button
                    type="button"
                    @click="switchPublicTab('organiser')"
                    :class="tabButtonClass('organiser')"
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

            <!-- Live Poll Spotlight Banner -->
            <div
              v-if="activePollsCount > 0 && activeTab !== 'polls'"
              class="bg-surface border border-gold/40 rounded-2xl p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="flex items-start sm:items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gold/15 border border-gold/35 text-gold-light flex items-center justify-center shrink-0">
                  <i class="bi bi-check2-square text-base"></i>
                </div>
                <div class="min-w-0">
                  <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    <span>Live Community Polls ({{ activePollsCount }})</span>
                  </div>
                  <p class="text-xs sm:text-sm font-semibold text-zinc-100 truncate mt-0.5">
                    {{ firstActivePoll?.title || 'Vote in live community scrim polls!' }}
                  </p>
                </div>
              </div>
              <button
                type="button"
                @click="switchPublicTab('polls')"
                class="px-3.5 py-2 rounded-xl tx-gold-btn text-xs font-bold whitespace-nowrap cursor-pointer self-start sm:self-auto"
              >
                Open Polls &rarr;
              </button>
            </div>

            <!-- TAB 1: FORMAT & SCHEDULE -->
            <div v-if="activeTab === 'format'" class="space-y-4">
              <div
                v-if="series.description"
                class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-2"
              >
                <h2 class="text-sm font-extrabold text-white flex items-center gap-2">
                  <i class="bi bi-info-circle text-gold-light"></i>
                  <span>About This Scrim Series</span>
                </h2>
                <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed whitespace-pre-wrap break-words">
                  {{ series.description }}
                </p>
              </div>

              <div class="bg-surface border border-line rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
                <ScrimDateNav :date="filters.date" label="Lobby date" @change="changeDate" />
                <span class="text-xs text-zinc-400">{{ sessions.length }} lobby(ies) on {{ filters.date }}</span>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
                  <h2 class="text-sm font-extrabold text-white">Recurring Schedule</h2>
                  <div class="text-xs text-zinc-400 space-y-2">
                    <p>Active Days: <span class="text-zinc-200 font-semibold uppercase">{{ (series.days_of_week || []).join(', ') || 'All days' }}</span></p>
                    <p>Series Window: <span class="text-zinc-200 font-semibold">{{ series.start_date || 'Ongoing' }} → {{ series.end_date || 'Open' }}</span></p>
                    <div class="pt-2 space-y-1.5">
                      <div
                        v-for="slot in series.slots || []"
                        :key="slot.id"
                        class="rounded-xl bg-canvas border border-line px-3 py-2 text-zinc-300 flex items-center justify-between gap-2"
                      >
                        <span class="font-semibold">{{ slot.label }}</span>
                        <span class="text-[11px] font-mono text-zinc-400">{{ slot.start_time }}–{{ slot.end_time }} · cap {{ slot.capacity }}</span>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
                  <h2 class="text-sm font-extrabold text-white">Daily Lobbies</h2>
                  <div v-if="sessions.length === 0" class="text-xs text-zinc-500 py-6 text-center">
                    No lobbies scheduled on {{ filters.date }}. Pick another date above.
                  </div>
                  <div
                    v-for="session in sessions"
                    :key="session.id"
                    class="rounded-xl bg-canvas border border-line px-3.5 py-3 space-y-2"
                  >
                    <div class="flex items-center justify-between gap-3">
                      <div class="min-w-0">
                        <p class="text-xs font-bold text-zinc-100">{{ session.slot_label }}</p>
                        <p class="text-[10px] text-zinc-500 mt-0.5">
                          {{ session.starts_at }}–{{ session.ends_at }}
                          · {{ session.confirmed_count }}/{{ session.capacity }} confirmed
                          · {{ session.status }}
                        </p>
                      </div>
                      <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                        <button
                          v-if="session.has_standings"
                          type="button"
                          @click="switchPublicTab('standings')"
                          class="px-2.5 py-1.5 rounded-lg border border-line bg-elevated hover:border-zinc-500 text-zinc-200 text-[11px] font-bold cursor-pointer"
                        >
                          Standings
                        </button>
                        <Link
                          v-if="session.bookable && isPlayerUser"
                          :href="`${series.register_url}?date=${filters.date}&session_id=${session.id}`"
                          class="px-3 py-1.5 rounded-lg tx-gold-btn text-[11px] font-bold"
                        >
                          Book
                        </Link>
                        <Link
                          v-else-if="session.bookable && !authUser"
                          :href="`/portal/login?role=player&redirect=${encodeURIComponent(`${series.register_url}?date=${filters.date}&session_id=${session.id}`)}`"
                          class="px-3 py-1.5 rounded-lg tx-gold-btn text-[11px] font-bold"
                        >
                          Sign in to Book
                        </Link>
                        <span
                          v-else-if="session.bookable"
                          class="px-2.5 py-1 rounded-lg border border-line text-[10px] font-bold uppercase text-zinc-500"
                        >
                          Players Only
                        </span>
                        <span
                          v-else
                          class="px-2.5 py-1 rounded-lg border border-line text-[10px] font-bold uppercase text-zinc-500"
                        >
                          {{ session.status }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 2: STANDINGS (CUMULATIVE SERIES + PER-SLOT) -->
            <div v-else-if="activeTab === 'standings'" class="space-y-4">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-canvas border border-line self-start">
                  <button
                    type="button"
                    @click="standingsMode = 'series'"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer',
                      standingsMode === 'series' ? 'tx-gold-btn font-bold' : 'text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    <i class="bi bi-trophy mr-1"></i>
                    Cumulative Series ({{ cumulativeRows.length }})
                  </button>
                  <button
                    type="button"
                    @click="standingsMode = 'slots'"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer',
                      standingsMode === 'slots' ? 'tx-gold-btn font-bold' : 'text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    <i class="bi bi-grid-3x3-gap mr-1"></i>
                    Lobby Leaderboard ({{ sessions.length }})
                  </button>
                </div>

                <div v-if="standingsMode === 'series'" class="flex flex-wrap items-center gap-1.5">
                  <button
                    v-for="opt in periodOptions"
                    :key="opt.id"
                    type="button"
                    @click="changeStandingsPeriod(opt.id)"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer',
                      activePeriod === opt.id
                        ? 'bg-gold/15 border-gold text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    {{ opt.label }}
                  </button>
                </div>
                <ScrimDateNav v-else :date="filters.date" label="Lobby date" @change="changeDate" />
              </div>

              <!-- Series-Wide Cumulative Table -->
              <div v-if="standingsMode === 'series'" class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                  <div>
                    <h2 class="text-sm sm:text-base font-bold text-white">Cumulative Series Standings</h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                      Combined points across all scored scrim lobbies
                      <template v-if="seriesStandings.from_date && seriesStandings.to_date">
                        ({{ seriesStandings.from_date }} → {{ seriesStandings.to_date }})
                      </template>
                    </p>
                  </div>
                  <button
                    v-if="cumulativeRows.length > 0"
                    type="button"
                    @click="openSeriesPoster"
                    class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl tx-gold-btn text-xs font-bold cursor-pointer shrink-0"
                  >
                    <i class="bi bi-image"></i>
                    <span>Download Poster</span>
                  </button>
                </div>

                <div v-if="cumulativeRows.length === 0" class="rounded-xl bg-canvas border border-line py-8 text-center text-xs text-zinc-500">
                  No cumulative match results recorded in this window yet.
                </div>

                <div v-else class="overflow-x-auto">
                  <table class="w-full text-left border-collapse text-xs">
                    <thead>
                      <tr class="border-b border-line text-[10px] uppercase tracking-wider text-zinc-500">
                        <th class="py-2.5 px-2.5">#</th>
                        <th class="py-2.5 px-2.5">Squad</th>
                        <th class="py-2.5 px-2.5 text-right">Lobbies</th>
                        <th class="py-2.5 px-2.5 text-right">Matches</th>
                        <th class="py-2.5 px-2.5 text-right">WWCD</th>
                        <th class="py-2.5 px-2.5 text-right">Kills</th>
                        <th class="py-2.5 px-2.5 text-right">Place Pts</th>
                        <th class="py-2.5 px-2.5 text-right">Kill Pts</th>
                        <th class="py-2.5 px-2.5 text-right text-zinc-200">Total Pts</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                      <tr v-for="row in cumulativeRows" :key="row.team_id" class="hover:bg-elevated/40">
                        <td class="py-2.5 px-2.5 font-mono font-black text-zinc-400">#{{ row.rank }}</td>
                        <td class="py-2.5 px-2.5">
                          <div class="flex items-center gap-2">
                            <span class="font-bold text-zinc-100">{{ row.team_name }}</span>
                            <span v-if="row.short_name" class="px-1.5 py-0.5 rounded bg-canvas border border-line text-[10px] font-mono text-zinc-400">
                              {{ row.short_name }}
                            </span>
                          </div>
                        </td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.sessions_played }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.matches }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono font-bold text-amber-300">{{ row.wins }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-zinc-300">{{ row.kills }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.placement_points }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-zinc-400">{{ row.kill_points }}</td>
                        <td class="py-2.5 px-2.5 text-right font-mono font-black text-white">{{ row.points }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Per-Lobby Standings -->
              <template v-else>
                <div v-if="sessions.length === 0" class="bg-surface border border-line rounded-2xl p-6 text-center text-xs text-zinc-400">
                  No lobbies found for {{ filters.date }}.
                </div>

                <div
                  v-for="session in sessions"
                  :key="session.id"
                  class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3"
                >
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                      <h3 class="text-sm font-extrabold text-white">{{ session.slot_label }}</h3>
                      <p class="text-[11px] text-zinc-500 mt-0.5">
                        {{ session.starts_at }}–{{ session.ends_at }} · {{ session.status }}
                      </p>
                    </div>
                    <div v-if="session.has_standings" class="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        @click="openLobbyPoster(session)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg tx-gold-btn text-[11px] font-bold cursor-pointer"
                      >
                        <i class="bi bi-image"></i>
                        <span>Download Poster</span>
                      </button>
                      <Link
                        :href="session.leaderboard_url"
                        class="px-3 py-1.5 rounded-lg border border-line bg-canvas hover:border-zinc-500 text-zinc-200 text-[11px] font-bold"
                      >
                        Shareable Table &rarr;
                      </Link>
                    </div>
                  </div>

                  <div v-if="!(session.standings?.length)" class="rounded-xl bg-canvas border border-line px-4 py-6 text-center text-xs text-zinc-500">
                    Standings appear once results are recorded for this lobby.
                  </div>

                  <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                      <thead>
                        <tr class="border-b border-line text-[10px] uppercase tracking-wider text-zinc-500">
                          <th class="py-2 px-2.5">#</th>
                          <th class="py-2 px-2.5">Squad</th>
                          <th class="py-2 px-2.5 text-right">Matches</th>
                          <th class="py-2 px-2.5 text-right">WWCD</th>
                          <th class="py-2 px-2.5 text-right">Kills</th>
                          <th class="py-2 px-2.5 text-right text-zinc-200">Points</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-line/60">
                        <tr v-for="row in session.standings" :key="row.rank + '-' + row.team_id">
                          <td class="py-2 px-2.5 font-mono font-bold text-zinc-400">#{{ row.rank }}</td>
                          <td class="py-2 px-2.5 font-bold text-zinc-100">{{ row.team_name }}</td>
                          <td class="py-2 px-2.5 text-right font-mono text-zinc-400">{{ row.matches }}</td>
                          <td class="py-2 px-2.5 text-right font-mono text-amber-300">{{ row.wins }}</td>
                          <td class="py-2 px-2.5 text-right font-mono text-zinc-300">{{ row.kills }}</td>
                          <td class="py-2 px-2.5 text-right font-mono font-black text-white">{{ row.points }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </template>
            </div>

            <!-- TAB 3: PARTICIPANTS -->
            <div v-else-if="activeTab === 'participants'" class="space-y-4">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <ScrimDateNav :date="filters.date" label="Lobby date" @change="changeDate" />
                  <input
                    v-model="participantSearch"
                    type="search"
                    placeholder="Search squad or player..."
                    class="w-full sm:w-64 bg-canvas border border-line focus:border-gold focus:outline-none rounded-xl px-3 py-2 text-xs text-zinc-100"
                  />
                </div>

                <div v-if="sessions.length > 0" class="flex flex-wrap gap-1.5 pt-2 border-t border-line">
                  <button
                    type="button"
                    @click="selectedParticipantSlot = 'all'"
                    :class="[
                      'px-3 py-1 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer',
                      selectedParticipantSlot === 'all'
                        ? 'bg-gold/15 border-gold text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    All Lobbies ({{ totalParticipantsCount }})
                  </button>
                  <button
                    v-for="s in sessions"
                    :key="s.id"
                    type="button"
                    @click="selectedParticipantSlot = String(s.id)"
                    :class="[
                      'px-3 py-1 rounded-lg text-[11px] font-bold border transition-colors cursor-pointer',
                      selectedParticipantSlot === String(s.id)
                        ? 'bg-gold/15 border-gold text-zinc-100'
                        : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                    ]"
                  >
                    {{ s.slot_label }} ({{ (s.participants || []).length }})
                  </button>
                </div>
              </div>

              <div v-if="filteredParticipants.length === 0" class="bg-surface border border-line rounded-2xl p-8 text-center text-xs text-zinc-400">
                No confirmed squads match your filter for {{ filters.date }}.
              </div>

              <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div
                  v-for="team in filteredParticipants"
                  :key="`${team.sessionId}-${team.booking_id}`"
                  class="bg-surface border border-line rounded-2xl p-4 space-y-3"
                >
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="flex items-center gap-2">
                        <span v-if="team.slot_number" class="px-1.5 py-0.5 rounded bg-elevated border border-line text-[10px] font-mono text-gold-light">
                          #{{ team.slot_number }}
                        </span>
                        <h3 class="text-sm font-bold text-zinc-100 truncate">{{ team.name }}</h3>
                      </div>
                      <p class="text-[11px] text-zinc-500 mt-0.5">
                        {{ team.slotLabel }}
                        <span v-if="team.short_name"> · {{ team.short_name }}</span>
                      </p>
                    </div>
                  </div>

                  <div v-if="team.players?.length" class="flex flex-wrap gap-1.5">
                    <span
                      v-for="p in team.players"
                      :key="p.id"
                      class="px-2 py-1 rounded-lg bg-canvas border border-line text-[11px] text-zinc-300"
                    >
                      {{ p.name }}
                      <span v-if="p.role" class="text-[9px] uppercase text-zinc-500 ml-1">{{ p.role }}</span>
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 4: COMMUNITY POLLS -->
            <div v-else-if="activeTab === 'polls'" class="space-y-4">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div>
                    <h2 class="text-sm sm:text-base font-bold text-zinc-100 flex items-center gap-2">
                      <i class="bi bi-check2-square text-gold-light"></i>
                      <span>Community Polls</span>
                    </h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                      Vote in live scrim predictions, MVP polls, or view closed results.
                    </p>
                  </div>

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
                      <span class="px-1.5 rounded bg-elevated text-[10px] font-mono text-zinc-200">{{ activePollsCount }}</span>
                    </button>
                    <button
                      type="button"
                      @click="pollStatusTab = 'closed'"
                      :class="[
                        'px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5',
                        pollStatusTab === 'closed'
                          ? 'bg-gold/15 border border-gold text-zinc-100'
                          : 'border border-transparent text-zinc-400 hover:text-zinc-200'
                      ]"
                    >
                      <i class="bi bi-lock text-[11px]"></i>
                      <span>Closed</span>
                      <span class="px-1.5 rounded bg-elevated text-[10px] font-mono text-zinc-300">{{ closedPollsCount }}</span>
                    </button>
                  </div>
                </div>
              </div>

              <div v-if="voteError" class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-xs flex items-center gap-2">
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
                      <h3 class="text-sm sm:text-base font-bold text-zinc-100">{{ poll.title }}</h3>
                      <p v-if="poll.description" class="text-xs text-zinc-400">{{ poll.description }}</p>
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
                          ? 'bg-gold/15 border-gold text-white'
                          : poll.can_vote
                            ? 'bg-canvas border-line hover:border-gold text-zinc-200 cursor-pointer'
                            : 'bg-canvas border-line text-zinc-300 cursor-default'
                      ]"
                    >
                      <div
                        class="absolute inset-y-0 left-0 bg-gold/15 transition-all duration-300"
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
                                isOptionSelected(poll.id, option.id) ? 'bi-check-square-fill text-gold-light' : 'bi-square text-zinc-500'
                              ]"
                            ></i>
                            <i
                              v-else
                              :class="[
                                'bi shrink-0',
                                isOptionSelected(poll.id, option.id) ? 'bi-record-circle-fill text-gold-light' : 'bi-circle text-zinc-500'
                              ]"
                            ></i>
                          </template>
                          <span class="truncate">{{ option.label }}</span>
                        </span>
                        <span class="font-mono text-xs text-zinc-300 shrink-0">
                          {{ option.percentage }}% ({{ option.votes_count }})
                        </span>
                      </div>
                    </button>
                  </div>

                  <div v-if="poll.can_vote" class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-line">
                    <span class="text-[11px] text-zinc-400">
                      {{
                        getSelectedOptions(poll.id).length > 0
                          ? `${getSelectedOptions(poll.id).length} option(s) selected`
                          : 'Select your choice, then click Submit Vote'
                      }}
                    </span>
                    <button
                      type="button"
                      :disabled="getSelectedOptions(poll.id).length === 0 || votingPollId === poll.id"
                      @click="submitVote(poll)"
                      class="inline-flex items-center gap-2 px-4 py-2 rounded-xl tx-gold-btn disabled:cursor-not-allowed text-xs font-semibold transition-colors cursor-pointer"
                    >
                      <span
                        v-if="votingPollId === poll.id"
                        class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"
                      ></span>
                      <i v-else class="bi bi-check2-circle"></i>
                      <span>{{ votingPollId === poll.id ? 'Submitting...' : 'Submit Vote' }}</span>
                    </button>
                  </div>

                  <div v-if="poll.cannot_vote_reason" class="text-[11px] text-zinc-400 pt-1">
                    <i class="bi bi-info-circle mr-1"></i>
                    {{ poll.cannot_vote_reason }}
                  </div>
                </div>
              </div>

              <div v-else class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2">
                <i class="bi bi-check2-square text-2xl text-zinc-500"></i>
                <h3 class="text-sm font-bold text-zinc-100">
                  {{ pollStatusTab === 'live' ? 'No Live Polls Right Now' : 'No Closed Polls' }}
                </h3>
                <p class="text-xs text-zinc-400">
                  {{ pollStatusTab === 'live' ? 'Check the Closed tab for completed polls.' : 'No closed polls on this scrim series yet.' }}
                </p>
              </div>
            </div>

            <!-- TAB 5: RULES & SETTINGS -->
            <div v-else-if="activeTab === 'rules'" class="space-y-4">
              <div class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4">
                <h2 class="text-sm sm:text-base font-bold text-white">Scrim Rules &amp; Configuration</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                  <div class="rounded-xl bg-canvas border border-line p-3.5 space-y-1">
                    <p class="text-zinc-500 uppercase text-[10px]">Format &amp; Roster</p>
                    <p class="text-zinc-200 font-semibold">{{ series.mode }} · {{ series.max_players_per_team }} players max / team</p>
                    <p class="text-zinc-400">{{ series.matches_per_session }} match(es) per lobby · {{ series.max_teams_per_slot }} teams max</p>
                  </div>
                  <div class="rounded-xl bg-canvas border border-line p-3.5 space-y-1">
                    <p class="text-zinc-500 uppercase text-[10px]">Booking Policy</p>
                    <p class="text-zinc-200 font-semibold">{{ series.auto_confirm_bookings ? 'Instant Auto-Confirmation' : 'Organizer Review Required' }}</p>
                    <p class="text-zinc-400">
                      Opens {{ series.booking_opens_hours_before || 24 }}h before · Closes {{ series.booking_closes_minutes_before || 15 }}m prior
                    </p>
                  </div>
                </div>

                <div v-if="series.point_system" class="rounded-xl bg-canvas border border-line p-4 space-y-3">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-zinc-100">
                      Scoring System: {{ series.point_system.name }}
                    </h3>
                    <span class="px-2.5 py-1 rounded-lg bg-gold/15 border border-gold/35 text-[11px] font-mono text-zinc-100">
                      {{ series.point_system.kill_point }} pt / Finish
                    </span>
                  </div>
                  <div v-if="series.point_system.rules?.length" class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                    <div
                      v-for="rule in series.point_system.rules"
                      :key="rule.placement"
                      class="rounded-lg bg-surface border border-line px-2.5 py-1.5 text-center text-xs"
                    >
                      <span class="text-zinc-500 font-mono">#{{ rule.placement }}</span>
                      <span class="ml-1.5 font-bold text-zinc-100">{{ rule.placement_points }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- TAB 6: ORGANISER -->
            <div v-else-if="activeTab === 'organiser'" class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4">
              <div class="flex items-center gap-3.5">
                <div class="w-14 h-14 rounded-2xl bg-elevated border border-line flex items-center justify-center overflow-hidden shrink-0">
                  <img
                    v-if="series.organizer?.organization?.logo_url"
                    :src="series.organizer.organization.logo_url"
                    :alt="organizerName"
                    class="w-full h-full object-cover"
                  />
                  <span v-else class="text-base font-bold text-blue-300 uppercase">
                    {{ organizerInitials }}
                  </span>
                </div>
                <div class="min-w-0">
                  <h2 class="text-base sm:text-lg font-bold text-white truncate">{{ organizerName }}</h2>
                  <p class="text-xs text-zinc-400">Managed by {{ series.organizer?.name || 'TournaX Host' }}</p>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <WhatsAppChatButton
                  v-if="series.whatsapp_number"
                  :whatsapp-number="series.whatsapp_number"
                  event-type="scrim"
                  :event-name="series.name"
                  :page-path="series.detail_url || `/scrims/${series.slug}`"
                  variant="default"
                />
                <a
                  v-if="series.organizer?.organization?.contact_email"
                  :href="`mailto:${series.organizer.organization.contact_email}`"
                  class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-canvas border border-line text-xs text-zinc-200 hover:bg-elevated"
                >
                  <i class="bi bi-envelope text-gold-light"></i>
                  <span>{{ series.organizer.organization.contact_email }}</span>
                </a>
              </div>

              <RichTextContent
                :content="series.organizer?.organization?.description"
                empty-text="Official scrim organizer hosting daily custom lobbies on TournaX."
              />

              <div v-if="organizerLinks.length > 0" class="pt-3 border-t border-line flex flex-wrap gap-2">
                <a
                  v-for="(link, idx) in organizerLinks"
                  :key="idx"
                  :href="link.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-canvas hover:bg-elevated border border-line text-xs font-semibold text-zinc-200"
                >
                  <i class="bi bi-link-45deg text-gold-light"></i>
                  <span>{{ link.title || link.url }}</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Right Sidebar: Hosted By Organisation -->
          <aside class="lg:col-span-4 min-w-0 space-y-4">
            <div class="bg-[#171a23] border border-white/[0.08] rounded-2xl p-4 sm:p-5 shadow-lg shadow-black/20 space-y-4 min-w-0">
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
                    v-if="series.organizer?.organization?.logo_url"
                    :src="series.organizer.organization.logo_url"
                    :alt="organizerName"
                    class="w-full h-full object-cover"
                  />
                  <span v-else class="text-sm font-bold text-blue-300 uppercase">
                    {{ organizerInitials }}
                  </span>
                </div>
                <div class="min-w-0 flex-1">
                  <h3 class="text-sm font-bold text-zinc-100 truncate">{{ organizerName }}</h3>
                  <p class="text-xs text-zinc-400 truncate">Managed by {{ series.organizer?.name || 'TournaX Host' }}</p>
                </div>
              </div>

              <WhatsAppChatButton
                v-if="series.whatsapp_number"
                :whatsapp-number="series.whatsapp_number"
                event-type="scrim"
                :event-name="series.name"
                :page-path="series.detail_url || `/scrims/${series.slug}`"
                variant="block"
              />

              <a
                v-if="series.organizer?.organization?.contact_email"
                :href="`mailto:${series.organizer.organization.contact_email}`"
                class="flex items-center gap-2 px-3 py-2 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.06] text-xs text-zinc-200 transition-colors min-w-0"
              >
                <i class="bi bi-envelope text-blue-400 flex-shrink-0"></i>
                <span class="truncate">{{ series.organizer.organization.contact_email }}</span>
              </a>

              <div class="rounded-xl bg-[#12151e] border border-white/[0.06] overflow-hidden">
                <div class="p-3.5 max-h-48 overflow-hidden">
                  <RichTextContent
                    :content="series.organizer?.organization?.description"
                    compact
                    empty-text="Official scrim organizer on TournaX."
                  />
                </div>
                <div class="px-3.5 py-2.5 bg-[#171a23]/80 border-t border-white/[0.06]">
                  <button
                    type="button"
                    @click="switchPublicTab('organiser')"
                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-blue-400 hover:text-blue-300 cursor-pointer"
                  >
                    <span>Read Full Organiser Info</span>
                    <i class="bi bi-arrow-right text-[10px]"></i>
                  </button>
                </div>
              </div>

              <div v-if="organizerLinks.length > 0" class="flex flex-wrap gap-1.5">
                <a
                  v-for="(link, idx) in organizerLinks"
                  :key="idx"
                  :href="link.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="px-2.5 py-1.5 rounded-xl bg-[#12151e] hover:bg-white/[0.05] border border-white/[0.06] text-[11px] text-zinc-200 transition-colors"
                >
                  {{ link.title || 'Link' }}
                </a>
              </div>
            </div>
          </aside>
        </div>
      </section>
    </div>

    <!-- Floating Mobile Book Lobby Bar -->
    <div
      v-if="showMobileRegisterBar"
      class="sm:hidden fixed inset-x-0 bottom-0 z-40 px-3 pt-2.5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] bg-[#0f1117]/92 backdrop-blur-md border-t border-white/[0.08] shadow-[0_-10px_30px_rgba(0,0,0,0.5)]"
    >
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-400">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Daily Scrims Open</span>
          </div>
          <p class="text-[11px] font-mono text-zinc-300 truncate mt-0.5">
            {{ series.max_teams_per_slot }} Teams / Lobby · {{ totalParticipantsCount }} Joined
          </p>
        </div>

        <Link
          v-if="isPlayerUser"
          :href="series.register_url"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl tx-gold-btn active:scale-[0.98] text-xs font-bold shadow-lg shadow-gold/20 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-calendar2-check"></i>
          <span>Book Lobby</span>
          <i class="bi bi-arrow-right"></i>
        </Link>
        <Link
          v-else
          :href="`/portal/login?role=player&redirect=${encodeURIComponent(series.register_url)}`"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl tx-gold-btn active:scale-[0.98] text-xs font-bold shadow-lg shadow-gold/20 transition-all shrink-0 whitespace-nowrap"
        >
          <i class="bi bi-box-arrow-in-right"></i>
          <span>Sign in to Book</span>
        </Link>
      </div>
    </div>
    <TemplatePosterModal
      :show="showPosterModal"
      endpoint="/poster-templates"
      category-type="leaderboard"
      :rows="posterRows"
      :default-organizer-name="organizerName"
      :default-tournament-name="series.name || 'Scrim Standings'"
      :default-group-name="posterGroupLabel"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import axios from 'axios';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import RichTextContent from '@/Components/Common/RichTextContent.vue';
import { getScrimBgUrl } from '@/Composables/useTournamentArtwork';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  seriesStandings: {
    type: Object,
    default: () => ({ period: 'all', from_date: null, to_date: null, rows: [] }),
  },
  polls: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ date: '', standings_period: 'all' }) },
  initialTab: { type: String, default: 'format' },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isPlayerUser = computed(() => Boolean(authUser.value?.roles?.includes('Player')));
const showMobileRegisterBar = computed(() =>
  Boolean(props.series?.register_url && (isPlayerUser.value || !authUser.value)),
);
const shareCopied = ref(false);

async function shareScrim() {
  if (typeof window === 'undefined') return;
  const shareUrl = window.location.href;
  const shareTitle = props.series?.name || 'TournaX Scrims';
  if (navigator.share) {
    try {
      await navigator.share({ title: shareTitle, url: shareUrl });
      return;
    } catch {
      // Fallback to clipboard copy
    }
  }
  try {
    await navigator.clipboard.writeText(shareUrl);
    shareCopied.value = true;
    setTimeout(() => {
      shareCopied.value = false;
    }, 2000);
  } catch {
    // Ignore clipboard error
  }
}

const validTabs = ['format', 'standings', 'participants', 'polls', 'rules', 'organiser'];
const activeTab = ref(validTabs.includes(props.initialTab) ? props.initialTab : 'format');

function switchPublicTab(tab) {
  activeTab.value = tab;
  if (typeof window !== 'undefined') {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url.toString());
  }
}

function tabButtonClass(tabId) {
  return [
    'inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-semibold transition-all cursor-pointer whitespace-nowrap flex-shrink-0',
    activeTab.value === tabId
      ? 'tx-gold-btn shadow-md shadow-gold/20'
      : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.05]',
  ];
}

const organizerName = computed(() =>
  props.series?.organizer?.organization?.name || props.series?.organizer?.name || 'TournaX Organizer',
);
const organizerInitials = computed(() => organizerName.value.slice(0, 2).toUpperCase());
const organizerLinks = computed(() => props.series?.organizer?.organization?.links || []);

const descriptionPreview = computed(() => {
  const raw = String(props.series?.description || '').trim();
  if (!raw) {
    return 'Daily scrim lobbies — book your squad into an open lobby and compete for instant standings.';
  }
  return raw.length > 220 ? `${raw.slice(0, 220).trim()}…` : raw;
});

// Standings state
const standingsMode = ref('series');
const periodOptions = [
  { id: 'all', label: 'All Time' },
  { id: '7d', label: 'Last 7 Days' },
  { id: '30d', label: 'Last 30 Days' },
];
const activePeriod = computed(() => props.seriesStandings?.period || 'all');
const cumulativeRows = computed(() => props.seriesStandings?.rows || []);
const showPosterModal = ref(false);
const posterSession = ref(null);

const posterRows = computed(() => {
  const source = posterSession.value
    ? (posterSession.value.standings || [])
    : cumulativeRows.value;

  return source.map((r, idx) => ({
    rank: r.rank ?? idx + 1,
    team_name: r.team_name || r.team?.name || '',
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    kill_points: r.kill_points ?? r.kills ?? 0,
    points: r.points ?? 0,
  }));
});

const posterGroupLabel = computed(() => {
  if (posterSession.value) {
    return posterSession.value.slot_label || 'Lobby Standings';
  }
  const opt = periodOptions.find((o) => o.id === activePeriod.value);
  return opt ? `Series - ${opt.label}` : 'Overall Standings';
});

const posterFilenamePrefix = computed(() =>
  `${props.series?.slug || props.series?.name || 'scrim'}-${posterGroupLabel.value}-standings`,
);

function openSeriesPoster() {
  posterSession.value = null;
  showPosterModal.value = true;
}

function openLobbyPoster(session) {
  posterSession.value = session;
  showPosterModal.value = true;
}

function changeDate(date) {
  router.get(`/scrims/${props.series.slug}`, {
    date,
    tab: activeTab.value,
    standings_period: activePeriod.value,
  }, { preserveState: true, preserveScroll: true, replace: true });
}

function changeStandingsPeriod(period) {
  router.get(`/scrims/${props.series.slug}`, {
    date: props.filters?.date || undefined,
    tab: 'standings',
    standings_period: period,
  }, { preserveState: true, preserveScroll: true, replace: true });
}

// Participants state
const selectedParticipantSlot = ref('all');
const participantSearch = ref('');

const flattenedParticipants = computed(() => {
  const rows = [];
  (props.sessions || []).forEach((s) => {
    (s.participants || []).forEach((p) => {
      rows.push({ ...p, sessionId: String(s.id), slotLabel: s.slot_label });
    });
  });
  return rows;
});

const totalParticipantsCount = computed(() => flattenedParticipants.value.length);

const filteredParticipants = computed(() => {
  const q = participantSearch.value.trim().toLowerCase();
  return flattenedParticipants.value.filter((team) => {
    if (selectedParticipantSlot.value !== 'all' && team.sessionId !== selectedParticipantSlot.value) {
      return false;
    }
    if (!q) return true;
    const text = [
      team.name,
      team.short_name,
      ...(team.players || []).map((p) => p.name),
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase();
    return text.includes(q);
  });
});

// Polls state
const pollsList = ref([...(props.polls || [])]);
const pollStatusTab = ref('live');
const votingPollId = ref(null);
const voteError = ref('');
const selectedPollOptions = ref({});

const activePollsCount = computed(() => pollsList.value.filter((p) => p.is_open).length);
const closedPollsCount = computed(() => pollsList.value.filter((p) => !p.is_open).length);
const firstActivePoll = computed(() => pollsList.value.find((p) => p.is_open) || null);
const filteredPolls = computed(() =>
  pollsList.value.filter((p) => (pollStatusTab.value === 'live' ? Boolean(p.is_open) : !p.is_open)),
);

const getSelectedOptions = (pollId) => selectedPollOptions.value[pollId] || [];
const isOptionSelected = (pollId, optionId) => getSelectedOptions(pollId).includes(optionId);
const hasUserVotedForOption = (poll, optionId) => {
  const ids = Array.isArray(poll.user_voted_option_ids) ? poll.user_voted_option_ids : [];
  return ids.length > 0 ? ids.includes(optionId) : poll.user_voted_option_id === optionId;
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
  selectedPollOptions.value = { ...selectedPollOptions.value, [poll.id]: current };
};

const submitVote = async (poll) => {
  const selectedIds = getSelectedOptions(poll.id);
  if (!poll.can_vote || votingPollId.value === poll.id || selectedIds.length === 0) return;
  votingPollId.value = poll.id;
  voteError.value = '';

  try {
    const res = await axios.post(`/scrims/${props.series.slug}/polls/${poll.id}/vote`, {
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
</script>
