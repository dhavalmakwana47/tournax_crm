<template>
  <Head :title="`Register — ${series.name} — TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full py-5 sm:py-10 overflow-x-hidden">
      <div class="max-w-4xl mx-auto px-3.5 sm:px-6 space-y-5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <Link
            :href="`/scrims/${series.slug}`"
            class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-medium text-zinc-300 transition-colors"
          >
            <i class="bi bi-arrow-left"></i>
            <span>Back to Scrim Details</span>
          </Link>
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gold/15 border border-gold/40 text-[10px] font-bold uppercase tracking-wider text-zinc-100">
            Scrim Participation
          </span>
        </div>

        <section class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4 min-w-0">
          <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
              <span v-if="series.game?.name" class="px-2 py-0.5 rounded-md bg-elevated border border-line font-semibold text-zinc-200">
                {{ series.game.name }}
              </span>
              <span class="px-2 py-0.5 rounded-md bg-canvas border border-line font-mono uppercase text-zinc-300">
                {{ series.mode }}
              </span>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
              <h1 class="text-lg sm:text-2xl font-bold text-zinc-100 leading-snug break-words">
                {{ series.name }} — Team Participation Form
              </h1>
              <WhatsAppChatButton
                v-if="series.whatsapp_number"
                :whatsapp-number="series.whatsapp_number"
                event-type="scrim"
                :event-name="series.name"
                :page-path="series.detail_url || `/scrims/${series.slug}`"
                variant="default"
                class="self-start shrink-0"
              />
            </div>
            <p class="text-xs text-zinc-400">
              Pick an open lobby and register your squad with a full player roster.
              Confirmation is per lobby
              {{ series.auto_confirm_bookings ? '(auto-confirm when capacity allows)' : '(organizer approval may be required)' }}.
            </p>
            <div
              v-if="series.description"
              class="rounded-xl bg-canvas border border-line p-3.5 space-y-1.5"
            >
              <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">About this scrim</p>
              <p class="text-xs text-zinc-300 leading-relaxed whitespace-pre-wrap break-words">
                {{ series.description }}
              </p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-line text-xs">
            <div class="p-3 rounded-xl bg-canvas border border-line">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Capacity / Lobby</p>
              <p class="font-mono font-bold text-zinc-100 mt-1">{{ series.max_teams_per_slot }} teams</p>
            </div>
            <div class="p-3 rounded-xl bg-canvas border border-line">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Roster Limit</p>
              <p class="font-mono font-bold text-zinc-100 mt-1">1 – {{ maxPlayers }} player{{ maxPlayers === 1 ? '' : 's' }}</p>
            </div>
            <div class="p-3 rounded-xl bg-canvas border border-line">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Matches</p>
              <p class="font-mono font-bold text-zinc-100 mt-1">{{ series.matches_per_session }} / lobby</p>
            </div>
          </div>
        </section>

        <!-- Success receipt -->
        <section
          v-if="showingReceipt"
          class="bg-surface border border-emerald-500/35 rounded-2xl p-4 sm:p-6 space-y-4 min-w-0"
        >
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-center justify-center flex-shrink-0">
              <i class="bi bi-check2-circle text-lg"></i>
            </div>
            <div class="space-y-1.5 min-w-0 flex-1">
              <h2 class="text-base font-bold text-zinc-100">Participation Submitted!</h2>
              <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed">
                Your squad <strong class="text-white">{{ submittedBooking.team_name }}</strong>
                <span v-if="submittedBooking.short_name" class="font-mono text-blue-300">[{{ submittedBooking.short_name }}]</span>
                with {{ submittedBooking.player_count }} player(s) was submitted
                <span v-if="submittedBooking.session_label"> for <strong class="text-white">{{ submittedBooking.session_label }}</strong></span>.
                Save your reference code below to check your booking status anytime.
              </p>
            </div>
          </div>

          <div
            v-if="submittedBooking.reference_code"
            class="p-3.5 rounded-xl bg-canvas border border-line flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div>
              <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500 block">
                Tracking Reference Code
              </span>
              <span class="text-base sm:text-lg font-mono font-extrabold text-blue-300 tracking-wider">
                {{ submittedBooking.reference_code }}
              </span>
            </div>
            <button
              type="button"
              class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer w-full sm:w-auto"
              @click="copyReferenceCode(submittedBooking.reference_code)"
            >
              <i :class="['bi', refCopied ? 'bi-check2 text-emerald-400' : 'bi-clipboard']"></i>
              <span>{{ refCopied ? 'Copied!' : 'Copy Reference Code' }}</span>
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <a
              v-if="organizerWhatsAppUrl"
              :href="organizerWhatsAppUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors"
            >
              <i class="bi bi-whatsapp text-sm"></i>
              <span>Inform Organiser on WhatsApp</span>
            </a>
            <button
              type="button"
              class="inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer"
              @click="copyWhatsAppMessage"
            >
              <i :class="['bi', waMsgCopied ? 'bi-check2 text-emerald-400' : 'bi-chat-left-text']"></i>
              <span>{{ waMsgCopied ? 'Message Copied!' : 'Copy WhatsApp Message' }}</span>
            </button>
            <Link
              :href="`/scrims/${series.slug}`"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold transition-colors"
            >
              Back to Scrim
            </Link>
            <button
              v-if="isLoggedInPlayer"
              type="button"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-elevated border border-line text-xs font-semibold text-zinc-200 cursor-pointer"
              @click="showNewSubmissionForm = true"
            >
              Register another squad
            </button>
            <span :class="lookupStatusBadgeClass(submittedBooking.status)">
              {{ lookupStatusLabel(submittedBooking.status) }}
            </span>
          </div>
        </section>

        <!-- Status lookup -->
        <section class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
          <div class="min-w-0">
            <h2 class="text-sm font-bold text-zinc-100 flex items-center gap-2">
              <i class="bi bi-search text-gold-light"></i>
              <span>Check Booking Status</span>
            </h2>
            <p class="text-xs text-zinc-400 mt-0.5">
              Already submitted your squad? Enter your reference code (e.g. SX-A7K2P9) to track status anytime.
            </p>
          </div>

          <form class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5" @submit.prevent="submitLookup">
            <input
              v-model="lookupCodeInput"
              type="text"
              maxlength="20"
              placeholder="Enter reference code (e.g. SX-XXXXXX)"
              class="flex-1 min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-xs font-mono uppercase text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-gold"
            />
            <button
              type="submit"
              :disabled="!lookupCodeInput.trim() || lookupLoading"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line disabled:opacity-50 border border-line text-xs font-semibold text-zinc-100 transition-colors cursor-pointer flex-shrink-0"
            >
              <i v-if="lookupLoading" class="bi bi-arrow-repeat animate-spin"></i>
              <i v-else class="bi bi-check2-square"></i>
              <span>{{ lookupLoading ? 'Checking...' : 'Check Status' }}</span>
            </button>
          </form>

          <div
            v-if="lookupResult"
            class="p-4 rounded-xl bg-canvas border border-line space-y-2.5"
          >
            <template v-if="lookupResult.found && lookupResult.booking">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                  <span class="px-2 py-0.5 rounded bg-elevated border border-line font-mono text-[11px] font-bold text-blue-300">
                    {{ lookupResult.booking.reference_code }}
                  </span>
                  <h3 class="text-sm font-bold text-zinc-100 break-words">
                    {{ lookupResult.booking.team_name }}
                    <span v-if="lookupResult.booking.short_name" class="font-mono text-xs text-blue-300">
                      [{{ lookupResult.booking.short_name }}]
                    </span>
                  </h3>
                </div>
                <span :class="lookupStatusBadgeClass(lookupResult.booking.status)">
                  {{ lookupStatusLabel(lookupResult.booking.status) }}
                </span>
              </div>
              <p class="text-xs text-zinc-400">
                {{ lookupResult.booking.player_count }} player(s)
                <span v-if="lookupResult.booking.session_label"> · {{ lookupResult.booking.session_label }}</span>
                <span v-if="lookupResult.booking.session_date"> · {{ lookupResult.booking.session_date }}</span>
                <span v-if="lookupResult.booking.submitted_at"> · Submitted {{ formatLookupDate(lookupResult.booking.submitted_at) }}</span>
                <span v-if="lookupResult.booking.reviewed_at"> · Reviewed {{ formatLookupDate(lookupResult.booking.reviewed_at) }}</span>
              </p>
              <p
                v-if="lookupResult.booking.status === 'rejected' && lookupResult.booking.rejection_reason"
                class="p-2.5 rounded-lg bg-red-500/10 border border-red-500/30 text-xs text-red-300 break-words"
              >
                Organiser Note: {{ lookupResult.booking.rejection_reason }}
              </p>
            </template>
            <p v-else class="text-xs text-amber-300 flex items-center gap-2">
              <i class="bi bi-exclamation-circle"></i>
              <span>No booking found with code <strong class="font-mono">{{ lookupResult.query }}</strong> for this scrim.</span>
            </p>
          </div>
        </section>

        <div
          v-if="!isLoggedIn && !showingReceipt"
          class="bg-surface border border-line rounded-2xl p-4 sm:p-6 text-center space-y-3"
        >
          <p class="text-sm text-zinc-300">Sign in as a player to register your squad for an open lobby.</p>
          <div class="flex flex-wrap items-center justify-center gap-2.5">
            <Link
              :href="portalLoginHref"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold"
            >
              Sign in as Player
            </Link>
            <Link
              href="/portal/register?role=player"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold"
            >
              Create Player Account
            </Link>
          </div>
        </div>

        <div
          v-else-if="isLoggedIn && !isLoggedInPlayer && !showingReceipt"
          class="bg-surface border border-amber-500/35 rounded-2xl p-5 sm:p-7 text-center space-y-3"
        >
          <div class="w-11 h-11 rounded-2xl bg-amber-500/15 border border-amber-500/30 text-amber-300 mx-auto flex items-center justify-center">
            <i class="bi bi-shield-exclamation text-lg"></i>
          </div>
          <h2 class="text-base font-bold text-zinc-100">Player Account Required to Register</h2>
          <p class="text-xs sm:text-sm text-zinc-400 max-w-lg mx-auto leading-relaxed">
            You are signed in as an organizer or staff account. Only player accounts can register squads into scrims.
          </p>
          <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
            <Link
              :href="`/scrims/${series.slug}`"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold"
            >
              Back to Scrim
            </Link>
            <Link
              href="/organizer/dashboard"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold"
            >
              Go to Organizer Dashboard
            </Link>
          </div>
        </div>

        <form
          v-if="isLoggedInPlayer && !showingReceipt"
          class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5 min-w-0"
          @submit.prevent="submit"
        >
          <div
            v-if="formHasVisibleErrors"
            class="p-3.5 rounded-xl bg-red-500/10 border border-red-500/35 text-xs text-red-200"
          >
            <p class="font-semibold">Please fix the highlighted fields below before submitting.</p>
            <p v-if="form.errors.players" class="mt-1">{{ form.errors.players }}</p>
          </div>

          <div class="space-y-2">
            <label class="block text-[11px] font-semibold text-zinc-400 uppercase">1. Lobby date</label>
            <ScrimDateNav :date="filters.date" label="" @change="changeDate" />
          </div>

          <div class="space-y-2">
            <label class="block text-[11px] font-semibold text-zinc-400 uppercase">2. Lobby *</label>
            <div v-if="sessions.length === 0" class="rounded-xl border border-dashed border-line p-6 text-center text-xs text-zinc-500">
              No lobbies on this date.
            </div>
            <div v-else class="space-y-2">
              <label
                v-for="session in sessions"
                :key="session.id"
                :class="[
                  'flex items-center justify-between gap-3 rounded-xl border px-3.5 py-3 transition-colors',
                  session.bookable === false
                    ? 'bg-canvas/60 border-line opacity-70 cursor-not-allowed'
                    : Number(form.session_id) === Number(session.id)
                      ? 'bg-gold/10 border-gold cursor-pointer'
                      : 'bg-canvas border-line hover:border-zinc-600 cursor-pointer',
                ]"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <input
                    v-model="form.session_id"
                    type="radio"
                    :value="String(session.id)"
                    class="accent-gold"
                    :disabled="session.bookable === false"
                  />
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-zinc-100">{{ session.slot_label }}</p>
                    <p class="text-[10px] text-zinc-500">
                      {{ session.starts_at }}–{{ session.ends_at }}
                      · {{ session.confirmed_count }}/{{ session.capacity }}
                      · {{ session.spots_left }} left
                      <span v-if="session.bookable === false" class="text-amber-400 font-semibold">
                        · {{ sessionStatusHint(session) }}
                      </span>
                    </p>
                  </div>
                </div>
              </label>
            </div>
            <p v-if="form.errors.session_id" class="text-[11px] text-red-400">{{ form.errors.session_id }}</p>
          </div>

          <div class="space-y-3 pt-2 border-t border-line">
            <p class="text-[11px] font-semibold text-zinc-400 uppercase">3. Squad</p>

            <div v-if="presets.length" class="space-y-2">
              <label class="block text-[11px] font-medium text-zinc-400">Use saved squad preset (optional)</label>
              <select v-model="form.preset_id" class="w-full rounded-xl bg-canvas border border-line px-3.5 py-2.5 text-xs text-zinc-100">
                <option value="">Create new squad with roster…</option>
                <option v-for="preset in presets" :key="preset.id" :value="String(preset.id)">
                  {{ preset.name }}{{ preset.short_name ? ` [${preset.short_name}]` : '' }}{{ preset.is_default ? ' (default)' : '' }}
                </option>
              </select>
              <p v-if="form.preset_id" class="text-[11px] text-zinc-500">
                Saved preset roster is used as-is. Switch to “Create new squad” to add players and search.
              </p>
            </div>

            <div v-if="!form.preset_id" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <label class="block sm:col-span-2">
                <span class="text-[11px] font-medium text-zinc-400">Team name *</span>
                <input
                  v-model="form.name"
                  type="text"
                  maxlength="40"
                  required
                  class="mt-1 w-full rounded-xl bg-canvas border border-line px-3.5 py-2.5 text-xs text-zinc-100"
                  placeholder="e.g. Team Soul"
                />
                <p v-if="form.errors.name" class="text-[11px] text-red-400 mt-1">{{ form.errors.name }}</p>
              </label>
              <label class="block">
                <span class="text-[11px] font-medium text-zinc-400">Tag</span>
                <input
                  v-model="form.short_name"
                  type="text"
                  maxlength="6"
                  class="mt-1 w-full rounded-xl bg-canvas border border-line px-3.5 py-2.5 text-xs text-zinc-100 uppercase"
                  placeholder="SOUL"
                />
              </label>
            </div>

            <div
              v-if="!form.preset_id && isLoggedInPlayer && savedLineups.length"
              class="flex flex-col sm:flex-row sm:items-end gap-2 p-3 rounded-xl bg-canvas border border-line"
            >
              <label class="flex-1 min-w-0">
                <span class="text-[11px] font-medium text-zinc-400">Autofill from saved preset</span>
                <select
                  v-model="selectedLineupKey"
                  class="mt-1 w-full rounded-xl bg-surface border border-line px-3 py-2 text-xs text-zinc-100"
                >
                  <option v-for="lineup in savedLineups" :key="lineup.key" :value="lineup.key">
                    {{ lineup.label || lineup.team_name }}{{ lineup.is_default ? ' (default)' : '' }}
                  </option>
                </select>
              </label>
              <button
                type="button"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 cursor-pointer"
                @click="applySavedLineup"
              >
                <i class="bi bi-magic"></i>
                Apply
              </button>
            </div>
            <p v-if="autofillNotice" class="text-[11px] text-emerald-300">{{ autofillNotice }}</p>
          </div>

          <!-- Player roster (new squad only) -->
          <div v-if="!form.preset_id" class="pt-5 border-t border-line space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="min-w-0">
                <h2 class="text-sm font-bold text-zinc-100 flex flex-wrap items-center gap-2">
                  <span>4. Player Roster</span>
                  <span class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[11px] font-mono text-blue-300">
                    {{ form.players.length }} / {{ maxPlayers }} Players
                  </span>
                </h2>
                <p class="text-xs text-zinc-400 mt-0.5 leading-relaxed">
                  Sized for <span class="uppercase font-semibold text-zinc-200">{{ series.mode }}</span> mode
                  (max {{ maxPlayers }} player{{ maxPlayers === 1 ? '' : 's' }} per team).
                </p>
              </div>

              <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <button
                  v-if="isLoggedInPlayer && defaultGameProfile"
                  type="button"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-emerald-950/40 hover:bg-emerald-950/70 border border-emerald-500/30 text-xs font-semibold text-emerald-300 transition-colors cursor-pointer"
                  :title="`Fill Slot #1 with ${defaultGameProfile.in_game_name} (${defaultGameProfile.game_uid})`"
                  @click="fillMyGameProfile"
                >
                  <i class="bi bi-person-badge"></i>
                  <span>Fill My IGN / UID</span>
                </button>

                <button
                  v-if="isLoggedInPlayer"
                  type="button"
                  :disabled="savingLineup"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-cyan-950/40 hover:bg-cyan-950/70 disabled:opacity-50 border border-cyan-500/30 text-xs font-semibold text-cyan-300 transition-colors cursor-pointer"
                  @click="saveCurrentLineup"
                >
                  <i class="bi bi-bookmark-plus"></i>
                  <span>{{ savingLineup ? 'Saving Preset...' : 'Save Current Lineup' }}</span>
                </button>

                <button
                  v-if="maxPlayers > 1 && form.players.length < maxPlayers"
                  type="button"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer"
                  @click="addPlayer"
                >
                  <i class="bi bi-person-plus"></i>
                  <span>Add Player ({{ form.players.length }}/{{ maxPlayers }})</span>
                </button>
              </div>
            </div>

            <p v-if="form.errors.players" class="text-xs text-red-400 break-words">{{ form.errors.players }}</p>

            <div class="space-y-3">
              <div
                v-for="(player, idx) in form.players"
                :key="idx"
                class="p-3.5 sm:p-4 rounded-xl bg-canvas border border-line space-y-3 min-w-0"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-semibold text-zinc-300">
                    Player #{{ idx + 1 }}
                    <span v-if="idx === 0" class="text-[10px] text-blue-300 ml-1">(Primary / Captain)</span>
                  </span>

                  <div class="flex items-center gap-2">
                    <button
                      v-if="player.user_id"
                      type="button"
                      class="inline-flex items-center gap-1 text-[11px] text-amber-300/90 hover:text-amber-200 cursor-pointer"
                      title="Remove account link so this slot is guest-only"
                      @click="unlinkPlayerAccount(idx)"
                    >
                      <i class="bi bi-link-45deg"></i>
                      <span>Unlink account</span>
                    </button>
                    <button
                      v-if="form.players.length > 1"
                      type="button"
                      class="inline-flex items-center gap-1 text-[11px] text-zinc-400 hover:text-red-400 cursor-pointer"
                      @click="removePlayer(idx)"
                    >
                      <i class="bi bi-trash"></i>
                      <span>Remove</span>
                    </button>
                  </div>
                </div>

                <p
                  v-if="player.user_id"
                  class="text-[11px] text-amber-300/90 rounded-lg border border-amber-500/25 bg-amber-500/10 px-2.5 py-1.5"
                >
                  Linked to a registered account
                  <span v-if="isOwnLinkedSlot(idx)">(yours — auto-filled even if search is empty)</span>.
                  Duplicate-squad checks use this link, not only IGN/UID.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3">
                  <div v-if="isLoggedInPlayer" class="sm:col-span-2 md:col-span-12 min-w-0 relative">
                    <label class="block text-[11px] font-medium text-zinc-400 mb-1">
                      Search Registered Player <span class="text-zinc-500">(optional — autofills IGN &amp; UID)</span>
                    </label>
                    <div class="relative">
                      <input
                        v-model="playerSearchQuery[idx]"
                        type="text"
                        autocomplete="off"
                        placeholder="Type name or username to search..."
                        class="w-full min-w-0 px-3 py-2 bg-surface border border-line rounded-xl text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-gold"
                        @input="onPlayerSearchInput(idx)"
                        @blur="closeSearch(idx)"
                      />
                      <span v-if="playerSearchLoading[idx]" class="absolute right-3 top-1/2 -translate-y-1/2">
                        <i class="bi bi-arrow-repeat animate-spin text-zinc-400 text-xs"></i>
                      </span>
                    </div>
                    <div
                      v-if="playerSearchOpen[idx] && playerSearchResults[idx].length > 0"
                      class="absolute z-20 mt-1 w-full bg-elevated border border-line rounded-xl shadow-xl overflow-hidden"
                    >
                      <button
                        v-for="user in playerSearchResults[idx]"
                        :key="user.id"
                        type="button"
                        class="w-full text-left px-3.5 py-2.5 hover:bg-line transition-colors flex items-center justify-between gap-3 border-b border-line/50 last:border-0"
                        @mousedown.prevent="selectSearchedPlayer(idx, user)"
                      >
                        <div class="min-w-0">
                          <p class="text-xs font-semibold text-zinc-100 truncate">{{ user.name }}</p>
                          <p v-if="user.username" class="text-[11px] text-zinc-400">@{{ user.username }}</p>
                        </div>
                        <div class="text-right shrink-0">
                          <template v-if="(user.game_profiles || []).length > 0">
                            <p class="text-[11px] font-mono text-blue-300">
                              {{ (user.game_profiles.find((p) => p.game_id == series.game?.id) || user.game_profiles[0])?.in_game_name }}
                            </p>
                            <p class="text-[10px] text-zinc-500 font-mono">
                              UID: {{ (user.game_profiles.find((p) => p.game_id == series.game?.id) || user.game_profiles[0])?.game_uid }}
                            </p>
                          </template>
                          <p v-else class="text-[11px] text-zinc-500 italic">No game profile</p>
                        </div>
                      </button>
                    </div>
                  </div>

                  <div class="sm:col-span-2 md:col-span-5 min-w-0">
                    <label class="block text-[11px] font-medium text-zinc-400 mb-1">
                      In-Game Name (IGN) <span class="text-red-400">*</span>
                    </label>
                    <input
                      :value="player.name"
                      type="text"
                      required
                      maxlength="20"
                      placeholder="e.g. MortalOP"
                      class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                      @input="onPlayerFieldEdit(idx, 'name', $event.target.value)"
                    />
                    <p v-if="form.errors[`players.${idx}.name`]" class="text-[11px] text-red-400 mt-1 break-words">
                      {{ form.errors[`players.${idx}.name`] }}
                    </p>
                  </div>

                  <div class="md:col-span-4 min-w-0">
                    <label class="block text-[11px] font-medium text-zinc-400 mb-1">
                      Game UID <span class="text-red-400">*</span>
                    </label>
                    <UidInput
                      :model-value="player.game_uid"
                      required
                      placeholder="e.g. 5123456789"
                      input-class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs font-mono text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                      @update:model-value="onPlayerFieldEdit(idx, 'game_uid', $event)"
                    />
                    <p v-if="form.errors[`players.${idx}.game_uid`]" class="text-[11px] text-red-400 mt-1 break-words">
                      {{ form.errors[`players.${idx}.game_uid`] }}
                    </p>
                  </div>

                  <div class="md:col-span-3 min-w-0">
                    <label class="block text-[11px] font-medium text-zinc-400 mb-1">
                      Role <span class="text-red-400">*</span>
                    </label>
                    <select
                      v-model="player.role"
                      required
                      class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs text-zinc-100 focus:outline-none focus:border-gold"
                    >
                      <option v-for="role in playerRoles" :key="role.value" :value="role.value">
                        {{ role.label }}
                      </option>
                    </select>
                    <p v-if="form.errors[`players.${idx}.role`]" class="text-[11px] text-red-400 mt-1 break-words">
                      {{ form.errors[`players.${idx}.role`] }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-line">
            <p class="text-xs text-zinc-500 leading-relaxed">
              {{ form.preset_id
                ? 'Booking your saved squad preset into the selected lobby.'
                : 'Submitting creates your squad roster and books the selected lobby.' }}
            </p>
            <div class="flex justify-end gap-2 flex-shrink-0">
              <Link
                :href="`/scrims/${series.slug}`"
                class="px-4 py-2.5 rounded-xl bg-elevated border border-line text-xs font-bold text-zinc-300"
              >
                Cancel
              </Link>
              <button
                type="submit"
                :disabled="submitting || !form.session_id || sessions.length === 0"
                class="px-5 py-2.5 rounded-xl tx-gold-btn disabled:opacity-50 text-xs font-bold cursor-pointer"
              >
                <i v-if="submitting" class="bi bi-arrow-repeat animate-spin mr-1"></i>
                {{ submitting ? 'Submitting...' : 'Submit Participation' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <WhatsAppInformModal
      :show="showWhatsAppPopup"
      :whatsapp-url="organizerWhatsAppUrl"
      :message="organizerWhatsAppMessage"
      :reference-code="submittedBooking?.reference_code || ''"
      @close="showWhatsAppPopup = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import UidInput from '@/Components/Form/UidInput.vue';
import {
  applyValidationErrors,
  validateNumericUid,
  validatePlayerIgn,
} from '@/Utils/formValidation';
import {
  buildRegistrationWhatsAppMessage,
  buildWhatsAppShareUrl,
} from '@/Utils/whatsapp';
import WhatsAppInformModal from '@/Components/Public/WhatsAppInformModal.vue';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  presets: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ date: '' }) },
  isPlayer: { type: Boolean, default: false },
  isLoggedIn: { type: Boolean, default: false },
  playerRoles: { type: Array, default: () => [] },
  savedLineups: { type: Array, default: () => [] },
  defaultGameProfile: { type: Object, default: null },
  submittedBooking: { type: Object, default: null },
  lookupResult: { type: Object, default: null },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isLoggedIn = computed(() => props.isLoggedIn || Boolean(authUser.value));
