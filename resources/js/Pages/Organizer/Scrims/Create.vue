<template>
  <OrganizerLayout>
    <template #title>Create Scrim</template>

    <div class="space-y-4 sm:space-y-5 max-w-[1440px] mx-auto pb-24 lg:pb-8">
      <!-- TOP HEADER -->
      <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="flex items-center gap-2 mb-1">
            <Link
              href="/organizer/scrims"
              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg tx-panel tx-panel-hover tx-muted hover:tx-ink text-[11px] font-semibold transition-all"
            >
              <i class="bi bi-arrow-left"></i>
              <span>Back to Scrims</span>
            </Link>
            <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-600/15 text-blue-500 border border-blue-500/25">
              Series Setup
            </span>
          </div>
          <h2 class="text-lg sm:text-2xl font-display font-extrabold tracking-tight tx-ink truncate">
            New Scrim Series
          </h2>
          <p class="text-[11px] sm:text-xs tx-muted mt-0.5">
            Configure game rules, recurring weekdays, daily lobbies, and scoring once — lobbies generate automatically.
          </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <Link
            href="/organizer/scrims"
            class="hidden lg:inline-flex items-center h-9 px-3.5 rounded-xl tx-panel tx-panel-hover tx-muted hover:tx-ink text-xs font-semibold transition-all"
          >
            Cancel
          </Link>
          <button
            type="submit"
            form="create-scrim-form"
            :disabled="form.processing"
            class="hidden lg:inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition-colors disabled:opacity-50 cursor-pointer"
          >
            <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <i v-else class="bi bi-check2-circle"></i>
            <span>{{ form.processing ? 'Creating...' : 'Create Series' }}</span>
          </button>
        </div>
      </header>

      <!-- TWO-COLUMN DESKTOP WORKSPACE (Form + Live Preview) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
        <form
          id="create-scrim-form"
          novalidate
          @submit.prevent="submit"
          class="lg:col-span-8 space-y-4 sm:space-y-5 min-w-0"
        >
          <!-- Global Form Validation Banner -->
          <div
            v-if="hasErrors"
            ref="errorBannerRef"
            class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-3.5 flex items-start gap-2.5 text-xs text-rose-500"
          >
            <i class="bi bi-exclamation-octagon-fill text-sm shrink-0 mt-0.5"></i>
            <div class="space-y-0.5">
              <p class="font-bold">Please review the highlighted fields below.</p>
              <p class="text-[11px] opacity-90">{{ firstErrorMessage }}</p>
            </div>
          </div>

          <!-- SECTION 1: BASICS & GAME -->
          <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
              <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                1
              </span>
              <div class="min-w-0">
                <h3 class="text-sm font-display font-bold tx-ink">Basics &amp; Game</h3>
                <p class="text-[11px] tx-muted">Name your series, choose the title, and describe rules for players.</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <label class="block sm:col-span-2">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Series Name *</span>
                <input
                  v-model="form.name"
                  type="text"
                  maxlength="120"
                  placeholder="e.g. Evening BGMI Tier-1 Daily Scrims"
                  @input="form.clearErrors('name')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm tx-ink placeholder:text-[var(--tx-ink-subtle)] focus:outline-none focus:ring-2 transition-all',
                    form.errors.name ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.name" class="text-[11px] text-rose-500 mt-1">{{ form.errors.name }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Game *</span>
                <select
                  v-model="form.game_id"
                  @change="form.clearErrors('game_id')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2 cursor-pointer',
                    form.errors.game_id ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                >
                  <option value="" disabled>Select game</option>
                  <option v-for="g in games" :key="g.id" :value="g.id">{{ g.name }}</option>
                </select>
                <p v-if="form.errors.game_id" class="text-[11px] text-rose-500 mt-1">{{ form.errors.game_id }}</p>
              </label>

              <div>
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider block">Team Mode</span>
                <div class="mt-1.5 grid grid-cols-3 gap-1.5 p-1 rounded-xl tx-well h-10">
                  <button
                    v-for="modeOption in modeOptions"
                    :key="modeOption.value"
                    type="button"
                    @click="selectMode(modeOption.value)"
                    :class="[
                      'rounded-lg text-xs font-semibold transition-all cursor-pointer flex items-center justify-center gap-1',
                      form.mode === modeOption.value
                        ? 'bg-blue-600 text-white shadow-sm'
                        : 'tx-muted hover:tx-ink',
                    ]"
                  >
                    <span>{{ modeOption.label }}</span>
                  </button>
                </div>
                <p v-if="form.errors.mode" class="text-[11px] text-rose-500 mt-1">{{ form.errors.mode }}</p>
              </div>

              <label class="block sm:col-span-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Description &amp; Rules</span>
                  <span class="text-[10px] font-mono tx-subtle tabular-nums">{{ (form.description || '').length }}/2000</span>
                </div>
                <textarea
                  v-model="form.description"
                  rows="4"
                  maxlength="2000"
                  placeholder="Rules, entry notes, Discord link, map pool, prize info — shown on the public scrim page."
                  @input="form.clearErrors('description')"
                  :class="[
                    'mt-1.5 w-full rounded-xl tx-well px-3.5 py-2.5 text-sm tx-ink placeholder:text-[var(--tx-ink-subtle)] resize-y min-h-[100px] focus:outline-none focus:ring-2 transition-all',
                    form.errors.description ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <span class="mt-1 block text-[10px] tx-subtle">
                  Displayed to players on your public scrim page.
                </span>
                <p v-if="form.errors.description" class="text-[11px] text-rose-500 mt-1">{{ form.errors.description }}</p>
              </label>

              <div class="sm:col-span-2">
                <WhatsAppPhoneInput
                  v-model="form.whatsapp_number"
                  input-id="scrim_whatsapp_number"
                  variant="portal"
                  :error="form.errors.whatsapp_number"
                  @change="form.clearErrors('whatsapp_number')"
                />
              </div>
            </div>
          </section>

          <!-- SECTION 2: LOBBY CAPACITY & SCORING -->
          <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
              <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                2
              </span>
              <div class="min-w-0">
                <h3 class="text-sm font-display font-bold tx-ink">Capacity &amp; Scoring</h3>
                <p class="text-[11px] tx-muted">Set team limits, matches per day, and your scoring formula.</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Matches / Lobby</span>
                <input
                  v-model.number="form.matches_per_session"
                  type="number"
                  min="1"
                  max="8"
                  @input="form.clearErrors('matches_per_session')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2',
                    form.errors.matches_per_session ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <span class="mt-1 block text-[10px] tx-subtle">Match rows created when a lobby locks (usually 3–4).</span>
                <p v-if="form.errors.matches_per_session" class="text-[11px] text-rose-500 mt-1">{{ form.errors.matches_per_session }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Point System</span>
                <select
                  v-model="form.points_system_id"
                  class="mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 cursor-pointer"
                >
                  <option value="">Default global system</option>
                  <option v-for="ps in pointSystems" :key="ps.id" :value="ps.id">
                    {{ ps.name }}{{ ps.kill_point != null ? ` (${ps.kill_point} kill pt)` : '' }}
                  </option>
                </select>
                <span class="mt-1 block text-[10px] tx-subtle">Used for placement/kill points and instant standings.</span>
                <p v-if="form.errors.points_system_id" class="text-[11px] text-rose-500 mt-1">{{ form.errors.points_system_id }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Max Teams / Lobby</span>
                <input
                  v-model.number="form.max_teams_per_slot"
                  type="number"
                  min="2"
                  max="128"
                  @input="form.clearErrors('max_teams_per_slot')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2',
                    form.errors.max_teams_per_slot ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.max_teams_per_slot" class="text-[11px] text-rose-500 mt-1">{{ form.errors.max_teams_per_slot }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Max Players / Team</span>
                <input
                  v-model.number="form.max_players_per_team"
                  type="number"
                  min="1"
                  max="10"
                  @input="form.clearErrors('max_players_per_team')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2',
                    form.errors.max_players_per_team ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.max_players_per_team" class="text-[11px] text-rose-500 mt-1">{{ form.errors.max_players_per_team }}</p>
              </label>
            </div>
          </section>

          <!-- SECTION 3: WEEKLY SCHEDULE & LOBBIES -->
          <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
              <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                3
              </span>
              <div class="min-w-0">
                <h3 class="text-sm font-display font-bold tx-ink">Weekly Schedule &amp; Lobbies</h3>
                <p class="text-[11px] tx-muted">Choose active days, date range, and daily lobby timings.</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Start Date</span>
                <input
                  v-model="form.start_date"
                  type="date"
                  class="mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                />
                <p v-if="form.errors.start_date" class="text-[11px] text-rose-500 mt-1">{{ form.errors.start_date }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">End Date</span>
                <input
                  v-model="form.end_date"
                  type="date"
                  :min="form.start_date || undefined"
                  @change="form.clearErrors('end_date')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3 text-sm tx-ink focus:outline-none focus:ring-2',
                    form.errors.end_date ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.end_date" class="text-[11px] text-rose-500 mt-1">{{ form.errors.end_date }}</p>
              </label>
            </div>

            <!-- Days of Week + Quick Presets -->
            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Active Weekdays</span>
                <div class="flex items-center gap-1.5 text-[10px] font-semibold">
                  <button type="button" @click="applyDayPreset(['mon','tue','wed','thu','fri'])" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Weekdays</button>
                  <button type="button" @click="applyDayPreset(['sat','sun'])" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Weekends</button>
                  <button type="button" @click="applyDayPreset(['mon','tue','wed','thu','fri','sat','sun'])" class="px-2 py-0.5 rounded-md tx-well tx-muted hover:tx-ink cursor-pointer">Every Day</button>
                </div>
              </div>

              <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
                <button
                  v-for="day in weekdays"
                  :key="day.value"
                  type="button"
                  @click="toggleDay(day.value)"
                  :class="[
                    'h-9 sm:h-10 rounded-xl text-[11px] sm:text-xs font-bold border transition-all cursor-pointer uppercase',
                    form.days_of_week.includes(day.value)
                      ? 'bg-blue-600 border-blue-500 text-white shadow-sm'
                      : 'tx-well tx-muted hover:tx-ink',
                  ]"
                >
                  {{ day.label }}
                </button>
              </div>
              <p v-if="form.errors.days_of_week" class="text-[11px] text-rose-500">{{ form.errors.days_of_week }}</p>
            </div>

            <!-- Lobby Builder -->
            <div class="space-y-2.5 pt-2 border-t tx-divider">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">
                  Daily Lobbies ({{ form.slots.length }})
                </span>
                <button
                  type="button"
                  @click="addSlot"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600/15 hover:bg-blue-600/25 border border-blue-500/30 text-blue-500 text-xs font-bold transition-colors cursor-pointer"
                >
                  <i class="bi bi-plus-lg text-[10px]"></i>
                  <span>Add Lobby</span>
                </button>
              </div>

              <div class="space-y-2">
                <div
                  v-for="(slot, idx) in form.slots"
                  :key="idx"
                  :class="[
                    'p-3 rounded-xl tx-well space-y-2',
                    hasSlotError(idx) ? 'border-rose-500/50' : '',
                  ]"
                >
                  <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                    <label class="block col-span-2 sm:col-span-4">
                      <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Lobby Label</span>
                      <input
                        v-model="slot.label"
                        type="text"
                        maxlength="80"
                        placeholder="e.g. Evening Lobby"
                        @input="form.clearErrors(`slots.${idx}.label`)"
                        class="mt-1 w-full h-9 rounded-lg tx-panel px-2.5 text-xs tx-ink focus:outline-none focus:border-blue-500"
                      />
                    </label>

                    <label class="block col-span-1 sm:col-span-3">
                      <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Start</span>
                      <input
                        v-model="slot.start_time"
                        type="time"
                        @change="form.clearErrors(`slots.${idx}.start_time`, `slots.${idx}.end_time`)"
                        class="mt-1 w-full h-9 rounded-lg tx-panel px-2 text-xs font-mono tx-ink focus:outline-none focus:border-blue-500"
                      />
                    </label>

                    <label class="block col-span-1 sm:col-span-3">
                      <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">End</span>
                      <input
                        v-model="slot.end_time"
                        type="time"
                        @change="form.clearErrors(`slots.${idx}.end_time`)"
                        class="mt-1 w-full h-9 rounded-lg tx-panel px-2 text-xs font-mono tx-ink focus:outline-none focus:border-blue-500"
                      />
                    </label>

                    <div class="col-span-2 sm:col-span-2 flex justify-end">
                      <button
                        type="button"
                        @click="removeSlot(idx)"
                        :disabled="form.slots.length <= 1"
                        class="inline-flex items-center justify-center gap-1 h-9 px-3 rounded-lg border border-rose-500/25 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 text-[11px] font-semibold disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer w-full sm:w-auto"
                      >
                        <i class="bi bi-trash3 text-[11px]"></i>
                        <span class="sm:hidden">Remove Lobby</span>
                      </button>
                    </div>
                  </div>

                  <p v-if="slotErrorMessage(idx)" class="text-[11px] text-rose-500 flex items-center gap-1">
                    <i class="bi bi-exclamation-circle text-[10px]"></i>
                    <span>{{ slotErrorMessage(idx) }}</span>
                  </p>
                </div>
              </div>
              <p v-if="form.errors.slots" class="text-[11px] text-rose-500">{{ form.errors.slots }}</p>
            </div>
          </section>

          <!-- SECTION 4: BOOKING WINDOW & AUTOMATION -->
          <section class="tx-panel rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b tx-divider">
              <span class="w-7 h-7 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                4
              </span>
              <div class="min-w-0">
                <h3 class="text-sm font-display font-bold tx-ink">Booking Window &amp; Automation</h3>
                <p class="text-[11px] tx-muted">Control when squads can book and whether lobbies go live right away.</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Booking Opens (hrs before)</span>
                <input
                  v-model.number="form.booking_opens_hours_before"
                  type="number"
                  min="0"
                  max="168"
                  @input="form.clearErrors('booking_opens_hours_before', 'booking_closes_minutes_before')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2',
                    form.errors.booking_opens_hours_before ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.booking_opens_hours_before" class="text-[11px] text-rose-500 mt-1">{{ form.errors.booking_opens_hours_before }}</p>
              </label>

              <label class="block">
                <span class="text-[11px] font-bold tx-subtle uppercase tracking-wider">Booking Closes (min before)</span>
                <input
                  v-model.number="form.booking_closes_minutes_before"
                  type="number"
                  min="0"
                  max="1440"
                  @input="form.clearErrors('booking_closes_minutes_before')"
                  :class="[
                    'mt-1.5 w-full h-10 rounded-xl tx-well px-3.5 text-sm font-mono tx-ink focus:outline-none focus:ring-2',
                    form.errors.booking_closes_minutes_before ? '!border-rose-500/70 focus:ring-rose-500/30 focus:border-rose-500' : 'focus:ring-blue-500/40 focus:border-blue-500',
                  ]"
                />
                <p v-if="form.errors.booking_closes_minutes_before" class="text-[11px] text-rose-500 mt-1">{{ form.errors.booking_closes_minutes_before }}</p>
              </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <label
                :class="[
                  'flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer',
                  form.auto_confirm_bookings
                    ? 'bg-emerald-500/10 border-emerald-500/35'
                    : 'tx-well',
                ]"
              >
                <input
                  v-model="form.auto_confirm_bookings"
                  type="checkbox"
                  class="mt-0.5 w-4 h-4 rounded accent-blue-600 cursor-pointer shrink-0"
                />
                <div class="min-w-0">
                  <p class="text-xs font-bold tx-ink">Auto-confirm bookings</p>
                  <p class="text-[11px] tx-muted mt-0.5">Instantly approve squads when capacity allows.</p>
                </div>
              </label>

              <label
                :class="[
                  'flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer',
                  form.activate
                    ? 'bg-blue-600/10 border-blue-500/35'
                    : 'tx-well',
                ]"
              >
                <input
                  v-model="form.activate"
                  type="checkbox"
                  class="mt-0.5 w-4 h-4 rounded accent-blue-600 cursor-pointer shrink-0"
                />
                <div class="min-w-0">
                  <p class="text-xs font-bold tx-ink">Activate immediately</p>
                  <p class="text-[11px] tx-muted mt-0.5">Generate upcoming weekday lobbies right after saving.</p>
                </div>
              </label>
            </div>
          </section>
        </form>

        <!-- RIGHT STICKY LIVE PREVIEW PANEL (Desktop) -->
        <aside class="lg:col-span-4 lg:sticky lg:top-6 space-y-4 min-w-0">
          <div class="tx-panel rounded-2xl overflow-hidden">
            <div class="px-4 py-3 border-b tx-divider flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold uppercase tracking-wider tx-subtle">Live Card Preview</span>
              <span
                :class="[
                  'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border',
                  form.activate
                    ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-500'
                    : 'tx-well tx-muted',
                ]"
              >
                <span :class="['w-1.5 h-1.5 rounded-full', form.activate ? 'bg-emerald-400' : 'bg-zinc-400']"></span>
                <span>{{ form.activate ? 'Active' : 'Draft' }}</span>
              </span>
            </div>

            <!-- Preview Banner -->
            <div class="relative h-28 overflow-hidden">
              <img
                :src="getScrimBgUrl(selectedGameIdNumber)"
                alt=""
                class="w-full h-full object-cover object-center"
              />
              <div
                aria-hidden="true"
                class="absolute inset-0"
                style="background: linear-gradient(180deg, rgba(15,17,23,0.3) 0%, rgba(15,17,23,0.9) 100%);"
              ></div>
              <div class="absolute inset-x-3.5 top-3 flex items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-500/25 border border-amber-400/40 text-amber-200 backdrop-blur-sm">
                  {{ selectedGameName }}
                </span>
                <span class="text-[10px] font-mono font-semibold uppercase px-2 py-0.5 rounded-full bg-black/50 border border-white/15 text-white backdrop-blur-sm">
                  {{ form.mode }}
                </span>
              </div>
              <p class="absolute inset-x-3.5 bottom-3 text-base font-display font-bold text-white truncate drop-shadow-sm">
                {{ form.name || 'Your Scrim Series Name' }}
              </p>
            </div>

            <div class="p-4 space-y-3.5">
              <div class="grid grid-cols-3 gap-2 p-3 rounded-xl tx-well text-[10px]">
                <div>
                  <span class="tx-subtle block uppercase tracking-wider">Lobbies</span>
                  <span class="text-sm font-mono font-bold tx-ink">{{ form.slots.length }}</span>
                </div>
                <div>
                  <span class="tx-subtle block uppercase tracking-wider">Matches</span>
                  <span class="text-sm font-mono font-bold tx-ink">{{ form.matches_per_session }}/day</span>
                </div>
                <div class="text-right">
                  <span class="tx-subtle block uppercase tracking-wider">Capacity</span>
                  <span class="text-sm font-mono font-bold tx-ink">{{ form.max_teams_per_slot }}</span>
                </div>
              </div>

              <div class="space-y-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Active Days</span>
                <div v-if="form.days_of_week.length > 0" class="flex flex-wrap gap-1">
                  <span
                    v-for="day in form.days_of_week"
                    :key="`prev-${day}`"
                    class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-md tx-well tx-ink uppercase"
                  >
                    {{ day }}
                  </span>
                </div>
                <p v-else class="text-[11px] tx-subtle italic">Select at least one weekday.</p>
              </div>

              <div class="space-y-1.5 pt-2 border-t tx-divider">
                <span class="text-[10px] font-bold uppercase tracking-wider tx-subtle">Lobby Schedule</span>
                <div class="space-y-1.5">
                  <div
                    v-for="(slot, idx) in form.slots"
                    :key="`prev-slot-${idx}`"
                    class="flex items-center justify-between px-2.5 py-1.5 rounded-lg tx-well text-[11px]"
                  >
                    <span class="font-semibold tx-ink truncate">{{ slot.label || `Lobby ${idx + 1}` }}</span>
                    <span class="font-mono tx-muted shrink-0">{{ slot.start_time || '--:--' }} – {{ slot.end_time || '--:--' }}</span>
                  </div>
                </div>
              </div>

              <div class="pt-2 border-t tx-divider flex items-center justify-between text-[11px]">
                <span class="tx-muted">Scoring</span>
                <span class="font-semibold tx-ink truncate max-w-[170px]">{{ selectedPointSystemName }}</span>
              </div>
              <div class="flex items-center justify-between text-[11px]">
                <span class="tx-muted">Approval</span>
                <span :class="['font-semibold', form.auto_confirm_bookings ? 'text-emerald-500' : 'tx-ink']">
                  {{ form.auto_confirm_bookings ? 'Auto-confirm' : 'Manual review' }}
                </span>
              </div>
            </div>
          </div>

          <div class="hidden lg:flex items-center gap-2">
            <Link
              href="/organizer/scrims"
              class="flex-1 h-10 rounded-xl tx-panel tx-panel-hover tx-muted hover:tx-ink text-xs font-semibold flex items-center justify-center transition-all"
            >
              Cancel
            </Link>
            <button
              type="submit"
              form="create-scrim-form"
              :disabled="form.processing"
              class="flex-[2] h-10 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition-colors disabled:opacity-50 cursor-pointer inline-flex items-center justify-center gap-1.5"
            >
              <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-check2-circle"></i>
              <span>{{ form.processing ? 'Creating...' : 'Create Scrim Series' }}</span>
            </button>
          </div>
        </aside>
      </div>
    </div>

    <!-- MOBILE / TABLET FLOATING SUBMIT BAR -->
    <div
      class="lg:hidden fixed inset-x-0 bottom-0 z-30 px-3 pt-2.5 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-md border-t tx-divider"
      style="background-color: color-mix(in srgb, var(--tx-surface) 92%, transparent);"
    >
      <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
          <p class="text-[10px] font-bold uppercase tracking-wider tx-subtle">
            {{ form.days_of_week.length }} Days · {{ form.slots.length }} Lobbies
          </p>
          <p class="text-xs font-semibold tx-ink truncate">
            {{ form.name || 'New Scrim Series' }}
          </p>
        </div>

        <button
          type="submit"
          form="create-scrim-form"
          :disabled="form.processing"
          class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 active:scale-[0.98] text-white text-xs font-bold shadow-lg shadow-blue-600/25 disabled:opacity-50 cursor-pointer shrink-0 whitespace-nowrap"
        >
          <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <i v-else class="bi bi-check2-circle"></i>
          <span>{{ form.processing ? 'Saving...' : 'Create Series' }}</span>
        </button>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';
