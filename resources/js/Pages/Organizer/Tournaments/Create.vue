<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2">
        <Link href="/organizer/tournaments" class="text-zinc-400 hover:text-white transition-colors">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span>Create Championship</span>
      </div>
    </template>

    <div class="max-w-6xl mx-auto space-y-5">
      <!-- Breadcrumb & Intro Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-line pb-6">
        <div>
          <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-zinc-300 text-[10px] font-black uppercase tracking-widest rounded-full mb-2">
            <i class="bi bi-trophy-fill text-xs"></i> Championship Builder
          </div>
          <h2 class="font-display text-xl font-extrabold text-white">Create a New Tournament</h2>
          <p class="text-xs text-zinc-400 mt-1">Configure your esports tournament format, team slots, match rules, and schedule.</p>
        </div>

        <!-- Stepper Navigation -->
        <div class="flex items-center bg-surface border border-line rounded-xl p-1.5 self-start w-full md:w-auto overflow-x-auto">
          <button 
            type="button"
            v-for="(step, idx) in steps" 
            :key="step.id"
            :data-tour="`create-tab-${idx}`"
            @click="currentStep = idx"
            :class="[
              'px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer',
              currentStep === idx 
                ? 'bg-accent text-white' 
                : 'text-zinc-400 hover:text-zinc-200'
            ]"
          >
            <span class="w-4 h-4 rounded-full text-[10px] flex items-center justify-center font-black" :class="currentStep === idx ? 'bg-white/20' : 'bg-elevated'">
              {{ idx + 1 }}
            </span>
            <span class="hidden sm:inline">{{ step.name }}</span>
          </button>
        </div>
      </div>

      <!-- Active Plan Quota Warning Banner -->
      <div
        v-if="organizerPlan && organizerPlan.max_tournaments !== null && organizerPlan.active_tournaments_count >= organizerPlan.max_tournaments"
        class="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="flex items-start gap-3 text-xs text-amber-200">
          <i class="bi bi-exclamation-triangle-fill text-amber-400 text-base mt-0.5 flex-shrink-0"></i>
          <div>
            <p class="font-bold">
              Active tournament limit reached ({{ organizerPlan.active_tournaments_count }}/{{ organizerPlan.max_tournaments }} active on {{ organizerPlan.plan_name }})
            </p>
            <p class="text-amber-300/80 mt-0.5">
              Mark an older tournament as Completed or upgrade your organizer plan before submitting a new event.
            </p>
          </div>
        </div>
        <Link
          href="/pricing"
          class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold px-4 py-2 flex-shrink-0 transition-colors"
        >
          <span>Upgrade Plan</span>
          <i class="bi bi-arrow-right text-[11px]"></i>
        </Link>
      </div>

      <TournamentCopilotPanel
        v-if="tournamentCopilotEnabled"
        :games="metadata.games || []"
        :errors="form.errors"
        @apply-fields="applyCopilotFields"
        @update:blueprint="copilotBlueprint = $event"
      />
      <div
        v-else
        class="bg-surface border border-line rounded-2xl px-4 sm:px-6 py-4 flex items-start gap-3"
      >
        <i class="bi bi-stars text-zinc-500 text-base mt-0.5"></i>
        <div>
          <p class="text-sm font-extrabold text-white">AI Setup &amp; Rules Copilot</p>
          <p class="text-[11px] text-zinc-400 mt-0.5">
            This feature is currently disabled by Admin. You can still create tournaments manually below.
          </p>
        </div>
      </div>

      <!-- Main Form Grid (2 Columns: Form Fields on Left, Live Card Preview on Right) -->
      <form @submit.prevent="submit" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        
        <!-- Left: Form Controls (7 cols) -->
        <div class="lg:col-span-7 space-y-6">

          <!-- STEP 1: Basic Info & Format -->
          <div v-show="currentStep === 0" class="space-y-4 animate-fadeIn">
            <div data-tour="create-general-card" class="bg-surface border border-line rounded-2xl p-4 space-y-5">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-card-text text-accent"></i>
                General Information
              </h3>

              <!-- Game -->
              <div>
                <label class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                  Game <span class="text-accent">*</span>
                </label>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="game in (metadata.games || [])"
                    :key="game.id"
                    type="button"
                    @click="form.game_id = game.id"
                    :class="[
                      'px-3.5 py-2 rounded-xl border text-xs font-bold transition-all cursor-pointer',
                      form.game_id === game.id
                        ? 'border-accent bg-accent/15 text-zinc-100'
                        : 'border-line bg-canvas text-zinc-400 hover:text-white hover:border-line'
                    ]"
                  >
                    {{ game.name }}
                  </button>
                </div>
                <p v-if="form.errors.game_id || stepErrors.game_id" class="text-xs text-red-400 mt-1.5">{{ form.errors.game_id || stepErrors.game_id }}</p>
              </div>

              <!-- Name -->
              <div>
                <label for="name" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                  Tournament Name <span class="text-accent">*</span>
                </label>
                <input 
                  type="text" 
                  id="name" 
                  v-model="form.name" 
                  required 
                  maxlength="100"
                  class="w-full bg-canvas border border-line rounded-xl px-4 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors"
                  placeholder="e.g. BGMI Pro Championship Season 1"
                />
                <p v-if="form.errors.name || stepErrors.name" class="text-xs text-red-400 mt-1.5">{{ form.errors.name || stepErrors.name }}</p>
              </div>

              <!-- Description -->
              <div>
                <label for="description" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                  Description
                </label>
                <textarea 
                  id="description" 
                  v-model="form.description" 
                  rows="3"
                  maxlength="2000"
                  class="w-full bg-canvas border border-line rounded-xl px-4 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors resize-none"
                  placeholder="Provide an overview of the event, eligibility, prize pool, or stream details..."
                ></textarea>
                <p v-if="form.errors.description" class="text-xs text-red-400 mt-1.5">{{ form.errors.description }}</p>
              </div>

              <!-- Organizer WhatsApp Number -->
              <WhatsAppPhoneInput
                v-model="form.whatsapp_number"
                input-id="whatsapp_number"
                variant="dark"
                :error="form.errors.whatsapp_number"
                @change="form.clearErrors('whatsapp_number')"
              />
            </div>

            <!-- Game Mode -->
            <div data-tour="create-mode-card" class="bg-surface border border-line rounded-2xl p-4 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-controller text-accent"></i>
                Game Mode <span class="text-accent">*</span>
              </h3>
              
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div 
                  v-for="mode in (metadata.modes || defaultModes)" 
                  :key="mode.value"
                  @click="selectMode(mode)"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all duration-200 flex flex-col justify-between group',
                    form.mode === mode.value 
                      ? 'border-accent bg-accent/10' 
                      : 'border-line bg-canvas hover:border-line hover:bg-canvas/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-3">
                    <span :class="['w-9 h-9 rounded-xl flex items-center justify-center text-lg', form.mode === mode.value ? 'bg-accent text-white' : 'bg-surface text-zinc-400 group-hover:text-zinc-200']">
                      <i :class="['bi', mode.icon || 'bi-controller']"></i>
                    </span>
                    <span v-if="form.mode === mode.value" class="text-accent text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <div>
                    <h4 class="text-xs font-bold text-white mb-1">{{ mode.label }}</h4>
                    <p class="text-[11px] text-zinc-400 leading-snug">{{ mode.description }}</p>
                  </div>
                </div>
              </div>
              <p v-if="form.errors.mode || stepErrors.mode" class="text-xs text-red-400 mt-1.5">{{ form.errors.mode || stepErrors.mode }}</p>
            </div>

            <!-- Tournament Type / Format -->
            <div class="bg-surface border border-line rounded-2xl p-4 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-diagram-3 text-accent"></i>
                Tournament Format <span class="text-accent">*</span>
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div 
                  v-for="type in (metadata.tournament_types || defaultTypes)" 
                  :key="type.value"
                  @click="form.tournament_type = type.value"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all duration-200 flex flex-col justify-between group',
                    form.tournament_type === type.value 
                      ? 'border-accent bg-accent/10' 
                      : 'border-line bg-canvas hover:border-line hover:bg-canvas/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                      <i :class="['bi', type.icon || 'bi-trophy', form.tournament_type === type.value ? 'text-accent' : 'text-zinc-500']"></i>
                      <h4 class="text-xs font-bold text-white">{{ type.label }}</h4>
                    </div>
                    <span v-if="form.tournament_type === type.value" class="text-accent text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <p class="text-[11px] text-zinc-400 leading-snug">{{ type.description }}</p>
                </div>
              </div>
              <p v-if="form.errors.tournament_type || stepErrors.tournament_type" class="text-xs text-red-400 mt-1.5">{{ form.errors.tournament_type || stepErrors.tournament_type }}</p>
            </div>

            <!-- Forward Action Button -->
            <div class="flex justify-end pt-2">
              <button 
                type="button" 
                @click="currentStep = 1" 
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2  cursor-pointer"
              >
                <span>Continue to Slots & Rosters</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 2: Slots & Team Roster Rules -->
          <div v-show="currentStep === 1" class="space-y-4 animate-fadeIn">
            <div data-tour="create-capacity-card" class="bg-surface border border-line rounded-2xl p-4 space-y-6">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-people text-accent"></i>
                Team Capacity & Squad Rules
              </h3>

              <!-- Max Teams -->
              <div>
                <div class="flex items-center justify-between mb-2">
                  <label for="max_teams" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider">
                    Total Teams Allowed <span class="text-accent">*</span>
                  </label>
                  <span class="text-xs font-bold text-accent">{{ form.max_teams }} Teams</span>
                </div>

                <!-- Quick Presets -->
                <div class="flex flex-wrap gap-2 mb-3">
                  <button 
                    v-for="num in [8, 16, 20, 24, 32, 64, 128]" 
                    :key="num"
                    type="button"
                    @click="form.max_teams = num"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-xs font-bold transition-all border cursor-pointer',
                      form.max_teams === num 
                        ? 'border-accent bg-accent/15 text-zinc-100' 
                        : 'border-line bg-canvas text-zinc-400 hover:text-white hover:border-line'
                    ]"
                  >
                    {{ num }}
                  </button>
                </div>

                <input 
                  type="number" 
                  id="max_teams" 
                  v-model.number="form.max_teams" 
                  min="2" 
                  :max="planMaxTeams" 
                  required
                  class="w-full bg-canvas border border-line rounded-xl px-4 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors"
                />
                <p class="text-[11px] text-zinc-500 mt-1">
                  Accepts between 2 and {{ planMaxTeams.toLocaleString() }} teams<span v-if="organizerPlan"> ({{ organizerPlan.plan_name }} plan)</span>.
                </p>
                <p v-if="form.errors.max_teams || stepErrors.max_teams" class="text-xs text-red-400 mt-1.5">{{ form.errors.max_teams || stepErrors.max_teams }}</p>
              </div>

              <!-- Max Players Per Team -->
              <div>
                <label for="max_players_per_team" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                  Max Players Per Team <span class="text-accent">*</span>
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-2">
                  <button 
                    v-for="count in [1, 2, 4, 5]" 
                    :key="count"
                    type="button"
                    @click="form.max_players_per_team = count"
                    :class="[
                      'p-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer flex flex-col items-center gap-1',
                      form.max_players_per_team === count 
                        ? 'border-accent bg-accent/15 text-zinc-100' 
                        : 'border-line bg-canvas text-zinc-400 hover:border-line hover:text-white'
                    ]"
                  >
                    <span>{{ count }} Player{{ count > 1 ? 's' : '' }}</span>
                    <span class="text-[9px] text-zinc-500 font-normal">
                      {{ count === 1 ? 'Solo' : count === 2 ? 'Duo' : count === 4 ? 'Squad' : 'Squad+Sub' }}
                    </span>
                  </button>
                </div>
                <p v-if="form.errors.max_players_per_team" class="text-xs text-red-400 mt-1.5">{{ form.errors.max_players_per_team }}</p>
              </div>

              <!-- Additional Team Flags -->
              <div class="pt-4 border-t border-line space-y-4">
                <label class="flex items-center justify-between gap-3 p-3.5 bg-canvas border border-line rounded-xl cursor-pointer hover:border-line/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Allow Substitute Players</span>
                    <span class="text-[11px] text-zinc-400">Rosters may designate bench/substitute players in match lobbies.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.allow_substitute" 
                    class="h-4 w-4 rounded bg-surface border-line text-accent focus:ring-0 cursor-pointer"
                  />
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 bg-canvas border border-line rounded-xl cursor-pointer hover:border-line/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Auto-Qualify Registered Teams</span>
                    <span class="text-[11px] text-zinc-400">Automatically approve teams when they register without manual review.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.auto_qualify" 
                    class="h-4 w-4 rounded bg-surface border-line text-accent focus:ring-0 cursor-pointer"
                  />
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 bg-canvas border border-line rounded-xl cursor-pointer hover:border-line/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Require Match Check-In</span>
                    <span class="text-[11px] text-zinc-400">Teams must check-in before match start time to confirm presence.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.check_in_enabled" 
                    class="h-4 w-4 rounded bg-surface border-line text-accent focus:ring-0 cursor-pointer"
                  />
                </label>
              </div>

            </div>

            <!-- Stepper Actions -->
            <div class="flex items-center justify-between pt-2">
              <button 
                type="button" 
                @click="currentStep = 0" 
                class="bg-surface hover:bg-elevated border border-line text-zinc-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>
              <button 
                type="button" 
                @click="currentStep = 2" 
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2  cursor-pointer"
              >
                <span>Continue to Schedule</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 3: Dates & Schedule -->
          <div v-show="currentStep === 2" class="space-y-4 animate-fadeIn">
            <div data-tour="create-schedule-card" class="bg-surface border border-line rounded-2xl p-4 space-y-6">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-calendar-event text-accent"></i>
                Tournament Dates & Schedule
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Start Date -->
                <div>
                  <label for="start_date" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                    Start Date & Time <span class="text-accent">*</span>
                  </label>
                  <div class="relative">
                    <input 
                      type="datetime-local" 
                      id="start_date" 
                      ref="startDateInputRef"
                      v-model="form.start_date" 
                      @click="openPicker($event)"
                      style="color-scheme: dark;"
                      required 
                      class="w-full bg-canvas border border-line rounded-xl pl-4 pr-11 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors cursor-pointer"
                    />
                    <button 
                      type="button" 
                      @click="openRefPicker(startDateInputRef)"
                      class="absolute right-2.5 top-1/2 -translate-y-1/2 text-accent hover:text-zinc-200 p-1.5 rounded-lg hover:bg-elevated/60 transition-colors cursor-pointer"
                      title="Open Calendar"
                    >
                      <i class="bi bi-calendar-event text-sm"></i>
                    </button>
                  </div>
                  <p v-if="form.errors.start_date || stepErrors.start_date" class="text-xs text-red-400 mt-1.5">{{ form.errors.start_date || stepErrors.start_date }}</p>
                </div>

                <!-- End Date -->
                <div>
                  <label for="end_date" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                    End Date & Time <span class="text-accent">*</span>
                  </label>
                  <div class="relative">
                    <input 
                      type="datetime-local" 
                      id="end_date" 
                      ref="endDateInputRef"
                      v-model="form.end_date" 
                      @click="openPicker($event)"
                      style="color-scheme: dark;"
                      required 
                      class="w-full bg-canvas border border-line rounded-xl pl-4 pr-11 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors cursor-pointer"
                    />
                    <button 
                      type="button" 
                      @click="openRefPicker(endDateInputRef)"
                      class="absolute right-2.5 top-1/2 -translate-y-1/2 text-accent hover:text-zinc-200 p-1.5 rounded-lg hover:bg-elevated/60 transition-colors cursor-pointer"
                      title="Open Calendar"
                    >
                      <i class="bi bi-calendar-event text-sm"></i>
                    </button>
                  </div>
                  <p v-if="form.errors.end_date || stepErrors.end_date" class="text-xs text-red-400 mt-1.5">{{ form.errors.end_date || stepErrors.end_date }}</p>
                </div>
              </div>

              <!-- Registration Window (Optional) -->
              <div class="pt-4 border-t border-line">
                <div class="flex items-center justify-between mb-4">
                  <div>
                    <h4 class="text-xs font-bold text-white">Player Registration Window</h4>
                    <p class="text-[11px] text-zinc-400">Specify when registration opens and closes for participants (optional).</p>
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="registration_start" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                      Registration Opens
                    </label>
                    <div class="relative">
                      <input 
                        type="datetime-local" 
                        id="registration_start" 
                        ref="regStartInputRef"
                        v-model="form.registration_start" 
                        @click="openPicker($event)"
                        style="color-scheme: dark;"
                        class="w-full bg-canvas border border-line rounded-xl pl-4 pr-11 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors cursor-pointer"
                      />
                      <button 
                        type="button" 
                        @click="openRefPicker(regStartInputRef)"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-accent hover:text-zinc-200 p-1.5 rounded-lg hover:bg-elevated/60 transition-colors cursor-pointer"
                        title="Open Calendar"
                      >
                        <i class="bi bi-calendar-event text-sm"></i>
                      </button>
                    </div>
                    <p v-if="form.errors.registration_start" class="text-xs text-red-400 mt-1.5">{{ form.errors.registration_start }}</p>
                  </div>

                  <div>
                    <label for="registration_end" class="block text-xs font-semibold text-zinc-400 uppercase tracking-wider mb-2">
                      Registration Closes
                    </label>
                    <div class="relative">
                      <input 
                        type="datetime-local" 
                        id="registration_end" 
                        ref="regEndInputRef"
                        v-model="form.registration_end" 
                        @click="openPicker($event)"
                        style="color-scheme: dark;"
                        class="w-full bg-canvas border border-line rounded-xl pl-4 pr-11 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors cursor-pointer"
                      />
                      <button 
                        type="button" 
                        @click="openRefPicker(regEndInputRef)"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-accent hover:text-zinc-200 p-1.5 rounded-lg hover:bg-elevated/60 transition-colors cursor-pointer"
                        title="Open Calendar"
                      >
                        <i class="bi bi-calendar-event text-sm"></i>
                      </button>
                    </div>
                    <p v-if="form.errors.registration_end" class="text-xs text-red-400 mt-1.5">{{ form.errors.registration_end }}</p>
                  </div>
                </div>
              </div>

            </div>

            <!-- Stepper Actions -->
            <div class="flex items-center justify-between pt-2">
              <button 
                type="button" 
                @click="currentStep = 1" 
                class="bg-surface hover:bg-elevated border border-line text-zinc-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>
              <button 
                type="button" 
                @click="currentStep = 3" 
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2  cursor-pointer"
              >
                <span>Continue to Scoring & Rules</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 4: Scoring, Rules & Publish -->
          <div v-show="currentStep === 3" class="space-y-4 animate-fadeIn">
            <!-- Leaderboard Scoring Type -->
            <div class="bg-surface border border-line rounded-2xl p-4 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-bar-chart text-accent"></i>
                Leaderboard Scoring Type
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div 
                  v-for="lb in (metadata.leaderboard_types || defaultLeaderboards)" 
                  :key="lb.value"
                  @click="form.leaderboard_type = lb.value"
                  :class="[
                    'p-3.5 rounded-xl border text-left cursor-pointer transition-all duration-200 flex flex-col justify-between group',
                    form.leaderboard_type === lb.value 
                      ? 'border-accent bg-accent/10' 
                      : 'border-line bg-canvas hover:border-line hover:bg-canvas/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-white">{{ lb.label }}</span>
                    <span v-if="form.leaderboard_type === lb.value" class="text-accent text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <p class="text-[11px] text-zinc-400 leading-snug">{{ lb.description }}</p>
                </div>
              </div>
              <p v-if="form.errors.leaderboard_type" class="text-xs text-red-400 mt-1.5">{{ form.errors.leaderboard_type }}</p>
            </div>

            <!-- Rules & Guidelines -->
            <div class="bg-surface border border-line rounded-2xl p-4 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-shield-check text-accent"></i>
                Tournament Rules
              </h3>

              <textarea 
                id="rules" 
                v-model="form.rules" 
                rows="4"
                maxlength="5000"
                class="w-full bg-canvas border border-line rounded-xl px-4 py-3 text-sm text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent/40 transition-colors resize-none font-mono text-xs"
                placeholder="1. Emulators are strictly prohibited.