const isLoggedInPlayer = computed(
  () => props.isPlayer || Boolean(authUser.value?.roles?.includes('Player')),
);

const portalLoginHref = computed(() => {
  const date = props.filters?.date ? `?date=${encodeURIComponent(props.filters.date)}` : '';
  const returnTo = `/scrims/${props.series.slug}/register${date}`;
  return `/portal/login?role=player&redirect=${encodeURIComponent(returnTo)}`;
});

const showNewSubmissionForm = ref(false);
const showingReceipt = computed(
  () => Boolean(props.submittedBooking) && !showNewSubmissionForm.value,
);

const refCopied = ref(false);
const waMsgCopied = ref(false);
const showWhatsAppPopup = ref(false);
const lookupCodeInput = ref(props.lookupResult?.query || '');
const lookupLoading = ref(false);

const organizerWhatsAppMessage = computed(() => {
  if (!props.submittedBooking) return '';
  return buildRegistrationWhatsAppMessage({
    eventType: 'scrim',
    eventName: props.series?.name || 'Scrim',
    teamName: props.submittedBooking.team_name || 'Squad',
    shortName: props.submittedBooking.short_name || '',
    playerCount: Number(props.submittedBooking.player_count || 0),
    referenceCode: props.submittedBooking.reference_code || '',
    statusLabel: lookupStatusLabel(props.submittedBooking.status),
    lobbyLabel: props.submittedBooking.session_label || '',
    lobbyDate: props.submittedBooking.session_date || props.filters?.date || '',
  });
});

