<template>
  <Head title="Match Event Calendar" />

  <PlayerLayout>
    <template #title>Match Event Calendar</template>
    <template #subtitle>View every live, upcoming, and completed tournament match on an interactive monthly calendar.</template>

    <template #actions>
      <Link
        href="/player/matches"
        class="w-full sm:w-auto justify-center bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-4 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
      >
        <i class="bi bi-controller text-cyan-400"></i>
        <span>Match Lobbies</span>
      </Link>
    </template>

    <div class="space-y-4 sm:space-y-5">
      <!-- KPI Summary Strip -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-2 min-w-0">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Live Now</p>
            <p class="text-lg sm:text-xl font-bold text-emerald-400 mt-0.5 tabular-nums">{{ summary.liveCount }}</p>
          </div>
          <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
            <i class="bi bi-broadcast"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-2 min-w-0">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Upcoming</p>
            <p class="text-lg sm:text-xl font-bold text-cyan-400 mt-0.5 tabular-nums">{{ summary.upcomingCount }}</p>
          </div>
          <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center shrink-0">
            <i class="bi bi-calendar-event"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-2 min-w-0">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Completed</p>
            <p class="text-lg sm:text-xl font-bold text-white mt-0.5 tabular-nums">{{ summary.completedCount }}</p>
          </div>
          <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-slate-800 border border-slate-700 text-slate-300 flex items-center justify-center shrink-0">
            <i class="bi bi-check2-all"></i>
          </div>
        </div>

        <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-4 flex items-center justify-between gap-2 min-w-0">
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">This Month</p>
            <p class="text-lg sm:text-xl font-bold text-amber-300 mt-0.5 tabular-nums">{{ summary.monthCount ?? currentMonthMatchCount }}</p>
          </div>
          <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-300 flex items-center justify-center shrink-0">
            <i class="bi bi-calendar3"></i>
          </div>
        </div>
      </div>

      <!-- Calendar Workspace: Month / Week / Day Grid + Selected Day Agenda -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:items-stretch">
        <!-- Main Calendar Panel -->
        <div class="xl:col-span-8 min-w-0 bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3 sm:p-5 space-y-4 overflow-hidden flex flex-col">
          <!-- Toolbar -->
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-800/80">
            <div class="flex items-center justify-between gap-2 w-full lg:w-auto min-w-0">
              <div class="flex items-center gap-1.5 sm:gap-2 min-w-0 flex-1">
                <button
                  type="button"
                  @click="navigatePeriod(-1)"
                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer transition shrink-0"
                  :aria-label="`Previous ${viewMode}`"
                >
                  <i class="bi bi-chevron-left text-xs"></i>
                </button>

                <h2 class="text-xs sm:text-base font-extrabold text-white flex-1 min-w-0 text-center truncate px-1">
                  {{ headerPeriodLabel }}
                </h2>

                <button
                  type="button"
                  @click="navigatePeriod(1)"
                  class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer transition shrink-0"
                  :aria-label="`Next ${viewMode}`"
                >
                  <i class="bi bi-chevron-right text-xs"></i>
                </button>
              </div>

              <button
                type="button"
                @click="jumpToToday"
                class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/35 text-cyan-300 text-xs font-bold cursor-pointer transition shrink-0"
              >
                Today
              </button>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between lg:justify-end gap-2 w-full lg:w-auto">
              <!-- Month / Week / Day View Switcher -->
              <div class="grid grid-cols-3 sm:inline-flex items-center rounded-xl border border-slate-800 bg-slate-950/90 p-1 w-full sm:w-auto">
                <button
                  v-for="mode in viewModes"
                  :key="mode.key"
                  type="button"
                  @click="viewMode = mode.key"
                  :class="[
                    'px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg text-[11px] font-bold transition cursor-pointer text-center whitespace-nowrap',
                    viewMode === mode.key
                      ? 'bg-cyan-500 text-slate-950'
                      : 'text-slate-400 hover:text-white',
                  ]"
                >
                  {{ mode.label }}
                </button>
              </div>

              <!-- Status Filter Pills -->
              <div class="grid grid-cols-4 sm:flex sm:flex-wrap items-center gap-1 w-full sm:w-auto">
                <button
                  v-for="pill in statusFilters"
                  :key="pill.key"
                  type="button"
                  @click="statusFilter = pill.key"
                  :class="[
                    'px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg text-[10px] sm:text-[11px] font-bold border transition cursor-pointer text-center truncate',
                    statusFilter === pill.key
                      ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
                      : 'bg-slate-950/70 border-slate-800 text-slate-400 hover:text-white',
                  ]"
                >
                  {{ pill.label }}
                </button>
              </div>
            </div>
          </div>

          <!-- MONTH VIEW -->
          <template v-if="viewMode === 'month'">
            <!-- Weekday Headers -->
            <div class="grid grid-cols-7 gap-1 sm:gap-2 text-center">
              <div
                v-for="dayName in weekDays"
                :key="dayName"
                class="text-[10px] font-black uppercase sm:tracking-widest text-slate-500 py-1"
              >
                <span class="sm:hidden">{{ dayName.slice(0, 1) }}</span>
                <span class="hidden sm:inline">{{ dayName }}</span>
              </div>
            </div>

            <!-- Month Day Cells -->
            <div class="grid grid-cols-7 gap-1 sm:gap-2">
              <button
                v-for="cell in calendarCells"
                :key="cell.dateKey"
                type="button"
                @click="selectDay(cell)"
                :class="[
                  'min-h-[56px] sm:min-h-[104px] p-1 sm:p-2 rounded-lg sm:rounded-xl border text-left flex flex-col items-center sm:items-stretch justify-between transition cursor-pointer overflow-hidden min-w-0',
                  cell.dateKey === selectedDateKey
                    ? 'border-cyan-400 bg-cyan-500/10 ring-1 ring-cyan-400/30'
                    : cell.isToday
                      ? 'border-emerald-500/45 bg-emerald-500/5 hover:border-emerald-400'
                      : cell.inCurrentMonth
                        ? 'border-slate-800/90 bg-slate-950/65 hover:border-slate-700'
                        : 'border-slate-900/70 bg-slate-950/25 opacity-45 hover:opacity-75',
                ]"
              >
                <div class="flex items-center justify-center sm:justify-between gap-1 w-full">
                  <span
                    :class="[
                      'w-6 h-6 rounded-md sm:rounded-lg text-[11px] font-extrabold inline-flex items-center justify-center tabular-nums',
                      cell.isToday
                        ? 'bg-emerald-500 text-slate-950'
                        : cell.dateKey === selectedDateKey
                          ? 'bg-cyan-500 text-slate-950'
                          : 'text-slate-300',
                    ]"
                  >
                    {{ cell.dayNumber }}
                  </span>
                </div>

                <!-- Match Badges inside Calendar Cell (Desktop/Tablet) -->
                <div class="hidden sm:flex flex-col gap-1 mt-1.5 w-full min-w-0">
                  <div
                    v-for="ev in cell.events.slice(0, 3)"
                    :key="ev.id"
                    @click.stop="selectMatchEvent(ev)"
                    :class="[
                      'w-full px-1.5 py-0.5 rounded-md border text-[10px] font-bold truncate flex items-center gap-1 transition',
                      selectedMatchId === ev.id ? 'ring-1 ring-white/60' : '',
                      eventBadgeClass(ev),
                    ]"
                    :title="`${formatTime24(ev)} · ${ev.name} (${ev.tournament?.name || ''})`"
                  >
                    <span
                      v-if="ev.isLive"
                      class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shrink-0"
                    ></span>
                    <span class="font-mono text-[9px] opacity-85 shrink-0">{{ ev.isLive ? 'LIVE' : formatTime24(ev) }}</span>
                    <span class="truncate">{{ ev.badgeLabel }} &middot; {{ ev.tournament?.name || ev.name }}</span>
                  </div>

                  <div
                    v-if="cell.events.length > 3"
                    class="text-[9px] font-bold text-cyan-300 px-1"
                  >
                    +{{ cell.events.length - 3 }} more
                  </div>
                </div>

                <!-- Mobile Match Indicators: dots + count cleanly centered below day number -->
                <div v-if="cell.events.length > 0" class="flex sm:hidden flex-col items-center gap-0.5 mt-1 w-full">
                  <div class="flex items-center justify-center gap-0.5 flex-wrap">
                    <span
                      v-for="ev in cell.events.slice(0, 3)"
                      :key="ev.id"
                      :class="[
                        'w-1.5 h-1.5 rounded-full',
                        ev.isLive ? 'bg-emerald-400' : ev.isCompleted ? 'bg-slate-400' : 'bg-cyan-400',
                      ]"
                    ></span>
                  </div>
                  <span class="text-[9px] font-black text-cyan-300 leading-none tabular-nums">
                    {{ cell.events.length }}
                  </span>
                </div>
              </button>
            </div>
          </template>

          <!-- WEEK VIEW -->
          <template v-else-if="viewMode === 'week'">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2">
              <div
                v-for="day in weekDaysList"
                :key="day.dateKey"
                @click="selectDay(day)"
                :class="[
                  'rounded-xl border p-2 flex flex-col gap-1.5 min-w-0 cursor-pointer transition max-h-[220px] sm:max-h-[240px] lg:max-h-[320px] lg:min-h-[200px]',
                  day.dateKey === selectedDateKey
                    ? 'border-cyan-400 bg-cyan-500/10'
                    : day.isToday
                      ? 'border-emerald-500/45 bg-emerald-500/5'
                      : 'border-slate-800/90 bg-slate-950/65 hover:border-slate-700',
                ]"
              >
                <div class="flex items-center justify-between pb-1.5 border-b border-slate-800/80 gap-2 shrink-0">
                  <div class="flex items-center gap-2 lg:block min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 lg:block">
                      {{ day.shortDay }}
                    </span>
                    <span
                      :class="[
                        'text-sm font-black tabular-nums',
                        day.isToday ? 'text-emerald-400' : day.dateKey === selectedDateKey ? 'text-cyan-300' : 'text-white',
                      ]"
                    >
                      {{ day.dayNumber }}
                    </span>
                    <span
                      v-if="day.events.length > 0"
                      class="lg:hidden text-[9px] font-bold text-cyan-300 tabular-nums"
                    >
                      · {{ day.events.length }}
                    </span>
                  </div>

                  <button
                    type="button"
                    @click.stop="openDay24h(day)"
                    class="px-2 py-0.5 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[10px] font-bold text-slate-300 cursor-pointer shrink-0"
                    title="Open 24h Day Timeline"
                  >
                    24h
                  </button>
                </div>

                <div v-if="day.events.length > 0" class="space-y-1 min-w-0 overflow-y-auto overscroll-contain flex-1 pr-0.5">
                  <button
                    v-for="ev in day.events"
                    :key="ev.id"
                    type="button"
                    @click.stop="selectMatchEvent(ev)"
                    :class="[
                      'w-full text-left p-1.5 rounded-lg border space-y-0.5 transition cursor-pointer min-w-0',
                      selectedMatchId === ev.id ? 'ring-1 ring-white/60' : '',
                      eventBadgeClass(ev),
                    ]"
                  >
                    <div class="flex items-center justify-between gap-1 text-[9px] font-mono font-bold">
                      <span>{{ formatTime24(ev) }}</span>
                      <span>{{ ev.badgeLabel }}</span>
                    </div>
                    <div class="text-[10px] font-bold text-white truncate">{{ ev.name }}</div>
                    <div class="text-[9px] opacity-80 truncate">{{ ev.tournament?.name }}</div>
                  </button>
                </div>

                <div v-else class="flex-1 flex items-center justify-center py-2 text-[10px] text-slate-600">
                  No matches
                </div>
              </div>
            </div>
          </template>

          <!-- DAY VIEW (24-HOUR FORMAT 00:00 - 23:00) -->
          <template v-else>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-slate-950/75 border border-slate-800 text-xs">
              <div class="flex items-center gap-2 text-slate-300 font-semibold min-w-0">
                <i class="bi bi-clock text-cyan-400 shrink-0"></i>
                <span class="truncate">24-Hour Timeline &middot; {{ selectedDateLabel }}</span>
              </div>
              <span class="text-[11px] font-bold text-cyan-300 shrink-0">
                {{ selectedDayEvents.length }} {{ selectedDayEvents.length === 1 ? 'match' : 'matches' }} scheduled
              </span>
            </div>

            <div class="max-h-[540px] overflow-y-auto rounded-xl border border-slate-800 bg-slate-950/60 divide-y divide-slate-800/70">
              <div
                v-for="slot in day24HourSlots"
                :key="slot.hour"
                :class="[
                  'flex items-stretch min-h-[46px] sm:min-h-[54px] transition-colors',
                  slot.isCurrentHour ? 'bg-emerald-500/10' : slot.events.length > 0 ? 'bg-slate-900/50' : '',
                ]"
              >
                <!-- 24-Hour Time Label Gutter -->
                <div
                  :class="[
                    'w-14 sm:w-20 shrink-0 px-1.5 sm:px-2.5 py-2 sm:py-2.5 border-r border-slate-800/80 flex flex-col items-end justify-start font-mono text-[11px] sm:text-xs tabular-nums',
                    slot.isCurrentHour ? 'text-emerald-300 font-black' : 'text-slate-400 font-semibold',
                  ]"
                >
                  <span>{{ slot.label }}</span>
                  <span
                    v-if="slot.isCurrentHour"
                    class="mt-0.5 text-[9px] font-black uppercase tracking-wider px-1.5 py-0.2 rounded bg-emerald-500 text-slate-950"
                  >
                    NOW
                  </span>
                </div>

                <!-- Hour Slot Events -->
                <div class="flex-1 p-1.5 sm:p-2 flex flex-col gap-2 min-w-0">
                  <div v-if="slot.events.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div
                      v-for="ev in slot.events"
                      :key="ev.id"
                      @click="selectMatchEvent(ev)"
                      :class="[
                        'p-2.5 rounded-xl border cursor-pointer transition space-y-1.5 min-w-0',
                        selectedMatchId === ev.id ? 'ring-1 ring-white/60' : '',
                        eventBadgeClass(ev),
                      ]"
                    >
                      <div class="flex items-center justify-between gap-2 min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                          <span v-if="ev.isLive" class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                          <span class="font-mono text-[11px] font-black shrink-0">{{ formatTime24(ev) }}</span>
                          <span class="text-xs font-extrabold text-white truncate">{{ ev.name }}</span>
                        </div>
                        <Link
                          :href="ev.matchUrl"
                          @click.stop
                          class="px-2 py-0.5 rounded bg-slate-950/70 hover:bg-slate-950 border border-slate-700 text-[10px] font-bold text-cyan-300 shrink-0"
                        >
                          Open &rarr;
                        </Link>
                      </div>

                      <div class="text-[11px] opacity-90 truncate">
                        {{ ev.tournament?.name }} &middot; {{ ev.hierarchy.group }}
                      </div>

                      <div class="flex flex-wrap items-center gap-2 text-[10px] opacity-80">
                        <span>Map: {{ ev.map }}</span>
                        <span v-if="ev.team?.slot">&middot; Slot #{{ ev.team.slot }}</span>
                        <span v-if="ev.scorecard" class="font-bold text-amber-300">
                          &middot; Rank #{{ ev.scorecard.placement }} ({{ ev.scorecard.totalPoints }} pts)
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- Legend -->
          <div class="pt-2 border-t border-slate-800/70 flex flex-wrap items-center gap-4 text-[11px] text-slate-400">
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span> Live Match
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span> Scheduled / Upcoming
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span> Completed
            </span>
          </div>
        </div>

        <!-- Selected Day Agenda Panel -->
        <div class="xl:col-span-4 min-w-0 bg-slate-900/60 border border-slate-800/80 rounded-2xl p-3.5 sm:p-4 flex flex-col max-h-[min(70vh,560px)] xl:max-h-[min(78vh,720px)] xl:sticky xl:top-4 overflow-hidden">
          <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-800/80 shrink-0">
            <div class="min-w-0">
              <p class="text-[10px] font-bold uppercase tracking-widest text-cyan-400">Selected Date</p>
              <h3 class="text-sm font-extrabold text-white mt-0.5 truncate">{{ selectedDateLabel }}</h3>
            </div>
            <span class="px-2 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[11px] font-bold text-slate-300 tabular-nums shrink-0">
              {{ selectedDayEvents.length }} {{ selectedDayEvents.length === 1 ? 'Match' : 'Matches' }}
            </span>
          </div>

          <div
            v-if="selectedDayEvents.length > 0"
            class="flex-1 min-h-0 overflow-y-auto overscroll-contain space-y-2.5 pt-3 pr-0.5"
          >
            <article
              v-for="ev in selectedDayEvents"
              :key="ev.id"
              :class="[
                'p-3 rounded-xl border space-y-2 transition min-w-0',
                selectedMatchId === ev.id
                  ? 'bg-cyan-950/25 border-cyan-500/50'
                  : 'bg-slate-950/75 border-slate-800',
              ]"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="space-y-0.5 min-w-0">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <span :class="['text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded border', eventBadgeClass(ev)]">
                      {{ ev.isLive ? 'LIVE' : (ev.isCompleted ? 'Done' : 'Soon') }}
                    </span>
                    <span class="text-[10px] font-mono font-bold text-slate-300">{{ formatTime24(ev) }}</span>
                    <span v-if="ev.tournament?.game" class="text-[9px] text-slate-500 truncate">&middot; {{ ev.tournament.game }}</span>
                  </div>

                  <h4 class="text-xs font-bold text-white truncate">{{ ev.name }}</h4>
                  <p v-if="ev.tournament?.name" class="text-[11px] font-semibold text-cyan-400 truncate">
                    {{ ev.tournament.name }}
                  </p>
                  <p class="text-[10px] text-slate-500 truncate">
                    {{ ev.hierarchy.stage }} → {{ ev.hierarchy.round }} → {{ ev.hierarchy.group }}
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-1.5 text-[10px]">
                <div class="p-1.5 rounded-lg bg-slate-900/80 border border-slate-800 min-w-0">
                  <span class="text-[8px] uppercase tracking-wider text-slate-500 block font-bold">Slot</span>
                  <span class="font-bold text-white truncate block">
                    <span v-if="ev.team?.slot" class="text-cyan-400">#{{ ev.team.slot }}</span>
                    <span v-else>{{ ev.team?.shortName || ev.team?.name || 'TBD' }}</span>
                  </span>
                </div>
                <div class="p-1.5 rounded-lg bg-slate-900/80 border border-slate-800 min-w-0">
                  <span class="text-[8px] uppercase tracking-wider text-slate-500 block font-bold">Map</span>
                  <span class="font-bold text-white truncate block">{{ ev.map }}</span>
                </div>
              </div>

              <div
                v-if="ev.scorecard"
                class="p-1.5 rounded-lg bg-slate-900 border border-slate-800 flex items-center justify-between text-[10px] gap-2"
              >
                <span class="font-bold text-amber-300 truncate">
                  {{ ev.scorecard.placement !== null ? `#${ev.scorecard.placement}` : 'Logged' }}
                </span>
                <span class="text-slate-400 font-semibold tabular-nums shrink-0">
                  {{ ev.scorecard.kills }}K · <strong class="text-cyan-400">{{ ev.scorecard.totalPoints }}p</strong>
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-1.5">
                <Link
                  :href="ev.matchUrl"
                  class="flex-1 text-center px-2.5 py-1.5 rounded-lg bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-[10px] font-bold transition inline-flex items-center justify-center gap-1"
                >
                  <i class="bi bi-box-arrow-up-right text-[10px]"></i>
                  <span>Open</span>
                </Link>

                <button
                  v-if="ev.scheduledAt && !ev.isCompleted"
                  type="button"
                  @click="downloadIcs(ev)"
                  class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-[10px] font-bold cursor-pointer inline-flex items-center gap-1"
                  title="Download calendar reminder (.ics)"
                >
                  <i class="bi bi-calendar-plus text-cyan-400"></i>
                  <span>.ics</span>
                </button>
              </div>
            </article>
          </div>

          <div v-else class="flex-1 flex flex-col items-center justify-center py-6 px-4 text-center rounded-xl border border-dashed border-slate-800 bg-slate-950/40 space-y-2 mt-3">
            <i class="bi bi-calendar2-x text-xl text-slate-500 block"></i>
            <p class="text-xs font-bold text-slate-300">No matches on this day</p>
            <p class="text-[11px] text-slate-500">
              Pick another highlighted date on the calendar.
            </p>
          </div>
        </div>
      </div>

      <!-- Unscheduled / TBD Matches Strip -->
      <div
        v-if="tbdMatches.length > 0"
        class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 space-y-3"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-clock-history text-amber-400"></i>
            <span>Schedule TBD Lobbies ({{ tbdMatches.length }})</span>
          </h3>
          <span class="text-[11px] text-slate-400">Matches without a scheduled timestamp yet</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <Link
            v-for="ev in tbdMatches"
            :key="ev.id"
            :href="ev.matchUrl"
            class="p-3 rounded-xl bg-slate-950/75 border border-slate-800 hover:border-cyan-500/40 transition flex items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <p class="text-xs font-bold text-white truncate">{{ ev.name }}</p>
              <p class="text-[11px] text-cyan-400 truncate">{{ ev.tournament?.name }}</p>
              <p class="text-[10px] text-slate-400 truncate">{{ ev.hierarchy.stage }} &middot; {{ ev.hierarchy.group }}</p>
            </div>
            <span class="px-2 py-1 rounded-lg bg-amber-500/10 border border-amber-500/30 text-[10px] font-bold text-amber-300 shrink-0">
              TBD
            </span>
          </Link>
        </div>

        <div
          v-if="tbdPagination.last_page > 1"
          class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1"
        >
          <p class="text-[11px] text-slate-400 tabular-nums">
            Page {{ tbdPagination.current_page }} of {{ tbdPagination.last_page }}
            · {{ tbdPagination.from || 0 }}–{{ tbdPagination.to || 0 }} of {{ tbdPagination.total }}
          </p>
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer"
              :disabled="tbdPagination.current_page <= 1"
              @click="goToTbdPage(tbdPagination.current_page - 1)"
            >
              Prev
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer"
              :disabled="tbdPagination.current_page >= tbdPagination.last_page"
              @click="goToTbdPage(tbdPagination.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';