2. Teams must be present in the room 10 minutes prior to match schedule.
3. Exploits, glitches, or teaming will result in disqualification."
              ></textarea>
              <p v-if="form.errors.rules" class="text-xs text-red-400 mt-1.5">{{ form.errors.rules }}</p>
            </div>

            <!-- Initial Status / Publication -->
            <div data-tour="create-publish-card" class="bg-surface border border-line rounded-2xl p-4 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-flag text-accent"></i>
                Initial Publication Status
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div 
                  @click="form.status = 'draft'"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all',
                    form.status === 'draft' 
                      ? 'border-accent bg-accent/10 text-zinc-100' 
                      : 'border-line bg-canvas text-zinc-400 hover:border-line'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-white">Save as Draft</span>
                    <i v-if="form.status === 'draft'" class="bi bi-check-circle-fill text-accent"></i>
                  </div>
                  <p class="text-[10px] text-zinc-400">Visible only to you. You can configure stages before publishing.</p>
                </div>

                <div 
                  @click="form.status = 'published'"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all',
                    form.status === 'published' 
                      ? 'border-accent bg-accent/10 text-zinc-100' 
                      : 'border-line bg-canvas text-zinc-400 hover:border-line'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-white">Publish Directly</span>
                    <i v-if="form.status === 'published'" class="bi bi-check-circle-fill text-accent"></i>
                  </div>
                  <p class="text-[10px] text-zinc-400">Visible on player hub and ready for team registrations.</p>
                </div>
              </div>
            </div>

            <!-- Stepper Actions & Submit -->
            <div class="flex items-center justify-between pt-2">
              <button 
                type="button" 
                @click="currentStep = 2" 
                class="bg-surface hover:bg-elevated border border-line text-zinc-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>

              <button 
                type="submit" 
                data-tour="create-submit-btn"
                :disabled="form.processing"
                class="bg-accent hover:bg-accent-hover text-white text-xs font-bold px-8 py-3.5 rounded-xl transition-all flex items-center gap-2  cursor-pointer disabled:opacity-50"
              >
                <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin text-sm"></i>
                <i v-else class="bi bi-check-lg text-sm"></i>
                <span>{{ form.processing ? 'Creating Tournament...' : (copilotBlueprint?.enabled ? 'Finish & Launch with Blueprint' : 'Finish & Launch Tournament') }}</span>
              </button>
            </div>
          </div>

        </div>

        <!-- Right: Live Tournament Card Preview (5 cols) -->
        <div class="lg:col-span-5 sticky top-6 space-y-4">
          <div class="flex items-center justify-between px-1">
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-zinc-400">Live Preview</span>
            <span class="text-[10px] font-bold text-accent bg-elevated border border-line px-2 py-0.5 rounded-md">
              Player Card View
            </span>
          </div>

          <!-- Preview Card -->
          <div class="bg-surface border border-line rounded-2xl p-4 shadow-2xl relative overflow-hidden group">
            <div class="absolute -top-16 -right-16 w-40 h-40 bg-orange-500/10 rounded-full hidden pointer-events-none"></div>
            
            <!-- Top Badges -->
            <div class="flex items-center justify-between mb-4">
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-elevated border border-line text-zinc-300 flex items-center gap-1.5">
                <i class="bi bi-controller"></i>
                {{ formatMode(form.mode) }}
              </span>
              <span class="text-[10px] font-semibold px-2.5 py-1 rounded-lg bg-elevated border border-line text-zinc-400">
                {{ (metadata.games || []).find(g => g.id === form.game_id)?.name || 'No Game' }}
              </span>

              <span 
                :class="[
                  'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border',
                  form.status === 'published' 
                    ? 'bg-elevated border-line text-zinc-200' 
                    : 'bg-elevated border-line text-zinc-400'
                ]"
              >
                {{ form.status }}
              </span>
            </div>

            <!-- Title -->
            <h3 class="text-base font-black text-white mb-1 tracking-tight line-clamp-2">
              {{ form.name || 'Tournament Title Preview' }}
            </h3>
            <p class="text-xs text-zinc-400 mb-5 line-clamp-2">
              {{ form.description || 'Provide an exciting championship description to engage competitive esports squads.' }}
            </p>

            <!-- Metadata Pills -->
            <div class="grid grid-cols-2 gap-3 mb-5 p-3.5 bg-canvas border border-line rounded-xl">
              <div>
                <span class="text-[9px] uppercase font-bold text-zinc-500 tracking-wider block">Format</span>
                <span class="text-xs font-bold text-zinc-200">{{ formatType(form.tournament_type) }}</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-zinc-500 tracking-wider block">Team Capacity</span>
                <span class="text-xs font-bold text-zinc-200">{{ form.max_teams }} Teams ({{ form.max_players_per_team }}/squad)</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-zinc-500 tracking-wider block">Starts</span>
                <span class="text-xs font-bold text-zinc-200">{{ formatDate(form.start_date) || 'TBD' }}</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-zinc-500 tracking-wider block">Scoring</span>
                <span class="text-xs font-bold text-accent capitalize">{{ form.leaderboard_type }}</span>
              </div>
            </div>

            <!-- Rules / Feature Tags -->
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-line">
              <span v-if="form.check_in_enabled" class="text-[10px] bg-surface border border-line text-zinc-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-clock-history text-accent"></i> Check-in Req.
              </span>
              <span v-if="form.allow_substitute" class="text-[10px] bg-surface border border-line text-zinc-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-person-plus text-zinc-300"></i> Subs Allowed
              </span>
              <span v-if="form.auto_qualify" class="text-[10px] bg-surface border border-line text-zinc-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-lightning-charge text-zinc-300"></i> Auto-Qualify
              </span>
            </div>
          </div>

          <!-- Helper Card -->
          <div class="p-4 rounded-xl bg-elevated/60 border border-line text-xs text-zinc-400 space-y-1.5">
            <div class="flex items-center gap-2 font-bold text-zinc-200">
              <i class="bi bi-info-circle text-accent"></i>
              Mobile App Synchronization
            </div>
            <p class="text-[11px] leading-relaxed">
              Once created, this tournament is instantly visible in the mobile app via the TournaX API. You can generate stage schedules, group draws, and match rooms anytime.
            </p>
          </div>
        </div>

      </form>

    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import TournamentCopilotPanel from '../../../Components/Organizer/Tournament/TournamentCopilotPanel.vue';
