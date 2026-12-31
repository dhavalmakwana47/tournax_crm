<template>
  <Head :title="`OBS Live - ${standingsData.scope_label || standingsData.tournament_name}`" />

  <div
    :class="[
      'min-h-screen w-full bg-transparent flex',
      layer
        ? 'items-center justify-center p-0 overflow-hidden'
        : layout === 'table' || layout === 'table_pro' || layout === 'table_winter'
          ? 'items-center justify-center p-4 sm:p-6'
          : side === 'left'
            ? 'items-start justify-start p-4 sm:p-6'
            : 'items-start justify-end p-4 sm:p-6'
    ]"
  >
    <!-- Standalone Event Layer: Team Eliminated Alert (?layer=elimination) -->
    <WinterEliminatedAlert
      v-if="layer === 'elimination' && alertStyle === 'winter'"
      :alert="activeEliminationAlert"
      :position="position"
      :duration="duration"
    />
    <TeamEliminatedAlert
      v-else-if="layer === 'elimination'"
      :alert="activeEliminationAlert"
      :alert-style="alertStyle"
      :position="position"
      :duration="duration"
    />

    <!-- Tactical Wing Side HUD (?layout=side) -->
    <BgmiSideStandings
      v-else-if="layout === 'side'"
      :data="standingsData"
      :limit="20"
      :flashes="flashMap"
    />

    <!-- LAN Championship Crest Side HUD (?layout=side_pro) -->
    <BgmiSideProStandings
      v-else-if="layout === 'side_pro'"
      :data="standingsData"
      :limit="20"
      :flashes="flashMap"
    />

    <!-- Glacial Frost Winter Side HUD (?layout=side_winter) -->
    <WinterSideStandings
      v-else-if="layout === 'side_winter'"
      :data="standingsData"
      :limit="20"
      :flashes="flashMap"
    />

    <!-- Championship Arena Duel Board (?layout=table_pro) -->
    <BgmiProBoard
      v-else-if="layout === 'table_pro'"
      :data="standingsData"
      :flashes="flashMap"
    />

    <!-- Glacial Summit Winter Broadcast Board (?layout=table_winter) -->
    <WinterBoard
      v-else-if="layout === 'table_winter'"
      :data="standingsData"
      :flashes="flashMap"
    />

    <!-- Full Broadcast Standings Frame (?layout=table) -->
    <div v-else class="tx-tbl-shell w-full max-w-5xl overflow-hidden text-zinc-100 select-none">
      <div class="tx-tbl-header relative overflow-hidden px-6 py-4">
        <div class="tx-tbl-rim"></div>
        <div class="tx-tbl-diag pointer-events-none absolute inset-0 opacity-35"></div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="tx-tbl-slashes tx-tbl-cyan" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="text-[10px] font-black uppercase tracking-[0.26em] text-amber-300 truncate">
                {{ standingsData.organizer_name || 'TOURNAX ESPORTS' }}
              </span>
            </div>
            <div class="mt-0.5 flex items-center gap-2.5">
              <span
                v-if="standingsData.is_live"
                class="tx-skew bg-rose-600 px-2 py-[2px] text-[9px] font-black uppercase tracking-[0.16em] text-white shadow-[0_0_12px_rgba(225,29,72,0.7)]"
              >
                <span class="tx-unskew inline-flex items-center gap-1">
                  <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                  LIVE
                </span>
              </span>
              <h1 class="tx-teko text-4xl leading-[0.86] font-bold uppercase tracking-wider text-white truncate">
                {{ standingsData.scope_label }}
              </h1>
            </div>
            <p class="mt-0.5 text-[11px] font-bold uppercase tracking-[0.18em] text-sky-200/80 truncate">
              {{ standingsData.tournament_name }} &middot; {{ standingsData.subtitle }}
            </p>
          </div>

          <div class="flex items-center gap-3 shrink-0">
            <div class="tx-tbl-kpi px-4 py-1.5 text-center">
              <div class="text-[8px] font-black uppercase tracking-[0.2em] text-sky-300">SQUADS</div>
              <div class="tx-teko text-2xl leading-none font-bold text-white tabular-nums">
                {{ standingsData.alive_squads }}<span class="text-sky-400">/{{ standingsData.total_squads }}</span>
              </div>
            </div>
            <span class="hidden sm:inline-flex tx-tbl-slashes tx-tbl-orange" aria-hidden="true"><i></i><i></i><i></i></span>
          </div>
        </div>
      </div>

      <div class="overflow-x-auto bg-[#070c16]/94">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="tx-tbl-head text-[10px] font-black uppercase tracking-[0.16em]">
              <th class="py-2 px-4 text-center text-sky-300">POS</th>
              <th class="py-2 px-4 text-sky-100">SQUAD</th>
              <th class="py-2 px-3 text-center text-zinc-300">ALIVE</th>
              <th class="py-2 px-3 text-center text-zinc-300">M</th>
              <th class="py-2 px-3 text-center text-amber-300">WWCD</th>
              <th class="py-2 px-3 text-right text-zinc-300">PLC</th>
              <th class="py-2 px-3 text-right text-orange-300">FIN</th>
              <th class="py-2 px-5 text-right text-amber-300">TOTAL</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/[0.06]">
            <tr
              v-for="row in standingsData.standings"
              :key="row.team_id"
              :class="[
                'transition-all duration-300',
                row.is_eliminated
                  ? 'bg-black/55 opacity-42'
                  : row.rank === 1
                    ? 'tx-tbl-r1'
                    : row.rank === 2
                      ? 'tx-tbl-r2'
                      : 'bg-[#0b1220]/90',
                flashMap[row.team_id] === 'score' ? 'tx-tbl-flash' : '',
              ]"
            >
              <td class="py-2 px-4 text-center">
                <div
                  :class="[
                    'tx-hex-sm mx-auto flex items-center justify-center tx-teko text-lg leading-none font-bold tabular-nums',
                    row.is_eliminated
                      ? 'bg-zinc-900 text-zinc-500'
                      : row.rank === 1
                        ? 'bg-gradient-to-br from-amber-200 via-amber-400 to-orange-500 text-zinc-950'
                        : row.rank === 2
                          ? 'bg-gradient-to-br from-sky-300 to-sky-500 text-zinc-950'
                          : row.rank === 3
                            ? 'bg-gradient-to-br from-rose-400 to-orange-600 text-white'
                            : 'bg-slate-900 border border-sky-400/45 text-sky-200'
                  ]"
                >
                  {{ padRank(row.rank) }}
                </div>
              </td>
              <td class="py-2 px-4">
                <div class="flex items-center gap-2.5">
                  <img
                    v-if="row.team_logo"
                    :src="row.team_logo"
                    :alt="row.team_short_name"
                    class="h-6 w-6 rounded-[3px] object-cover shrink-0 bg-black/50 ring-1 ring-white/15"
                  />
                  <span v-else class="bg-white/[0.08] px-1.5 py-0.5 text-[9px] font-mono font-black text-zinc-200 tx-cut-xs">
                    {{ row.team_short_name }}
                  </span>
                  <span
                    class="tx-teko text-2xl font-bold uppercase tracking-wide leading-none pt-[2px]"
                    :class="row.is_eliminated ? 'line-through text-zinc-500' : 'text-white'"
                  >
                    {{ row.team_name }}
                  </span>
                </div>
              </td>
              <td class="py-2 px-3 text-center">
                <span v-if="row.is_eliminated" class="text-[9px] font-mono font-black text-zinc-500">OUT</span>
                <div v-else class="inline-flex items-center gap-1">
                  <span
                    v-for="pip in (row.max_players || 4)"
                    :key="pip"
                    :class="[
                      'h-3 w-1 tx-skew transition-colors',
                      resolvePlayerPipClass(row, pip, { standingClass: row.rank === 1 ? 'bg-amber-300' : 'bg-emerald-400' })
                    ]"
                  ></span>
                </div>
              </td>
              <td class="py-2 px-3 text-center tx-teko text-xl leading-none font-semibold text-zinc-300 tabular-nums">{{ row.matches }}</td>
              <td class="py-2 px-3 text-center tx-teko text-xl leading-none font-bold text-amber-300 tabular-nums">{{ padRank(row.wins ?? 0) }}</td>
              <td class="py-2 px-3 text-right tx-teko text-xl leading-none font-semibold text-zinc-300 tabular-nums">{{ row.placement_points }}</td>
              <td class="py-2 px-3 text-right tx-teko text-xl leading-none font-semibold text-zinc-100 tabular-nums">{{ row.kills }}</td>
              <td class="py-2 px-5 text-right">
                <span
                  :class="[
                    'tx-teko inline-block min-w-[46px] px-2 pt-[2px] text-right text-2xl leading-none font-bold tabular-nums tx-cut-xs',
                    row.is_eliminated
                      ? 'text-zinc-500'
                      : row.rank === 1
                        ? 'bg-gradient-to-br from-amber-300 to-orange-500 text-zinc-950'
                        : 'bg-black/55 border border-amber-400/25 text-amber-200'
                  ]"
                >
                  {{ row.points }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="tx-tbl-footer px-5 py-1.5 flex items-center justify-between text-[9px] font-black uppercase tracking-[0.24em]">
        <span class="tx-tbl-slashes tx-tbl-cyan" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="text-zinc-300">TOURNA<span class="text-amber-400">X</span> LIVE BROADCAST</span>
        <span class="tx-tbl-slashes tx-tbl-orange" aria-hidden="true"><i></i><i></i><i></i></span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import BgmiSideStandings from '@/Components/Obs/BgmiSideStandings.vue';
import BgmiSideProStandings from '@/Components/Obs/BgmiSideProStandings.vue';
import BgmiProBoard from '@/Components/Obs/BgmiProBoard.vue';
import WinterSideStandings from '@/Components/Obs/WinterSideStandings.vue';
import WinterBoard from '@/Components/Obs/WinterBoard.vue';
import TeamEliminatedAlert from '@/Components/Obs/TeamEliminatedAlert.vue';
import WinterEliminatedAlert from '@/Components/Obs/WinterEliminatedAlert.vue';
import { createDemoEliminationPayload } from '@/Components/Obs/obsLayers';
import { resolvePlayerPipClass } from '@/Components/Obs/pipHelpers';
import {
  buildTeamFlashMap,
  ensureObsBroadcastFonts,
  padRank,
} from '@/Components/Obs/obsTheme';
import { usePusherLiveOverlay } from '@/Composables/usePusherLiveOverlay';

const props = defineProps({
  obsToken: { type: String, required: true },
  initialData: { type: Object, required: true },
  channelName: { type: String, default: '' },
  scope: { type: String, default: 'tournament' },
  targetId: { type: Number, required: true },
  matchId: { type: Number, default: null },
  layout: { type: String, default: 'side' },
  side: { type: String, default: 'right' },
  layer: { type: String, default: null },
  position: { type: String, default: 'top' },
  alertStyle: { type: String, default: 'crest' },
  duration: { type: Number, default: 5 },
  demo: { type: Boolean, default: false },
  pusherConfig: { type: Object, default: () => ({ enabled: false }) },
});

const page = usePage();
const resolvedPusherConfig = computed(() =>
  props.pusherConfig?.key ? props.pusherConfig : (page.props.pusher || { enabled: false })
);

const standingsData = ref(props.initialData);
const flashMap = ref({});
const activeEliminationAlert = ref(null);
const eliminationQueue = [];
const eliminatedTeamIds = new Set(
  (props.initialData?.standings || [])
    .filter((row) => row.is_eliminated)
    .map((row) => Number(row.team_id)),
);
let fetchTimeout = null;
let fallbackInterval = null;
let flashClearTimeout = null;
let alertDisplayTimeout = null;
let demoLoopInterval = null;

const playNextEliminationAlert = () => {
  if (activeEliminationAlert.value || eliminationQueue.length === 0) return;
  const next = eliminationQueue.shift();
  activeEliminationAlert.value = next;

  const holdMs = Math.max(3, Number(props.duration || 5)) * 1000;
  alertDisplayTimeout = setTimeout(() => {
    activeEliminationAlert.value = null;
    alertDisplayTimeout = setTimeout(playNextEliminationAlert, 450);
  }, holdMs);
};

const enqueueNewlyEliminated = (prevRows, nextData) => {
  if (props.layer !== 'elimination') return;
  const prevById = new Map((prevRows || []).map((r) => [Number(r.team_id), r]));
  const nextRows = nextData?.standings || [];

  for (const row of nextRows) {
    const id = Number(row.team_id);
    if (!row.is_eliminated) {
      eliminatedTeamIds.delete(id);
      continue;
    }

    const prev = prevById.get(id);
    const wasEliminated = prev ? Boolean(prev.is_eliminated) : eliminatedTeamIds.has(id);
    if (!wasEliminated && !eliminatedTeamIds.has(id)) {
      eliminatedTeamIds.add(id);
      eliminationQueue.push({
        alertId: `elim-${id}-${Date.now()}`,
        team_id: id,
        team_name: row.team_name,
        team_short_name: row.team_short_name,
        team_logo: row.team_logo || null,
        rank: row.eliminated_rank || row.rank,
        kills: nextData?.has_match_kills ? (row.match_kills ?? row.kills ?? 0) : (row.kills ?? 0),
        placement_points: row.placement_points ?? 0,
        points: row.points ?? 0,
        alive_squads: nextData?.alive_squads,
        total_squads: nextData?.total_squads,
        scope_label: nextData?.scope_label || 'LIVE MATCH',
        organizer_name: nextData?.organizer_name || '',
      });
    }
  }

  playNextEliminationAlert();
};

const applyStandingsUpdate = (nextData) => {
  const prevRows = standingsData.value?.standings || [];
  const flashes = buildTeamFlashMap(prevRows, nextData?.standings);
  enqueueNewlyEliminated(prevRows, nextData);
  standingsData.value = nextData;
  if (Object.keys(flashes).length > 0) {
    flashMap.value = flashes;
    if (flashClearTimeout) clearTimeout(flashClearTimeout);
    flashClearTimeout = setTimeout(() => {
      flashMap.value = {};
    }, 1500);
  }
};

const refreshStandings = async () => {
  try {
    const params = {
      scope: props.scope,
      target_id: props.targetId,
    };
    if (props.matchId) {
      params.match_id = props.matchId;
    }
    const response = await axios.get(`/obs/${props.obsToken}/data`, { params });
    applyStandingsUpdate(response.data);
  } catch (err) {
    console.error('Failed to refresh OBS overlay standings', err);
  }
};

const eventAppliesToScope = (eventPayload) => {
  if (!eventPayload) return true;
  if (props.scope === 'match') return Number(eventPayload.match_id) === Number(props.targetId);
  if (props.scope === 'group') {
    return (
      Number(eventPayload.group_id) === Number(props.targetId) ||
      Number(eventPayload.scrim_session_id) === Number(props.targetId)
    );
  }
  if (props.scope === 'round') return Number(eventPayload.round_id) === Number(props.targetId);
  if (props.scope === 'stage') return Number(eventPayload.stage_id) === Number(props.targetId);
  if (props.initialData?.scrim_series_id && eventPayload.scrim_series_id) {
    return Number(eventPayload.scrim_series_id) === Number(props.initialData.scrim_series_id);
  }
  return Number(eventPayload.tournament_id) === Number(props.initialData.tournament_id);
};

const { connectionStatus } = usePusherLiveOverlay({
  tournamentId: props.initialData.tournament_id,
  channelName: props.channelName,
  pusherConfig: resolvedPusherConfig.value,
  onScoreEvent: (payload) => {
    if (!eventAppliesToScope(payload)) return;

    if (
      props.scope === 'match' &&
      payload?.match_payload &&
      Number(payload.match_id) === Number(props.targetId)
    ) {
      applyStandingsUpdate(payload.match_payload);
      return;
    }

    if (fetchTimeout) clearTimeout(fetchTimeout);
    fetchTimeout = setTimeout(refreshStandings, 120);
  },
});

onMounted(() => {
  ensureObsBroadcastFonts();
  document.documentElement.style.background = 'transparent';
  document.body.style.background = 'transparent';

  fallbackInterval = setInterval(() => {
    if (connectionStatus.value !== 'connected') {
      refreshStandings();
    }
  }, 5000);

  if (props.layer === 'elimination' && props.demo) {
    const pushDemo = () => {
      eliminationQueue.push(createDemoEliminationPayload(standingsData.value));
      playNextEliminationAlert();
    };
    pushDemo();
    demoLoopInterval = setInterval(pushDemo, (Math.max(3, Number(props.duration || 5)) + 3) * 1000);
  }
});

onUnmounted(() => {
  if (fetchTimeout) clearTimeout(fetchTimeout);
  if (fallbackInterval) clearInterval(fallbackInterval);
  if (flashClearTimeout) clearTimeout(flashClearTimeout);
  if (alertDisplayTimeout) clearTimeout(alertDisplayTimeout);
  if (demoLoopInterval) clearInterval(demoLoopInterval);
});
</script>

<style scoped>
.tx-teko {
  font-family: 'Teko', 'Rajdhani', sans-serif;
}
.tx-tbl-shell {
  border: 1px solid rgba(56, 189, 248, 0.45);
  clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
  box-shadow: 0 32px 72px -18px rgba(0, 0, 0, 0.9);
  backdrop-filter: blur(12px);
}
.tx-tbl-header {
  background: linear-gradient(155deg, rgba(14, 24, 42, 0.97) 0%, rgba(8, 12, 22, 0.98) 100%);
  border-bottom: 2px solid rgba(251, 191, 36, 0.55);
}
.tx-tbl-rim {
  position: absolute;
  inset: 0 0 auto 0;
  height: 3px;
  background: linear-gradient(90deg, #38bdf8 0%, #fbbf24 52%, #f97316 100%);
}
.tx-tbl-diag {
  background-image: repeating-linear-gradient(-45deg, rgba(255, 255, 255, 0.04) 0px, rgba(255, 255, 255, 0.04) 2px, transparent 2px, transparent 10px);
}
.tx-tbl-kpi {
  background: rgba(6, 12, 24, 0.92);
  border: 1px solid rgba(56, 189, 248, 0.45);
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
}
.tx-tbl-head {
  background: linear-gradient(90deg, rgba(14, 34, 60, 0.98) 0%, rgba(9, 14, 24, 0.98) 55%, rgba(42, 20, 10, 0.98) 100%);
  border-bottom: 1px solid rgba(56, 189, 248, 0.35);
}
.tx-tbl-r1 {
  background: linear-gradient(90deg, rgba(245, 158, 11, 0.25) 0%, rgba(20, 18, 14, 0.94) 55%, rgba(10, 14, 24, 0.94) 100%);
}
.tx-tbl-r2 {
  background: linear-gradient(90deg, rgba(56, 189, 248, 0.16) 0%, rgba(12, 20, 34, 0.94) 55%, rgba(10, 14, 24, 0.94) 100%);
}
.tx-tbl-footer {
  background: linear-gradient(90deg, rgba(10, 22, 42, 0.98) 0%, rgba(8, 12, 22, 0.98) 50%, rgba(36, 16, 10, 0.98) 100%);
  border-top: 1px solid rgba(251, 191, 36, 0.35);
}
.tx-hex-sm {
  width: 30px;
  height: 26px;
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-cut-xs {
  clip-path: polygon(5px 0, 100% 0, 100% calc(100% - 5px), calc(100% - 5px) 100%, 0 100%, 0 5px);
}
.tx-skew {
  transform: skewX(-12deg);
}
.tx-unskew {
  transform: skewX(12deg);
  display: inline-flex;
  align-items: center;
}
.tx-tbl-slashes {
  display: inline-flex;
  gap: 3px;
}
.tx-tbl-slashes i {
  display: block;
  width: 5px;
  height: 11px;
  transform: skewX(-24deg);
}
.tx-tbl-cyan i {
  background: #38bdf8;
}
.tx-tbl-orange i {
  background: #f97316;
}
.tx-tbl-flash {
  animation: txTblPulse 1.1s ease-out;
}
@keyframes txTblPulse {
  0% { filter: brightness(1.55); }
  100% { filter: brightness(1); }
}
</style>