import WhatsAppPhoneInput from '@/Components/Form/WhatsAppPhoneInput.vue';
import { getScrimBgUrl } from '@/Composables/useTournamentArtwork';

const errorBannerRef = ref(null);

const props = defineProps({
  games: { type: Array, default: () => [] },
  pointSystems: { type: Array, default: () => [] },
});

const modeOptions = [
  { value: 'squad', label: 'Squad', defaultPlayers: 4 },
  { value: 'duo', label: 'Duo', defaultPlayers: 2 },
  { value: 'solo', label: 'Solo', defaultPlayers: 1 },
];

const weekdays = [
  { value: 'mon', label: 'Mon' },
  { value: 'tue', label: 'Tue' },
  { value: 'wed', label: 'Wed' },
  { value: 'thu', label: 'Thu' },
  { value: 'fri', label: 'Fri' },
  { value: 'sat', label: 'Sat' },
  { value: 'sun', label: 'Sun' },
];

const form = useForm({
  name: '',
  description: '',
  whatsapp_number: '',
  game_id: '',
  mode: 'squad',
  start_date: '',
  end_date: '',
  days_of_week: ['mon', 'wed', 'fri'],
  matches_per_session: 3,
  max_teams_per_slot: 16,
  max_players_per_team: 4,
  points_system_id: '',
  auto_confirm_bookings: false,
  booking_opens_hours_before: 24,
  booking_closes_minutes_before: 30,
  activate: true,
  slots: [
    { label: 'Afternoon', start_time: '13:00', end_time: '15:00' },
    { label: 'Evening', start_time: '21:00', end_time: '22:00' },
  ],
});

