<template>
  <Head :title="`${player.primaryIgn} (@${player.username}) — Player Resume`" />

  <PublicLayout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
      <!-- Hero Esports Identity Banner -->
      <section class="bg-surface border border-line rounded-3xl p-5 sm:p-8 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-64 h-64 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 relative z-10">
          <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 min-w-0">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-cyan-500/15 border border-cyan-500/35 overflow-hidden flex items-center justify-center text-2xl sm:text-3xl font-black text-cyan-300 uppercase shrink-0">
              <img v-if="player.avatar" :src="player.avatar" :alt="player.primaryIgn" class="w-full h-full object-cover" />
              <span v-else>{{ initials }}</span>
            </div>

            <div class="space-y-1.5 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/15 border border-cyan-500/35 text-[10px] font-black uppercase tracking-widest text-cyan-300">
                  Verified Player Resume
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-elevated border border-line text-[10px] font-bold text-zinc-300">
                  {{ player.primaryRoleLabel }}
                </span>
                <span v-if="player.primaryGame" class="px-2.5 py-0.5 rounded-full bg-elevated border border-line text-[10px] font-bold text-amber-300">
                  {{ player.primaryGame }}
                </span>
              </div>

              <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight truncate">
                {{ player.primaryIgn }}
              </h1>

              <p class="text-xs sm:text-sm text-zinc-400 flex flex-wrap items-center gap-2">
                <span v-if="player.name !== player.primaryIgn" class="font-semibold text-zinc-200">{{ player.name }}</span>
                <span class="font-mono text-cyan-400">@{{ player.username }}</span>
                <span class="text-zinc-600">&bull;</span>
                <span>Joined {{ player.memberSince }}</span>
              </p>

              <!-- Active Squad Chips -->
              <div v-if="squads.length > 0" class="flex flex-wrap items-center gap-1.5 pt-1">
                <span
                  v-for="sq in squads"
                  :key="sq.teamId"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-canvas border border-line text-[11px] font-bold text-zinc-200"
                >
                  <i class="bi bi-people-fill text-cyan-400 text-[10px]"></i>
                  <span>{{ sq.name }}</span>
                  <span v-if="sq.shortName" class="text-zinc-500 font-mono">[{{ sq.shortName }}]</span>
                </span>
              </div>
            </div>
          </div>

          <!-- Share & Export Actions -->
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
            <button
              type="button"
              @click="copyResumeUrl"
              class="px-4 py-2.5 rounded-xl bg-elevated hover:bg-line border border-line text-xs font-bold text-zinc-200 cursor-pointer inline-flex items-center justify-center gap-2 transition"
            >
              <i class="bi" :class="copiedUrl ? 'bi-check2 text-emerald-400' : 'bi-link-45deg text-cyan-400'"></i>
              <span>{{ copiedUrl ? 'Link Copied!' : 'Copy Resume Link' }}</span>
            </button>

            <button
              type="button"
              @click="showCardModal = true"
              class="px-5 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-extrabold cursor-pointer inline-flex items-center justify-center gap-2 transition shadow-lg shadow-cyan-500/10"
            >
              <i class="bi bi-card-image"></i>
              <span>Share My Career Card</span>
            </button>
          </div>
        </div>
      </section>

      <!-- Career Telemetry Grid -->
      <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        <div
          v-for="card in telemetryCards"
          :key="card.label"
          class="bg-surface border border-line rounded-2xl p-4 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">{{ card.label }}</span>
            <i :class="['bi text-sm', card.icon, card.color]"></i>
          </div>
          <div class="text-2xl font-black text-white tabular-nums">{{ card.value }}</div>
          <p class="text-[11px] text-zinc-400">{{ card.sub }}</p>
        </div>
      </section>

      <!-- Verified Game IGNs & UIDs + Competitive Awards Showcase -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Verified Game Profiles -->
        <section class="lg:col-span-5 bg-surface border border-line rounded-2xl p-5 sm:p-6 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-controller text-cyan-400"></i>
              <span>Verified Game Profiles</span>
            </h2>
            <span class="text-[11px] font-bold text-zinc-400">{{ gameProfiles.length }} Games</span>
          </div>

          <div v-if="gameProfiles.length > 0" class="space-y-2.5">
            <div
              v-for="gp in gameProfiles"
              :key="gp.id"
              class="p-3.5 rounded-xl bg-canvas border border-line flex items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded bg-elevated border border-line text-cyan-300">
                    {{ gp.game_name }}
                  </span>
                  <span class="text-[10px] uppercase font-bold text-zinc-400">{{ gp.preferred_role }}</span>
                </div>
                <p class="text-sm font-extrabold text-white mt-1 truncate">{{ gp.in_game_name }}</p>
                <p class="text-xs font-mono text-zinc-400 truncate">UID: {{ gp.game_uid }}</p>
              </div>

              <button
                type="button"
                @click="copyUid(gp)"
                class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-bold text-zinc-200 cursor-pointer shrink-0"
                title="Copy Game UID"
              >
                <i class="bi" :class="copiedUidId === gp.id ? 'bi-check2 text-emerald-400' : 'bi-copy'"></i>
              </button>
            </div>
          </div>

          <p v-else class="text-xs text-zinc-500 py-4 text-center border border-dashed border-line rounded-xl">
            No default game UIDs listed yet.
          </p>
        </section>

        <!-- Awards & Trophies -->
        <section class="lg:col-span-7 bg-surface border border-amber-500/25 rounded-2xl p-5 sm:p-6 space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-white flex items-center gap-2">
              <i class="bi bi-trophy-fill text-amber-400"></i>
              <span>Tournament Awards &amp; Trophies</span>
            </h2>
            <span class="text-[11px] font-bold text-amber-300">{{ awards.length }} Honors</span>
          </div>

          <div v-if="awards.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div
              v-for="award in awards"
              :key="award.id"
              class="p-3.5 rounded-xl bg-canvas border border-amber-500/25 flex items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-400 inline-flex items-center gap-1">
                  <i class="bi bi-award-fill"></i> {{ award.label }}
                </span>
                <Link
                  v-if="award.tournamentUrl"
                  :href="award.tournamentUrl"
                  class="text-xs font-bold text-white hover:text-cyan-400 block truncate mt-0.5"
                >
                  {{ award.tournamentName }}
                </Link>
                <p v-else class="text-xs font-bold text-white truncate mt-0.5">{{ award.tournamentName }}</p>
                <p v-if="award.teamName" class="text-[11px] text-zinc-400 truncate">{{ award.teamName }}</p>
              </div>
              <span v-if="award.value" class="text-xs font-mono font-bold text-amber-300 shrink-0">{{ award.value }}</span>
            </div>
          </div>

          <div v-else class="py-8 text-center border border-dashed border-line rounded-xl text-xs text-zinc-500">
            No tournament trophies awarded yet.
          </div>
        </section>
      </div>

      <!-- Tournament Performance Breakdown -->
      <section class="bg-surface border border-line rounded-2xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h2 class="text-base font-extrabold text-white">Competed Tournaments</h2>
            <p class="text-xs text-zinc-400">Verified standings across TournaX official events.</p>
          </div>
          <span class="text-xs font-bold text-zinc-400">{{ tournamentBreakdown.length }} Events</span>
        </div>

        <div v-if="tournamentBreakdown.length > 0" class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-line text-[10px] uppercase tracking-wider text-zinc-400">
                <th class="py-2.5 pr-4">Tournament</th>
                <th class="py-2.5 px-3">Squad</th>
                <th class="py-2.5 px-3 text-center">Rank</th>
                <th class="py-2.5 px-3 text-right">Matches</th>
                <th class="py-2.5 px-3 text-right">Wins</th>
                <th class="py-2.5 px-3 text-right">Kills</th>
                <th class="py-2.5 pl-3 text-right">Points</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line/60">
              <tr v-for="row in tournamentBreakdown" :key="`${row.tournamentId}_${row.teamName}`" class="hover:bg-canvas/50">
                <td class="py-3 pr-4">
                  <Link :href="row.tournamentUrl" class="font-bold text-white hover:text-cyan-400 block">
                    {{ row.tournamentName }}
                  </Link>
                  <span v-if="row.game" class="text-[10px] text-zinc-500">{{ row.game }}</span>
                </td>
                <td class="py-3 px-3 font-semibold text-zinc-200">{{ row.teamName }}</td>
                <td class="py-3 px-3 text-center">
                  <span class="px-2 py-0.5 rounded bg-canvas border border-line font-black text-amber-300 tabular-nums">
                    #{{ row.rank }}
                  </span>
                </td>
                <td class="py-3 px-3 text-right text-zinc-300 tabular-nums">{{ row.matches }}</td>
                <td class="py-3 px-3 text-right text-emerald-400 font-bold tabular-nums">{{ row.wins }}</td>
                <td class="py-3 px-3 text-right text-zinc-200 font-bold tabular-nums">{{ row.kills }}</td>
                <td class="py-3 pl-3 text-right text-cyan-400 font-black tabular-nums">{{ row.points }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-else class="text-xs text-zinc-500 py-6 text-center border border-dashed border-line rounded-xl">
          No tournament standings recorded yet.
        </p>
      </section>

      <!-- Recent Match Log -->
      <section v-if="recentMatches.length > 0" class="bg-surface border border-line rounded-2xl p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-extrabold text-white">Recent Verified Match Log</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-line text-[10px] uppercase tracking-wider text-zinc-400">
                <th class="py-2.5 pr-4">Match</th>
                <th class="py-2.5 px-3">Squad</th>
                <th class="py-2.5 px-3 text-center">Placement</th>
                <th class="py-2.5 px-3 text-right">Kills</th>
                <th class="py-2.5 px-3 text-right">Damage</th>
                <th class="py-2.5 pl-3 text-right">Assists</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line/60">
              <tr v-for="m in recentMatches" :key="m.id">
                <td class="py-2.5 pr-4">
                  <div class="font-bold text-white">{{ m.matchName }} &middot; {{ m.map }}</div>
                  <Link v-if="m.tournamentUrl" :href="m.tournamentUrl" class="text-[11px] text-cyan-400 hover:underline">
                    {{ m.tournamentName }}
                  </Link>
                </td>
                <td class="py-2.5 px-3 text-zinc-300">{{ m.teamName }}</td>
                <td class="py-2.5 px-3 text-center font-bold text-amber-300 tabular-nums">
                  {{ m.teamPlacement ? `#${m.teamPlacement}` : '—' }}
                </td>
                <td class="py-2.5 px-3 text-right font-bold text-emerald-400 tabular-nums">{{ m.kills }}</td>
                <td class="py-2.5 px-3 text-right text-zinc-300 tabular-nums">{{ m.damage }}</td>
                <td class="py-2.5 pl-3 text-right text-zinc-400 tabular-nums">{{ m.assists }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <ShareCareerCardModal
      :show="showCardModal"
      :resume="resume"
      :resume-url="resumeUrl"
      @close="showCardModal = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import ShareCareerCardModal from '../../Components/Player/ShareCareerCardModal.vue';

const props = defineProps({
  resume: { type: Object, required: true },
});

const showCardModal = ref(false);
const copiedUrl = ref(false);
const copiedUidId = ref(null);

const player = computed(() => props.resume?.player ?? {});
const resumeUrl = computed(() => props.resume?.resumeUrl ?? '');
const squads = computed(() => props.resume?.squads ?? []);
const telemetry = computed(() => props.resume?.telemetry ?? {});
const awards = computed(() => props.resume?.awards ?? []);
const gameProfiles = computed(() => props.resume?.gameProfiles ?? []);
const tournamentBreakdown = computed(() => props.resume?.tournamentBreakdown ?? []);
const recentMatches = computed(() => props.resume?.recentMatches ?? []);

const initials = computed(() => {
  const label = String(player.value.primaryIgn || player.value.name || 'P').trim();
  return label.slice(0, 2).toUpperCase();
});

const telemetryCards = computed(() => [
  {
    label: 'Matches',
    value: telemetry.value.totalMatches ?? 0,
    sub: 'Official lobbies',
    icon: 'bi-controller',
    color: 'text-cyan-400',
  },
  {
    label: 'Kills',
    value: telemetry.value.totalKills ?? 0,
    sub: `${telemetry.value.killsPerMatch ?? 0} per match`,
    icon: 'bi-crosshair',
    color: 'text-emerald-400',
  },
  {
    label: 'Match Wins',
    value: telemetry.value.chickenDinners ?? 0,
    sub: telemetry.value.avgPlacement ? `Avg #${telemetry.value.avgPlacement}` : 'Ranked lobbies',
    icon: 'bi-trophy-fill',
    color: 'text-amber-400',
  },
  {
    label: 'Best Finish',
    value: telemetry.value.bestTournamentFinish ? `#${telemetry.value.bestTournamentFinish}` : '—',
    sub: 'Tournament rank',
    icon: 'bi-bar-chart-steps',
    color: 'text-purple-400',
  },
  {
    label: 'Damage',
    value: (telemetry.value.totalDamage ?? 0).toLocaleString(),
    sub: `${telemetry.value.totalHeadshots ?? 0} headshots`,
    icon: 'bi-fire',
    color: 'text-rose-400',
  },
  {
    label: 'Awards / MVP',
    value: awards.value.length || telemetry.value.mvpCount || 0,
    sub: `${telemetry.value.mvpCount ?? 0} MVP honors`,
    icon: 'bi-award-fill',
    color: 'text-amber-300',
  },
]);

async function copyResumeUrl() {
  if (!resumeUrl.value || typeof navigator === 'undefined' || !navigator.clipboard) return;
  await navigator.clipboard.writeText(resumeUrl.value);
  copiedUrl.value = true;
  setTimeout(() => {
    copiedUrl.value = false;
  }, 2000);
}

async function copyUid(gp) {
  if (!gp?.game_uid || typeof navigator === 'undefined' || !navigator.clipboard) return;
  await navigator.clipboard.writeText(gp.game_uid);
  copiedUidId.value = gp.id;
  setTimeout(() => {
    copiedUidId.value = null;
  }, 2000);
}
</script>