const organizerWhatsAppUrl = computed(() =>
  buildWhatsAppShareUrl(
    props.series?.whatsapp_number,
    organizerWhatsAppMessage.value,
  ),
);

watch(
  () => props.submittedBooking?.id,
  (id) => {
    if (id && !showNewSubmissionForm.value && organizerWhatsAppUrl.value) {
      showWhatsAppPopup.value = true;
    }
  },
  { immediate: true },
);

const copyWhatsAppMessage = async () => {
  if (!organizerWhatsAppMessage.value || typeof navigator === 'undefined') return;
  try {
    await navigator.clipboard.writeText(organizerWhatsAppMessage.value);
    waMsgCopied.value = true;
    setTimeout(() => {
      waMsgCopied.value = false;
    }, 2000);
  } catch {
    waMsgCopied.value = false;
  }
};

const copyReferenceCode = async (code) => {
  if (!code || typeof navigator === 'undefined') return;
  try {
    await navigator.clipboard.writeText(code);
    refCopied.value = true;
    setTimeout(() => {
      refCopied.value = false;
    }, 2000);
  } catch {
    refCopied.value = false;
  }
};

const sessionStatusHint = (session) => {
  if (session?.not_bookable_reason) return session.not_bookable_reason;
  if (session?.spots_left === 0) return 'lobby full';
  if (session?.status === 'locked') return 'locked — booking closed';
  if (session?.status === 'live') return 'live — booking closed';
  if (session?.status === 'completed') return 'completed';
  return 'not open for booking';
};

