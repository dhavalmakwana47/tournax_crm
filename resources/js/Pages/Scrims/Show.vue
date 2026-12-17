<template>
  <Head :title="`${series.name} — Scrim — TournaX`" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full">
      <section class="border-b border-line bg-surface/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-4">
          <Link
            href="/tournaments?type=scrims"
            class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 hover:text-zinc-100 transition-colors"
          >
            <i class="bi bi-arrow-left"></i>
            Back to Scrims
          </Link>

          <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5">
            <div class="space-y-3 max-w-2xl">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-accent/15 border border-accent/40 text-[10px] font-bold uppercase tracking-wider text-zinc-100">
                  Active Scrim
                </span>
                <span v-if="series.game?.name" class="px-2 py-0.5 rounded-md bg-elevated border border-line text-[10px] font-semibold text-zinc-300">
                  {{ series.game.name }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-canvas border border-line text-[10px] font-mono uppercase text-zinc-400">
                  {{ series.mode }}
                </span>
              </div>
              <h1 class="text-2xl sm:text-3xl font-bold text-zinc-100 tracking-tight">{{ series.name }}</h1>
              <p class="text-sm text-zinc-400 leading-relaxed">
                {{ descriptionPreview }}
              </p>
              <p class="text-[11px] text-zinc-500">
                Hosted by {{ organizerName }}
                · {{ series.matches_per_session }} matches / slot
                · {{ series.max_teams_per_slot }} teams / slot
                · {{ series.max_players_per_team }} players / team
              </p>
            </div>

            <Link
              v-if="isPlayerUser"
              :href="series.register_url"
              class="inline-flex items-center justify-center gap-1.5 px-5 py-3 bg-accent hover:bg-accent-hover text-white text-sm font-bold rounded-xl transition-colors"
            >
              <span>Register / Book Slot</span>
              <i class="bi bi-arrow-right"></i>
            </Link>
            <Link
              v-else-if="!authUser"
              :href="`/portal/login?role=player&redirect=${encodeURIComponent(series.register_url)}`"
              class="inline-flex items-center justify-center gap-1.5 px-5 py-3 bg-accent hover:bg-accent-hover text-white text-sm font-bold rounded-xl transition-colors"
            >
              <i class="bi bi-box-arrow-in-right"></i>
              <span>Sign in as Player to Book</span>
            </Link>
            <span
              v-else
              class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-elevated border border-line text-zinc-400 text-xs font-semibold"
            >
              <i class="bi bi-shield-lock"></i>
              <span>Players Only</span>
            </span>
          </div>
        </div>
      </section>

      <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div
          v-if="series.description"
          class="bg-surface border border-line rounded-2xl p-5 space-y-2"
        >
          <h2 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-info-circle text-accent"></i>
            About this scrim
          </h2>
          <p class="text-sm text-zinc-300 leading-relaxed whitespace-pre-wrap break-words">
            {{ series.description }}
          </p>
        </div>

        <div class="bg-surface border border-line rounded-2xl p-4 flex flex-wrap items-center gap-3">
          <ScrimDateNav :date="filters.date" label="Slot date" @change="changeDate" />
          <span class="text-[11px] text-zinc-500">{{ sessions.length }} open slot(s)</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-white">Schedule</h2>
            <div class="text-xs text-zinc-400 space-y-2">
              <p>Days: <span class="text-zinc-200 font-semibold uppercase">{{ (series.days_of_week || []).join(', ') || '—' }}</span></p>
              <p>Window: <span class="text-zinc-200 font-semibold">{{ series.start_date || '—' }} → {{ series.end_date || '—' }}</span></p>
              <div class="pt-2 space-y-1.5">
                <p
                  v-for="slot in series.slots || []"
                  :key="slot.id"
                  class="rounded-xl bg-canvas border border-line px-3 py-2 text-zinc-300"
                >
                  {{ slot.label }} · {{ slot.start_time }}–{{ slot.end_time }} · cap {{ slot.capacity }}
                </p>
              </div>
            </div>
          </div>

          <div class="bg-surface border border-line rounded-2xl p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-white">Slots</h2>
            <div v-if="sessions.length === 0" class="text-xs text-zinc-500 py-6 text-center">
              No slots on this date. Try another day.
            </div>
            <div
              v-for="session in sessions"
              :key="session.id"
              class="rounded-xl bg-canvas border border-line px-3.5 py-3 space-y-2"
            >
              <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-xs font-bold text-zinc-100">{{ session.slot_label }}</p>
                  <p class="text-[10px] text-zinc-500 mt-0.5">
                    {{ session.starts_at }}–{{ session.ends_at }}
                    · {{ session.confirmed_count }}/{{ session.capacity }} booked
                    · {{ session.status }}
                  </p>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                  <Link
                    v-if="session.has_standings"
                    :href="session.leaderboard_url || `/scrims/${series.slug}/slots/${session.id}/leaderboard`"
                    class="px-3 py-1.5 rounded-lg border border-line bg-elevated hover:border-zinc-500 text-zinc-200 text-[11px] font-bold"
                  >
                    Leaderboard
                  </Link>
                  <Link
                    v-if="session.bookable && isPlayerUser"
                    :href="`${series.register_url}?date=${filters.date}&session_id=${session.id}`"
                    class="px-3 py-1.5 rounded-lg bg-accent text-white text-[11px] font-bold"
                  >
                    Book
                  </Link>
                  <Link
                    v-else-if="session.bookable && !authUser"
                    :href="`/portal/login?role=player&redirect=${encodeURIComponent(`${series.register_url}?date=${filters.date}&session_id=${session.id}`)}`"
                    class="px-3 py-1.5 rounded-lg bg-accent text-white text-[11px] font-bold"
                  >
                    Sign in to Book
                  </Link>
                  <span
                    v-else-if="session.bookable"
                    class="px-2.5 py-1 rounded-lg border border-line text-[10px] font-bold uppercase text-zinc-500"
                  >
                    Players Only
                  </span>
                  <span
                    v-else
                    class="px-2.5 py-1 rounded-lg border border-line text-[10px] font-bold uppercase text-zinc-500"
                  >
                    {{ session.status }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ScrimDateNav from '@/Components/Organizer/Scrim/ScrimDateNav.vue';

const props = defineProps({
  series: { type: Object, required: true },
  sessions: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ date: '' }) },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isPlayerUser = computed(() => Boolean(authUser.value?.roles?.includes('Player')));

const organizerName = computed(() =>
  props.series?.organizer?.organization?.name || props.series?.organizer?.name || 'TournaX Organizer',
);

const descriptionPreview = computed(() => {
  const raw = String(props.series?.description || '').trim();
  if (!raw) {
    return 'Daily scrim slots — book your squad into an open slot and compete for instant standings.';
  }
  return raw.length > 220 ? `${raw.slice(0, 220).trim()}…` : raw;
});

function changeDate(date) {
  router.get(`/scrims/${props.series.slug}`, { date }, { preserveState: true, replace: true });
}
</script>
