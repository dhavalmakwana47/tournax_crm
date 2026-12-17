<template>
  <Head :title="`OBS Live - ${standingsData.scope_label || standingsData.tournament_name}`" />

  <div
    :class="[
      'min-h-screen w-full bg-transparent p-4 sm:p-6 flex items-start',
      layout === 'table' || layout === 'table_pro'
        ? 'justify-center items-center'
        : side === 'left'
          ? 'justify-start'
          : 'justify-end'
    ]"
  >
    <!-- Official BGMI Broadcast Side Live Standings HUD (Classic) -->
    <BgmiSideStandings v-if="layout === 'side'" :data="standingsData" :limit="20" />

    <!-- Official BGMI Broadcast Side Live Standings HUD (LAN Pro Design) -->
    <BgmiSideProStandings v-else-if="layout === 'side_pro'" :data="standingsData" :limit="20" />

    <!-- Pro Dual-Column Championship Standings Board (?layout=table_pro) -->
    <BgmiProBoard v-else-if="layout === 'table_pro'" :data="standingsData" />

    <!-- Classic Full Broadcast Standings Table Mode (?layout=table) -->
    <div
      v-else
      class="w-full max-w-4xl rounded-xl border border-white/15 bg-[#0d1118]/94 shadow-2xl overflow-hidden text-zinc-100"
    >
      <div class="bg-[#151b26] border-b border-white/10 px-6 py-4 flex items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span
              v-if="standingsData.is_live"
              class="inline-flex items-center gap-1 rounded bg-rose-600 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-white"
            >
              <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
              LIVE
            </span>
            <h1 class="text-lg font-black uppercase tracking-wider text-white">
              {{ standingsData.scope_label }}
            </h1>
          </div>
          <p class="mt-0.5 text-xs uppercase tracking-wider text-zinc-400">
            {{ standingsData.tournament_name }} &middot; {{ standingsData.subtitle }}
          </p>
        </div>

        <div class="text-right">
          <p class="text-xs font-mono font-bold text-emerald-400">
            {{ standingsData.alive_squads }} / {{ standingsData.total_squads }} SQUADS ALIVE
          </p>
          <p class="text-[10px] uppercase tracking-widest text-zinc-500">
            TournaX Broadcast Layer
          </p>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-[#0a0d13] border-b border-white/10 text-[10px] font-extrabold uppercase tracking-wider text-zinc-400">
              <th class="py-2.5 px-4 text-center">#</th>
              <th class="py-2.5 px-4">TEAM</th>
              <th class="py-2.5 px-3 text-center">ALIVE</th>
              <th class="py-2.5 px-3 text-center">M</th>
              <th class="py-2.5 px-3 text-center">WWCD</th>
              <th class="py-2.5 px-3 text-right">PLACE</th>
              <th class="py-2.5 px-3 text-right">KILLS</th>
              <th class="py-2.5 px-5 text-right">TOTAL</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/[0.06] text-xs">
            <tr
              v-for="row in standingsData.standings"
              :key="row.team_id"
              :class="[
                'transition-all duration-300',
                row.is_eliminated
                  ? 'bg-[#090b10]/80 opacity-45'
                  : row.rank === 1
                    ? 'bg-[#192338]/95'
                    : 'bg-[#111620]/95'
              ]"
            >
              <td class="py-2.5 px-4 text-center font-mono font-black" :class="row.rank === 1 && !row.is_eliminated ? 'text-amber-400' : 'text-zinc-200'">
                #{{ row.rank }}
              </td>
              <td class="py-2.5 px-4">
                <div class="flex items-center gap-2.5">
                  <span class="rounded bg-[#1e2636] px-1.5 py-0.5 text-[10px] font-mono font-bold text-zinc-200">
                    {{ row.team_short_name }}
                  </span>
                  <span class="font-bold uppercase tracking-tight" :class="row.is_eliminated ? 'line-through text-zinc-400' : 'text-white'">
                    {{ row.team_name }}
                  </span>
                </div>
              </td>
              <td class="py-2.5 px-3 text-center">
                <span v-if="row.is_eliminated" class="text-[10px] font-mono font-bold text-zinc-500">OUT</span>
                <div v-else class="inline-flex items-center gap-1">
                  <span
                    v-for="pip in (row.max_players || 4)"
                    :key="pip"
                    :class="[
                      'h-3 w-1 rounded-[1px] transition-colors',
                      resolvePlayerPipClass(row, pip, { standingClass: 'bg-white' })
                    ]"
                  ></span>
                </div>
              </td>
              <td class="py-2.5 px-3 text-center font-mono text-zinc-300">{{ row.matches }}</td>
              <td class="py-2.5 px-3 text-center font-mono text-amber-400">{{ row.wins }}</td>
              <td class="py-2.5 px-3 text-right font-mono text-zinc-300">{{ row.placement_points }}</td>
              <td class="py-2.5 px-3 text-right font-mono text-zinc-200">{{ row.kills }}</td>
              <td class="py-2.5 px-5 text-right font-mono text-sm font-black" :class="row.rank === 1 && !row.is_eliminated ? 'text-amber-400' : 'text-white'">
                {{ row.points }}
              </td>
            </tr>
          </tbody>
        </table>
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
import { resolvePlayerPipClass } from '@/Components/Obs/pipHelpers';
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
  pusherConfig: { type: Object, default: () => ({ enabled: false }) },
});

const page = usePage();
const resolvedPusherConfig = computed(() =>
  props.pusherConfig?.key ? props.pusherConfig : (page.props.pusher || { enabled: false })
);

const standingsData = ref(props.initialData);
let fetchTimeout = null;
let fallbackInterval = null;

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
    standingsData.value = response.data;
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

    // Apply inline Pusher standings directly for match scope when provided (zero HTTP round trip)
    if (
      props.scope === 'match' &&
      payload?.match_payload &&
      Number(payload.match_id) === Number(props.targetId)
    ) {
      standingsData.value = payload.match_payload;
      return;
    }

    if (fetchTimeout) clearTimeout(fetchTimeout);
    fetchTimeout = setTimeout(refreshStandings, 120);
  },
});

onMounted(() => {
  document.documentElement.style.background = 'transparent';
  document.body.style.background = 'transparent';

  // Poll cleanly when Pusher is disabled or not actively connected (OBS resilience fallback)
  fallbackInterval = setInterval(() => {
    if (connectionStatus.value !== 'connected') {
      refreshStandings();
    }
  }, 5000);
});

onUnmounted(() => {
  if (fetchTimeout) clearTimeout(fetchTimeout);
  if (fallbackInterval) clearInterval(fallbackInterval);
});
</script>

