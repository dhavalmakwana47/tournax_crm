<template>
  <div class="space-y-3 sm:space-y-4">
    <div class="tx-panel rounded-xl sm:rounded-2xl px-2.5 py-2 sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-2.5">
      <ScrimDateNav :date="filters.date" label="Lobby date" @change="emit('change-date', $event)" />
      <span class="hidden sm:inline text-[11px] tx-subtle shrink-0">Select a lobby to view bookings &amp; rosters</span>
    </div>

    <div v-if="sessions.length === 0" class="tx-panel rounded-2xl p-5 text-center text-sm tx-muted">
      No lobbies — switch date or generate lobbies first.
    </div>

    <ImportReportPanel
      v-if="flashImportReport && showImportReport"
      :report="flashImportReport"
      @dismiss="showImportReport = false"
    />

    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 items-start">
      <!-- Mobile: compact horizontal scrollable lobby strip | Desktop: tight vertical sidebar -->
      <div class="lg:col-span-3 space-y-1.5 min-w-0">
        <p class="hidden lg:block text-[10px] font-bold tx-subtle uppercase tracking-wider px-1">Lobbies ({{ sessions.length }})</p>
        <div class="flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0">
          <button
            v-for="session in sessions"
            :key="session.id"
            type="button"
            class="shrink-0 lg:shrink lg:w-full text-left rounded-xl border px-3 py-2 lg:py-2.5 transition-all cursor-pointer"
            :class="selectedSessionId === session.id
              ? 'bg-blue-600/12 border-blue-500/60 shadow-sm'
              : 'tx-panel hover:border-blue-500/35'"
            @click="selectSession(session.id)"
          >
            <div class="flex items-center justify-between gap-2">
              <h3 class="text-xs font-bold tx-ink whitespace-nowrap lg:truncate">{{ session.slot?.label || 'Lobby' }}</h3>
              <span
                class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded-full shrink-0"
                :class="selectedSessionId === session.id
                  ? 'bg-blue-600 text-white'
                  : 'tx-well tx-muted'"
              >
                {{ session.confirmed_count }}/{{ session.slot?.capacity || '—' }}
              </span>
            </div>
            <p class="hidden lg:flex items-center justify-between gap-2 text-[10px] tx-subtle mt-1">
              <span>{{ session.bookings?.length || 0 }} booking(s)</span>
              <span class="uppercase font-semibold">{{ session.status }}</span>
            </p>
          </button>
        </div>
      </div>

      <!-- Selected lobby detail -->
      <div class="lg:col-span-9 min-w-0">
        <div v-if="!selectedSession" class="tx-panel border-dashed rounded-2xl p-5 text-center text-xs tx-subtle">
          Select a lobby to load teams.
        </div>

        <div v-else class="tx-panel rounded-xl sm:rounded-2xl p-3 sm:p-4 space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h3 class="text-sm font-extrabold tx-ink">{{ selectedSession.slot?.label || 'Lobby' }}</h3>
              <p class="text-[11px] tx-subtle mt-0.5">
                {{ selectedSession.status }} · confirmed {{ selectedSession.confirmed_count }}/{{ selectedSession.slot?.capacity || '—' }}
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <a
                :href="`/organizer/scrims/sessions/${selectedSession.id}/teams/export`"
                class="px-3 py-2 rounded-xl tx-well hover:tx-elevated tx-ink text-xs font-semibold inline-flex items-center gap-1.5"
              >
                <i class="bi bi-download text-sky-400"></i>
                <span>Export .xlsx</span>
              </a>
              <button
                v-if="!['completed', 'cancelled'].includes(selectedSession.status)"
                type="button"
                class="px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-500 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
                @click="importModalOpen = true"
              >
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Import Excel</span>
              </button>
              <button
                v-if="!['completed', 'cancelled'].includes(selectedSession.status)"
                type="button"
                class="px-3 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold cursor-pointer"
                @click="toggleRegisterForm(selectedSession.id)"
              >
                {{ registerOpen[selectedSession.id] ? 'Close form' : '+ Register squad' }}
              </button>
            </div>
          </div>

          <form
            v-if="registerOpen[selectedSession.id] && registerForms[selectedSession.id]"
            class="rounded-xl border tx-divider tx-well p-3.5 space-y-3"
            @submit.prevent="registerTeam(selectedSession.id)"
          >
            <p class="text-[10px] tx-subtle">Manual registration — creates a confirmed squad for this lobby.</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
              <label class="block sm:col-span-2">
                <span class="text-[10px] tx-subtle">Team name</span>
                <input v-model="registerForms[selectedSession.id].name" type="text" required maxlength="40" placeholder="e.g. Team Soul" class="mt-1 w-full rounded-lg tx-panel px-2.5 py-2 text-xs tx-ink" />
              </label>
              <label class="block">
                <span class="text-[10px] tx-subtle">Tag</span>
                <input v-model="registerForms[selectedSession.id].short_name" type="text" maxlength="6" placeholder="SOUL" class="mt-1 w-full rounded-lg tx-panel px-2.5 py-2 text-xs tx-ink uppercase" />
              </label>
            </div>
            <div class="flex justify-end">
              <button
                type="submit"
                :disabled="registeringSessionId === selectedSession.id"
                class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold disabled:opacity-50 cursor-pointer"
              >
                Register squad
              </button>
            </div>
          </form>

          <div class="space-y-2">
            <p class="text-[10px] font-bold tx-muted uppercase">Bookings & rosters</p>
            <div
              v-for="booking in selectedSession.bookings"
              :key="booking.id"
              class="rounded-xl tx-well overflow-hidden"
            >
              <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                <button type="button" class="text-left min-w-0 cursor-pointer" @click="toggleRoster(booking.id)">
                  <p class="text-xs font-semibold tx-ink">
                    <span
                      v-if="booking.slot"
                      class="inline-flex items-center justify-center min-w-[1.5rem] px-1 mr-1.5 rounded tx-elevated text-[10px] font-black text-blue-500 tabular-nums"
                    >#{{ booking.slot }}</span>
                    {{ booking.team?.name }}
                  </p>
                  <p class="text-[10px] tx-subtle uppercase">
                    {{ booking.status }} · {{ booking.team?.players?.length || 0 }}/{{ series.max_players_per_team || 4 }} players
                  </p>
                </button>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    class="text-[10px] font-bold text-blue-500 cursor-pointer px-2 py-1"
                    @click="toggleRoster(booking.id)"
                  >
                    {{ rosterOpen[booking.id] ? 'Hide roster' : 'Roster' }}
                  </button>
                  <template v-if="booking.status === 'pending' || booking.status === 'waitlisted'">
                    <button
                      type="button"
                      class="text-[10px] px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold cursor-pointer"
                      @click="postAction(`/organizer/scrims/bookings/${booking.id}/approve`)"
                    >
                      Approve
                    </button>
                    <button
                      type="button"
                      class="text-[10px] px-2.5 py-1 rounded-lg bg-red-600/80 text-white font-bold cursor-pointer"
                      @click="postAction(`/organizer/scrims/bookings/${booking.id}/reject`)"
                    >
                      Reject
                    </button>
                  </template>
                </div>
              </div>

              <div v-if="rosterOpen[booking.id] && booking.team" class="border-t tx-divider p-3.5 space-y-2">
                <div
                  v-for="player in booking.team.players || []"
                  :key="player.id"
                  class="flex items-center justify-between gap-2 rounded-lg tx-panel px-2.5 py-2"
                >
                  <div class="min-w-0">
                    <p class="text-xs tx-ink truncate">{{ player.name }}</p>
                    <p class="text-[10px] tx-subtle">
                      {{ player.game_uid || 'No UID' }}
                      <span v-if="player.role"> · {{ player.role }}</span>
                    </p>
                  </div>
                  <button type="button" class="text-[10px] text-red-400 font-semibold cursor-pointer" @click="removePlayer(player.id)">
                    Remove
                  </button>
                </div>

                <form
                  v-if="(booking.team.players?.length || 0) < (series.max_players_per_team || 4)"
                  class="rounded-lg border border-dashed tx-divider p-2.5 space-y-2"
                  @submit.prevent="addPlayer(booking.team.id)"
                >
                  <p class="text-[10px] font-semibold tx-muted uppercase">Add player</p>
                  <div class="grid grid-cols-2 gap-2">
                    <input
                      v-model="playerForms[booking.team.id].name"
                      type="text"
                      required
                      maxlength="20"
                      placeholder="IGN"
                      class="rounded-lg tx-panel px-2 py-1.5 text-xs tx-ink"
                    />
                    <input
                      v-model="playerForms[booking.team.id].game_uid"
                      type="text"
                      pattern="\d{2,18}"
                      placeholder="Game UID"
                      class="rounded-lg tx-panel px-2 py-1.5 text-xs tx-ink"
                    />
                  </div>
                  <div class="flex items-center justify-between gap-2">
                    <select v-model="playerForms[booking.team.id].role" class="rounded-lg tx-panel px-2 py-1.5 text-xs tx-ink">
                      <option value="">Role</option>
                      <option value="igl">IGL</option>
                      <option value="fragger">Fragger</option>
                      <option value="support">Support</option>
                      <option value="sniper">Sniper</option>
                      <option value="scout">Scout</option>
                    </select>
                    <button
                      type="submit"
                      :disabled="addingPlayerTeamId === booking.team.id"
                      class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-[11px] font-bold disabled:opacity-50 cursor-pointer"
                    >
                      Add
                    </button>
                  </div>
                </form>
                <p v-else class="text-[10px] tx-subtle">
                  Squad is full ({{ series.max_players_per_team || 4 }} players).
                </p>
              </div>
            </div>
            <p v-if="selectedSession.bookings.length === 0" class="text-xs tx-subtle">
              No bookings yet — register a squad manually or wait for player bookings.
            </p>
          </div>
        </div>
      </div>
    </div>

    <TeamImportModal
      v-if="selectedSession"
      :open="importModalOpen"
      :template-url="`/organizer/scrims/${series.id}/teams/import-template`"
      :submit-url="`/organizer/scrims/sessions/${selectedSession.id}/teams/import`"
      context-label="this scrim lobby"
      :max-players="Number(series.max_players_per_team || 4)"
      :remaining-slots="Math.max(0, Number(selectedSession.slot?.capacity || series.max_teams_per_slot || 16) - Number(selectedSession.confirmed_count || 0))"
      @close="importModalOpen = false"
    />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';
