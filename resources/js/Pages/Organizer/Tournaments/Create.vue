<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2">
        <Link href="/organizer/tournaments" class="text-slate-400 hover:text-white transition-colors">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span>Create Championship</span>
      </div>
    </template>

    <div class="max-w-6xl mx-auto space-y-8">
      <!-- Breadcrumb & Intro Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800/80 pb-6">
        <div>
          <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-500/10 border border-orange-500/30 text-orange-400 text-[10px] font-black uppercase tracking-widest rounded-full mb-2">
            <i class="bi bi-trophy-fill text-xs"></i> Championship Builder
          </div>
          <h2 class="text-2xl font-black text-white">Create a New Tournament</h2>
          <p class="text-xs text-slate-400 mt-1">Configure your esports tournament format, team slots, match rules, and schedule.</p>
        </div>

        <!-- Stepper Navigation -->
        <div class="flex items-center bg-slate-900 border border-slate-800 rounded-xl p-1.5 self-start">
          <button 
            type="button"
            v-for="(step, idx) in steps" 
            :key="step.id"
            @click="currentStep = idx"
            :class="[
              'px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer',
              currentStep === idx 
                ? 'bg-orange-500 text-white shadow-md shadow-orange-500/20' 
                : 'text-slate-400 hover:text-slate-200'
            ]"
          >
            <span class="w-4 h-4 rounded-full text-[10px] flex items-center justify-center font-black" :class="currentStep === idx ? 'bg-white/20' : 'bg-slate-800'">
              {{ idx + 1 }}
            </span>
            <span class="hidden sm:inline">{{ step.name }}</span>
          </button>
        </div>
      </div>

      <!-- Main Form Grid (2 Columns: Form Fields on Left, Live Card Preview on Right) -->
      <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: Form Controls (7 cols) -->
        <div class="lg:col-span-7 space-y-6">

          <!-- STEP 1: Basic Info & Format -->
          <div v-show="currentStep === 0" class="space-y-6 animate-fadeIn">
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-5">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-card-text text-orange-500"></i>
                General Information
              </h3>

              <!-- Name -->
              <div>
                <label for="name" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                  Tournament Name <span class="text-orange-500">*</span>
                </label>
                <input 
                  type="text" 
                  id="name" 
                  v-model="form.name" 
                  required 
                  maxlength="100"
                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors"
                  placeholder="e.g. BGMI Pro Championship Season 1"
                />
                <p v-if="form.errors.name" class="text-xs text-red-400 mt-1.5">{{ form.errors.name }}</p>
              </div>

              <!-- Description -->
              <div>
                <label for="description" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                  Description
                </label>
                <textarea 
                  id="description" 
                  v-model="form.description" 
                  rows="3"
                  maxlength="2000"
                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors resize-none"
                  placeholder="Provide an overview of the event, eligibility, prize pool, or stream details..."
                ></textarea>
                <p v-if="form.errors.description" class="text-xs text-red-400 mt-1.5">{{ form.errors.description }}</p>
              </div>
            </div>

            <!-- Game Mode -->
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-controller text-orange-500"></i>
                Game Mode <span class="text-orange-500">*</span>
              </h3>
              
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div 
                  v-for="mode in (metadata.modes || defaultModes)" 
                  :key="mode.value"
                  @click="selectMode(mode)"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all duration-200 flex flex-col justify-between group',
                    form.mode === mode.value 
                      ? 'border-orange-500 bg-orange-950/20 shadow-lg shadow-orange-500/10' 
                      : 'border-slate-800 bg-slate-950/40 hover:border-slate-700 hover:bg-slate-950/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-3">
                    <span :class="['w-9 h-9 rounded-xl flex items-center justify-center text-lg', form.mode === mode.value ? 'bg-orange-500 text-white' : 'bg-slate-900 text-slate-400 group-hover:text-slate-200']">
                      <i :class="['bi', mode.icon || 'bi-controller']"></i>
                    </span>
                    <span v-if="form.mode === mode.value" class="text-orange-400 text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <div>
                    <h4 class="text-xs font-bold text-white mb-1">{{ mode.label }}</h4>
                    <p class="text-[11px] text-slate-400 leading-snug">{{ mode.description }}</p>
                  </div>
                </div>
              </div>
              <p v-if="form.errors.mode" class="text-xs text-red-400 mt-1.5">{{ form.errors.mode }}</p>
            </div>

            <!-- Tournament Type / Format -->
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-diagram-3 text-orange-500"></i>
                Tournament Format <span class="text-orange-500">*</span>
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div 
                  v-for="type in (metadata.tournament_types || defaultTypes)" 
                  :key="type.value"
                  @click="form.tournament_type = type.value"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all duration-200 flex flex-col justify-between group',
                    form.tournament_type === type.value 
                      ? 'border-orange-500 bg-orange-950/20 shadow-lg shadow-orange-500/10' 
                      : 'border-slate-800 bg-slate-950/40 hover:border-slate-700 hover:bg-slate-950/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                      <i :class="['bi', type.icon || 'bi-trophy', form.tournament_type === type.value ? 'text-orange-400' : 'text-slate-500']"></i>
                      <h4 class="text-xs font-bold text-white">{{ type.label }}</h4>
                    </div>
                    <span v-if="form.tournament_type === type.value" class="text-orange-400 text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-400 leading-snug">{{ type.description }}</p>
                </div>
              </div>
              <p v-if="form.errors.tournament_type" class="text-xs text-red-400 mt-1.5">{{ form.errors.tournament_type }}</p>
            </div>

            <!-- Forward Action Button -->
            <div class="flex justify-end pt-2">
              <button 
                type="button" 
                @click="currentStep = 1" 
                class="bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2 shadow-lg shadow-orange-500/20 cursor-pointer"
              >
                <span>Continue to Slots & Rosters</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 2: Slots & Team Roster Rules -->
          <div v-show="currentStep === 1" class="space-y-6 animate-fadeIn">
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-6">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-people text-orange-500"></i>
                Team Capacity & Squad Rules
              </h3>

              <!-- Max Teams -->
              <div>
                <div class="flex items-center justify-between mb-2">
                  <label for="max_teams" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">
                    Total Teams Allowed <span class="text-orange-500">*</span>
                  </label>
                  <span class="text-xs font-bold text-orange-400">{{ form.max_teams }} Teams</span>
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
                        ? 'border-orange-500 bg-orange-500/20 text-orange-300' 
                        : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:text-white hover:border-slate-700'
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
                  max="512" 
                  required
                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors"
                />
                <p class="text-[11px] text-slate-500 mt-1">Accepts between 2 and 512 teams.</p>
                <p v-if="form.errors.max_teams" class="text-xs text-red-400 mt-1.5">{{ form.errors.max_teams }}</p>
              </div>

              <!-- Max Players Per Team -->
              <div>
                <label for="max_players_per_team" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                  Max Players Per Team <span class="text-orange-500">*</span>
                </label>
                <div class="grid grid-cols-4 gap-2 mb-2">
                  <button 
                    v-for="count in [1, 2, 4, 5]" 
                    :key="count"
                    type="button"
                    @click="form.max_players_per_team = count"
                    :class="[
                      'p-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer flex flex-col items-center gap-1',
                      form.max_players_per_team === count 
                        ? 'border-orange-500 bg-orange-500/20 text-orange-300' 
                        : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:border-slate-700 hover:text-white'
                    ]"
                  >
                    <span>{{ count }} Player{{ count > 1 ? 's' : '' }}</span>
                    <span class="text-[9px] text-slate-500 font-normal">
                      {{ count === 1 ? 'Solo' : count === 2 ? 'Duo' : count === 4 ? 'Squad' : 'Squad+Sub' }}
                    </span>
                  </button>
                </div>
                <p v-if="form.errors.max_players_per_team" class="text-xs text-red-400 mt-1.5">{{ form.errors.max_players_per_team }}</p>
              </div>

              <!-- Additional Team Flags -->
              <div class="pt-4 border-t border-slate-800/80 space-y-4">
                <label class="flex items-center justify-between p-3.5 bg-slate-950/40 border border-slate-800 rounded-xl cursor-pointer hover:border-slate-700/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Allow Substitute Players</span>
                    <span class="text-[11px] text-slate-400">Rosters may designate bench/substitute players in match lobbies.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.allow_substitute" 
                    class="h-4 w-4 rounded bg-slate-900 border-slate-700 text-orange-500 focus:ring-0 cursor-pointer"
                  />
                </label>

                <label class="flex items-center justify-between p-3.5 bg-slate-950/40 border border-slate-800 rounded-xl cursor-pointer hover:border-slate-700/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Auto-Qualify Registered Teams</span>
                    <span class="text-[11px] text-slate-400">Automatically approve teams when they register without manual review.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.auto_qualify" 
                    class="h-4 w-4 rounded bg-slate-900 border-slate-700 text-orange-500 focus:ring-0 cursor-pointer"
                  />
                </label>

                <label class="flex items-center justify-between p-3.5 bg-slate-950/40 border border-slate-800 rounded-xl cursor-pointer hover:border-slate-700/60 transition-colors">
                  <div>
                    <span class="text-xs font-bold text-white block">Require Match Check-In</span>
                    <span class="text-[11px] text-slate-400">Teams must check-in before match start time to confirm presence.</span>
                  </div>
                  <input 
                    type="checkbox" 
                    v-model="form.check_in_enabled" 
                    class="h-4 w-4 rounded bg-slate-900 border-slate-700 text-orange-500 focus:ring-0 cursor-pointer"
                  />
                </label>
              </div>

            </div>

            <!-- Stepper Actions -->
            <div class="flex items-center justify-between pt-2">
              <button 
                type="button" 
                @click="currentStep = 0" 
                class="bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>
              <button 
                type="button" 
                @click="currentStep = 2" 
                class="bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2 shadow-lg shadow-orange-500/20 cursor-pointer"
              >
                <span>Continue to Schedule</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 3: Dates & Schedule -->
          <div v-show="currentStep === 2" class="space-y-6 animate-fadeIn">
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-6">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-calendar-event text-orange-500"></i>
                Tournament Dates & Schedule
              </h3>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Start Date -->
                <div>
                  <label for="start_date" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                    Start Date & Time <span class="text-orange-500">*</span>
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
                      class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-4 pr-11 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors cursor-pointer"
                    />
                    <button 
                      type="button" 
                      @click="openRefPicker(startDateInputRef)"
                      class="absolute right-2.5 top-1/2 -translate-y-1/2 text-orange-400 hover:text-orange-300 p-1.5 rounded-lg hover:bg-slate-800/60 transition-colors cursor-pointer"
                      title="Open Calendar"
                    >
                      <i class="bi bi-calendar-event text-sm"></i>
                    </button>
                  </div>
                  <p v-if="form.errors.start_date" class="text-xs text-red-400 mt-1.5">{{ form.errors.start_date }}</p>
                </div>

                <!-- End Date -->
                <div>
                  <label for="end_date" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                    End Date & Time <span class="text-orange-500">*</span>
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
                      class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-4 pr-11 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors cursor-pointer"
                    />
                    <button 
                      type="button" 
                      @click="openRefPicker(endDateInputRef)"
                      class="absolute right-2.5 top-1/2 -translate-y-1/2 text-orange-400 hover:text-orange-300 p-1.5 rounded-lg hover:bg-slate-800/60 transition-colors cursor-pointer"
                      title="Open Calendar"
                    >
                      <i class="bi bi-calendar-event text-sm"></i>
                    </button>
                  </div>
                  <p v-if="form.errors.end_date" class="text-xs text-red-400 mt-1.5">{{ form.errors.end_date }}</p>
                </div>
              </div>

              <!-- Registration Window (Optional) -->
              <div class="pt-4 border-t border-slate-800/80">
                <div class="flex items-center justify-between mb-4">
                  <div>
                    <h4 class="text-xs font-bold text-white">Player Registration Window</h4>
                    <p class="text-[11px] text-slate-400">Specify when registration opens and closes for participants (optional).</p>
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="registration_start" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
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
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-4 pr-11 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors cursor-pointer"
                      />
                      <button 
                        type="button" 
                        @click="openRefPicker(regStartInputRef)"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-orange-400 hover:text-orange-300 p-1.5 rounded-lg hover:bg-slate-800/60 transition-colors cursor-pointer"
                        title="Open Calendar"
                      >
                        <i class="bi bi-calendar-event text-sm"></i>
                      </button>
                    </div>
                    <p v-if="form.errors.registration_start" class="text-xs text-red-400 mt-1.5">{{ form.errors.registration_start }}</p>
                  </div>

                  <div>
                    <label for="registration_end" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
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
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-4 pr-11 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors cursor-pointer"
                      />
                      <button 
                        type="button" 
                        @click="openRefPicker(regEndInputRef)"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-orange-400 hover:text-orange-300 p-1.5 rounded-lg hover:bg-slate-800/60 transition-colors cursor-pointer"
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
                class="bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>
              <button 
                type="button" 
                @click="currentStep = 3" 
                class="bg-orange-500 hover:bg-orange-600 active:scale-95 text-white text-xs font-bold px-6 py-3 rounded-xl transition-all flex items-center gap-2 shadow-lg shadow-orange-500/20 cursor-pointer"
              >
                <span>Continue to Scoring & Rules</span>
                <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- STEP 4: Scoring, Rules & Publish -->
          <div v-show="currentStep === 3" class="space-y-6 animate-fadeIn">
            <!-- Leaderboard Scoring Type -->
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-bar-chart text-orange-500"></i>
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
                      ? 'border-orange-500 bg-orange-950/20 shadow-md shadow-orange-500/10' 
                      : 'border-slate-800 bg-slate-950/40 hover:border-slate-700 hover:bg-slate-950/80'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-white">{{ lb.label }}</span>
                    <span v-if="form.leaderboard_type === lb.value" class="text-orange-400 text-xs font-bold">
                      <i class="bi bi-check-circle-fill"></i>
                    </span>
                  </div>
                  <p class="text-[11px] text-slate-400 leading-snug">{{ lb.description }}</p>
                </div>
              </div>
              <p v-if="form.errors.leaderboard_type" class="text-xs text-red-400 mt-1.5">{{ form.errors.leaderboard_type }}</p>
            </div>

            <!-- Rules & Guidelines -->
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-shield-check text-orange-500"></i>
                Tournament Rules
              </h3>

              <textarea 
                id="rules" 
                v-model="form.rules" 
                rows="4"
                maxlength="5000"
                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-orange-500/50 focus:ring-1 focus:ring-orange-500/50 transition-colors resize-none font-mono text-xs"
                placeholder="1. Emulators are strictly prohibited.
