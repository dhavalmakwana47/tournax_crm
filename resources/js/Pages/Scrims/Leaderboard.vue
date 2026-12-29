<template>
  <Head :title="`${session.slot_label} Leaderboard — ${series.name} — TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full">
      <section class="border-b border-line bg-surface/40">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-4">
          <Link
            :href="`/scrims/${series.slug}?date=${session.session_date || ''}`"
            class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 hover:text-zinc-100 transition-colors"
          >
            <i class="bi bi-arrow-left"></i>
            Back to lobbies
          </Link>

          <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="px-2.5 py-1 rounded-lg bg-gold/15 border border-gold/40 text-[10px] font-bold uppercase tracking-wider text-zinc-100">
                Leaderboard
              </span>
              <span v-if="series.game?.name" class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[10px] font-semibold text-zinc-300">
                {{ series.game.name }}
              </span>
              <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] font-bold uppercase text-zinc-400">
                {{ session.status }}
              </span>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
              <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">
                  {{ session.slot_label }}
                </h1>
                <p class="text-sm text-zinc-400">
                  {{ series.name }}
                  <span v-if="session.session_date"> · {{ session.session_date }}</span>
                  <span v-if="session.starts_at"> · {{ session.starts_at }}–{{ session.ends_at }}</span>
                  · {{ session.confirmed_count }}/{{ session.capacity }} booked
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
                <button
                  v-if="standings.length > 0"
                  type="button"
                  @click="showPosterModal = true"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl tx-gold-btn text-xs font-bold cursor-pointer"
                >
                  <i class="bi bi-image"></i>
                  <span>Download Poster</span>
                </button>
                <WhatsAppChatButton
                  v-if="series.whatsapp_number"
                  :whatsapp-number="series.whatsapp_number"
                  event-type="scrim"
                  :event-name="series.name"
                  :page-path="series.detail_url || `/scrims/${series.slug}`"
                  variant="default"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
        <div class="bg-surface border border-line rounded-2xl overflow-hidden">
          <div v-if="!standings.length" class="p-8 text-center space-y-2">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-elevated border border-line flex items-center justify-center text-zinc-400">
              <i class="bi bi-bar-chart-line text-xl"></i>
            </div>
            <p class="text-sm font-semibold text-zinc-200">No standings yet</p>
            <p class="text-xs text-zinc-500">Leaderboard appears after match results are recorded for this lobby.</p>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm">
              <thead class="bg-elevated text-[10px] uppercase tracking-wider text-zinc-500 border-b border-line">
                <tr>
                  <th class="px-4 py-3 w-14">#</th>
                  <th class="px-4 py-3">Team</th>
                  <th class="px-4 py-3 text-right">Pts</th>
                  <th class="px-4 py-3 text-right">Kills</th>
                  <th class="px-4 py-3 text-right">Wins</th>
                  <th class="px-4 py-3 text-right">Matches</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="row in standings"
                  :key="`${row.rank}-${row.team_name}`"
                  class="border-t border-line/60 text-zinc-300 hover:bg-elevated/40"
                >
                  <td class="px-4 py-3 font-bold tabular-nums text-zinc-100">{{ row.rank }}</td>
                  <td class="px-4 py-3">
                    <span class="font-semibold text-zinc-100">{{ row.team_name || '—' }}</span>
                    <span v-if="row.short_name" class="ml-1.5 font-mono text-[10px] text-blue-300">[{{ row.short_name }}]</span>
                  </td>
                  <td class="px-4 py-3 text-right tabular-nums font-semibold text-zinc-100">{{ row.points }}</td>
                  <td class="px-4 py-3 text-right tabular-nums">{{ row.kills }}</td>
                  <td class="px-4 py-3 text-right tabular-nums">{{ row.wins }}</td>
                  <td class="px-4 py-3 text-right tabular-nums">{{ row.matches }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
    <TemplatePosterModal
      :show="showPosterModal"
      endpoint="/poster-templates"
      category-type="leaderboard"
      :rows="posterRows"
      :default-organizer-name="organizerName"
      :default-tournament-name="series.name || 'Scrim Standings'"
      :default-group-name="session.slot_label || 'Lobby Standings'"
      :filename-prefix="posterFilenamePrefix"
      @close="showPosterModal = false"
    />
  </PublicLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';
import TemplatePosterModal from '@/Components/Organizer/Common/TemplatePosterModal.vue';

const props = defineProps({
  series: { type: Object, required: true },
  session: { type: Object, required: true },
});

const standings = computed(() => props.session?.standings || []);
const showPosterModal = ref(false);

const organizerName = computed(() =>
  props.series?.organizer?.organization?.name || props.series?.organizer?.name || 'TOURNAX',
);

const posterRows = computed(() =>
  standings.value.map((r, idx) => ({
    rank: r.rank ?? idx + 1,
    team_name: r.team_name || r.team?.name || '',
    wins: r.wins ?? (Number(r.rank) === 1 ? 1 : 0),
    placement_points: r.placement_points ?? 0,
    kills: r.kills ?? 0,
    kill_points: r.kill_points ?? r.kills ?? 0,
    points: r.points ?? 0,
  })),
);

const posterFilenamePrefix = computed(() =>
  `${props.series?.slug || props.series?.name || 'scrim'}-${props.session?.slot_label || 'lobby'}-standings`,
);
</script>