import WhatsAppPhoneInput from '../../../Components/Form/WhatsAppPhoneInput.vue';

const page = usePage();
const organizerPlan = computed(() => page.props.auth?.user?.organizer_plan || null);
const planMaxTeams = computed(() => Number(organizerPlan.value?.max_teams || 10000));

const props = defineProps({
  metadata: {
    type: Object,
    default: () => ({}),
  },
  tournamentCopilotEnabled: {
    type: Boolean,
    default: true,
  },
});

const steps = [
  { id: 'general', name: 'Format & Mode' },
  { id: 'slots',   name: 'Slots & Rosters' },
  { id: 'schedule', name: 'Schedule' },
  { id: 'rules',   name: 'Rules & Finish' },
];

const currentStep = ref(0);
const copilotBlueprint = ref(null);

const applyCopilotFields = (fields) => {
  Object.entries(fields).forEach(([key, value]) => {
    if (key === 'game_id' && !value) {
      return;
    }
    form[key] = value;
  });
  currentStep.value = 0;
};

// Default fallback options matching the backend API
const defaultModes = [
  { value: 'solo', label: 'Solo', icon: 'bi-person', description: 'Individual battle royale/1v1 format.', default_max_players: 1 },
  { value: 'duo', label: 'Duo', icon: 'bi-people', description: 'Pairs of 2 competitors per roster.', default_max_players: 2 },
  { value: 'squad', label: 'Squad', icon: 'bi-shield-shaded', description: 'Standard 4-player team squads.', default_max_players: 4 },
];