const hasErrors = computed(() => Object.keys(form.errors || {}).length > 0);
const firstErrorMessage = computed(() => Object.values(form.errors || {})[0] || '');

const selectedGame = computed(() =>
  props.games.find((g) => String(g.id) === String(form.game_id)) || null,
);
const selectedGameName = computed(() => selectedGame.value?.name || 'Game');
const selectedGameIdNumber = computed(() => Number(form.game_id) || 1);

const selectedPointSystemName = computed(() => {
  const found = props.pointSystems.find((ps) => String(ps.id) === String(form.points_system_id));
  return found ? found.name : 'Default global system';
});

function selectMode(modeValue) {
  form.mode = modeValue;
  const preset = modeOptions.find((m) => m.value === modeValue);
  if (preset) {
    form.max_players_per_team = preset.defaultPlayers;
  }
}

function toggleDay(day) {
  if (form.days_of_week.includes(day)) {
    form.days_of_week = form.days_of_week.filter((d) => d !== day);
  } else {
    form.days_of_week = [...form.days_of_week, day];
  }
  form.clearErrors('days_of_week');
}

function applyDayPreset(days) {
  form.days_of_week = [...days];
  form.clearErrors('days_of_week');
}

function addSlot() {
  form.slots.push({ label: '', start_time: '16:00', end_time: '17:00' });
  form.clearErrors('slots');
}