import TeamImportModal from '@/Components/Organizer/Tournament/TeamImportModal.vue';
import ImportReportPanel from '@/Components/Organizer/Tournament/ImportReportPanel.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['change-date']);

const selectedSessionId = ref(props.sessions[0]?.id || null);
const registerOpen = reactive({});
const registerForms = reactive({});
const registeringSessionId = ref(null);
const rosterOpen = reactive({});
const playerForms = reactive({});
const addingPlayerTeamId = ref(null);

const page = usePage();
const importModalOpen = ref(false);
const showImportReport = ref(true);
const flashImportReport = computed(() => {
  const report = page.props.flash?.import_report;
  return report && report.scope === 'teams' ? report : null;
});

watch(flashImportReport, (next) => {
  if (next) showImportReport.value = true;
});

const selectedSession = computed(() =>
  props.sessions.find((s) => s.id === selectedSessionId.value) || null,
);

function ensurePlayerForm(teamId) {
  if (!playerForms[teamId]) {
    playerForms[teamId] = { name: '', game_uid: '', role: '', country: '' };
  }
}

function selectSession(sessionId) {
  selectedSessionId.value = sessionId;
}

watch(() => props.sessions, (sessions) => {
  for (const session of sessions) {
    for (const booking of session.bookings || []) {
      if (booking.team?.id) ensurePlayerForm(booking.team.id);
    }
  }
  if (!selectedSessionId.value || !sessions.some((s) => s.id === selectedSessionId.value)) {
    selectedSessionId.value = sessions[0]?.id || null;
  }
}, { immediate: true, deep: true });

