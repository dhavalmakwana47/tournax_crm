<template>
  <Head :title="`Register Team - ${tournament.name} - TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full py-5 sm:py-10 overflow-x-hidden">
      <div class="max-w-4xl mx-auto px-3.5 sm:px-6 space-y-5 sm:space-y-6 min-w-0">
        <!-- Top Navigation & Tournament Card -->
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <Link
            :href="`/tournaments/${tournament.slug}`"
            class="inline-flex items-center gap-2 px-3 py-2 sm:py-1.5 rounded-xl bg-surface hover:bg-elevated border border-line text-xs font-medium text-zinc-300 transition-colors"
          >
            <i class="bi bi-arrow-left"></i>
            <span>Back to Tournament Details</span>
          </Link>

          <span :class="statusPillClass">
            <span :class="statusDotClass"></span>
            <span>{{ effectivePublicLabel }}</span>
          </span>
        </div>

        <section class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4 min-w-0">
          <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
            <div class="space-y-2 min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-[11px]">
                <span
                  v-if="tournament.game?.name"
                  class="px-2 py-0.5 rounded-md bg-elevated border border-line font-semibold text-zinc-200"
                >
                  {{ tournament.game.name }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-canvas border border-line font-mono uppercase text-zinc-300">
                  {{ tournament.mode }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-zinc-400 break-words max-w-full">
                  Hosted by {{ organizerName }}
                </span>
              </div>

              <h1 class="text-lg sm:text-2xl font-bold text-zinc-100 leading-snug break-words">
                {{ tournament.name }} — Team Participation Form
              </h1>
            </div>

            <WhatsAppChatButton
              v-if="tournament.whatsapp_number"
              :whatsapp-number="tournament.whatsapp_number"
              event-type="tournament"
              :event-name="tournament.name"
              :page-path="`/tournaments/${tournament.slug}`"
              variant="default"
              class="self-start shrink-0"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 pt-3 border-t border-line text-xs">
            <div class="lg:col-span-3 p-3 rounded-xl bg-canvas border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Team Slots</p>
              <p class="font-mono font-bold text-zinc-100 mt-1 break-words">
                {{ registrationSummary.joined_teams_count }} / {{ registrationSummary.max_teams }} Teams
                <span class="text-zinc-400 font-normal">({{ registrationSummary.remaining_slots }} left)</span>
              </p>
            </div>

            <div class="lg:col-span-3 p-3 rounded-xl bg-canvas border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Roster Limit</p>
              <p class="font-mono font-bold text-zinc-100 mt-1">
                1 – {{ maxPlayers }} Player{{ maxPlayers === 1 ? '' : 's' }} / Team
              </p>
            </div>

            <div class="sm:col-span-2 lg:col-span-6 p-3 rounded-xl bg-canvas border border-line min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-zinc-500">Registration Window</p>
              <div v-if="registrationSummary.has_window" class="mt-1 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-1 sm:gap-2 font-medium text-zinc-200 leading-snug break-words">
                <span>{{ formatDate(registrationSummary.registration_start) }}</span>
                <span class="hidden sm:inline text-zinc-500">→</span>
                <span class="text-zinc-400 sm:text-zinc-200">to {{ formatDate(registrationSummary.registration_end) }}</span>
              </div>
              <p v-else class="font-medium text-zinc-500 italic mt-1">Not configured</p>
            </div>
          </div>

          <!-- Live Closing / Opening Countdown Banner -->
          <div
            v-if="countdownDisplay"
            :class="[
              'p-3.5 sm:p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3',
              isClosingSoon
                ? 'bg-amber-500/10 border-amber-500/35'
                : effectiveState === 'open'
                  ? 'bg-emerald-500/10 border-emerald-500/25'
                  : 'bg-canvas border-line',
            ]"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <div
                :class="[
                  'w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 border',
                  isClosingSoon
                    ? 'bg-amber-500/15 border-amber-500/30 text-amber-300'
                    : effectiveState === 'open'
                      ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300'
                      : 'bg-elevated border-line text-amber-300',
                ]"
              >
                <i class="bi bi-stopwatch text-sm"></i>
              </div>
              <div class="min-w-0">
                <p class="text-xs font-bold text-zinc-100">
                  {{ effectiveState === 'open' ? 'Registration Closes In' : 'Registration Opens In' }}
                </p>
                <p class="text-[11px] text-zinc-400">
                  {{ isClosingSoon
                    ? 'Hurry up! Registration window is closing soon.'
                    : effectiveState === 'open'
                      ? 'Submit your squad request before the timer reaches zero.'
                      : 'Countdown until team submissions unlock.' }}
                </p>
              </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0 tabular-nums">
              <div
                v-if="countdownDisplay.days > 0"
                class="px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-center min-w-[46px]"
              >
                <span class="block text-sm sm:text-base font-mono font-bold text-white leading-none">
                  {{ padTwo(countdownDisplay.days) }}
                </span>
                <span class="block text-[9px] uppercase tracking-wider text-zinc-500 mt-0.5">Days</span>
              </div>
              <div class="px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-center min-w-[46px]">
                <span class="block text-sm sm:text-base font-mono font-bold text-white leading-none">
                  {{ padTwo(countdownDisplay.hours) }}
                </span>
                <span class="block text-[9px] uppercase tracking-wider text-zinc-500 mt-0.5">Hrs</span>
              </div>
              <div class="px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-center min-w-[46px]">
                <span class="block text-sm sm:text-base font-mono font-bold text-white leading-none">
                  {{ padTwo(countdownDisplay.minutes) }}
                </span>
                <span class="block text-[9px] uppercase tracking-wider text-zinc-500 mt-0.5">Min</span>
              </div>
              <div class="px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-center min-w-[46px]">
                <span
                  :class="[
                    'block text-sm sm:text-base font-mono font-bold leading-none',
                    isClosingSoon ? 'text-amber-300' : 'text-emerald-300',
                  ]"
                >
                  {{ padTwo(countdownDisplay.seconds) }}
                </span>
                <span class="block text-[9px] uppercase tracking-wider text-zinc-500 mt-0.5">Sec</span>
              </div>
            </div>
          </div>
        </section>

        <!-- Submission Receipt -->
        <section
          v-if="showingReceipt"
          class="bg-surface border border-emerald-500/35 rounded-2xl p-4 sm:p-6 space-y-4 min-w-0"
        >
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-center justify-center flex-shrink-0">
              <i class="bi bi-check2-circle text-lg"></i>
            </div>
            <div class="space-y-1.5 min-w-0 flex-1">
              <h2 class="text-base font-bold text-zinc-100">
                Participation Request Submitted!
              </h2>
              <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed">
                Your squad <strong class="text-white">{{ submittedRequest.team_name }}</strong>
                <span v-if="submittedRequest.short_name" class="font-mono text-blue-300">[{{ submittedRequest.short_name }}]</span>
                with {{ submittedRequest.player_count }} player(s) has been sent to the organiser for review.
                Save your reference code below to check your approval status anytime.
              </p>
            </div>
          </div>

          <!-- Reference Code Box -->
          <div
            v-if="submittedRequest.reference_code"
            class="p-3.5 rounded-xl bg-canvas border border-line flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div>
              <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500 block">
                Tracking Reference Code
              </span>
              <span class="text-base sm:text-lg font-mono font-extrabold text-blue-300 tracking-wider">
                {{ submittedRequest.reference_code }}
              </span>
            </div>

            <button
              type="button"
              @click="copyReferenceCode(submittedRequest.reference_code)"
              class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer w-full sm:w-auto"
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
              :href="`/tournaments/${tournament.slug}`"
              class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold transition-colors"
            >
              <span>View Tournament Page</span>
              <i class="bi bi-arrow-right"></i>
            </Link>
            <button
              v-if="isRegistrationOpen && isLoggedInPlayer"
              type="button"
              @click="showNewSubmissionForm = true"
              class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors cursor-pointer"
            >
              <i class="bi bi-plus-circle"></i>
              <span>Submit Another Team</span>
            </button>
            <span class="px-3 py-1.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-semibold">
              Status: Pending Organiser Approval
            </span>
          </div>
        </section>

        <!-- Check Request Status Lookup (Always available even when form is closed) -->
        <section class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4 min-w-0">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
              <h2 class="text-sm font-bold text-zinc-100 flex items-center gap-2">
                <i class="bi bi-search text-gold-light"></i>
                <span>Check Team Request Status</span>
              </h2>
              <p class="text-xs text-zinc-400 mt-0.5">
                Already submitted your squad? Enter your reference code (e.g. TX-A7K2P9) to track approval anytime.
              </p>
            </div>
          </div>

          <form @submit.prevent="submitLookup" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <input
              v-model="lookupCodeInput"
              type="text"
              maxlength="20"
              placeholder="Enter reference code (e.g. TX-XXXXXX)"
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

          <!-- Lookup Result -->
          <div
            v-if="lookupResult"
            class="p-4 rounded-xl bg-canvas border border-line space-y-2.5"
          >
            <template v-if="lookupResult.found && lookupResult.request">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                  <span class="px-2 py-0.5 rounded bg-elevated border border-line font-mono text-[11px] font-bold text-blue-300">
                    {{ lookupResult.request.reference_code }}
                  </span>
                  <h3 class="text-sm font-bold text-zinc-100 break-words">
                    {{ lookupResult.request.team_name }}
                    <span v-if="lookupResult.request.short_name" class="font-mono text-xs text-blue-300">
                      [{{ lookupResult.request.short_name }}]
                    </span>
                  </h3>
                </div>

                <span :class="lookupStatusBadgeClass(lookupResult.request.status)">
                  {{ lookupStatusLabel(lookupResult.request.status) }}
                </span>
              </div>

              <p class="text-xs text-zinc-400">
                {{ lookupResult.request.player_count }} player(s) submitted
                <span v-if="lookupResult.request.submitted_at"> · Submitted {{ formatDate(lookupResult.request.submitted_at) }}</span>
                <span v-if="lookupResult.request.reviewed_at"> · Reviewed {{ formatDate(lookupResult.request.reviewed_at) }}</span>
              </p>

              <p
                v-if="lookupResult.request.status === 'rejected' && lookupResult.request.rejection_reason"
                class="p-2.5 rounded-lg bg-red-500/10 border border-red-500/30 text-xs text-red-300 break-words"
              >
                Organiser Note: {{ lookupResult.request.rejection_reason }}
              </p>
            </template>

            <p v-else class="text-xs text-amber-300 flex items-center gap-2">
              <i class="bi bi-exclamation-circle"></i>
              <span>No participation request found with code <strong class="font-mono">{{ lookupResult.query }}</strong> for this tournament.</span>
            </p>
          </div>
        </section>

        <!-- Registration Closed / Upcoming / Full State -->
        <section
          v-if="!showingReceipt && !isRegistrationOpen"
          class="bg-surface border border-line rounded-2xl p-6 sm:p-8 text-center space-y-4"
        >
          <div class="w-12 h-12 rounded-2xl bg-elevated border border-line mx-auto flex items-center justify-center text-zinc-300">
            <i :class="['bi text-xl', closedIconClass]"></i>
          </div>

          <div class="space-y-1.5 max-w-lg mx-auto">
            <h2 class="text-lg font-bold text-zinc-100">
              {{ closedHeading }}
            </h2>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              {{ closedDescription }}
            </p>
          </div>

          <Link
            :href="`/tournaments/${tournament.slug}`"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors"
          >
            <i class="bi bi-trophy"></i>
            <span>Return to Tournament Overview</span>
          </Link>
        </section>

        <!-- Unauthenticated Guest Gate (No Registration Form) -->
        <section
          v-else-if="!showingReceipt && !authUser"
          class="bg-surface border border-line rounded-2xl p-6 sm:p-8 text-center space-y-4"
        >
          <div class="w-12 h-12 rounded-2xl bg-elevated border border-line mx-auto flex items-center justify-center text-gold-light">
            <i class="bi bi-person-lock text-xl"></i>
          </div>

          <div class="space-y-1.5 max-w-lg mx-auto">
            <h2 class="text-lg font-bold text-zinc-100">Player Login Required to Register</h2>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              Sign in with a Player account to register your squad for this tournament.
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-center gap-2.5">
            <Link
              :href="playerLoginHref"
              class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold transition-colors"
            >
              <i class="bi bi-box-arrow-in-right"></i>
              <span>Sign in as Player</span>
            </Link>
            <Link
              href="/portal/register?role=player"
              class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-200 text-xs font-semibold transition-colors"
            >
              <span>Create Player Account</span>
            </Link>
          </div>
        </section>

        <!-- Organizer / Non-Player Account Gate -->
        <section
          v-else-if="!showingReceipt && !isLoggedInPlayer"
          class="bg-surface border border-amber-500/35 rounded-2xl p-6 sm:p-8 text-center space-y-4"
        >
          <div class="w-12 h-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 mx-auto flex items-center justify-center text-amber-300">
            <i class="bi bi-shield-exclamation text-xl"></i>
          </div>

          <div class="space-y-1.5 max-w-lg mx-auto">
            <h2 class="text-lg font-bold text-zinc-100">Player Account Required to Register</h2>
            <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
              You are signed in as an organizer or staff account. Only player accounts can register teams for tournaments.
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-center gap-2.5">
            <Link
              :href="`/tournaments/${tournament.slug}`"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors"
            >
              <i class="bi bi-trophy"></i>
              <span>Return to Tournament Overview</span>
            </Link>
            <Link
              href="/organizer/dashboard"
              class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl tx-gold-btn text-xs font-semibold transition-colors"
            >
              <span>Go to Organizer Dashboard</span>
            </Link>
          </div>
        </section>

        <!-- Open Team Participation Form -->
        <form
          v-else-if="!showingReceipt"
          @submit.prevent="submit"
          novalidate
          class="bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5 sm:space-y-6 min-w-0"
        >
          <!-- Honeypot field -->
          <input v-model="form.website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

          <!-- 1-Click Autofill Bar for Logged-In Players -->
          <div
            v-if="isLoggedInPlayer && savedLineups.length > 0"
            class="p-3.5 sm:p-4 rounded-xl bg-cyan-950/25 border border-cyan-500/25 flex flex-col md:flex-row md:items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <p class="text-xs font-bold text-cyan-300 flex items-center gap-1.5">
                <i class="bi bi-lightning-charge-fill"></i>
                <span>Autofill from My Saved Squads</span>
              </p>
              <p class="text-[11px] text-zinc-400 mt-0.5">
                Fill your team name, captain contact, and teammate Character UIDs in 1 click.
              </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
              <select
                v-model="selectedLineupKey"
                class="px-3 py-2 bg-canvas border border-line rounded-xl text-xs text-zinc-100 focus:outline-none focus:border-gold"
              >
                <option value="">Choose a saved squad...</option>
                <option v-for="lineup in savedLineups" :key="lineup.key" :value="lineup.key">
                  {{ lineup.label }}
                </option>
              </select>
              <button
                type="button"
                @click="applySavedLineup"
                :disabled="!selectedLineupKey"
                class="px-3.5 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 disabled:opacity-50 text-slate-950 text-xs font-bold transition-colors cursor-pointer shrink-0"
              >
                Autofill Lineup
              </button>
            </div>
          </div>

          <div
            v-if="autofillNotice"
            class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-300 flex items-center gap-2"
          >
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ autofillNotice }}</span>
          </div>

          <div
            v-if="form.errors.registration"
            class="p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-xs text-red-300 flex items-center gap-2"
          >
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ form.errors.registration }}</span>
          </div>

          <!-- Section 1: Squad Details -->
          <div class="space-y-4">
            <div>
              <h2 class="text-sm font-bold text-zinc-100">1. Team / Squad Information</h2>
              <p class="text-xs text-zinc-400 mt-0.5 leading-relaxed">
                Enter your official team details. Only approved requests will appear in the tournament lineup.
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 sm:gap-4">
              <div class="sm:col-span-12 md:col-span-6 min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Team Name <span class="text-red-400">*</span>
                </label>
                <input
                  v-model="form.team_name"
                  type="text"
                  required
                  maxlength="40"
                  placeholder="e.g. Team Phoenix"
                  class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.team_name" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.team_name }}</p>
              </div>

              <div class="sm:col-span-6 md:col-span-3 min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Short Tag
                </label>
                <input
                  v-model="form.short_name"
                  type="text"
                  maxlength="6"
                  placeholder="PHNX"
                  class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 uppercase placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.short_name" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.short_name }}</p>
              </div>

              <div class="sm:col-span-6 md:col-span-3 min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Country Code
                </label>
                <input
                  v-model="form.country"
                  type="text"
                  maxlength="3"
                  placeholder="IN"
                  class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 uppercase placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.country" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.country }}</p>
              </div>
            </div>
          </div>

          <!-- Section 2: Captain / Contact -->
          <div class="pt-5 border-t border-line space-y-4">
            <div>
              <h2 class="text-sm font-bold text-zinc-100">2. Captain / Manager Contact</h2>
              <p class="text-xs text-zinc-400 mt-0.5 leading-relaxed">
                Used by the tournament organiser for room details, verification, and coordination.
              </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 sm:gap-4">
              <div class="min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Captain Name <span class="text-red-400">*</span>
                </label>
                <input
                  v-model="form.captain_name"
                  type="text"
                  required
                  maxlength="20"
                  placeholder="Full name or IGN"
                  class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.captain_name" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.captain_name }}</p>
              </div>

              <div class="min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Contact Email <span class="text-red-400">*</span>
                </label>
                <input
                  v-model="form.captain_email"
                  type="email"
                  required
                  maxlength="30"
                  placeholder="captain@team.gg"
                  class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.captain_email" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.captain_email }}</p>
              </div>

              <div class="min-w-0">
                <label class="block text-xs font-medium text-zinc-300 mb-1.5">
                  Phone / WhatsApp / Discord
                </label>
                <UidInput
                  v-model="form.captain_phone"
                  :max-length="20"
                  placeholder="e.g. 9876543210 (numbers only)"
                  input-class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm font-mono text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
                <p v-if="form.errors.captain_phone" class="text-xs text-red-400 mt-1 break-words">{{ form.errors.captain_phone }}</p>
              </div>
            </div>
          </div>

          <!-- Section 3: Auto-Adjusted Player Roster -->
          <div class="pt-5 border-t border-line space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="min-w-0">
                <h2 class="text-sm font-bold text-zinc-100 flex flex-wrap items-center gap-2">
                  <span>3. Player Roster</span>
                  <span class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[11px] font-mono text-blue-300">
                    {{ form.players.length }} / {{ maxPlayers }} Players
                  </span>
                </h2>
                <p class="text-xs text-zinc-400 mt-0.5 leading-relaxed">
                  Automatically sized for <span class="uppercase font-semibold text-zinc-200">{{ tournament.mode }}</span> mode (max {{ maxPlayers }} player{{ maxPlayers === 1 ? '' : 's' }} per team).
                </p>
              </div>

              <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                <button
                  v-if="isLoggedInPlayer && defaultGameProfile"
                  type="button"
                  @click="fillMyGameProfile"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-emerald-950/40 hover:bg-emerald-950/70 border border-emerald-500/30 text-xs font-semibold text-emerald-300 transition-colors cursor-pointer"
                  :title="`Fill Slot #1 with ${defaultGameProfile.in_game_name} (${defaultGameProfile.game_uid})`"
                >
                  <i class="bi bi-person-badge"></i>
                  <span>Fill My IGN / UID</span>
                </button>

                <button
                  v-if="isLoggedInPlayer"
                  type="button"
                  @click="saveCurrentLineup"
                  :disabled="savingLineup"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-cyan-950/40 hover:bg-cyan-950/70 disabled:opacity-50 border border-cyan-500/30 text-xs font-semibold text-cyan-300 transition-colors cursor-pointer"
                >
                  <i class="bi bi-bookmark-plus"></i>
                  <span>{{ savingLineup ? 'Saving Preset...' : 'Save Current Lineup' }}</span>
                </button>

                <button
                  v-if="maxPlayers > 1 && form.players.length < maxPlayers"
                  type="button"
                  @click="addPlayer"
                  class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer"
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

                  <button
                    v-if="form.players.length > 1"
                    type="button"
                    @click="removePlayer(idx)"
                    class="inline-flex items-center gap-1 text-[11px] text-zinc-400 hover:text-red-400 cursor-pointer"
                  >
                    <i class="bi bi-trash"></i>
                    <span>Remove</span>
                  </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3">
                  <!-- Registered Player Search (logged-in players only) -->
                  <div v-if="isLoggedInPlayer" class="sm:col-span-2 md:col-span-12 min-w-0 relative">
                    <label class="block text-[11px] font-medium text-zinc-400 mb-1">
                      Search Registered Player <span class="text-zinc-500">(optional — autofills IGN & UID)</span>
                    </label>
                    <div class="relative">
                      <input
                        v-model="playerSearchQuery[idx]"
                        type="text"
                        autocomplete="off"
                        placeholder="Type name or username to search..."
                        @input="onPlayerSearchInput(idx)"
                        @blur="closeSearch(idx)"
                        class="w-full min-w-0 px-3 py-2 bg-surface border border-line rounded-xl text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-gold"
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
                        @mousedown.prevent="selectSearchedPlayer(idx, user)"
                        class="w-full text-left px-3.5 py-2.5 hover:bg-line transition-colors flex items-center justify-between gap-3 border-b border-line/50 last:border-0"
                      >
                        <div class="min-w-0">
                          <p class="text-xs font-semibold text-zinc-100 truncate">{{ user.name }}</p>
                          <p v-if="user.username" class="text-[11px] text-zinc-400">@{{ user.username }}</p>
                        </div>
                        <div class="text-right shrink-0">
                          <template v-if="(user.game_profiles || []).length > 0">
                            <p class="text-[11px] font-mono text-blue-300">
                              {{ (user.game_profiles.find(p => p.game_id == tournament.game_id) || user.game_profiles[0])?.in_game_name }}
                            </p>
                            <p class="text-[10px] text-zinc-500 font-mono">
                              UID: {{ (user.game_profiles.find(p => p.game_id == tournament.game_id) || user.game_profiles[0])?.game_uid }}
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
                      v-model="player.name"
                      type="text"
                      required
                      maxlength="20"
                      placeholder="e.g. MortalOP"
                      class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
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
                      v-model="player.game_uid"
                      required
                      placeholder="e.g. 5123456789"
                      input-class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs font-mono text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-gold"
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

          <!-- Submit Bar -->
          <div class="pt-5 border-t border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-zinc-500 leading-relaxed">
              Submitting sends a participation request for organiser review. Once approved, your team joins the official tournament roster.
            </p>

            <button
              type="submit"
              :disabled="form.processing"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 tx-gold-btn disabled:opacity-50 text-sm font-semibold rounded-xl transition-colors cursor-pointer flex-shrink-0"
            >
              <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin"></i>
              <i v-else class="bi bi-send-check"></i>
              <span>{{ form.processing ? 'Submitting Request...' : 'Submit Participation Request' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <WhatsAppInformModal
      :show="showWhatsAppPopup"
      :whatsapp-url="organizerWhatsAppUrl"
      :message="organizerWhatsAppMessage"
      :reference-code="submittedRequest?.reference_code || ''"
      @close="showWhatsAppPopup = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import UidInput from '../../Components/Form/UidInput.vue';
import {
  applyValidationErrors,
  isValidEmail,
  validateNumericUid,
  validatePlayerIgn,
} from '../../Utils/formValidation';
import {
  buildRegistrationWhatsAppMessage,
  buildWhatsAppShareUrl,
} from '../../Utils/whatsapp';
import WhatsAppInformModal from '../../Components/Public/WhatsAppInformModal.vue';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';

const props = defineProps({
  tournament: { type: Object, required: true },
  registrationSummary: { type: Object, required: true },
  playerRoles: { type: Array, default: () => [] },
  submittedRequest: { type: Object, default: null },
  lookupResult: { type: Object, default: null },
  savedLineups: { type: Array, default: () => [] },
  defaultGameProfile: { type: Object, default: null },
});

const refCopied = ref(false);
const waMsgCopied = ref(false);
const showWhatsAppPopup = ref(false);
const showNewSubmissionForm = ref(false);
const lookupCodeInput = ref(props.lookupResult?.query || '');
const lookupLoading = ref(false);

const showingReceipt = computed(() => Boolean(props.submittedRequest) && !showNewSubmissionForm.value);

const organizerWhatsAppMessage = computed(() => {
  if (!props.submittedRequest) return '';
  return buildRegistrationWhatsAppMessage({
    eventType: 'tournament',
    eventName: props.tournament?.name || 'Tournament',
    teamName: props.submittedRequest.team_name || 'Squad',
    shortName: props.submittedRequest.short_name || '',
    playerCount: Number(props.submittedRequest.player_count || 0),
    referenceCode: props.submittedRequest.reference_code || '',
    statusLabel: 'Pending Organiser Approval',
  });
});

const organizerWhatsAppUrl = computed(() =>
  buildWhatsAppShareUrl(
    props.tournament?.whatsapp_number,
    organizerWhatsAppMessage.value,
  ),
);

watch(
  () => props.submittedRequest?.id,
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

const submitLookup = () => {
  const code = lookupCodeInput.value.trim().toUpperCase();
  if (!code) return;
  lookupLoading.value = true;
  router.get(
    `/tournaments/${props.tournament.slug}/register`,
    { ref: code },
    {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => {
        lookupLoading.value = false;
      },
    },
  );
};

const lookupStatusLabel = (status) => {
  if (status === 'approved') return 'Accepted — Confirmed in Tournament';
  if (status === 'rejected') return 'Declined';
  return 'Pending Organiser Approval';
};

const lookupStatusBadgeClass = (status) => {
  const base = 'px-2.5 py-1 rounded-lg border text-[11px] font-bold flex-shrink-0';
  if (status === 'approved') return `${base} bg-emerald-500/15 border-emerald-500/35 text-emerald-300`;
  if (status === 'rejected') return `${base} bg-red-500/15 border-red-500/35 text-red-300`;
  return `${base} bg-amber-500/15 border-amber-500/35 text-amber-300`;
};

const nowMs = ref(Date.now());
let timerInterval = null;

onMounted(() => {
  timerInterval = setInterval(() => {
    nowMs.value = Date.now();
  }, 1000);
});

onBeforeUnmount(() => {
  if (timerInterval) {
    clearInterval(timerInterval);
  }
});

const parseTimestamp = (value) => {
  if (!value) return null;
  const ms = new Date(value).getTime();
  return Number.isNaN(ms) ? null : ms;
};

const closingAtMs = computed(() => parseTimestamp(props.registrationSummary?.registration_end));
const openingAtMs = computed(() => parseTimestamp(props.registrationSummary?.registration_start));

const hasExpiredLive = computed(
  () => props.registrationSummary?.state === 'open' && closingAtMs.value !== null && nowMs.value >= closingAtMs.value,
);

const effectiveState = computed(() => {
  if (hasExpiredLive.value) return 'expired';
  return props.registrationSummary?.state || 'not_configured';
});

const isRegistrationOpen = computed(() => Boolean(props.registrationSummary?.is_open) && !hasExpiredLive.value);

const remainingMs = computed(() => {
  if (effectiveState.value === 'open' && closingAtMs.value !== null) {
    return Math.max(0, closingAtMs.value - nowMs.value);
  }
  if (effectiveState.value === 'upcoming' && openingAtMs.value !== null) {
    return Math.max(0, openingAtMs.value - nowMs.value);
  }
  return null;
});

const countdownDisplay = computed(() => {
  if (remainingMs.value === null || remainingMs.value <= 0) return null;
  const totalSeconds = Math.floor(remainingMs.value / 1000);
  const days = Math.floor(totalSeconds / 86400);
  const hours = Math.floor((totalSeconds % 86400) / 3600);
  const minutes = Math.floor((totalSeconds % 3600) / 60);
  const seconds = totalSeconds % 60;
  return { days, hours, minutes, seconds };
});

const isClosingSoon = computed(
  () => effectiveState.value === 'open' && remainingMs.value !== null && remainingMs.value <= 3600 * 1000,
);

const padTwo = (value) => String(value).padStart(2, '0');

const maxPlayers = computed(() =>
  Math.max(1, Number(props.registrationSummary?.max_players_per_team || props.tournament?.max_players_per_team || 4)),
);

const organizerName = computed(
  () =>
    props.tournament?.organizer?.organization?.name ||
    props.tournament?.organizer?.name ||
    'TournaX Organiser',
);

const createEmptyPlayer = (index) => ({
  user_id: null,
  name: '',
  game_uid: '',
  role: index === 0 ? 'igl' : 'fragger',
  country: '',
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isLoggedInPlayer = computed(() => Boolean(authUser.value?.roles?.includes('Player')));
const playerLoginHref = computed(
  () => `/portal/login?role=player&redirect=${encodeURIComponent(`/tournaments/${props.tournament.slug}/register`)}`,
);

const defaultLineup = props.savedLineups?.find((item) => item.is_default) || props.savedLineups?.[0] || null;
const selectedLineupKey = ref(defaultLineup?.key || '');
const autofillNotice = ref('');
const savingLineup = ref(false);

const initialPlayers = Array.from({ length: maxPlayers.value }, (_, index) => {
  const row = createEmptyPlayer(index);
  if (index === 0 && isLoggedInPlayer.value && props.defaultGameProfile) {
    row.user_id = authUser.value?.id || null;
    row.name = props.defaultGameProfile.in_game_name || '';
    row.game_uid = props.defaultGameProfile.game_uid || '';
    row.role = props.defaultGameProfile.preferred_role || row.role;
  }
  return row;
});

const form = useForm({
  website: '',
  team_name: '',
  short_name: '',
  country: '',
  captain_name: isLoggedInPlayer.value ? (authUser.value?.name || '') : '',
  captain_email: isLoggedInPlayer.value ? (authUser.value?.email || '') : '',
  captain_phone: '',
  players: initialPlayers,
});

const applySavedLineup = () => {
  const chosen = props.savedLineups?.find((item) => item.key === selectedLineupKey.value);
  if (!chosen) return;

  form.team_name = chosen.team_name || form.team_name;
  form.short_name = chosen.short_name || '';
  form.country = chosen.country || '';
  if (chosen.captain_name) form.captain_name = chosen.captain_name;
  if (chosen.captain_email) form.captain_email = chosen.captain_email;
  if (chosen.captain_phone) form.captain_phone = chosen.captain_phone;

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

  autofillNotice.value = `Lineup filled from "${chosen.team_name}". Review and submit when ready.`;
  setTimeout(() => {
    autofillNotice.value = '';
  }, 4000);
};

const fillMyGameProfile = () => {
  if (!props.defaultGameProfile || form.players.length === 0) return;

  form.players[0] = {
    ...form.players[0],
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

  if (!form.team_name.trim() || validPlayers.length === 0) {
    autofillNotice.value = 'Enter a Team Name and at least one player with IGN & Game UID before saving a preset.';
    return;
  }

  savingLineup.value = true;
  router.post(
    '/player/squads/presets',
    {
      name: form.team_name.trim(),
      short_name: form.short_name.trim() || null,
      country: form.country.trim() || null,
      captain_name: form.captain_name.trim() || null,
      captain_email: form.captain_email.trim() || null,
      captain_phone: form.captain_phone.trim() || null,
      game_id: props.tournament?.game?.id || null,
      players: validPlayers,
      is_default: props.savedLineups.length === 0,
    },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        autofillNotice.value = `Saved "${form.team_name.trim()}" to My Squads for future 1-click tournament autofill.`;
      },
      onError: (errors) => {
        autofillNotice.value = errors.name || errors['players.0.game_uid'] || 'Unable to save squad preset. Check for duplicate preset name or invalid fields.';
      },
      onFinish: () => {
        savingLineup.value = false;
      },
    },
  );
};

// --- Per-slot registered player search ---
const playerSearchQuery = ref([]);
const playerSearchResults = ref([]);
const playerSearchLoading = ref([]);
const playerSearchOpen = ref([]);
let playerSearchTimers = [];

const initSearchSlots = (count) => {
  playerSearchQuery.value   = Array(count).fill('');
  playerSearchResults.value = Array(count).fill([]);
  playerSearchLoading.value = Array(count).fill(false);
  playerSearchOpen.value    = Array(count).fill(false);
  playerSearchTimers        = Array(count).fill(null);
};

initSearchSlots(maxPlayers.value);

const onPlayerSearchInput = (idx) => {
  clearTimeout(playerSearchTimers[idx]);
  const q = (playerSearchQuery.value[idx] || '').trim();
  if (q.length < 2) {
    playerSearchResults.value[idx] = [];
    playerSearchOpen.value[idx]    = false;
    return;
  }
  playerSearchLoading.value[idx] = true;
  playerSearchTimers[idx] = setTimeout(async () => {
    try {
      const { data } = await axios.get('/player/players/search', { params: { q } });
      playerSearchResults.value[idx] = data.data || [];
      playerSearchOpen.value[idx]    = playerSearchResults.value[idx].length > 0;
    } catch {
      playerSearchResults.value[idx] = [];
    } finally {
      playerSearchLoading.value[idx] = false;
    }
  }, 300);
};

const selectSearchedPlayer = (idx, user) => {
  const profile = (user.game_profiles || []).find(
    (p) => Number(p.game_id) === Number(props.tournament?.game_id)
  ) || user.game_profiles?.[0] || null;

  form.players[idx] = {
    ...form.players[idx],
    user_id:  user.id || null,
    name:     profile?.in_game_name || user.name || form.players[idx].name,
    game_uid: profile?.game_uid     || form.players[idx].game_uid,
    role:     profile?.preferred_role || form.players[idx].role,
  };

  playerSearchQuery.value[idx]   = user.name + (user.username ? ` @${user.username}` : '');
  playerSearchOpen.value[idx]    = false;
  playerSearchResults.value[idx] = [];
};

const closeSearch = (idx) => {
  setTimeout(() => {
    playerSearchOpen.value[idx] = false;
  }, 150);
};

const addPlayer = () => {
  if (form.players.length >= maxPlayers.value) return;
  const idx = form.players.length;
  form.players.push(createEmptyPlayer(idx));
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

const submit = () => {
  const errors = {};
  const trimmedTeamName = form.team_name.trim();
  if (trimmedTeamName.length < 2 || trimmedTeamName.length > 40) {
    errors.team_name = 'Team / squad name must be between 2 and 40 characters.';
  }
  if (form.short_name && form.short_name.trim().length > 6) {
    errors.short_name = 'Short tag cannot exceed 6 characters.';
  }
  const trimmedCaptainName = form.captain_name.trim();
  if (trimmedCaptainName.length < 2 || trimmedCaptainName.length > 20) {
    errors.captain_name = 'Captain / manager name must be between 2 and 20 characters.';
  }
  const trimmedCaptainEmail = form.captain_email.trim();
  if (!isValidEmail(trimmedCaptainEmail)) {
    errors.captain_email = 'Please enter a valid contact email address.';
  } else if (trimmedCaptainEmail.length > 30) {
    errors.captain_email = 'Captain email cannot exceed 30 characters.';
  }
  if (form.captain_phone && !/^\d{1,20}$/.test(form.captain_phone.trim())) {
    errors.captain_phone = 'Phone / Discord must contain digits only (max 20 digits).';
  }

  const seenUids = new Set();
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
  });

  if (!applyValidationErrors(form, errors)) {
    return;
  }

  form.post(`/tournaments/${props.tournament.slug}/register`, {
    preserveScroll: false,
    onSuccess: () => {
      showNewSubmissionForm.value = false;
      form.reset();
      form.players = Array.from({ length: maxPlayers.value }, (_, index) => createEmptyPlayer(index));
    },
  });
};

const formatDate = (value) => {
  if (!value) return 'TBA';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'TBA';
  return date.toLocaleString(undefined, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

const statusPillClass = computed(() => {
  const state = effectiveState.value;
  const base = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold border';
  if (state === 'open') return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-300`;
  if (state === 'upcoming') return `${base} bg-amber-500/15 border-amber-500/30 text-amber-300`;
  return `${base} bg-surface border-line text-zinc-400`;
});

const statusDotClass = computed(() => {
  const state = effectiveState.value;
  if (state === 'open') return 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
  if (state === 'upcoming') return 'w-2 h-2 rounded-full bg-amber-400';
  return 'w-2 h-2 rounded-full bg-zinc-500';
});

const effectivePublicLabel = computed(() => {
  if (hasExpiredLive.value) return 'Registration Closed';
  return props.registrationSummary?.public_label || 'Registration Closed';
});

const closedIconClass = computed(() => {
  const state = effectiveState.value;
  if (state === 'upcoming') return 'bi-clock-history text-amber-300';
  if (state === 'full') return 'bi-people-fill text-red-400';
  return 'bi-lock-fill text-zinc-400';
});

const closedHeading = computed(() => {
  const state = effectiveState.value;
  if (state === 'upcoming') return 'Registration Opens Soon';
  if (state === 'full') return 'Tournament Slots Full';
  return 'Registration Closed';
});

const closedDescription = computed(() => {
  const state = effectiveState.value;
  if (state === 'not_configured') {
    return 'Registration is currently closed because the organiser has not configured the Player Registration Window yet.';
  }
  if (state === 'deactivated') {
    return 'The organiser has temporarily paused or closed the open team registration link for this tournament.';
  }
  if (state === 'upcoming') {
    return `Registration is scheduled to open on ${formatDate(props.registrationSummary?.registration_start)}. Check back then!`;
  }
  if (state === 'expired') {
    return `The Player Registration Window closed on ${formatDate(props.registrationSummary?.registration_end)}.`;
  }
  if (state === 'full') {
    return `All ${props.registrationSummary?.max_teams} team slots in this tournament have already been filled.`;
  }
  return 'This tournament is not accepting public team participation requests right now.';
});
</script>