function removeSlot(idx) {
  if (form.slots.length <= 1) return;
  form.slots.splice(idx, 1);
}

function slotErrorMessage(idx) {
  const err = form.errors[`slots.${idx}.label`]
    || form.errors[`slots.${idx}.start_time`]
    || form.errors[`slots.${idx}.end_time`]
    || form.errors[`slots.${idx}.capacity`];
  if (err) return err;
  const slot = form.slots[idx];
  if (slot?.start_time && slot?.end_time && slot.end_time <= slot.start_time) {
    return 'End time must be after the start time.';
  }
  return '';
}

function hasSlotError(idx) {
  return Boolean(slotErrorMessage(idx));
}

function scrollToErrors() {
  nextTick(() => {
    errorBannerRef.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
}

function validateClient() {
  form.clearErrors();
  let valid = true;

  const trimmedName = String(form.name ?? '').trim();
  if (!trimmedName) {
    form.setError('name', 'Series name is required.');
    valid = false;
  } else if (trimmedName.length > 120) {
    form.setError('name', 'Series name may not exceed 120 characters.');
    valid = false;
  }

  if (!form.game_id) {
    form.setError('game_id', 'Please select a game.');
    valid = false;
  }

  if (String(form.description ?? '').length > 2000) {
    form.setError('description', 'Description may not exceed 2,000 characters.');
    valid = false;
  }

  const trimmedWhatsapp = String(form.whatsapp_number ?? '').trim();
  if (trimmedWhatsapp !== '' && !/^\+?[\d\s\-]{7,20}$/.test(trimmedWhatsapp)) {
    form.setError('whatsapp_number', 'Please enter a valid WhatsApp number with country code (e.g. +919876543210).');
    valid = false;
  }

  const matchesPerSession = Number(form.matches_per_session);
  if (!Number.isInteger(matchesPerSession) || matchesPerSession < 1 || matchesPerSession > 8) {
    form.setError('matches_per_session', 'Matches per lobby must be a whole number between 1 and 8.');
    valid = false;
  }

  const maxTeams = Number(form.max_teams_per_slot);
  if (!Number.isInteger(maxTeams) || maxTeams < 2 || maxTeams > 128) {
    form.setError('max_teams_per_slot', 'Max teams per lobby must be a whole number between 2 and 128.');
    valid = false;
  }

  const maxPlayers = Number(form.max_players_per_team);
  if (!Number.isInteger(maxPlayers) || maxPlayers < 1 || maxPlayers > 10) {
    form.setError('max_players_per_team', 'Max players per team must be a whole number between 1 and 10.');
    valid = false;
  }

  if (!form.days_of_week.length) {
    form.setError('days_of_week', 'Select at least one active weekday.');
    valid = false;
  }

  if (form.start_date && form.end_date && form.end_date < form.start_date) {
    form.setError('end_date', 'End date must be on or after the start date.');
    valid = false;
  }

  const opensHours = Number(form.booking_opens_hours_before);
  if (form.booking_opens_hours_before === '' || !Number.isInteger(opensHours) || opensHours < 0 || opensHours > 168) {
    form.setError('booking_opens_hours_before', 'Booking open window must be between 0 and 168 hours.');
    valid = false;
  }

  const closesMinutes = Number(form.booking_closes_minutes_before);
  if (form.booking_closes_minutes_before === '' || !Number.isInteger(closesMinutes) || closesMinutes < 0 || closesMinutes > 1440) {
    form.setError('booking_closes_minutes_before', 'Booking close window must be between 0 and 1,440 minutes.');
    valid = false;
  } else if (closesMinutes > 0 && opensHours * 60 <= closesMinutes) {
    form.setError(
      'booking_closes_minutes_before',
      'Booking must close after it opens (increase opening hours or reduce closing minutes).',
    );
    valid = false;
  }

  if (!form.slots.length) {
    form.setError('slots', 'Add at least one daily lobby.');
    valid = false;
  }

  form.slots.forEach((slot, idx) => {
    if (String(slot.label ?? '').length > 80) {
      form.setError(`slots.${idx}.label`, 'Lobby label may not exceed 80 characters.');
      valid = false;
    }
    if (!slot.start_time) {
      form.setError(`slots.${idx}.start_time`, 'Start time is required.');
      valid = false;
    }
    if (!slot.end_time) {
      form.setError(`slots.${idx}.end_time`, 'End time is required.');
      valid = false;
    }
    if (slot.start_time && slot.end_time && slot.end_time <= slot.start_time) {
      form.setError(`slots.${idx}.end_time`, 'End time must be after the start time.');
      valid = false;
    }
  });

  if (!valid) {
    scrollToErrors();
  }

  return valid;
}

function submit() {
  if (!validateClient()) return;
  form.transform((data) => ({
    ...data,
    name: String(data.name ?? '').trim(),
    points_system_id: data.points_system_id === '' || data.points_system_id == null
      ? null
      : Number(data.points_system_id),
  })).post('/organizer/scrims', {
    onError: () => scrollToErrors(),
  });
}
</script>