const defaultTypes = [
  { value: 'battle_royale', label: 'Battle Royale', icon: 'bi-crosshair', description: 'Multi-team survival lobby with points for placement and kills.' },
  { value: 'knockout', label: 'Knockout Bracket', icon: 'bi-diagram-3', description: 'Single or double elimination bracket advancing winners.' },
  { value: 'league', label: 'League Stages', icon: 'bi-table', description: 'Round-robin points accumulation across match rounds.' },
  { value: 'swiss', label: 'Swiss Format', icon: 'bi-grid-3x3', description: 'Non-elimination system matching teams with equal records.' },
];

const defaultLeaderboards = [
  { value: 'points', label: 'Points', description: 'Calculated strictly based on placement rank points.' },
  { value: 'kills', label: 'Kills', description: 'Ranked primarily by total individual and squad kill count.' },
  { value: 'wins', label: 'Wins', description: 'Ranked by total match chicken dinners/victories.' },
  { value: 'combined', label: 'Combined (Standard)', description: 'Standard aggregate: Placement Points + Kill Points.' },
];

const startDateInputRef = ref(null);
const endDateInputRef = ref(null);
const regStartInputRef = ref(null);
const regEndInputRef = ref(null);

const openPicker = (e) => {
  if (e?.target && typeof e.target.showPicker === 'function') {
    try {
      e.target.showPicker();
    } catch (_) {}
  }
};