const lookupStatusLabel = (status) => {
  if (status === 'confirmed') return 'Confirmed';
  if (status === 'waitlisted') return 'Waitlisted';
  if (status === 'rejected') return 'Rejected';
  if (status === 'cancelled') return 'Cancelled';
  return 'Pending Organiser Approval';
};

const lookupStatusBadgeClass = (status) => {
  const base = 'px-2.5 py-1 rounded-lg border text-[11px] font-bold flex-shrink-0';
  if (status === 'confirmed') return `${base} bg-emerald-500/15 border-emerald-500/35 text-emerald-300`;
  if (status === 'waitlisted') return `${base} bg-blue-500/15 border-blue-500/35 text-blue-300`;
  if (status === 'rejected' || status === 'cancelled') return `${base} bg-red-500/15 border-red-500/35 text-red-300`;
  return `${base} bg-amber-500/15 border-amber-500/35 text-amber-300`;
};

const formatLookupDate = (value) => {
  if (!value) return '';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleString(undefined, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const submitLookup = () => {
  const code = lookupCodeInput.value.trim().toUpperCase();
  if (!code) return;
  lookupLoading.value = true;
  router.get(
    `/scrims/${props.series.slug}/register`,
    { ref: code, date: props.filters?.date || undefined },
    {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => {
        lookupLoading.value = false;
      },
    },
  );
};

const maxPlayers = computed(() =>
  Math.max(1, Number(props.series?.max_players_per_team || 4)),
);

const createEmptyPlayer = (index) => ({
  user_id: null,
  name: '',
  game_uid: '',
  role: index === 0 ? 'igl' : 'fragger',
  country: '',
});

const defaultLineup = props.savedLineups?.find((item) => item.is_default) || props.savedLineups?.[0] || null;
const selectedLineupKey = ref(defaultLineup?.key || '');
const autofillNotice = ref('');
const savingLineup = ref(false);
const submitting = ref(false);

const buildInitialPlayers = () => {
  const row = createEmptyPlayer(0);
  if (isLoggedInPlayer.value && props.defaultGameProfile) {
    row.user_id = authUser.value?.id || null;
    row.name = props.defaultGameProfile.in_game_name || '';
    row.game_uid = props.defaultGameProfile.game_uid || '';
    row.role = props.defaultGameProfile.preferred_role || row.role;
  }
  return [row];
};

const initialPlayers = buildInitialPlayers();

const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
const firstBookableSession = (list) =>
  (list || []).find((s) => s.bookable !== false) || (list || [])[0] || null;

const initialSession = params?.get('session_id')
  || (firstBookableSession(props.sessions) ? String(firstBookableSession(props.sessions).id) : '');

const form = useForm({
  session_id: initialSession,
  preset_id: '',
  name: '',
  short_name: '',
  country: 'IN',
  players: initialPlayers,
});

watch(() => props.sessions, (sessions) => {
  const selected = sessions.find((s) => String(s.id) === String(form.session_id));
  if (!selected || selected.bookable === false) {
    const next = firstBookableSession(sessions);
    form.session_id = next ? String(next.id) : '';
  }
}, { deep: true });

const playerSearchQuery = ref([]);
const playerSearchResults = ref([]);
const playerSearchLoading = ref([]);
const playerSearchOpen = ref([]);
let playerSearchTimers = [];

const initSearchSlots = (count) => {
  playerSearchQuery.value = Array(count).fill('');
  playerSearchResults.value = Array(count).fill([]);
  playerSearchLoading.value = Array(count).fill(false);
  playerSearchOpen.value = Array(count).fill(false);
  playerSearchTimers = Array(count).fill(null);
};

initSearchSlots(initialPlayers.length);

const formHasVisibleErrors = computed(() => Object.keys(form.errors || {}).length > 0);

const scrollToFirstError = () => {
  if (typeof document === 'undefined') return;
  requestAnimationFrame(() => {
    const el = document.querySelector('.text-red-400, .border-red-500\\/35');
    el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
};

const pruneEmptyPlayers = () => {
  const filled = form.players.filter((p) => {
    const name = (p.name || '').trim();
    const uid = (p.game_uid || '').trim();
    return name !== '' || uid !== '' || p.user_id;
  });

  if (filled.length === 0) {
    form.players = [createEmptyPlayer(0)];
    initSearchSlots(1);
    return;
  }

  if (filled.length !== form.players.length) {
    form.players = filled.slice(0, maxPlayers.value);
    initSearchSlots(form.players.length);
  }
};

const onPlayerSearchInput = (idx) => {
  clearTimeout(playerSearchTimers[idx]);
  const q = (playerSearchQuery.value[idx] || '').trim();
  if (q.length < 2) {
    playerSearchResults.value[idx] = [];
    playerSearchOpen.value[idx] = false;
    return;
  }
  playerSearchLoading.value[idx] = true;
  playerSearchTimers[idx] = setTimeout(async () => {
    try {
      const { data } = await axios.get('/player/players/search', { params: { q } });
      playerSearchResults.value[idx] = data.data || [];
      playerSearchOpen.value[idx] = playerSearchResults.value[idx].length > 0;
    } catch {
      playerSearchResults.value[idx] = [];
    } finally {
      playerSearchLoading.value[idx] = false;
    }
  }, 300);
};

const selectSearchedPlayer = (idx, user) => {
  const profile = (user.game_profiles || []).find(
    (p) => Number(p.game_id) === Number(props.series?.game?.id),
  ) || user.game_profiles?.[0] || null;

  form.players[idx] = {
    ...form.players[idx],
    user_id: user.id || null,
    name: profile?.in_game_name || user.name || form.players[idx].name,
    game_uid: profile?.game_uid || form.players[idx].game_uid,
    role: profile?.preferred_role || form.players[idx].role,
  };

  playerSearchQuery.value[idx] = user.name + (user.username ? ` @${user.username}` : '');
  playerSearchOpen.value[idx] = false;
  playerSearchResults.value[idx] = [];
};

const isOwnLinkedSlot = (idx) => {
  const player = form.players[idx];
  return Boolean(player?.user_id && authUser.value?.id && Number(player.user_id) === Number(authUser.value.id));
};

const unlinkPlayerAccount = (idx) => {
  if (!form.players[idx]) return;
  form.players[idx] = {
    ...form.players[idx],
    user_id: null,
  };
  playerSearchQuery.value[idx] = '';
  playerSearchResults.value[idx] = [];
  playerSearchOpen.value[idx] = false;
  if (form.errors[`players.${idx}.name`]) {
    delete form.errors[`players.${idx}.name`];
  }
};

/** Manual IGN/UID edits drop the account link so guest entry is not blocked by a hidden user_id. */
const onPlayerFieldEdit = (idx, field, value) => {
  const player = form.players[idx];
  if (!player) return;
  const next = { ...player, [field]: value };
  if (player.user_id) {
    next.user_id = null;
    playerSearchQuery.value[idx] = '';
  }
  form.players[idx] = next;
};

const closeSearch = (idx) => {
  setTimeout(() => {
    playerSearchOpen.value[idx] = false;
  }, 150);
};

const addPlayer = () => {
  if (form.players.length >= maxPlayers.value) return;
  form.players.push(createEmptyPlayer(form.players.length));
  playerSearchQuery.value.push('');
  playerSearchResults.value.push([]);
  playerSearchLoading.value.push(false);
  playerSearchOpen.value.push(false);
  playerSearchTimers.push(null);
};

const removePlayer = (index) => {
  if (form.players.length <= 1) return;
  form.players.splice(index, 1);
  playerSearchQuery.value.splice(index, 1);
  playerSearchResults.value.splice(index, 1);
  playerSearchLoading.value.splice(index, 1);
  playerSearchOpen.value.splice(index, 1);
  playerSearchTimers.splice(index, 1);
};

const applySavedLineup = () => {
  const chosen = props.savedLineups?.find((item) => item.key === selectedLineupKey.value);
  if (!chosen) return;

  form.name = chosen.team_name || form.name;
  form.short_name = chosen.short_name || '';
  form.country = chosen.country || form.country;

  const trimmed = (chosen.players || []).slice(0, maxPlayers.value).map((p, index) => ({
    user_id: p.user_id || null,
    name: p.name || '',
    game_uid: p.game_uid || '',
    role: p.role || (index === 0 ? 'igl' : 'fragger'),
    country: p.country || '',
  }));

  form.players = trimmed.length > 0
    ? trimmed
    : Array.from({ length: maxPlayers.value }, (_, index) => createEmptyPlayer(index));

  initSearchSlots(form.players.length);
  autofillNotice.value = `Lineup filled from "${chosen.team_name}". Review and submit when ready.`;
  setTimeout(() => {
    autofillNotice.value = '';
  }, 4000);
};

const fillMyGameProfile = () => {
  if (!props.defaultGameProfile || form.players.length === 0) return;

  form.players[0] = {
    ...form.players[0],
    user_id: authUser.value?.id || form.players[0].user_id,
    name: props.defaultGameProfile.in_game_name || form.players[0].name,
    game_uid: props.defaultGameProfile.game_uid || form.players[0].game_uid,
    role: props.defaultGameProfile.preferred_role || form.players[0].role,
  };

  autofillNotice.value = `Slot #1 filled from your saved Game Profile (${props.defaultGameProfile.in_game_name}).`;
  setTimeout(() => {
    autofillNotice.value = '';
  }, 4000);
};

const saveCurrentLineup = () => {
  const validPlayers = form.players
    .map((p) => ({
      user_id: p.user_id || null,
      name: (p.name || '').trim(),
      game_uid: (p.game_uid || '').trim(),
      role: p.role || 'fragger',
      country: (p.country || '').trim(),
    }))
    .filter((p) => p.name !== '' && p.game_uid !== '');

  if (!form.name.trim() || validPlayers.length === 0) {
    autofillNotice.value = 'Enter a Team Name and at least one player with IGN & Game UID before saving a preset.';
    return;
  }

  savingLineup.value = true;
  router.post(
    '/player/squads/presets',
    {
      name: form.name.trim(),
      short_name: form.short_name.trim() || null,
      country: form.country.trim() || null,
      game_id: props.series?.game?.id || null,
      players: validPlayers,
      is_default: props.savedLineups.length === 0,
    },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        autofillNotice.value = `Saved "${form.name.trim()}" to My Squads for future autofill.`;
      },
      onError: (errors) => {
        autofillNotice.value = errors.name || errors['players.0.game_uid'] || 'Unable to save squad preset.';
      },
      onFinish: () => {
        savingLineup.value = false;
      },
    },
  );
};

function changeDate(date) {
  router.get(`/scrims/${props.series.slug}/register`, { date }, { preserveState: true, replace: true });
}

function submit() {
  const usingPreset = Boolean(form.preset_id);
  const errors = {};

  if (!form.session_id) {
    errors.session_id = 'Please select an open lobby.';
  }

  if (!usingPreset) {
    pruneEmptyPlayers();

    const trimmedName = form.name.trim();
    if (trimmedName.length < 2 || trimmedName.length > 40) {
      errors.name = 'Team / squad name must be between 2 and 40 characters.';
    }
    if (form.short_name && form.short_name.trim().length > 6) {
      errors.short_name = 'Short tag cannot exceed 6 characters.';
    }

    const seenUids = new Set();
    const hasAnyPlayer = form.players.some(
      (p) => (p.name || '').trim() !== '' && (p.game_uid || '').trim() !== '',
    );
    if (!hasAnyPlayer) {
      errors.players = 'Please add at least one player with IGN and Game UID.';
    }

    form.players.forEach((player, idx) => {
      const ignError = validatePlayerIgn(player.name, { required: true, max: 20 });
      if (ignError) errors[`players.${idx}.name`] = ignError;

      const uidError = validateNumericUid(player.game_uid, { required: true, min: 2, max: 18 });
      if (uidError) {
        errors[`players.${idx}.game_uid`] = uidError;
      } else if (seenUids.has(player.game_uid.trim())) {
        errors[`players.${idx}.game_uid`] = `Duplicate Game UID '${player.game_uid}' inside your roster.`;
      } else {
        seenUids.add(player.game_uid.trim());
      }

      if (!player.role) {
        errors[`players.${idx}.role`] = 'Please choose a role for each player.';
      }
    });
  }

  if (!applyValidationErrors(form, errors)) {
    scrollToFirstError();
    return;
  }

  const presetId = form.preset_id === '' ? null : Number(form.preset_id);
  const payload = {
    session_id: Number(form.session_id),
    preset_id: presetId,
    name: presetId ? null : form.name,
    short_name: presetId ? null : (form.short_name || null),
    country: presetId ? null : (form.country || null),
  };

  if (!presetId) {
    payload.players = form.players.map((p) => ({
      user_id: p.user_id || null,
      name: (p.name || '').trim(),
      game_uid: (p.game_uid || '').trim(),
      role: p.role || 'fragger',
      country: (p.country || '').trim() || null,
    }));
  }

  submitting.value = true;
  router.post(`/scrims/${props.series.slug}/register`, payload, {
    preserveScroll: false,
    onSuccess: () => {
      showNewSubmissionForm.value = false;
      form.clearErrors();
      form.reset();
      const next = firstBookableSession(props.sessions);
      form.session_id = next ? String(next.id) : '';
      form.preset_id = '';
      form.players = buildInitialPlayers();
      initSearchSlots(form.players.length);
    },
    onError: (errors) => {
      form.clearErrors();
      Object.entries(errors || {}).forEach(([key, message]) => {
        form.setError(key, Array.isArray(message) ? message[0] : message);
      });
      scrollToFirstError();
    },
    onFinish: () => {
      submitting.value = false;
    },
  });
}
</script>