2. Teams must be present in the room 10 minutes prior to match schedule.
3. Exploits, glitches, or teaming will result in disqualification."
              ></textarea>
              <p v-if="form.errors.rules" class="text-xs text-red-400 mt-1.5">{{ form.errors.rules }}</p>
            </div>

            <!-- Initial Status / Publication -->
            <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
              <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
                <i class="bi bi-flag text-orange-500"></i>
                Initial Publication Status
              </h3>

              <div class="grid grid-cols-2 gap-3">
                <div 
                  @click="form.status = 'draft'"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all',
                    form.status === 'draft' 
                      ? 'border-orange-500 bg-orange-950/20 text-orange-300' 
                      : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:border-slate-700'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-white">Save as Draft</span>
                    <i v-if="form.status === 'draft'" class="bi bi-check-circle-fill text-orange-400"></i>
                  </div>
                  <p class="text-[10px] text-slate-400">Visible only to you. You can configure stages before publishing.</p>
                </div>

                <div 
                  @click="form.status = 'published'"
                  :class="[
                    'p-4 rounded-xl border text-left cursor-pointer transition-all',
                    form.status === 'published' 
                      ? 'border-cyan-500 bg-cyan-950/20 text-cyan-300' 
                      : 'border-slate-800 bg-slate-950/40 text-slate-400 hover:border-slate-700'
                  ]"
                >
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-bold text-white">Publish Directly</span>
                    <i v-if="form.status === 'published'" class="bi bi-check-circle-fill text-cyan-400"></i>
                  </div>
                  <p class="text-[10px] text-slate-400">Visible on player hub and ready for team registrations.</p>
                </div>
              </div>
            </div>

            <!-- Stepper Actions & Submit -->
            <div class="flex items-center justify-between pt-2">
              <button 
                type="button" 
                @click="currentStep = 2" 
                class="bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 text-xs font-bold px-5 py-3 rounded-xl transition-all cursor-pointer"
              >
                <i class="bi bi-arrow-left mr-1.5"></i> Back
              </button>

              <button 
                type="submit" 
                :disabled="form.processing"
                class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-95 text-white text-xs font-bold px-8 py-3.5 rounded-xl transition-all flex items-center gap-2 shadow-xl shadow-orange-500/25 cursor-pointer disabled:opacity-50"
              >
                <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin text-sm"></i>
                <i v-else class="bi bi-check-lg text-sm"></i>
                <span>{{ form.processing ? 'Creating Tournament...' : 'Finish & Launch Tournament' }}</span>
              </button>
            </div>
          </div>

        </div>

        <!-- Right: Live Tournament Card Preview (5 cols) -->
        <div class="lg:col-span-5 sticky top-6 space-y-4">
          <div class="flex items-center justify-between px-1">
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Live Preview</span>
            <span class="text-[10px] font-bold text-orange-400 bg-orange-950/50 border border-orange-500/30 px-2 py-0.5 rounded-md">
              Player Card View
            </span>
          </div>

          <!-- Preview Card -->
          <div class="bg-gradient-to-b from-slate-900 to-slate-950 border border-slate-800 rounded-2xl p-6 shadow-2xl relative overflow-hidden group">
            <div class="absolute -top-16 -right-16 w-40 h-40 bg-orange-500/10 rounded-full blur-2xl pointer-events-none"></div>
            
            <!-- Top Badges -->
            <div class="flex items-center justify-between mb-4">
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-orange-500/10 border border-orange-500/20 text-orange-400 flex items-center gap-1.5">
                <i class="bi bi-controller"></i>
                {{ formatMode(form.mode) }}
              </span>

              <span 
                :class="[
                  'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border',
                  form.status === 'published' 
                    ? 'bg-cyan-950/50 border-cyan-500/30 text-cyan-400' 
                    : 'bg-amber-950/50 border-amber-500/30 text-amber-400'
                ]"
              >
                {{ form.status }}
              </span>
            </div>

            <!-- Title -->
            <h3 class="text-base font-black text-white mb-1 tracking-tight line-clamp-2">
              {{ form.name || 'Tournament Title Preview' }}
            </h3>
            <p class="text-xs text-slate-400 mb-5 line-clamp-2">
              {{ form.description || 'Provide an exciting championship description to engage competitive esports squads.' }}
            </p>

            <!-- Metadata Pills -->
            <div class="grid grid-cols-2 gap-3 mb-5 p-3.5 bg-slate-950/60 border border-slate-800/80 rounded-xl">
              <div>
                <span class="text-[9px] uppercase font-bold text-slate-500 tracking-wider block">Format</span>
                <span class="text-xs font-bold text-slate-200">{{ formatType(form.tournament_type) }}</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-slate-500 tracking-wider block">Team Capacity</span>
                <span class="text-xs font-bold text-slate-200">{{ form.max_teams }} Teams ({{ form.max_players_per_team }}/squad)</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-slate-500 tracking-wider block">Starts</span>
                <span class="text-xs font-bold text-slate-200">{{ formatDate(form.start_date) || 'TBD' }}</span>
              </div>
              <div>
                <span class="text-[9px] uppercase font-bold text-slate-500 tracking-wider block">Scoring</span>
                <span class="text-xs font-bold text-orange-400 capitalize">{{ form.leaderboard_type }}</span>
              </div>
            </div>

            <!-- Rules / Feature Tags -->
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-850">
              <span v-if="form.check_in_enabled" class="text-[10px] bg-slate-900 border border-slate-800 text-slate-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-clock-history text-cyan-400"></i> Check-in Req.
              </span>
              <span v-if="form.allow_substitute" class="text-[10px] bg-slate-900 border border-slate-800 text-slate-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-person-plus text-emerald-400"></i> Subs Allowed
              </span>
              <span v-if="form.auto_qualify" class="text-[10px] bg-slate-900 border border-slate-800 text-slate-300 px-2 py-0.5 rounded-md flex items-center gap-1">
                <i class="bi bi-lightning-charge text-amber-400"></i> Auto-Qualify
              </span>
            </div>
          </div>

          <!-- Helper Card -->
          <div class="p-4 rounded-xl bg-slate-900/40 border border-slate-800/60 text-xs text-slate-400 space-y-1.5">
            <div class="flex items-center gap-2 font-bold text-slate-200">
              <i class="bi bi-info-circle text-orange-400"></i>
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
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';

const props = defineProps({
  metadata: {
    type: Object,
    default: () => ({})
  }
});

const steps = [
  { id: 'general', name: 'Format & Mode' },
  { id: 'slots',   name: 'Slots & Rosters' },
  { id: 'schedule', name: 'Schedule' },
  { id: 'rules',   name: 'Rules & Finish' },
];

const currentStep = ref(0);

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
  name: '',
  description: '',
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

const submit = () => {
  // Clear empty string dates to null so Laravel validation parses them safely
  const payload = { ...form.data() };
  if (!payload.registration_start) payload.registration_start = null;
  if (!payload.registration_end) payload.registration_end = null;

  form.transform(() => payload).post('/organizer/tournaments', {
    onError: (errors) => {
      // If errors are on previous steps, navigate to the earliest step with an error
      if (errors.name || errors.description || errors.mode || errors.tournament_type) {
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
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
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