const openRefPicker = (inputRef) => {
  const el = inputRef?.value || inputRef;
  if (el && typeof el.showPicker === 'function') {
    try {
      el.showPicker();
    } catch (_) {
      el.focus();
    }
  } else if (el) {
    el.focus();
  }
};

// Helper to format local datetime without timezone offset issues
const formatToLocalInputValue = (date) => {
  if (!date) return '';
  const d = date instanceof Date ? date : new Date(date);
  if (isNaN(d.getTime())) return '';
  const pad = (n) => String(n).padStart(2, '0');
  const yyyy = d.getFullYear();
  const mm = pad(d.getMonth() + 1);
  const dd = pad(d.getDate());
  const hh = pad(d.getHours());
  const min = pad(d.getMinutes());
  return `${yyyy}-${mm}-${dd}T${hh}:${min}`;
};

const getDefaultStartDate = () => {
  const d = new Date();
  d.setDate(d.getDate() + 3);
  d.setHours(18, 0, 0, 0);
  return formatToLocalInputValue(d);
};

const getDefaultEndDate = () => {
  const d = new Date();
  d.setDate(d.getDate() + 5);
  d.setHours(22, 0, 0, 0);
  return formatToLocalInputValue(d);
};

const form = useForm({
  game_id: (props.metadata?.games?.[0]?.id) ?? null,
  name: '',
  description: '',
  whatsapp_number: '',
  mode: 'squad',
  tournament_type: 'battle_royale',
  max_teams: 16,
  max_players_per_team: 4,
  start_date: getDefaultStartDate(),
  end_date: getDefaultEndDate(),
  registration_start: '',
  registration_end: '',
  check_in_enabled: false,
  allow_substitute: false,
  auto_qualify: false,
  leaderboard_type: 'combined',
  rules: '',
  status: 'draft',
});

