<template>
  <OrganizerLayout>
    <template #title>
      <div class="flex items-center gap-2">
        <Link href="/organizer/tournaments" class="text-slate-400 hover:text-white transition-colors">
          <i class="bi bi-arrow-left"></i>
        </Link>
        <span>{{ tournamentData.name || 'Tournament Overview' }}</span>
      </div>
    </template>

    <div class="max-w-6xl mx-auto space-y-8">
      <!-- Tournament Header Hero Card -->
      <div class="bg-gradient-to-r from-slate-900 to-slate-950 border border-slate-800 rounded-2xl p-6 sm:p-8 relative overflow-hidden shadow-2xl">
        <div class="absolute -right-16 -top-16 w-64 h-64 bg-orange-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div class="space-y-3 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-orange-500/10 border border-orange-500/20 text-orange-400">
                {{ formatMode(tournamentData.mode) }}
              </span>
              <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700 text-slate-300">
                {{ formatType(tournamentData.tournament_type) }}
              </span>
              <span 
                :class="[
                  'text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border',
                  tournamentData.status === 'live' 
                    ? 'bg-emerald-950/50 border-emerald-500/30 text-emerald-400' 
                    : tournamentData.status === 'published'
                      ? 'bg-cyan-950/50 border-cyan-500/30 text-cyan-400'
                      : 'bg-amber-950/50 border-amber-500/30 text-amber-400'
                ]"
              >
                {{ tournamentData.status }}
              </span>
            </div>

            <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
              {{ tournamentData.name }}
            </h2>

            <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
              {{ tournamentData.description || 'No description provided for this championship.' }}
            </p>

            <div class="flex items-center gap-2 text-xs text-slate-500">
              <i class="bi bi-link-45deg"></i>
              <span>Slug: <code class="text-orange-400 font-mono">{{ tournamentData.slug }}</code></span>
            </div>
          </div>

          <!-- Quick Action Buttons -->
          <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 self-start">
            <Link 
              :href="`/organizer/tournaments/${tournamentData.id}/edit`"
              class="bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-orange-500/20 text-center flex items-center justify-center gap-1.5 cursor-pointer"
            >
              <i class="bi bi-pencil-square"></i>
              <span>Edit Tournament</span>
            </Link>
            <button 
              type="button"
              @click="openCreateStageModal"
              class="bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 text-xs font-bold px-4 py-2.5 rounded-xl transition-all text-center flex items-center justify-center gap-1.5 cursor-pointer"
            >
              <i class="bi bi-diagram-3-fill"></i>
              <span>+ Add Stage</span>
            </button>
            <Link 
              href="/organizer/tournaments"
              class="bg-slate-900 hover:bg-slate-800 text-slate-300 border border-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition-all text-center cursor-pointer"
            >
              <i class="bi bi-grid mr-1.5"></i> All Tournaments
            </Link>
          </div>
        </div>
      </div>

      <!-- Stats Grid -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-4">
          <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Max Teams</span>
          <div class="text-xl font-black text-white">{{ tournamentData.max_teams }}</div>
          <span class="text-[10px] text-slate-400">{{ tournamentData.max_players_per_team }} players per team</span>
        </div>

        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-4">
          <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Start Schedule</span>
          <div class="text-sm font-bold text-white truncate">{{ formatDate(tournamentData.start_date) }}</div>
          <span class="text-[10px] text-slate-400">Ends: {{ formatDate(tournamentData.end_date) }}</span>
        </div>

        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-4">
          <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Scoring System</span>
          <div class="text-xl font-black text-orange-400 capitalize">{{ tournamentData.settings?.leaderboard_type || 'Combined' }}</div>
          <span class="text-[10px] text-slate-400">Leaderboard Rules</span>
        </div>

        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-4">
          <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Pipeline Overview</span>
          <div class="text-xl font-black text-cyan-400">{{ stageList.length }} Stages • {{ totalMatchesCount }} Matches</div>
          <span class="text-[10px] text-slate-400">{{ totalRoundsCount }} rounds • {{ totalGroupsCount }} lobbies</span>
        </div>
      </div>

      <!-- Top Navigation Tabs: Pipeline & Schedule vs Squads & Rosters -->
      <div class="flex items-center gap-2 p-1.5 bg-slate-900/90 border border-slate-800 rounded-2xl shadow-xl">
        <button
          type="button"
          @click="activeTab = 'pipeline'"
          :class="[
            'flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl font-bold text-xs sm:text-sm transition-all cursor-pointer',
            activeTab === 'pipeline'
              ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-lg shadow-orange-500/20'
              : 'text-slate-400 hover:text-white hover:bg-slate-800/50'
          ]"
        >
          <i class="bi bi-diagram-3-fill text-base"></i>
          <span>Hierarchy & Match Schedule</span>
          <span 
            :class="[
              'text-[10px] font-black px-2 py-0.5 rounded-md',
              activeTab === 'pipeline' ? 'bg-black/20 text-white' : 'bg-slate-800 text-slate-300'
            ]"
          >
            {{ stageList.length }} Stages
          </span>
        </button>

        <button
          type="button"
          @click="activeTab = 'teams'"
          :class="[
            'flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl font-bold text-xs sm:text-sm transition-all cursor-pointer',
            activeTab === 'teams'
              ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-lg shadow-cyan-500/20'
              : 'text-slate-400 hover:text-white hover:bg-slate-800/50'
          ]"
        >
          <i class="bi bi-people-fill text-base"></i>
          <span>Registered Squads & Rosters</span>
          <span 
            :class="[
              'text-[10px] font-black px-2 py-0.5 rounded-md',
              activeTab === 'teams' ? 'bg-black/20 text-white' : 'bg-slate-800 text-slate-300'
            ]"
          >
            {{ teamList.length }} / {{ tournamentData.max_teams }}
          </span>
        </button>
      </div>

      <!-- STAGES, ROUNDS, GROUPS & MATCHES SECTION -->
      <div v-show="activeTab === 'pipeline'" class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 sm:p-8 space-y-6">
        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800/80 pb-6">
          <div class="space-y-1">
            <h3 class="text-base sm:text-lg font-black text-white flex items-center gap-2.5">
              <span class="w-8 h-8 rounded-xl bg-orange-500/10 border border-orange-500/20 text-orange-400 flex items-center justify-center text-sm shadow-inner">
                <i class="bi bi-diagram-3-fill"></i>
              </span>
              Tournament Hierarchy & Match Schedule
            </h3>
            <p class="text-xs text-slate-400 max-w-2xl leading-relaxed">
              Complete competition pipeline: <strong>Stages</strong> &rarr; <strong>Rounds</strong> &rarr; <strong>Groups (Lobbies)</strong> &rarr; <strong>Matches</strong>. Schedule maps and game times for each lobby.
            </p>
          </div>

          <button
            type="button"
            @click="openCreateStageModal"
            class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-orange-500/20 active:scale-[0.98] cursor-pointer"
          >
            <i class="bi bi-plus-circle-fill"></i>
            <span>Add Stage</span>
          </button>
        </div>

        <!-- Empty State -->
        <div 
          v-if="stageList.length === 0" 
          class="py-12 px-4 text-center border-2 border-dashed border-slate-800/90 rounded-2xl bg-slate-950/40 space-y-4"
        >
          <div class="w-14 h-14 rounded-2xl bg-orange-500/10 border border-orange-500/20 text-orange-400 flex items-center justify-center mx-auto text-2xl shadow-lg shadow-orange-500/5">
            <i class="bi bi-trophy"></i>
          </div>
          <div class="space-y-1 max-w-md mx-auto">
            <h4 class="text-sm font-bold text-white">No Stages Created Yet</h4>
            <p class="text-xs text-slate-400 leading-relaxed">
              Every tournament needs at least one stage (e.g., Qualifiers or Finals) to generate match rounds and schedule game lobbies.
            </p>
          </div>
          <button
            type="button"
            @click="openCreateStageModal"
            class="inline-flex items-center gap-2 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-lg shadow-orange-500/20 cursor-pointer"
          >
            <i class="bi bi-plus-lg"></i>
            <span>Create First Stage</span>
          </button>
        </div>

        <!-- Stages List -->
        <div v-else class="space-y-6">
          <div 
            v-for="stage in stageList" 
            :key="stage.id" 
            class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden transition-all hover:border-slate-700/80 shadow-lg"
          >
            <!-- Stage Header Card -->
            <div class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/80 border-b border-slate-800/80">
              <div class="flex items-center gap-3.5">
                <!-- Order Badge -->
                <div class="w-10 h-10 rounded-xl bg-slate-800 border border-slate-700/80 flex items-center justify-center text-xs font-black text-orange-400 shadow-inner flex-shrink-0">
                  #{{ stage.order }}
                </div>

                <div class="space-y-1 min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h4 class="text-sm sm:text-base font-black text-white truncate">
                      {{ stage.name }}
                    </h4>
                    
                    <!-- Stage Type Badge -->
                    <span 
                      :class="[
                        'text-[10px] font-bold px-2 py-0.5 rounded-md border uppercase tracking-wider',
                        getStageTypeClass(stage.stage_type)
                      ]"
                    >
                      <i :class="['bi mr-1', getStageTypeIcon(stage.stage_type)]"></i>
                      {{ formatStageType(stage.stage_type) }}
                    </span>

                    <!-- Stage Status Badge -->
                    <span 
                      :class="[
                        'text-[10px] font-bold px-2 py-0.5 rounded-md border uppercase tracking-wider',
                        getStatusClass(stage.status)
                      ]"
                    >
                      {{ stage.status }}
                    </span>
                  </div>

                  <p class="text-[11px] text-slate-400 flex items-center gap-3">
                    <span>
                      <i class="bi bi-layers mr-1 text-slate-500"></i>
                      {{ getRounds(stage).length }} Round{{ getRounds(stage).length === 1 ? '' : 's' }}
                    </span>
                    <span v-if="stage.created_at" class="text-slate-500">
                      • Created {{ formatDate(stage.created_at) }}
                    </span>
                  </p>
                </div>
              </div>

              <!-- Stage Actions -->
              <div class="flex items-center gap-2 self-start md:self-auto flex-wrap">
                <button
                  type="button"
                  @click="openCreateRoundModal(stage)"
                  class="bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 text-xs font-bold px-3 py-1.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                >
                  <i class="bi bi-plus-lg"></i>
                  <span>Add Round</span>
                </button>

                <button
                  type="button"
                  @click="openEditStageModal(stage)"
                  class="bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-bold px-2.5 py-1.5 rounded-xl transition-all cursor-pointer"
                  title="Edit Stage"
                >
                  <i class="bi bi-pencil"></i>
                </button>

                <button
                  type="button"
                  @click="confirmDeleteStage(stage)"
                  class="bg-red-950/20 hover:bg-red-950/50 text-red-400 border border-red-500/20 text-xs font-bold px-2.5 py-1.5 rounded-xl transition-all cursor-pointer"
                  title="Delete Stage"
                >
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>

            <!-- Rounds inside Stage -->
            <div class="p-4 sm:p-5 space-y-4">
              <div v-if="getRounds(stage).length === 0" class="py-6 px-4 text-center rounded-xl border border-dashed border-slate-800 bg-slate-900/30">
                <p class="text-xs text-slate-400 mb-2">No rounds configured in this stage yet.</p>
                <button
                  type="button"
                  @click="openCreateRoundModal(stage)"
                  class="text-xs font-bold text-cyan-400 hover:text-cyan-300 transition-colors inline-flex items-center gap-1 cursor-pointer"
                >
                  <i class="bi bi-plus-circle"></i>
                  <span>Add Round 1</span>
                </button>
              </div>

              <div v-else class="space-y-4">
                <!-- Each Round Item with nested Groups -->
                <div 
                  v-for="round in getRounds(stage)" 
                  :key="round.id" 
                  class="rounded-xl bg-slate-900/90 border border-slate-800/80 overflow-hidden transition-all hover:border-slate-700/80 shadow-md"
                >
                  <!-- Round Row Header -->
                  <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3.5 bg-slate-900/80 border-b border-slate-800/60 gap-3">
                    <div class="flex items-center gap-3">
                      <span class="px-2.5 py-1 rounded-md bg-slate-800 border border-slate-700 text-orange-400 font-mono font-black text-xs shadow-inner">
                        R{{ round.round_number }}
                      </span>

                      <div>
                        <div class="font-bold text-white text-xs flex items-center gap-2">
                          <span>{{ round.name }}</span>
                          <span 
                            :class="[
                              'text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.2 rounded border',
                              getStatusClass(round.status)
                            ]"
                          >
                            {{ round.status }}
                          </span>
                        </div>
                        <span class="text-[11px] text-slate-400">
                          Capacity: {{ round.number_of_groups }} Group{{ round.number_of_groups > 1 ? 's' : '' }} • {{ getGroups(round).length }} active lobbies
                        </span>
                      </div>
                    </div>

                    <!-- Round Actions -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <button
                        type="button"
                        @click="openCreateGroupModal(stage, round)"
                        class="bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 text-[11px] font-bold px-2.5 py-1 rounded-lg transition-all flex items-center gap-1 cursor-pointer"
                        title="Add Lobby Group"
                      >
                        <i class="bi bi-plus-lg"></i>
                        <span>Add Group</span>
                      </button>

                      <button
                        v-if="getGroups(round).length < round.number_of_groups"
                        type="button"
                        @click="autoGenerateGroups(round)"
                        class="bg-orange-500/10 hover:bg-orange-500/20 text-orange-400 border border-orange-500/30 text-[11px] font-bold px-2 py-1 rounded-lg transition-all flex items-center gap-1 cursor-pointer"
                        title="Auto-Generate Group Lobbies"
                      >
                        <i class="bi bi-magic"></i>
                        <span>Auto-Generate</span>
                      </button>

                      <button
                        type="button"
                        @click="openEditRoundModal(stage, round)"
                        class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors cursor-pointer"
                        title="Edit Round"
                      >
                        <i class="bi bi-pencil text-xs"></i>
                      </button>

                      <button
                        type="button"
                        @click="confirmDeleteRound(round, stage)"
                        class="p-1.5 rounded-lg bg-red-950/20 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
                        title="Delete Round"
                      >
                        <i class="bi bi-trash text-xs"></i>
                      </button>
                    </div>
                  </div>

                  <!-- Groups inside Round -->
                  <div class="p-3.5 bg-slate-950/40 space-y-3">
                    <div v-if="getGroups(round).length === 0" class="py-3 px-3 text-center rounded-lg border border-dashed border-slate-800/80 bg-slate-900/30 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                      <span>No lobby groups created yet for this round.</span>
                      <button
                        type="button"
                        @click="autoGenerateGroups(round)"
                        class="text-orange-400 hover:text-orange-300 font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer"
                      >
                        <i class="bi bi-magic"></i> Auto-Generate {{ round.number_of_groups }} Group{{ round.number_of_groups > 1 ? 's' : '' }}
                      </button>
                    </div>

                    <!-- Groups List with Matches -->
                    <div v-else class="space-y-3">
                      <div
                        v-for="group in getGroups(round)"
                        :key="group.id"
                        class="rounded-xl bg-slate-900 border border-slate-800/90 overflow-hidden shadow-sm"
                      >
                        <!-- Group Header Bar -->
                        <div class="p-3 flex items-center justify-between bg-slate-900/80 border-b border-slate-800/60">
                          <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700/80 text-cyan-400 font-black flex items-center justify-center text-xs flex-shrink-0 shadow-inner">
                              {{ formatGroupBadge(group.name, group.display_order) }}
                            </div>
                            <div class="min-w-0">
                              <div class="font-bold text-white text-xs truncate flex items-center gap-1.5">
                                <span>{{ group.name }}</span>
                                <span :class="['text-[8px] font-bold uppercase tracking-wider px-1 py-0.2 rounded border', getStatusClass(group.status)]">
                                  {{ group.status }}
                                </span>
                              </div>
                              <div class="text-[10px] text-slate-400 flex items-center gap-2">
                                <span>{{ (group.teams || []).length }} Teams</span>
                                <span class="text-slate-600">•</span>
                                <span>Slot #{{ group.display_order }}</span>
                                <span class="text-slate-600">•</span>
                                <span class="text-orange-400 font-bold">{{ getMatches(group).length }} Match{{ getMatches(group).length === 1 ? '' : 'es' }}</span>
                              </div>
                            </div>
                          </div>

                          <!-- Group Actions -->
                          <div class="flex items-center gap-1.5 flex-shrink-0">
                            <button
                              type="button"
                              @click="openCreateMatchModal(round, group)"
                              class="bg-orange-500/10 hover:bg-orange-500/20 text-orange-400 border border-orange-500/30 text-[10px] font-bold px-2 py-1 rounded-lg transition-all flex items-center gap-1 cursor-pointer"
                              title="Schedule Match"
                            >
                              <i class="bi bi-calendar-plus"></i>
                              <span>+ Match</span>
                            </button>

                            <button
                              type="button"
                              @click="openEditGroupModal(round, group)"
                              class="p-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors cursor-pointer"
                              title="Edit Group"
                            >
                              <i class="bi bi-pencil text-[10px]"></i>
                            </button>

                            <button
                              type="button"
                              @click="confirmDeleteGroup(group, round)"
                              class="p-1 rounded bg-red-950/20 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
                              title="Delete Group"
                            >
                              <i class="bi bi-trash text-[10px]"></i>
                            </button>
                          </div>
                        </div>

                        <!-- Assigned Teams inside Group Lobby -->
                        <div class="px-3.5 py-2.5 bg-slate-900/60 border-b border-slate-800/60 flex flex-wrap items-center justify-between gap-2">
                          <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1">
                              <i class="bi bi-shield-shaded text-orange-400"></i>
                              Lobby Squads ({{ getGroupTeams(group).length }}):
                            </span>
                            <span v-if="getGroupTeams(group).length === 0" class="text-[11px] text-slate-500 italic">
                              No squads assigned yet
                            </span>
                            <div
                              v-for="grpTeam in getGroupTeams(group)"
                              :key="grpTeam.id"
                              class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-800 border border-slate-700/80 text-[11px] text-slate-200"
                            >
                              <span class="font-bold text-white">{{ grpTeam.name }}</span>
                              <span v-if="grpTeam.seed" class="text-[9px] font-mono text-orange-400 font-bold">#{{ grpTeam.seed }}</span>
                              <button
                                type="button"
                                @click="unassignFromGroup(group.id, grpTeam.id, group.name, grpTeam.name)"
                                class="text-slate-500 hover:text-red-400 cursor-pointer transition-colors ml-0.5"
                                title="Remove team from group"
                              >
                                <i class="bi bi-x"></i>
                              </button>
                            </div>
                          </div>

                          <button
                            type="button"
                            @click="openAssignGroupModal(null, group)"
                            class="text-[10px] font-bold text-cyan-400 hover:text-cyan-300 bg-cyan-950/30 hover:bg-cyan-950/60 border border-cyan-500/20 px-2 py-1 rounded-lg transition-all flex items-center gap-1 cursor-pointer"
                          >
                            <i class="bi bi-plus-lg"></i>
                            <span>Assign Squad</span>
                          </button>
                        </div>

                        <!-- Matches List inside Group -->
                        <div class="p-3 bg-slate-950/30">
                          <div v-if="getMatches(group).length === 0" class="py-2.5 px-3 rounded-lg border border-dashed border-slate-800/80 bg-slate-900/20 text-xs text-slate-500 flex items-center justify-between">
                            <span class="text-[11px]">No matches scheduled yet for {{ group.name }}.</span>
                            <button
                              type="button"
                              @click="openCreateMatchModal(round, group)"
                              class="text-cyan-400 hover:text-cyan-300 font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer"
                            >
                              <i class="bi bi-plus-circle"></i> Schedule Match 1
                            </button>
                          </div>

                          <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            <div
                              v-for="match in getMatches(group)"
                              :key="match.id"
                              class="p-2.5 rounded-lg bg-slate-900/90 border border-slate-800 hover:border-slate-700 transition-all text-xs space-y-1.5"
                            >
                              <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                  <span class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300 font-mono font-bold text-[10px]">
                                    M{{ match.match_number }}
                                  </span>
                                  <span class="font-bold text-white text-[11px] truncate max-w-[110px]">
                                    {{ match.name || `Match ${match.match_number}` }}
                                  </span>
                                </div>
                                <span :class="['text-[8px] font-bold uppercase tracking-wider px-1 py-0.2 rounded border', getMatchStatusClass(match.status)]">
                                  {{ match.status }}
                                </span>
                              </div>

                              <div class="flex items-center justify-between text-[10px] text-slate-400">
                                <span class="flex items-center gap-1">
                                  <i class="bi bi-geo-alt text-orange-400"></i>
                                  <strong class="text-slate-300">{{ match.map || 'Erangel' }}</strong>
                                </span>
                                <span>{{ match.scheduled_at ? formatDate(match.scheduled_at) : 'Time TBD' }}</span>
                              </div>

                              <!-- Match Action Buttons -->
                              <div class="flex items-center justify-end gap-1 pt-1 border-t border-slate-800/60">
                                <button
                                  type="button"
                                  @click="openEditMatchModal(group, match)"
                                  class="p-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors cursor-pointer"
                                  title="Edit Match"
                                >
                                  <i class="bi bi-pencil text-[9px]"></i>
                                </button>
                                <button
                                  type="button"
                                  @click="confirmDeleteMatch(match, group)"
                                  class="p-1 rounded bg-red-950/20 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
                                  title="Delete Match"
                                >
                                  <i class="bi bi-trash text-[9px]"></i>
                                </button>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- SQUADS & PLAYER ROSTERS SECTION -->
      <div v-show="activeTab === 'teams'" class="space-y-6">
        <!-- Section Header Card -->
        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 sm:p-8 space-y-6">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800/80 pb-6">
            <div class="space-y-1">
              <h3 class="text-base sm:text-lg font-black text-white flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center text-sm shadow-inner">
                  <i class="bi bi-people-fill"></i>
                </span>
                Registered Squads & Player Rosters
              </h3>
              <p class="text-xs text-slate-400 max-w-2xl leading-relaxed">
                Register participating esports teams, manage player rosters (IGN, Game UID, and competitive roles: IGL, Fragger, Sniper, Support, Scout), and assign squads to round lobby groups.
              </p>
            </div>

            <div class="flex items-center gap-3">
              <button
                type="button"
                @click="openCreateTeamModal"
                class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-600 hover:to-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/20 active:scale-[0.98] cursor-pointer"
              >
                <i class="bi bi-plus-circle-fill"></i>
                <span>Register Squad</span>
              </button>
            </div>
          </div>

          <!-- Capacity and Search Bar -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
            <!-- Capacity Stats -->
            <div class="md:col-span-2 p-3.5 rounded-xl bg-slate-950/50 border border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="space-y-1 flex-1">
                <div class="flex items-center justify-between text-xs">
                  <span class="text-slate-400 font-semibold">Tournament Enrollment Capacity</span>
                  <span class="font-black text-white">
                    {{ teamList.length }} / {{ tournamentData.max_teams }} Teams 
                    <span class="text-cyan-400 font-bold ml-1">({{ Math.round((teamList.length / (tournamentData.max_teams || 1)) * 100) }}%)</span>
                  </span>
                </div>
                <!-- Progress Bar -->
                <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                  <div
                    class="h-full bg-gradient-to-r from-cyan-500 to-blue-500 transition-all duration-500 rounded-full"
                    :style="{ width: `${Math.min(100, (teamList.length / (tournamentData.max_teams || 1)) * 100)}%` }"
                  ></div>
                </div>
              </div>

              <div class="flex items-center gap-4 text-xs sm:border-l sm:border-slate-800/80 sm:pl-4 flex-shrink-0">
                <div>
                  <span class="text-[10px] text-slate-500 uppercase tracking-wider block font-bold">Total Players</span>
                  <span class="text-sm font-black text-white">{{ totalPlayersCount }}</span>
                </div>
                <div>
                  <span class="text-[10px] text-slate-500 uppercase tracking-wider block font-bold">Max / Squad</span>
                  <span class="text-sm font-black text-orange-400">{{ tournamentData.max_players_per_team }}</span>
                </div>
              </div>
            </div>

            <!-- Search input -->
            <div class="relative">
              <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
              <input
                v-model="teamSearchQuery"
                type="text"
                placeholder="Search squad, tag, or player..."
                class="w-full bg-slate-950/60 border border-slate-800 focus:border-cyan-500/50 focus:ring-1 focus:ring-cyan-500/50 rounded-xl pl-9 pr-4 py-2.5 text-xs text-white placeholder-slate-500 transition-all outline-none"
              />
              <button
                v-if="teamSearchQuery"
                type="button"
                @click="teamSearchQuery = ''"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-white"
              >
                <i class="bi bi-x-circle-fill text-xs"></i>
              </button>
            </div>
          </div>

          <!-- Empty State -->
          <div
            v-if="filteredTeams.length === 0"
            class="py-12 px-4 text-center border-2 border-dashed border-slate-800/90 rounded-2xl bg-slate-950/40 space-y-4"
          >
            <div class="w-14 h-14 rounded-2xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center mx-auto text-2xl shadow-lg shadow-cyan-500/5">
              <i class="bi bi-shield-x"></i>
            </div>
            <div class="space-y-1 max-w-md mx-auto">
              <h4 class="text-sm font-bold text-white">
                {{ teamSearchQuery ? 'No Squads Match Your Search' : 'No Teams Registered Yet' }}
              </h4>
              <p class="text-xs text-slate-400 leading-relaxed">
                {{ teamSearchQuery ? 'Try searching by a different squad name or clear the search query.' : 'Register squads and assign competitive players to populate your tournament bracket.' }}
              </p>
            </div>
            <button
              v-if="!teamSearchQuery"
              type="button"
              @click="openCreateTeamModal"
              class="inline-flex items-center gap-2 bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-600 hover:to-blue-700 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-lg shadow-cyan-500/20 cursor-pointer"
            >
              <i class="bi bi-plus-lg"></i>
              <span>Register First Squad</span>
            </button>
          </div>

          <!-- Squad Cards List -->
          <div v-else class="space-y-5">
            <div
              v-for="team in filteredTeams"
              :key="team.id"
              class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden transition-all hover:border-slate-700/80 shadow-lg"
            >
              <!-- Squad Header -->
              <div class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/80 border-b border-slate-800/80">
                <div class="flex items-start sm:items-center gap-3.5">
                  <!-- Squad Emblem -->
                  <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 border border-slate-700/80 flex items-center justify-center text-sm font-black text-cyan-400 shadow-inner flex-shrink-0 uppercase">
                    {{ team.short_name || team.name.slice(0, 3) }}
                  </div>

                  <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <h4 class="text-sm sm:text-base font-black text-white">
                        {{ team.name }}
                      </h4>
                      <span v-if="team.short_name" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">
                        [{{ team.short_name }}]
                      </span>
                      <span v-if="team.country" class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800/60 border border-slate-700/60 text-slate-400 uppercase">
                        <i class="bi bi-globe mr-1"></i>{{ team.country }}
                      </span>

                      <!-- Roster Status Badge -->
                      <span
                        :class="[
                          'text-[10px] font-bold px-2 py-0.5 rounded-md border tracking-wider',
                          getTeamPlayers(team).length >= (tournamentData.max_players_per_team || 4)
                            ? 'bg-emerald-950/50 border-emerald-500/30 text-emerald-400'
                            : 'bg-amber-950/50 border-amber-500/30 text-amber-400'
                        ]"
                      >
                        <i :class="['bi mr-1', getTeamPlayers(team).length >= (tournamentData.max_players_per_team || 4) ? 'bi-check-circle-fill' : 'bi-person-fill-exclamation']"></i>
                        {{ getTeamPlayers(team).length }} / {{ tournamentData.max_players_per_team || 4 }} Players
                      </span>
                    </div>

                    <!-- Assigned Lobbies Badges -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-1 text-xs">
                      <span class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mr-1">
                        Lobby:
                      </span>
                      <div v-if="getTeamAssignedGroups(team.id).length === 0" class="inline-flex items-center gap-1 text-[11px] text-slate-500 italic">
                        <span>Not assigned to any group lobby</span>
                        <button
                          type="button"
                          @click="openAssignGroupModal(team)"
                          class="text-cyan-400 hover:text-cyan-300 font-bold text-[10px] ml-1 inline-flex items-center gap-0.5 cursor-pointer underline"
                        >
                          + Assign to Lobby
                        </button>
                      </div>
                      <div
                        v-for="grp in getTeamAssignedGroups(team.id)"
                        :key="grp.id"
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-cyan-950/40 border border-cyan-500/30 text-[10px] text-cyan-300 font-medium"
                      >
                        <i class="bi bi-diagram-2 text-cyan-400"></i>
                        <span>{{ grp.full_label }}</span>
                        <button
                          type="button"
                          @click="unassignFromGroup(grp.id, team.id, grp.name, team.name)"
                          class="text-cyan-400/60 hover:text-red-400 cursor-pointer ml-0.5"
                          title="Remove from group"
                        >
                          <i class="bi bi-x"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Squad Action Buttons -->
                <div class="flex items-center gap-2 self-start md:self-auto flex-wrap">
                  <button
                    type="button"
                    @click="openCreatePlayerModal(team)"
                    class="bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 text-xs font-bold px-3 py-1.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                  >
                    <i class="bi bi-person-plus-fill"></i>
                    <span>+ Add Player</span>
                  </button>

                  <button
                    type="button"
                    @click="openAssignGroupModal(team)"
                    class="bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-bold px-3 py-1.5 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                    title="Assign Squad to Round Group"
                  >
                    <i class="bi bi-diagram-3"></i>
                    <span>Assign Lobby</span>
                  </button>

                  <button
                    type="button"
                    @click="openEditTeamModal(team)"
                    class="bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-bold px-2.5 py-1.5 rounded-xl transition-all cursor-pointer"
                    title="Edit Squad Details"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>

                  <button
                    type="button"
                    @click="confirmDeleteTeam(team)"
                    class="bg-red-950/20 hover:bg-red-950/50 text-red-400 border border-red-500/20 text-xs font-bold px-2.5 py-1.5 rounded-xl transition-all cursor-pointer"
                    title="Remove Squad"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>

              <!-- Squad Players Roster Table / List -->
              <div class="p-4 sm:p-5 space-y-3">
                <div v-if="getTeamPlayers(team).length === 0" class="py-5 px-4 text-center rounded-xl border border-dashed border-slate-800 bg-slate-900/30">
                  <p class="text-xs text-slate-400 mb-2">No players enrolled in {{ team.name }} yet.</p>
                  <button
                    type="button"
                    @click="openCreatePlayerModal(team)"
                    class="inline-flex items-center gap-1.5 text-xs text-cyan-400 hover:text-cyan-300 font-bold cursor-pointer"
                  >
                    <i class="bi bi-plus-circle"></i>
                    <span>Add First Player (IGN, UID, Competitive Role)</span>
                  </button>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                  <div
                    v-for="player in getTeamPlayers(team)"
                    :key="player.id"
                    class="p-3 rounded-xl bg-slate-900/90 border border-slate-800 hover:border-slate-700 transition-all text-xs space-y-2 relative group"
                  >
                    <div class="flex items-start justify-between gap-2">
                      <div class="space-y-0.5 min-w-0">
                        <div class="flex items-center gap-1.5">
                          <span class="w-6 h-6 rounded-lg bg-slate-800 border border-slate-700 text-slate-300 flex items-center justify-center text-[10px] font-bold flex-shrink-0">
                            <i class="bi bi-person-fill"></i>
                          </span>
                          <span class="font-extrabold text-white text-xs truncate max-w-[130px]">
                            {{ player.name }}
                          </span>
                        </div>
                        <div class="text-[10px] text-slate-400 flex items-center gap-1 pl-7">
                          <span>UID:</span>
                          <code class="text-orange-400 font-mono">{{ player.game_uid || 'N/A' }}</code>
                        </div>
                      </div>

                      <!-- Player Actions (Edit / Delete) -->
                      <div class="flex items-center gap-1 flex-shrink-0">
                        <button
                          type="button"
                          @click="openEditPlayerModal(team, player)"
                          class="p-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 transition-colors cursor-pointer"
                          title="Edit Player"
                        >
                          <i class="bi bi-pencil text-[9px]"></i>
                        </button>
                        <button
                          type="button"
                          @click="confirmDeletePlayer(team, player)"
                          class="p-1 rounded bg-red-950/20 hover:bg-red-950/60 text-red-400 transition-colors cursor-pointer"
                          title="Remove Player"
                        >
                          <i class="bi bi-trash text-[9px]"></i>
                        </button>
                      </div>
                    </div>

                    <!-- Role Badge & Country -->
                    <div class="flex items-center justify-between pt-1 border-t border-slate-800/80 text-[10px]">
                      <span
                        :class="[
                          'font-bold px-2 py-0.5 rounded-md border flex items-center gap-1 uppercase tracking-wider text-[9px]',
                          getPlayerRoleBadge(player.role).bg
                        ]"
                      >
                        <i :class="['bi', getPlayerRoleBadge(player.role).icon]"></i>
                        {{ getPlayerRoleBadge(player.role).label }}
                      </span>

                      <span class="text-slate-500 font-mono uppercase">
                        {{ player.country || team.country || 'GL' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Settings & Rules Details -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Settings -->
        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-gear text-orange-500"></i>
            Tournament Settings
          </h3>

          <div class="space-y-3 text-xs">
            <div class="flex items-center justify-between p-3 bg-slate-950/40 border border-slate-800/80 rounded-xl">
              <span class="text-slate-400">Check-in Enabled:</span>
              <span :class="tournamentData.settings?.check_in_enabled ? 'text-emerald-400 font-bold' : 'text-slate-500'">
                {{ tournamentData.settings?.check_in_enabled ? 'Yes' : 'No' }}
              </span>
            </div>

            <div class="flex items-center justify-between p-3 bg-slate-950/40 border border-slate-800/80 rounded-xl">
              <span class="text-slate-400">Allow Substitutes:</span>
              <span :class="tournamentData.settings?.allow_substitute ? 'text-emerald-400 font-bold' : 'text-slate-500'">
                {{ tournamentData.settings?.allow_substitute ? 'Yes' : 'No' }}
              </span>
            </div>

            <div class="flex items-center justify-between p-3 bg-slate-950/40 border border-slate-800/80 rounded-xl">
              <span class="text-slate-400">Auto-Qualify Registrations:</span>
              <span :class="tournamentData.settings?.auto_qualify ? 'text-emerald-400 font-bold' : 'text-slate-500'">
                {{ tournamentData.settings?.auto_qualify ? 'Yes' : 'No' }}
              </span>
            </div>

            <div class="flex items-center justify-between p-3 bg-slate-950/40 border border-slate-800/80 rounded-xl">
              <span class="text-slate-400">Registration Closes:</span>
              <span class="text-slate-200 font-bold">
                {{ formatDate(tournamentData.settings?.registration_end) || 'Not set' }}
              </span>
            </div>
          </div>
        </div>

        <!-- Rules -->
        <div class="bg-slate-900 border border-slate-800/80 rounded-2xl p-6 space-y-4">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-shield-check text-orange-500"></i>
            Official Rules
          </h3>

          <div class="p-4 bg-slate-950/50 border border-slate-800/80 rounded-xl min-h-[160px] text-xs text-slate-300 font-mono whitespace-pre-line leading-relaxed">
            {{ tournamentData.settings?.rules || 'No custom rules defined for this tournament yet.' }}
          </div>
        </div>
      </div>

    </div>

    <!-- STAGE MODAL (Add / Edit) -->
    <div 
      v-if="showStageModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-diagram-3 text-orange-500"></i>
            {{ stageModalMode === 'create' ? 'Add Tournament Stage' : 'Edit Stage' }}
          </h3>
          <button 
            type="button" 
            @click="closeStageModal" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitStageForm" class="space-y-4 text-xs">
          <!-- Stage Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Stage Name <span class="text-red-400">*</span></label>
            <input 
              v-model="stageForm.name"
              type="text" 
              placeholder="e.g. Open Qualifiers, Grand Finals" 
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 focus:outline-none focus:border-orange-500 transition-colors"
              required
            />
            <p v-if="stageForm.errors.name" class="text-red-400 text-[11px]">{{ stageForm.errors.name }}</p>
          </div>

          <!-- Stage Type -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Stage Format / Type <span class="text-red-400">*</span></label>
            <select 
              v-model="stageForm.stage_type"
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
              required
            >
              <option v-for="type in stageTypeOptions" :key="type.value" :value="type.value">
                {{ type.label }}
              </option>
            </select>
            <p v-if="stageForm.errors.stage_type" class="text-red-400 text-[11px]">{{ stageForm.errors.stage_type }}</p>
          </div>

          <!-- Order & Status Grid -->
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Display Order</label>
              <input 
                v-model.number="stageForm.order"
                type="number" 
                min="1"
                max="99"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
              />
              <p v-if="stageForm.errors.order" class="text-red-400 text-[11px]">{{ stageForm.errors.order }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Status</label>
              <select 
                v-model="stageForm.status"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
              >
                <option v-for="st in stageStatusOptions" :key="st.value" :value="st.value">
                  {{ st.label }}
                </option>
              </select>
              <p v-if="stageForm.errors.status" class="text-red-400 text-[11px]">{{ stageForm.errors.status }}</p>
            </div>
          </div>

          <!-- Buttons -->
          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-800">
            <button 
              type="button" 
              @click="closeStageModal"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="stageForm.processing"
              class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-orange-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="stageForm.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ stageModalMode === 'create' ? 'Create Stage' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ROUND MODAL (Add / Edit) -->
    <div 
      v-if="showRoundModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div class="space-y-0.5">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-layers text-cyan-400"></i>
              {{ roundModalMode === 'create' ? 'Add Round' : 'Edit Round' }}
            </h3>
            <p class="text-[11px] text-slate-400">
              Target Stage: <strong class="text-orange-400">{{ activeStage?.name }}</strong>
            </p>
          </div>
          <button 
            type="button" 
            @click="closeRoundModal" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitRoundForm" class="space-y-4 text-xs">
          <!-- Round Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Round Name <span class="text-red-400">*</span></label>
            <input 
              v-model="roundForm.name"
              type="text" 
              placeholder="e.g. Round 1, Day 1 Matches" 
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 focus:outline-none focus:border-cyan-500 transition-colors"
              required
            />
            <p v-if="roundForm.errors.name" class="text-red-400 text-[11px]">{{ roundForm.errors.name }}</p>
          </div>

          <!-- Round Number & Groups -->
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Round Number</label>
              <input 
                v-model.number="roundForm.round_number"
                type="number" 
                min="1"
                max="99"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-cyan-500 transition-colors"
              />
              <p v-if="roundForm.errors.round_number" class="text-red-400 text-[11px]">{{ roundForm.errors.round_number }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Target Groups</label>
              <input 
                v-model.number="roundForm.number_of_groups"
                type="number" 
                min="1"
                max="99"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-cyan-500 transition-colors"
              />
              <p v-if="roundForm.errors.number_of_groups" class="text-red-400 text-[11px]">{{ roundForm.errors.number_of_groups }}</p>
            </div>
          </div>

          <!-- Status -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Status</label>
            <select 
              v-model="roundForm.status"
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-cyan-500 transition-colors"
            >
              <option v-for="st in roundStatusOptions" :key="st.value" :value="st.value">
                {{ st.label }}
              </option>
            </select>
            <p v-if="roundForm.errors.status" class="text-red-400 text-[11px]">{{ roundForm.errors.status }}</p>
          </div>

          <!-- Buttons -->
          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-800">
            <button 
              type="button" 
              @click="closeRoundModal"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="roundForm.processing"
              class="px-5 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-cyan-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="roundForm.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ roundModalMode === 'create' ? 'Create Round' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- GROUP MODAL (Add / Edit) -->
    <div 
      v-if="showGroupModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div class="space-y-0.5">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-grid text-orange-400"></i>
              {{ groupModalMode === 'create' ? 'Add Lobby Group' : 'Edit Lobby Group' }}
            </h3>
            <p class="text-[11px] text-slate-400">
              Round: <strong class="text-cyan-400">{{ activeRound?.name }}</strong>
            </p>
          </div>
          <button 
            type="button" 
            @click="closeGroupModal" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitGroupForm" class="space-y-4 text-xs">
          <!-- Group Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Group Name <span class="text-red-400">*</span></label>
            <input 
              v-model="groupForm.name"
              type="text" 
              maxlength="10"
              placeholder="e.g. Group A, Group B" 
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 focus:outline-none focus:border-orange-500 transition-colors"
              required
            />
            <p v-if="groupForm.errors.name" class="text-red-400 text-[11px]">{{ groupForm.errors.name }}</p>
          </div>

          <!-- Display Order & Status -->
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Display Order</label>
              <input 
                v-model.number="groupForm.display_order"
                type="number" 
                min="1"
                max="99"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
              />
              <p v-if="groupForm.errors.display_order" class="text-red-400 text-[11px]">{{ groupForm.errors.display_order }}</p>
            </div>

            <div class="space-y-1.5">
              <label class="block font-bold text-slate-300">Status</label>
              <select 
                v-model="groupForm.status"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
              >
                <option v-for="st in groupStatusOptions" :key="st.value" :value="st.value">
                  {{ st.label }}
                </option>
              </select>
              <p v-if="groupForm.errors.status" class="text-red-400 text-[11px]">{{ groupForm.errors.status }}</p>
            </div>
          </div>

          <!-- Buttons -->
          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-800">
            <button 
              type="button" 
              @click="closeGroupModal"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="groupForm.processing"
              class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-orange-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="groupForm.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ groupModalMode === 'create' ? 'Create Group' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MATCH MODAL (Schedule / Edit) -->
    <div 
      v-if="showMatchModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div class="space-y-0.5">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-controller text-orange-400"></i>
              {{ matchModalMode === 'create' ? 'Schedule Match' : 'Edit Match' }}
            </h3>
            <p class="text-[11px] text-slate-400">
              Lobby: <strong class="text-cyan-400">{{ activeGroup?.name }}</strong>
            </p>
          </div>
          <button 
            type="button" 
            @click="closeMatchModal" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitMatchForm" class="space-y-4 text-xs">
          <!-- Match Name & Number -->
          <div class="grid grid-cols-3 gap-3">
            <div class="space-y-1.5 col-span-1">
              <label class="block font-bold text-slate-300">Match # <span class="text-red-400">*</span></label>
              <input 
                v-model.number="matchForm.match_number"
                type="number" 
                min="1"
                max="99"
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
                required
              />
              <p v-if="matchForm.errors.match_number" class="text-red-400 text-[11px]">{{ matchForm.errors.match_number }}</p>
            </div>

            <div class="space-y-1.5 col-span-2">
              <label class="block font-bold text-slate-300">Match Name</label>
              <input 
                v-model="matchForm.name"
                type="text" 
                placeholder="e.g. Match 1, Opening Battle" 
                class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 focus:outline-none focus:border-orange-500 transition-colors"
              />
              <p v-if="matchForm.errors.name" class="text-red-400 text-[11px]">{{ matchForm.errors.name }}</p>
            </div>
          </div>

          <!-- Map Selection -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Map / Arena</label>
            <div class="grid grid-cols-4 gap-1.5 mb-1.5">
              <button
                v-for="mapName in popularMaps"
                :key="mapName"
                type="button"
                @click="matchForm.map = mapName"
                :class="[
                  'py-1 px-1.5 text-[10px] font-bold rounded-lg border text-center transition-all cursor-pointer',
                  matchForm.map === mapName 
                    ? 'bg-orange-500 border-orange-400 text-white shadow-sm' 
                    : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:text-white'
                ]"
              >
                {{ mapName }}
              </button>
            </div>
            <input 
              v-model="matchForm.map"
              type="text" 
              placeholder="Custom map name" 
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2 text-white placeholder-slate-600 focus:outline-none focus:border-orange-500 transition-colors text-[11px]"
            />
            <p v-if="matchForm.errors.map" class="text-red-400 text-[11px]">{{ matchForm.errors.map }}</p>
          </div>

          <!-- Scheduled Date / Time -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Scheduled Date & Time</label>
            <input 
              v-model="matchForm.scheduled_at"
              type="datetime-local" 
              style="color-scheme: dark;"
              @click="openPicker($event)"
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors cursor-pointer"
            />
            <p v-if="matchForm.errors.scheduled_at" class="text-red-400 text-[11px]">{{ matchForm.errors.scheduled_at }}</p>
          </div>

          <!-- Match Status -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Match Status</label>
            <select 
              v-model="matchForm.status"
              class="w-full bg-slate-950/70 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-orange-500 transition-colors"
            >
              <option v-for="st in matchStatusOptions" :key="st.value" :value="st.value">
                {{ st.label }}
              </option>
            </select>
            <p v-if="matchForm.errors.status" class="text-red-400 text-[11px]">{{ matchForm.errors.status }}</p>
          </div>

          <!-- Buttons -->
          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-800">
            <button 
              type="button" 
              @click="closeMatchModal"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="matchForm.processing"
              class="px-5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-orange-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="matchForm.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ matchModalMode === 'create' ? 'Schedule Match' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- TEAM SQUAD MODAL (Register / Edit) -->
    <div 
      v-if="showTeamModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-shield-shaded text-cyan-400"></i>
            {{ teamModalMode === 'create' ? 'Register New Squad' : 'Edit Squad Details' }}
          </h3>
          <button 
            type="button" 
            @click="showTeamModal = false" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitTeamForm" class="space-y-4 text-xs">
          <!-- Squad Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Squad Name <span class="text-red-400">*</span></label>
            <input 
              v-model="teamForm.name"
              type="text" 
              placeholder="e.g. Soul Esports"
              required
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all"
            />
            <p v-if="teamForm.errors.name" class="text-red-400 text-[11px]">{{ teamForm.errors.name }}</p>
          </div>

          <!-- Squad Tag / Short Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Squad Tag / Short Name</label>
            <input 
              v-model="teamForm.short_name"
              type="text" 
              placeholder="e.g. SOUL"
              maxlength="10"
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all uppercase"
            />
            <p class="text-[10px] text-slate-500">Short abbreviation or clan tag (max 10 chars).</p>
            <p v-if="teamForm.errors.short_name" class="text-red-400 text-[11px]">{{ teamForm.errors.short_name }}</p>
          </div>

          <!-- Country Code -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Country Code (2-3 letters)</label>
            <input 
              v-model="teamForm.country"
              type="text" 
              placeholder="e.g. US, IN, KR"
              maxlength="3"
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all uppercase"
            />
            <p v-if="teamForm.errors.country" class="text-red-400 text-[11px]">{{ teamForm.errors.country }}</p>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-800">
            <button 
              type="button" 
              @click="showTeamModal = false"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="teamForm.processing"
              class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-cyan-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="teamForm.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ teamModalMode === 'create' ? 'Register Squad' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- PLAYER ROSTER MODAL (Add / Edit) -->
    <div 
      v-if="showPlayerModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <div class="space-y-0.5">
            <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-person-fill text-cyan-400"></i>
              {{ playerModalMode === 'create' ? 'Add Player to Squad' : 'Edit Player' }}
            </h3>
            <p v-if="targetTeamForPlayer" class="text-[11px] text-slate-400">
              Squad: <strong class="text-cyan-400">{{ targetTeamForPlayer.name }}</strong>
            </p>
          </div>
          <button 
            type="button" 
            @click="showPlayerModal = false" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitPlayerForm" class="space-y-4 text-xs">
          <!-- In-Game Name (IGN) -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Player In-Game Name (IGN) <span class="text-red-400">*</span></label>
            <input 
              v-model="playerForm.name"
              type="text" 
              placeholder="e.g. Jonathan, Mortal, Scout"
              required
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all"
            />
            <p v-if="playerForm.errors.name" class="text-red-400 text-[11px]">{{ playerForm.errors.name }}</p>
          </div>

          <!-- Game UID -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Game In-Game UID</label>
            <input 
              v-model="playerForm.game_uid"
              type="text" 
              placeholder="e.g. 5123456789"
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all font-mono"
            />
            <p class="text-[10px] text-slate-500">Official player identification number in the title game.</p>
            <p v-if="playerForm.errors.game_uid" class="text-red-400 text-[11px]">{{ playerForm.errors.game_uid }}</p>
          </div>

          <!-- Competitive Role -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Competitive Squad Role <span class="text-red-400">*</span></label>
            <select 
              v-model="playerForm.role"
              required
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white outline-none transition-all"
            >
              <option v-for="r in playerRoleOptions" :key="r.value" :value="r.value">
                {{ r.label }}
              </option>
            </select>
            <p v-if="playerForm.errors.role" class="text-red-400 text-[11px]">{{ playerForm.errors.role }}</p>
          </div>

          <!-- Country -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Country Code (2-3 letters)</label>
            <input 
              v-model="playerForm.country"
              type="text" 
              placeholder="e.g. US, IN"
              maxlength="3"
              class="w-full bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all uppercase"
            />
            <p v-if="playerForm.errors.country" class="text-red-400 text-[11px]">{{ playerForm.errors.country }}</p>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-800">
            <button 
              type="button" 
              @click="showPlayerModal = false"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="playerForm.processing"
              class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-cyan-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="playerForm.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>{{ playerModalMode === 'create' ? 'Add Player' : 'Save Changes' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ASSIGN SQUAD TO GROUP MODAL -->
    <div 
      v-if="showAssignGroupModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-diagram-3-fill text-orange-400"></i>
            Assign Squad to Lobby Group
          </h3>
          <button 
            type="button" 
            @click="showAssignGroupModal = false" 
            class="text-slate-400 hover:text-white transition-colors"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="submitAssignGroup" class="space-y-4 text-xs">
          <!-- Select Squad -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Select Squad <span class="text-red-400">*</span></label>
            <select 
              v-model="assignGroupForm.team_id"
              required
              class="w-full bg-slate-950 border border-slate-800 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 rounded-xl px-3.5 py-2.5 text-white outline-none transition-all"
            >
              <option :value="null" disabled>-- Choose a squad --</option>
              <option v-for="t in teamList" :key="t.id" :value="t.id">
                {{ t.name }} {{ t.short_name ? `[${t.short_name}]` : '' }}
              </option>
            </select>
            <p v-if="assignGroupForm.errors.team_id" class="text-red-400 text-[11px]">{{ assignGroupForm.errors.team_id }}</p>
          </div>

          <!-- Select Lobby Group -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Target Lobby Group <span class="text-red-400">*</span></label>
            <select 
              v-model="assignGroupForm.group_id"
              required
              class="w-full bg-slate-950 border border-slate-800 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 rounded-xl px-3.5 py-2.5 text-white outline-none transition-all"
            >
              <option :value="null" disabled>-- Choose round group --</option>
              <option v-for="g in allGroupsList" :key="g.id" :value="g.id">
                {{ g.full_label }}
              </option>
            </select>
            <p v-if="assignGroupForm.errors.group_id" class="text-red-400 text-[11px]">{{ assignGroupForm.errors.group_id }}</p>
            <p v-if="allGroupsList.length === 0" class="text-amber-400 text-[10px]">
              No groups created yet. Create a stage, round, and group first.
            </p>
          </div>

          <!-- Optional Seed -->
          <div class="space-y-1.5">
            <label class="block font-bold text-slate-300">Lobby Slot / Seed Number</label>
            <input 
              v-model.number="assignGroupForm.seed"
              type="number" 
              min="1"
              placeholder="e.g. 1"
              class="w-full bg-slate-950 border border-slate-800 focus:border-orange-500 focus:ring-1 focus:ring-orange-500 rounded-xl px-3.5 py-2.5 text-white placeholder-slate-600 outline-none transition-all"
            />
            <p class="text-[10px] text-slate-500">Optional seed or slot position in the lobby bracket.</p>
            <p v-if="assignGroupForm.errors.seed" class="text-red-400 text-[11px]">{{ assignGroupForm.errors.seed }}</p>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-800">
            <button 
              type="button" 
              @click="showAssignGroupModal = false"
              class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition-all cursor-pointer"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="assignGroupForm.processing || allGroupsList.length === 0 || !assignGroupForm.team_id || !assignGroupForm.group_id"
              class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white font-bold transition-all shadow-lg shadow-orange-500/20 cursor-pointer flex items-center gap-1.5"
            >
              <span v-if="assignGroupForm.processing" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>Assign to Group</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- DELETE CONFIRMATION MODAL -->
    <div 
      v-if="showDeleteModal" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
      <div class="bg-slate-900 border border-red-500/30 rounded-2xl w-full max-w-sm p-6 space-y-4 shadow-2xl relative text-center">
        <div class="w-12 h-12 rounded-2xl bg-red-950/40 border border-red-500/30 text-red-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-exclamation-triangle-fill"></i>
        </div>

        <div class="space-y-1">
          <h4 class="text-sm font-bold text-white capitalize">
            Delete {{ deleteTarget?.type }}?
          </h4>
          <p class="text-xs text-slate-400">
            Are you sure you want to delete <strong class="text-white">"{{ deleteTarget?.name }}"</strong>?
            <span v-if="deleteTarget?.type === 'stage'" class="block mt-1 text-red-400/90 text-[11px]">
              All nested rounds, groups, and matches within this stage will be permanently removed.
            </span>
            <span v-else-if="deleteTarget?.type === 'round'" class="block mt-1 text-red-400/90 text-[11px]">
              All lobby groups and matches inside this round will be permanently removed.
            </span>
            <span v-else-if="deleteTarget?.type === 'group'" class="block mt-1 text-red-400/90 text-[11px]">
              Assigned team slots and scheduled matches for this lobby will be removed.
            </span>
            <span v-else-if="deleteTarget?.type === 'team'" class="block mt-1 text-red-400/90 text-[11px]">
              This squad and all its registered players will be removed from the tournament.
            </span>
            <span v-else-if="deleteTarget?.type === 'player'" class="block mt-1 text-red-400/90 text-[11px]">
              This player will be removed from the squad roster.
            </span>
            <span v-else-if="deleteTarget?.type === 'group_team'" class="block mt-1 text-red-400/90 text-[11px]">
              This squad will be unassigned from lobby {{ deleteTarget?.parentName }}.
            </span>
            <span v-else class="block mt-1 text-red-400/90 text-[11px]">
              This match and all recorded results will be removed.
            </span>
          </p>
        </div>

        <div class="flex items-center justify-center gap-2.5 pt-2">
          <button 
            type="button" 
            @click="closeDeleteModal"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-all cursor-pointer"
          >
            Cancel
          </button>
          <button 
            type="button" 
            @click="executeDelete"
            :disabled="isDeleting"
            class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white text-xs font-bold transition-all shadow-lg shadow-red-600/20 cursor-pointer flex items-center gap-1.5"
          >
            <span v-if="isDeleting" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>Confirm Delete</span>
          </button>
        </div>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';

const props = defineProps({
  tournament: {
    type: Object,
    required: true
  },
  stages: {
    type: [Array, Object],
    default: () => []
  },
  teams: {
    type: [Array, Object],
    default: () => []
  },
  metadata: {
    type: Object,
    default: () => ({})
  }
});

const activeTab = ref('pipeline'); // 'pipeline' | 'teams'

const tournamentData = computed(() => {
  return props.tournament?.data || props.tournament;
});

const stageList = computed(() => {
  if (Array.isArray(props.stages)) return props.stages;
  return props.stages?.data || [];
});

const teamList = computed(() => {
  if (Array.isArray(props.teams)) return props.teams;
  return props.teams?.data || [];
});

const getTeamPlayers = (team) => {
  if (!team?.players) return [];
  if (Array.isArray(team.players)) return team.players;
  return team.players?.data || [];
};

const getGroupTeams = (group) => {
  if (!group?.teams) return [];
  if (Array.isArray(group.teams)) return group.teams;
  return group.teams?.data || [];
};

const totalPlayersCount = computed(() => {
  return teamList.value.reduce((acc, t) => acc + getTeamPlayers(t).length, 0);
});

const allGroupsList = computed(() => {
  const result = [];
  stageList.value.forEach(stage => {
    getRounds(stage).forEach(round => {
      getGroups(round).forEach(group => {
        result.push({
          id: group.id,
          name: group.name,
          stage_name: stage.name,
          round_name: round.name,
          full_label: `${stage.name} > ${round.name} > ${group.name}`,
          teams: getGroupTeams(group),
        });
      });
    });
  });
  return result;
});

const getTeamAssignedGroups = (teamId) => {
  const assigned = [];
  allGroupsList.value.forEach(g => {
    if (g.teams.some(t => Number(t.id) === Number(teamId))) {
      assigned.push(g);
    }
  });
  return assigned;
};

const teamSearchQuery = ref('');
const filteredTeams = computed(() => {
  if (!teamSearchQuery.value.trim()) return teamList.value;
  const q = teamSearchQuery.value.toLowerCase().trim();
  return teamList.value.filter(team => {
    const matchName = (team.name || '').toLowerCase().includes(q);
    const matchTag = (team.short_name || '').toLowerCase().includes(q);
    const matchPlayer = getTeamPlayers(team).some(p => 
      (p.name || '').toLowerCase().includes(q) || 
      (p.game_uid || '').toLowerCase().includes(q)
    );
    return matchName || matchTag || matchPlayer;
  });
});

const defaultPlayerRoles = [
  { value: 'igl', label: 'In-Game Leader (IGL)' },
  { value: 'fragger', label: 'Fragger' },
  { value: 'support', label: 'Support' },
  { value: 'sniper', label: 'Sniper' },
  { value: 'scout', label: 'Scout' }
];

const playerRoleOptions = computed(() => {
  return props.metadata?.player_roles?.length ? props.metadata.player_roles : defaultPlayerRoles;
});

const getPlayerRoleBadge = (role) => {
  switch ((role || '').toLowerCase()) {
    case 'igl':
      return {
        bg: 'bg-amber-950/60 border-amber-500/40 text-amber-300',
        icon: 'bi-crown-fill',
        label: 'IGL'
      };
    case 'fragger':
      return {
        bg: 'bg-rose-950/60 border-rose-500/40 text-rose-300',
        icon: 'bi-crosshair',
        label: 'Fragger'
      };
    case 'sniper':
      return {
        bg: 'bg-cyan-950/60 border-cyan-500/40 text-cyan-300',
        icon: 'bi-bullseye',
        label: 'Sniper'
      };
    case 'support':
      return {
        bg: 'bg-emerald-950/60 border-emerald-500/40 text-emerald-300',
        icon: 'bi-shield-fill-check',
        label: 'Support'
      };
    case 'scout':
      return {
        bg: 'bg-purple-950/60 border-purple-500/40 text-purple-300',
        icon: 'bi-binoculars-fill',
        label: 'Scout'
      };
    default:
      return {
        bg: 'bg-slate-800 border-slate-700 text-slate-300',
        icon: 'bi-person-fill',
        label: role ? role.toUpperCase() : 'Player'
      };
  }
};

// Team form state
const showTeamModal = ref(false);
const teamModalMode = ref('create');
const teamForm = useForm({
  tournament_id: null,
  team_id: null,
  name: '',
  short_name: '',
  country: 'US',
});

const openCreateTeamModal = () => {
  teamModalMode.value = 'create';
  teamForm.clearErrors();
  teamForm.reset();
  teamForm.tournament_id = tournamentData.value.id;
  teamForm.country = 'US';
  showTeamModal.value = true;
};

const openEditTeamModal = (team) => {
  teamModalMode.value = 'edit';
  teamForm.clearErrors();
  teamForm.reset();
  teamForm.tournament_id = tournamentData.value.id;
  teamForm.team_id = team.id;
  teamForm.name = team.name;
  teamForm.short_name = team.short_name || '';
  teamForm.country = team.country || 'US';
  showTeamModal.value = true;
};

const submitTeamForm = () => {
  if (teamModalMode.value === 'create') {
    teamForm.post('/organizer/teams', {
      preserveScroll: true,
      onSuccess: () => {
        showTeamModal.value = false;
        teamForm.reset();
      }
    });
  } else {
    teamForm.put('/organizer/teams', {
      preserveScroll: true,
      onSuccess: () => {
        showTeamModal.value = false;
        teamForm.reset();
      }
    });
  }
};

const confirmDeleteTeam = (team) => {
  deleteTarget.value = {
    type: 'team',
    id: team.id,
    name: team.name,
  };
  showDeleteModal.value = true;
};

// Player form state
const showPlayerModal = ref(false);
const playerModalMode = ref('create');
const targetTeamForPlayer = ref(null);
const playerForm = useForm({
  tournament_id: null,
  team_id: null,
  player_id: null,
  name: '',
  game_uid: '',
  role: 'fragger',
  country: 'US',
});

const openCreatePlayerModal = (team) => {
  playerModalMode.value = 'create';
  targetTeamForPlayer.value = team;
  playerForm.clearErrors();
  playerForm.reset();
  playerForm.tournament_id = tournamentData.value.id;
  playerForm.team_id = team.id;
  playerForm.role = 'fragger';
  playerForm.country = team.country || 'US';
  showPlayerModal.value = true;
};

const openEditPlayerModal = (team, player) => {
  playerModalMode.value = 'edit';
  targetTeamForPlayer.value = team;
  playerForm.clearErrors();
  playerForm.reset();
  playerForm.tournament_id = tournamentData.value.id;
  playerForm.team_id = team.id;
  playerForm.player_id = player.id;
  playerForm.name = player.name;
  playerForm.game_uid = player.game_uid || '';
  playerForm.role = player.role || 'fragger';
  playerForm.country = player.country || 'US';
  showPlayerModal.value = true;
};

const submitPlayerForm = () => {
  if (playerModalMode.value === 'create') {
    playerForm.post('/organizer/players', {
      preserveScroll: true,
      onSuccess: () => {
        showPlayerModal.value = false;
        playerForm.reset();
      }
    });
  } else {
    playerForm.put('/organizer/players', {
      preserveScroll: true,
      onSuccess: () => {
        showPlayerModal.value = false;
        playerForm.reset();
      }
    });
  }
};

const confirmDeletePlayer = (team, player) => {
  deleteTarget.value = {
    type: 'player',
    id: player.id,
    name: `${player.name} (${team.name})`,
  };
  showDeleteModal.value = true;
};

// Assign Group Form state
const showAssignGroupModal = ref(false);
const assignGroupForm = useForm({
  group_id: null,
  team_id: null,
  seed: null,
});

const openAssignGroupModal = (team = null, group = null) => {
  assignGroupForm.clearErrors();
  assignGroupForm.reset();
  assignGroupForm.team_id = team ? team.id : (teamList.value[0]?.id || null);
  assignGroupForm.group_id = group ? group.id : (allGroupsList.value[0]?.id || null);
  assignGroupForm.seed = null;
  showAssignGroupModal.value = true;
};

const submitAssignGroup = () => {
  assignGroupForm.post('/organizer/groups/assign-team', {
    preserveScroll: true,
    onSuccess: () => {
      showAssignGroupModal.value = false;
      assignGroupForm.reset();
    }
  });
};

const unassignFromGroup = (groupId, teamId, groupName = '', teamName = '') => {
  deleteTarget.value = {
    type: 'group_team',
    groupId,
    teamId,
    name: teamName || 'Squad',
    parentName: groupName || 'Group'
  };
  showDeleteModal.value = true;
};

const getRounds = (stage) => {
  if (!stage?.rounds) return [];
  if (Array.isArray(stage.rounds)) return stage.rounds;
  return stage.rounds?.data || [];
};

const getGroups = (round) => {
  if (!round?.groups) return [];
  if (Array.isArray(round.groups)) return round.groups;
  return round.groups?.data || [];
};

const getMatches = (group) => {
  if (!group?.matches) return [];
  if (Array.isArray(group.matches)) return group.matches;
  return group.matches?.data || [];
};

const totalRoundsCount = computed(() => {
  return stageList.value.reduce((acc, st) => acc + getRounds(st).length, 0);
});

const totalGroupsCount = computed(() => {
  return stageList.value.reduce((acc, st) => {
    return acc + getRounds(st).reduce((gAcc, rd) => gAcc + getGroups(rd).length, 0);
  }, 0);
});

const totalMatchesCount = computed(() => {
  return stageList.value.reduce((acc, st) => {
    return acc + getRounds(st).reduce((gAcc, rd) => {
      return gAcc + getGroups(rd).reduce((mAcc, grp) => mAcc + getMatches(grp).length, 0);
    }, 0);
  }, 0);
});

const popularMaps = ['Erangel', 'Miramar', 'Sanhok', 'Vikendi'];

// Dropdown options
const defaultStageTypes = [
  { value: 'qualifier', label: 'Qualifier' },
  { value: 'league', label: 'League' },
  { value: 'semi_final', label: 'Semi Final' },
  { value: 'grand_final', label: 'Grand Final' },
  { value: 'knockout', label: 'Knockout' },
  { value: 'swiss', label: 'Swiss' }
];

const stageTypeOptions = computed(() => {
  return props.metadata?.stage_types?.length ? props.metadata.stage_types : defaultStageTypes;
});

const defaultStatuses = [
  { value: 'pending', label: 'Pending' },
  { value: 'active', label: 'Active' },
  { value: 'completed', label: 'Completed' }
];

const defaultMatchStatuses = [
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'live', label: 'Live' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' }
];

const stageStatusOptions = computed(() => {
  return props.metadata?.stage_statuses?.length ? props.metadata.stage_statuses : defaultStatuses;
});

const roundStatusOptions = computed(() => {
  return props.metadata?.round_statuses?.length ? props.metadata.round_statuses : defaultStatuses;
});

const groupStatusOptions = computed(() => {
  return props.metadata?.group_statuses?.length ? props.metadata.group_statuses : defaultStatuses;
});

const matchStatusOptions = computed(() => {
  return props.metadata?.match_statuses?.length ? props.metadata.match_statuses : defaultMatchStatuses;
});

// Stage Form & Modal State
const showStageModal = ref(false);
const stageModalMode = ref('create'); // 'create' | 'edit'

const stageForm = useForm({
  tournament_id: null,
  stage_id: null,
  name: '',
  stage_type: 'qualifier',
  order: 1,
  status: 'pending'
});

const openCreateStageModal = () => {
  stageModalMode.value = 'create';
  stageForm.clearErrors();
  stageForm.reset();

  const nextOrder = stageList.value.length 
    ? Math.max(...stageList.value.map(s => Number(s.order) || 0)) + 1 
    : 1;

  stageForm.tournament_id = tournamentData.value.id;
  stageForm.stage_id = null;
  stageForm.name = `Stage ${nextOrder}`;
  stageForm.stage_type = 'qualifier';
  stageForm.order = nextOrder;
  stageForm.status = 'pending';

  showStageModal.value = true;
};

const openEditStageModal = (stage) => {
  stageModalMode.value = 'edit';
  stageForm.clearErrors();
  stageForm.reset();

  stageForm.tournament_id = tournamentData.value.id;
  stageForm.stage_id = stage.id;
  stageForm.name = stage.name;
  stageForm.stage_type = stage.stage_type;
  stageForm.order = stage.order;
  stageForm.status = stage.status;

  showStageModal.value = true;
};

const closeStageModal = () => {
  showStageModal.value = false;
  stageForm.reset();
  stageForm.clearErrors();
};

const submitStageForm = () => {
  if (stageModalMode.value === 'create') {
    stageForm.post('/organizer/stages', {
      preserveScroll: true,
      onSuccess: () => closeStageModal()
    });
  } else {
    stageForm.put('/organizer/stages', {
      preserveScroll: true,
      onSuccess: () => closeStageModal()
    });
  }
};

// Round Form & Modal State
const showRoundModal = ref(false);
const roundModalMode = ref('create'); // 'create' | 'edit'
const activeStage = ref(null);

const roundForm = useForm({
  stage_id: null,
  round_id: null,
  name: '',
  round_number: 1,
  number_of_groups: 1,
  status: 'pending'
});

const openCreateRoundModal = (stage) => {
  activeStage.value = stage;
  roundModalMode.value = 'create';
  roundForm.clearErrors();
  roundForm.reset();

  const rounds = getRounds(stage);
  const nextRoundNumber = rounds.length 
    ? Math.max(...rounds.map(r => Number(r.round_number) || 0)) + 1 
    : 1;

  roundForm.stage_id = stage.id;
  roundForm.round_id = null;
  roundForm.name = `Round ${nextRoundNumber}`;
  roundForm.round_number = nextRoundNumber;
  roundForm.number_of_groups = 1;
  roundForm.status = 'pending';

  showRoundModal.value = true;
};

const openEditRoundModal = (stage, round) => {
  activeStage.value = stage;
  roundModalMode.value = 'edit';
  roundForm.clearErrors();
  roundForm.reset();

  roundForm.stage_id = stage.id;
  roundForm.round_id = round.id;
  roundForm.name = round.name;
  roundForm.round_number = round.round_number;
  roundForm.number_of_groups = round.number_of_groups;
  roundForm.status = round.status;

  showRoundModal.value = true;
};

const closeRoundModal = () => {
  showRoundModal.value = false;
  activeStage.value = null;
  roundForm.reset();
  roundForm.clearErrors();
};

const submitRoundForm = () => {
  if (roundModalMode.value === 'create') {
    roundForm.post('/organizer/rounds', {
      preserveScroll: true,
      onSuccess: () => closeRoundModal()
    });
  } else {
    roundForm.put('/organizer/rounds', {
      preserveScroll: true,
      onSuccess: () => closeRoundModal()
    });
  }
};

// Group Form & Modal State
const showGroupModal = ref(false);
const groupModalMode = ref('create'); // 'create' | 'edit'
const activeRound = ref(null);

const groupForm = useForm({
  round_id: null,
  group_id: null,
  name: '',
  display_order: 1,
  status: 'pending'
});

const openCreateGroupModal = (stage, round) => {
  activeStage.value = stage;
  activeRound.value = round;
  groupModalMode.value = 'create';
  groupForm.clearErrors();
  groupForm.reset();

  const groups = getGroups(round);
  const nextDisplayOrder = groups.length 
    ? Math.max(...groups.map(g => Number(g.display_order) || 0)) + 1 
    : 1;

  const letter = String.fromCharCode(64 + nextDisplayOrder);
  const suggestedName = `Group ${nextDisplayOrder <= 26 ? letter : nextDisplayOrder}`;

  groupForm.round_id = round.id;
  groupForm.group_id = null;
  groupForm.name = suggestedName;
  groupForm.display_order = nextDisplayOrder;
  groupForm.status = 'pending';

  showGroupModal.value = true;
};

const openEditGroupModal = (round, group) => {
  activeRound.value = round;
  groupModalMode.value = 'edit';
  groupForm.clearErrors();
  groupForm.reset();

  groupForm.round_id = round.id;
  groupForm.group_id = group.id;
  groupForm.name = group.name;
  groupForm.display_order = group.display_order;
  groupForm.status = group.status;

  showGroupModal.value = true;
};

const closeGroupModal = () => {
  showGroupModal.value = false;
  activeRound.value = null;
  groupForm.reset();
  groupForm.clearErrors();
};

const submitGroupForm = () => {
  if (groupModalMode.value === 'create') {
    groupForm.post('/organizer/groups', {
      preserveScroll: true,
      onSuccess: () => closeGroupModal()
    });
  } else {
    groupForm.put('/organizer/groups', {
      preserveScroll: true,
      onSuccess: () => closeGroupModal()
    });
  }
};

const autoGenerateGroups = (round) => {
  router.post('/organizer/groups/generate', {
    round_id: round.id,
    count: round.number_of_groups
  }, {
    preserveScroll: true
  });
};

// Match Form & Modal State
const showMatchModal = ref(false);
const matchModalMode = ref('create'); // 'create' | 'edit'
const activeGroup = ref(null);

const matchForm = useForm({
  group_id: null,
  match_id: null,
  match_number: 1,
  name: '',
  map: 'Erangel',
  scheduled_at: '',
  status: 'scheduled'
});

const openCreateMatchModal = (round, group) => {
  activeRound.value = round;
  activeGroup.value = group;
  matchModalMode.value = 'create';
  matchForm.clearErrors();
  matchForm.reset();

  const matches = getMatches(group);
  const nextNum = matches.length 
    ? Math.max(...matches.map(m => Number(m.match_number) || 0)) + 1 
    : 1;

  matchForm.group_id = group.id;
  matchForm.match_id = null;
  matchForm.match_number = nextNum;
  matchForm.name = `Match ${nextNum}`;
  matchForm.map = 'Erangel';
  matchForm.scheduled_at = '';
  matchForm.status = 'scheduled';

  showMatchModal.value = true;
};

const openEditMatchModal = (group, match) => {
  activeGroup.value = group;
  matchModalMode.value = 'edit';
  matchForm.clearErrors();
  matchForm.reset();

  matchForm.group_id = group.id;
  matchForm.match_id = match.id;
  matchForm.match_number = match.match_number;
  matchForm.name = match.name || '';
  matchForm.map = match.map || 'Erangel';
  
  if (match.scheduled_at) {
    const d = new Date(match.scheduled_at);
    if (!isNaN(d.getTime())) {
      matchForm.scheduled_at = d.toISOString().slice(0, 16);
    }
  } else {
    matchForm.scheduled_at = '';
  }

  matchForm.status = match.status;

  showMatchModal.value = true;
};

const closeMatchModal = () => {
  showMatchModal.value = false;
  activeGroup.value = null;
  matchForm.reset();
  matchForm.clearErrors();
};

const submitMatchForm = () => {
  if (matchModalMode.value === 'create') {
    matchForm.post('/organizer/matches', {
      preserveScroll: true,
      onSuccess: () => closeMatchModal()
    });
  } else {
    matchForm.put('/organizer/matches', {
      preserveScroll: true,
      onSuccess: () => closeMatchModal()
    });
  }
};

// Delete Handling
const showDeleteModal = ref(false);
const isDeleting = ref(false);
const deleteTarget = ref(null);

const confirmDeleteStage = (stage) => {
  deleteTarget.value = {
    type: 'stage',
    id: stage.id,
    name: stage.name
  };
  showDeleteModal.value = true;
};

const confirmDeleteRound = (round, stage) => {
  deleteTarget.value = {
    type: 'round',
    id: round.id,
    name: round.name,
    parentName: stage.name
  };
  showDeleteModal.value = true;
};

const confirmDeleteGroup = (group, round) => {
  deleteTarget.value = {
    type: 'group',
    id: group.id,
    name: group.name,
    parentName: round.name
  };
  showDeleteModal.value = true;
};

const confirmDeleteMatch = (match, group) => {
  deleteTarget.value = {
    type: 'match',
    id: match.id,
    name: match.name || `Match ${match.match_number}`,
    parentName: group.name
  };
  showDeleteModal.value = true;
};

const closeDeleteModal = () => {
  showDeleteModal.value = false;
  deleteTarget.value = null;
  isDeleting.value = false;
};

const executeDelete = () => {
  if (!deleteTarget.value) return;
  isDeleting.value = true;

  if (deleteTarget.value.type === 'stage') {
    router.delete('/organizer/stages', {
      data: { stage_id: deleteTarget.value.id },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'round') {
    router.delete('/organizer/rounds', {
      data: { round_id: deleteTarget.value.id },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'group') {
    router.delete('/organizer/groups', {
      data: { group_id: deleteTarget.value.id },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'match') {
    router.delete('/organizer/matches', {
      data: { match_id: deleteTarget.value.id },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'team') {
    router.delete('/organizer/teams', {
      data: {
        team_id: deleteTarget.value.id,
        tournament_id: tournamentData.value.id
      },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'player') {
    router.delete('/organizer/players', {
      data: {
        player_id: deleteTarget.value.id,
        tournament_id: tournamentData.value.id
      },
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  } else if (deleteTarget.value.type === 'group_team') {
    router.post('/organizer/groups/remove-team', {
      group_id: deleteTarget.value.groupId,
      team_id: deleteTarget.value.teamId,
    }, {
      preserveScroll: true,
      onFinish: () => closeDeleteModal()
    });
  }
};

// Date picker trigger helper
const openPicker = (event) => {
  if (event.target && typeof event.target.showPicker === 'function') {
    try {
      event.target.showPicker();
    } catch {
      // Ignored
    }
  }
};

// Format Helpers
const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
};

const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const formatStageType = (type) => {
  if (!type) return 'Qualifier';
  return type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
};

const formatGroupBadge = (name, order) => {
  if (!name) return order || 'A';
  const clean = name.replace(/Group\s*/i, '').trim();
  return clean.slice(0, 3).toUpperCase() || order;
};

const formatDate = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (isNaN(d.getTime())) return val;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const getStatusClass = (status) => {
  switch (status) {
    case 'active':
    case 'ongoing':
    case 'live':
      return 'bg-emerald-950/50 border-emerald-500/30 text-emerald-400';
    case 'completed':
      return 'bg-cyan-950/50 border-cyan-500/30 text-cyan-400';
    default:
      return 'bg-amber-950/50 border-amber-500/30 text-amber-400';
  }
};

const getMatchStatusClass = (status) => {
  switch (status) {
    case 'live':
      return 'bg-emerald-950/60 border-emerald-500/40 text-emerald-400 animate-pulse';
    case 'completed':
      return 'bg-cyan-950/50 border-cyan-500/30 text-cyan-400';
    case 'cancelled':
      return 'bg-red-950/50 border-red-500/30 text-red-400';
    default:
      return 'bg-amber-950/50 border-amber-500/30 text-amber-400';
  }
};

const getStageTypeClass = (type) => {
  switch (type) {
    case 'qualifier':
      return 'bg-amber-950/40 border-amber-500/30 text-amber-400';
    case 'league':
      return 'bg-blue-950/40 border-blue-500/30 text-blue-400';
    case 'semi_final':
      return 'bg-purple-950/40 border-purple-500/30 text-purple-400';
    case 'grand_final':
      return 'bg-orange-950/50 border-orange-500/40 text-orange-400 shadow-sm shadow-orange-500/20';
    case 'knockout':
      return 'bg-rose-950/40 border-rose-500/30 text-rose-400';
    case 'swiss':
      return 'bg-emerald-950/40 border-emerald-500/30 text-emerald-400';
    default:
      return 'bg-slate-800 border-slate-700 text-slate-300';
  }
};

const getStageTypeIcon = (type) => {
  switch (type) {
    case 'qualifier':
      return 'bi-lightning-charge';
    case 'league':
      return 'bi-table';
    case 'semi_final':
      return 'bi-diagram-3';
    case 'grand_final':
      return 'bi-trophy-fill';
    case 'knockout':
      return 'bi-crosshair';
    case 'swiss':
      return 'bi-grid-3x3';
    default:
      return 'bi-flag';
  }
};
</script>
