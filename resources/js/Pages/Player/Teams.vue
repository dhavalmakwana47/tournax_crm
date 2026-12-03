<template>
  <Head title="My Tournament Teams" />

  <PlayerLayout>
    <template #title>My Tournament Teams</template>
    <template #subtitle>Official rosters linked via your player slots or team ownership, with direct tournament links and teammate claim invites.</template>

    <template #actions>
      <Link
        href="/player/squads"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200 transition-colors"
      >
        <i class="bi bi-people text-cyan-400"></i>
        <span>Saved Squad Presets</span>
      </Link>
    </template>

    <div class="space-y-4 sm:space-y-6">
      <div class="flex items-center justify-between">
        <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">
          Linked Official Teams ({{ teams.length }})
        </p>
      </div>

      <div v-if="teams.length > 0" class="space-y-4 sm:space-y-5">
        <div
          v-for="team in teams"
          :key="team.id"
          class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-6 space-y-4 overflow-hidden"
        >
          <!-- Header -->
          <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3.5 sm:gap-4">
            <div class="space-y-3 min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h3 class="text-base sm:text-lg font-extrabold text-white break-words leading-snug">{{ team.name }}</h3>
                <span v-if="team.shortName" class="text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 shrink-0">
                  {{ team.shortName }}
                </span>
                <span v-if="team.isOwner" class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-amber-500/10 border border-amber-500/20 text-amber-400 shrink-0">
                  Captain / Owner
                </span>
              </div>

              <!-- Tournament Visit Links for Every Linked Record -->
              <div v-if="team.tournaments.length > 0" class="flex flex-col sm:flex-row sm:flex-wrap gap-2">
                <Link
                  v-for="t in team.tournaments"
                  :key="t.slug"
                  :href="t.url"
                  class="w-full sm:w-auto flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 sm:gap-3 text-xs font-semibold text-cyan-200 hover:text-white bg-cyan-950/40 hover:bg-cyan-500/20 border border-cyan-500/30 px-3.5 py-2.5 sm:py-2 rounded-xl transition-colors min-w-0"
                >
                  <span class="flex items-start sm:items-center gap-2 min-w-0">
                    <i class="bi bi-trophy text-cyan-400 mt-0.5 sm:mt-0 shrink-0"></i>
                    <span class="break-words leading-snug">
                      {{ t.name }}
                      <span v-if="t.game" class="text-[11px] text-slate-400 font-normal">&middot; {{ t.game }}</span>
                    </span>
                  </span>
                  <span class="inline-flex items-center gap-1 text-[11px] font-bold text-cyan-400 shrink-0 pl-6 sm:pl-0">
                    <span>Visit Tournament</span>
                    <i class="bi bi-box-arrow-up-right text-[10px]"></i>
                  </span>
                </Link>
              </div>
              <p v-else class="text-[11px] text-slate-500">
                Not attached to an active public tournament listing.
              </p>
            </div>

            <div class="w-full lg:w-auto shrink-0">
              <Link
                :href="`/player/squads?clone_team=${team.id}`"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-3.5 py-2.5 sm:py-2 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200 transition-colors"
              >
                <i class="bi bi-bookmark-plus text-cyan-400"></i>
                <span>Save Roster as Preset</span>
              </Link>
            </div>
          </div>

          <!-- Roster Members -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 sm:gap-3">
            <div
              v-for="member in team.members"
              :key="member.id"
              class="p-3 sm:p-3.5 bg-slate-950/60 border border-slate-800 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 min-w-0"
            >
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                  <span class="text-xs font-bold text-white break-words">{{ member.name }}</span>
                  <span v-if="member.isCurrentUser" class="text-[10px] font-bold text-cyan-400 shrink-0">(You)</span>
                  <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 shrink-0">
                    {{ member.role }}
                  </span>
                </div>
                <p class="text-[11px] font-mono text-slate-500 mt-1 break-all">
                  {{ member.gameUid ? `UID: ${member.gameUid}` : 'UID not assigned' }}
                </p>
              </div>

              <div class="flex items-center sm:justify-end gap-2 w-full sm:w-auto shrink-0">
                <span
                  v-if="member.isLinked"
                  class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 sm:py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-[10px] font-bold text-emerald-400"
                >
                  <i class="bi bi-check-circle-fill"></i> Linked
                </span>

                <template v-else-if="team.canManageInvites">
                  <button
                    v-if="member.claimToken"
                    type="button"
                    @click="copyClaimLink(member.claimToken)"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:px-2.5 sm:py-1 rounded-lg bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 text-[11px] sm:text-[10px] font-mono font-bold text-cyan-300 cursor-pointer"
                    title="Copy invite link & claim code"
                  >
                    <span class="truncate">{{ copiedToken === member.claimToken ? 'Invite Link Copied!' : `${member.claimToken} · Copy Link` }}</span>
                    <i :class="copiedToken === member.claimToken ? 'bi bi-check2 text-emerald-400 shrink-0' : 'bi bi-copy shrink-0'"></i>
                  </button>

                  <button
                    v-else
                    type="button"
                    @click="issueClaimCode(team.id, member.id)"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 sm:px-2.5 sm:py-1 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[11px] sm:text-[10px] font-bold text-slate-200 cursor-pointer"
                  >
                    <i class="bi bi-key"></i> Generate Claim Code
                  </button>
                </template>

                <span
                  v-else
                  class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-[10px] font-semibold text-slate-500"
                >
                  Unclaimed
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-else class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-6 sm:p-10 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-slate-800/80 text-cyan-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-trophy"></i>
        </div>
        <div class="space-y-1">
          <p class="text-sm font-bold text-white">No tournament teams linked yet</p>
          <p class="text-xs text-slate-400 max-w-md mx-auto">
            Join a tournament with your squad preset, ask an organizer to link your account, or claim a slot code on My Squads.
          </p>
        </div>
        <div class="pt-2 flex flex-col sm:flex-row justify-center gap-2.5">
          <Link
            href="/tournaments"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-bold"
          >
            <i class="bi bi-compass"></i> Browse Tournaments
          </Link>
          <Link
            href="/player/squads"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold"
          >
            <i class="bi bi-link-45deg"></i> Claim Roster Code
          </Link>
        </div>
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';

defineProps({
  teams: {
    type: Array,
    default: () => [],
  },
});

const copiedToken = ref(null);

function issueClaimCode(teamId, playerId) {
  router.post(`/player/squads/teams/${teamId}/players/${playerId}/claim-token`, {}, {
    preserveScroll: true,
  });
}

async function copyClaimLink(token) {
  if (!token || !navigator?.clipboard) return;
  try {
    const shareUrl = `${window.location.origin}/player/squads?claim=${encodeURIComponent(token)}`;
    await navigator.clipboard.writeText(shareUrl);
    copiedToken.value = token;
    setTimeout(() => {
      if (copiedToken.value === token) copiedToken.value = null;
    }, 1800);
  } catch {
    copiedToken.value = null;
  }
}
</script>