const selectMode = (mode) => {
  form.mode = mode.value;
  if (mode.default_max_players) {
    form.max_players_per_team = mode.default_max_players;
  } else if (mode.value === 'solo') {
    form.max_players_per_team = 1;
  } else if (mode.value === 'duo') {
    form.max_players_per_team = 2;
  } else if (mode.value === 'squad') {
    form.max_players_per_team = 4;
  }
};

const stepErrors = ref({});

const validateBeforeSubmit = () => {
  const errs = {};
  if (!form.game_id) errs.game_id = 'Please select a game.';
  if (!form.name?.trim()) errs.name = 'Tournament name is required.';
  if (!form.mode) errs.mode = 'Please select a game mode.';
  if (!form.tournament_type) errs.tournament_type = 'Please select a tournament format.';
  if (!form.max_teams || form.max_teams < 2) errs.max_teams = 'At least 2 teams are required.';
  else if (form.max_teams > planMaxTeams.value) errs.max_teams = `Your ${organizerPlan.value?.plan_name || 'current'} plan allows up to ${planMaxTeams.value.toLocaleString()} teams.`;
  if (!form.start_date) errs.start_date = 'Start date is required.';
  if (!form.end_date) errs.end_date = 'End date is required.';
  if (form.start_date && form.end_date && form.end_date <= form.start_date) {
    errs.end_date = 'End date must be after start date.';
  }
  stepErrors.value = errs;
  return errs;
};