watch(() => props.filters?.date, () => {
  selectedSessionId.value = props.sessions[0]?.id || null;
});

function postAction(url) {
  router.post(url, {}, { preserveScroll: true });
}

function toggleRegisterForm(sessionId) {
  registerOpen[sessionId] = !registerOpen[sessionId];
  if (registerOpen[sessionId] && !registerForms[sessionId]) {
    registerForms[sessionId] = { name: '', short_name: '', country: 'IN' };
  }
}

function registerTeam(sessionId) {
  const form = registerForms[sessionId];
  if (!form?.name?.trim()) return;
  registeringSessionId.value = sessionId;
  router.post(`/organizer/scrims/sessions/${sessionId}/register-team`, {
    name: form.name.trim(),
    short_name: form.short_name?.trim() || null,
    country: form.country || null,
  }, {
    preserveScroll: true,
    onFinish: () => { registeringSessionId.value = null; },
    onSuccess: () => {
      registerForms[sessionId] = { name: '', short_name: '', country: 'IN' };
      registerOpen[sessionId] = false;
    },
  });
}

function toggleRoster(bookingId) {
  rosterOpen[bookingId] = !rosterOpen[bookingId];
  const booking = props.sessions.flatMap((s) => s.bookings || []).find((b) => b.id === bookingId);
  if (rosterOpen[bookingId] && booking?.team?.id) {
    ensurePlayerForm(booking.team.id);
  }
}

function addPlayer(teamId) {
  const form = playerForms[teamId];
  if (!form?.name?.trim()) return;
  addingPlayerTeamId.value = teamId;
  router.post(`/organizer/scrims/${props.series.id}/players`, {
    team_id: teamId,
    name: form.name.trim(),
    game_uid: form.game_uid?.trim() || null,
    role: form.role || null,
    country: form.country || null,
  }, {
    preserveScroll: true,
    onFinish: () => { addingPlayerTeamId.value = null; },
    onSuccess: () => {
      playerForms[teamId] = { name: '', game_uid: '', role: '', country: '' };
    },
  });
}

function removePlayer(playerId) {
  if (!confirm('Remove this player from the squad?')) return;
  router.delete(`/organizer/scrims/${props.series.id}/players`, {
    data: { player_id: playerId },
    preserveScroll: true,
  });
}
</script>