const props = defineProps({
  calendar: {
    type: Object,
    default: () => ({
      summary: { totalCount: 0, scheduledCount: 0, tbdCount: 0, liveCount: 0, upcomingCount: 0, completedCount: 0, monthCount: 0 },
      events: [],
      tbdMatches: [],
      tbdPagination: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null },
      window: null,
    }),
  },
  initialDate: {
    type: String,
    default: null,
  },
  filters: {
    type: Object,
    default: () => ({ date: null, month: null, tbd_page: 1 }),
  },
});

const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const viewModes = [
  { key: 'month', label: 'Month' },
  { key: 'week', label: 'Week' },
  { key: 'day', label: 'Day (24h)' },
];
const statusFilters = [
  { key: 'all', label: 'All' },
  { key: 'live', label: 'Live' },
  { key: 'scheduled', label: 'Upcoming' },
  { key: 'completed', label: 'Completed' },
];

const pad2 = (n) => String(n).padStart(2, '0');
const toDateKey = (date) => `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
const parseDateKey = (key) => {
  const [y, m, d] = String(key || '').split('-').map(Number);
  if (!y || !m || !d) return new Date();
  return new Date(y, m - 1, d);
};

const today = new Date();
const todayKey = toDateKey(today);
const currentHour = today.getHours();

const summary = computed(() => props.calendar?.summary ?? {
  totalCount: 0,
  scheduledCount: 0,
  tbdCount: 0,
  liveCount: 0,
  upcomingCount: 0,
  completedCount: 0,
});
const allEvents = computed(() => props.calendar?.events ?? []);
const tbdMatches = computed(() => props.calendar?.tbdMatches ?? []);
const tbdPagination = computed(() => {
  const source = props.calendar?.tbdPagination ?? {};
  return {
    current_page: Number(source.current_page ?? 1),
    last_page: Number(source.last_page ?? 1),
    per_page: Number(source.per_page ?? 10),
    total: Number(source.total ?? 0),
    from: source.from ?? null,
    to: source.to ?? null,
  };
});

function resolveInitialAnchorDate() {
  if (props.initialDate) return props.initialDate;
  if (props.filters?.date) return props.filters.date;
  if (props.calendar?.window?.focus) return props.calendar.window.focus;
  const firstActive = allEvents.value.find((e) => e.isLive || !e.isCompleted);
  if (firstActive?.dateKey) return firstActive.dateKey;
  if (allEvents.value[0]?.dateKey) return allEvents.value[0].dateKey;
  return todayKey;
}

function syncCalendar(partial = {}) {
  const month = `${viewYear.value}-${pad2(viewMonth.value + 1)}`;
  const params = {
    month,
    date: selectedDateKey.value,
    ...partial,
  };
  if (!params.tbd_page || params.tbd_page <= 1) delete params.tbd_page;
  router.get('/player/calendar', params, { preserveState: true, replace: true, preserveScroll: true });
}

const initialKey = resolveInitialAnchorDate();
const [initYear, initMonth] = initialKey.split('-').map(Number);

const viewYear = ref(initYear || today.getFullYear());
const viewMonth = ref((initMonth ? initMonth - 1 : today.getMonth()));
const viewMode = ref('month');
const selectedDateKey = ref(initialKey);
const selectedMatchId = ref(null);
const statusFilter = ref('all');

const filteredEvents = computed(() => {
  if (statusFilter.value === 'all') return allEvents.value;
  return allEvents.value.filter((ev) => ev.status === statusFilter.value);
});

const eventsByDateKey = computed(() => {
  const map = new Map();
  filteredEvents.value.forEach((ev) => {
    const key = ev.scheduledAt ? toDateKey(new Date(ev.scheduledAt)) : ev.dateKey;
    if (!key) return;
    if (!map.has(key)) map.set(key, []);
    map.get(key).push(ev);
  });
  return map;
});

const monthYearLabel = computed(() =>
  new Date(viewYear.value, viewMonth.value, 1).toLocaleDateString(undefined, {
    month: 'long',
    year: 'numeric',
  }),
);

const weekDaysList = computed(() => {
  const anchor = parseDateKey(selectedDateKey.value);
  const startOfWeek = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate() - anchor.getDay());

  const list = [];
  for (let i = 0; i < 7; i++) {
    const d = new Date(startOfWeek.getFullYear(), startOfWeek.getMonth(), startOfWeek.getDate() + i);
    const key = toDateKey(d);
    list.push({
      dateKey: key,
      shortDay: weekDays[d.getDay()],
      dayNumber: d.getDate(),
      month: d.getMonth(),
      year: d.getFullYear(),
      inCurrentMonth: d.getMonth() === viewMonth.value && d.getFullYear() === viewYear.value,
      isToday: key === todayKey,
      events: eventsByDateKey.value.get(key) ?? [],
    });
  }
  return list;
});

const headerPeriodLabel = computed(() => {
  if (viewMode.value === 'month') {
    return monthYearLabel.value;
  }

  if (viewMode.value === 'week') {
    const first = weekDaysList.value[0];
    const last = weekDaysList.value[6];
    const startLabel = new Date(first.year, first.month, first.dayNumber).toLocaleDateString(undefined, {
      month: 'short',
      day: 'numeric',
    });
    const endLabel = new Date(last.year, last.month, last.dayNumber).toLocaleDateString(undefined, {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
    return `${startLabel} – ${endLabel}`;
  }

  const d = parseDateKey(selectedDateKey.value);
  return d.toLocaleDateString(undefined, {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  });
});

const day24HourSlots = computed(() => {
  const dayEvents = selectedDayEvents.value;
  const byHour = new Map();

  dayEvents.forEach((ev) => {
    const hour = ev.scheduledAt ? new Date(ev.scheduledAt).getHours() : 0;
    const safeHour = Number.isNaN(hour) ? 0 : Math.min(23, Math.max(0, hour));
    if (!byHour.has(safeHour)) byHour.set(safeHour, []);
    byHour.get(safeHour).push(ev);
  });

  const isSelectedToday = selectedDateKey.value === todayKey;
  const slots = [];
  for (let h = 0; h < 24; h++) {
    slots.push({
      hour: h,
      label: `${pad2(h)}:00`,
      isCurrentHour: isSelectedToday && h === currentHour,
      events: byHour.get(h) ?? [],
    });
  }
  return slots;
});

const currentMonthPrefix = computed(() => `${viewYear.value}-${pad2(viewMonth.value + 1)}`);
const currentMonthMatchCount = computed(() =>
  filteredEvents.value.filter((ev) => {
    const key = ev.scheduledAt ? toDateKey(new Date(ev.scheduledAt)) : ev.dateKey;
    return typeof key === 'string' && key.startsWith(currentMonthPrefix.value);
  }).length,
);

const calendarCells = computed(() => {
  const firstOfMonth = new Date(viewYear.value, viewMonth.value, 1);
  const startOffset = firstOfMonth.getDay();
  const gridStart = new Date(viewYear.value, viewMonth.value, 1 - startOffset);

  const cells = [];
  for (let i = 0; i < 42; i++) {
    const d = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + i);
    const key = toDateKey(d);
    cells.push({
      dateKey: key,
      dayNumber: d.getDate(),
      month: d.getMonth(),
      year: d.getFullYear(),
      inCurrentMonth: d.getMonth() === viewMonth.value && d.getFullYear() === viewYear.value,
      isToday: key === todayKey,
      events: eventsByDateKey.value.get(key) ?? [],
    });
  }
  return cells;
});

const selectedDayEvents = computed(() => eventsByDateKey.value.get(selectedDateKey.value) ?? []);

const selectedDateLabel = computed(() => {
  const [y, m, d] = selectedDateKey.value.split('-').map(Number);
  if (!y || !m || !d) return selectedDateKey.value;
  return new Date(y, m - 1, d).toLocaleDateString(undefined, {
    weekday: 'long',
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  });
});

function navigatePeriod(delta) {
  if (viewMode.value === 'month') {
    const next = new Date(viewYear.value, viewMonth.value + delta, 1);
    viewYear.value = next.getFullYear();
    viewMonth.value = next.getMonth();
    selectedDateKey.value = toDateKey(next);
    selectedMatchId.value = null;
    syncCalendar({ tbd_page: 1 });
    return;
  }

  const anchor = parseDateKey(selectedDateKey.value);
  const stepDays = viewMode.value === 'week' ? delta * 7 : delta;
  const nextDate = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate() + stepDays);
  selectedDateKey.value = toDateKey(nextDate);
  viewYear.value = nextDate.getFullYear();
  viewMonth.value = nextDate.getMonth();
  selectedMatchId.value = null;
  syncCalendar({ tbd_page: 1 });
}

function openDay24h(day) {
  selectedDateKey.value = day.dateKey;
  viewYear.value = day.year;
  viewMonth.value = day.month;
  viewMode.value = 'day';
}

function formatTime24(ev) {
  if (ev.scheduledAt) {
    const d = new Date(ev.scheduledAt);
    if (!Number.isNaN(d.getTime())) {
      return d.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
      });
    }
  }
  return ev.timeLabel || 'TBD';
}

function jumpToToday() {
  viewYear.value = today.getFullYear();
  viewMonth.value = today.getMonth();
  selectedDateKey.value = todayKey;
  selectedMatchId.value = null;
  syncCalendar({ tbd_page: 1 });
}

function selectDay(cell) {
  selectedDateKey.value = cell.dateKey;
  selectedMatchId.value = null;
  const monthChanged = !cell.inCurrentMonth;
  if (monthChanged) {
    viewYear.value = cell.year;
    viewMonth.value = cell.month;
    syncCalendar({ tbd_page: 1 });
  }
}

function goToTbdPage(page) {
  if (page < 1 || page > tbdPagination.value.last_page) return;
  syncCalendar({ tbd_page: page });
}

watch(
  () => props.calendar?.window?.month,
  (month) => {
    if (!month || !/^\d{4}-\d{2}$/.test(month)) return;
    const [y, m] = month.split('-').map(Number);
    if (y && m) {
      viewYear.value = y;
      viewMonth.value = m - 1;
    }
  },
);

function selectMatchEvent(ev) {
  const key = ev.scheduledAt ? toDateKey(new Date(ev.scheduledAt)) : ev.dateKey;
  if (key) {
    selectedDateKey.value = key;
  }
  selectedMatchId.value = ev.id;
}

function eventBadgeClass(ev) {
  if (ev.isLive) {
    return 'bg-emerald-500/20 border-emerald-500/45 text-emerald-300';
  }
  if (ev.isCompleted) {
    return 'bg-slate-800/90 border-slate-700 text-slate-300';
  }
  return 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300';
}

function formatIcsUtc(date) {
  return date.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
}

function escapeIcs(text) {
  return String(text || '')
    .replace(/\\/g, '\\\\')
    .replace(/\n/g, '\\n')
    .replace(/,/g, '\\,')
    .replace(/;/g, '\\;');
}

function downloadIcs(ev) {
  if (!ev.scheduledAt) return;
  const start = new Date(ev.scheduledAt);
  if (Number.isNaN(start.getTime())) return;
  const end = new Date(start.getTime() + 45 * 60 * 1000);

  const summaryText = `${ev.tournament?.name ? `${ev.tournament.name} - ` : ''}${ev.name}`;
  const description = [
    `Squad: ${ev.team?.name || 'TBD'}${ev.team?.slot ? ` (Slot #${ev.team.slot})` : ''}`,
    `Lobby: ${ev.hierarchy.stage} > ${ev.hierarchy.round} > ${ev.hierarchy.group}`,
    `Map: ${ev.map}`,
  ].join('\\n');

  const ics = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//TournaX//Match Calendar//EN',
    'BEGIN:VEVENT',
    `UID:tournax-match-${ev.id}@tournax`,
    `DTSTAMP:${formatIcsUtc(new Date())}`,
    `DTSTART:${formatIcsUtc(start)}`,
    `DTEND:${formatIcsUtc(end)}`,
    `SUMMARY:${escapeIcs(summaryText)}`,
    `DESCRIPTION:${description}`,
    `LOCATION:${escapeIcs(ev.map)}`,
    'END:VEVENT',
    'END:VCALENDAR',
  ].join('\r\n');

  const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `tournax-match-${ev.id}.ics`;
  link.click();
  URL.revokeObjectURL(url);
}
</script>