const submit = () => {
  const errs = validateBeforeSubmit();

  if (Object.keys(errs).length > 0) {
    if (errs.game_id || errs.name || errs.mode || errs.tournament_type) {
      currentStep.value = 0;
    } else if (errs.max_teams) {
      currentStep.value = 1;
    } else if (errs.start_date || errs.end_date) {
      currentStep.value = 2;
    }
    return;
  }

  stepErrors.value = {};

  const payload = { ...form.data() };
  if (!payload.registration_start) payload.registration_start = null;
  if (!payload.registration_end) payload.registration_end = null;

  let submitUrl = '/organizer/tournaments';
  if (copilotBlueprint.value?.enabled && copilotBlueprint.value.stages_blueprint?.length) {
    payload.stages_blueprint = copilotBlueprint.value.stages_blueprint;
    payload.point_system = copilotBlueprint.value.point_system;
    payload.teams_seed = Array.isArray(copilotBlueprint.value.teams_seed)
      ? copilotBlueprint.value.teams_seed
      : [];
    submitUrl = '/organizer/tournaments/copilot/apply';
  }

  form.transform(() => payload).post(submitUrl, {
    onError: (errors) => {
      if (errors.game_id || errors.name || errors.description || errors.mode || errors.tournament_type) {
        currentStep.value = 0;
      } else if (errors.max_teams || errors.max_players_per_team) {
        currentStep.value = 1;
      } else if (errors.start_date || errors.end_date || errors.registration_start || errors.registration_end) {
        currentStep.value = 2;
      } else if (errors.leaderboard_type || errors.rules || errors.status) {
        currentStep.value = 3;
      }
    }
  });
};

const formatMode = (val) => {
  if (!val) return 'Squad';
  return val.charAt(0).toUpperCase() + val.slice(1);
};

const formatType = (val) => {
  if (!val) return 'Battle Royale';
  return val.replace('_', ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

const formatDate = (val) => {
  if (!val) return '';
  const d = new Date(val);
  if (isNaN(d.getTime())) return val;
  return d.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
};
</script>

<style scoped>
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fadeIn {
  animation: fadeIn 0.2s ease-out;
}

/* Ensure datetime-local native calendar indicator is brightly visible and clickable */
input[type="datetime-local"] {
  color-scheme: dark;
}

input[type="datetime-local"]::-webkit-calendar-picker-indicator {
  cursor: pointer;
  filter: invert(1);
  opacity: 0.8;
  transition: opacity 0.15s ease-in-out;
}

input[type="datetime-local"]::-webkit-calendar-picker-indicator:hover {
  opacity: 1;
}
</style>
