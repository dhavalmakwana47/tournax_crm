<template>
  <Head title="Scrims" />

  <PlayerLayout>
    <template #title>Open Scrim Lobbies</template>
    <template #subtitle>Pick a date, choose a saved squad preset, and book an open lobby. Track bookings under My Requests.</template>

    <template #actions>
      <div class="flex flex-wrap items-center gap-2.5">
        <Link
          href="/player/requests?type=scrims"
          class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all inline-flex items-center gap-1.5"
        >
          <i class="bi bi-clipboard2-check text-xs"></i>
          My Scrim Requests
        </Link>
        <Link
          href="/tournaments?type=scrims"
          class="tx-gold-btn-flat active:scale-95 text-xs font-bold px-4 py-2.5 rounded-xl transition-all  inline-flex items-center gap-1.5"
        >
          <i class="bi bi-search text-xs"></i>
          Find Scrims
        </Link>
      </div>
    </template>

    <div class="space-y-4">
      <section class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-white">Book a lobby</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">
              Select date, series filter, and a saved squad preset — then book. Status and SX codes live in
              <Link href="/player/requests?type=scrims" class="text-gold-light hover:text-gold-light font-semibold">My Requests → Scrims</Link>.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <label class="text-[11px] text-slate-400">
              Date
              <input
                :value="filters.date"
                type="date"
                class="ml-2 rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100"
                @change="changeFilters({ date: $event.target.value })"
              />
            </label>
            <select
              :value="filters.series_id ?? ''"
              class="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100"
              @change="changeFilters({ series_id: $event.target.value || null })"
            >
              <option value="">All series</option>
              <option v-for="s in series" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
            </select>
            <select
              v-model="selectedPresetId"
              class="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1.5 text-xs text-slate-100 min-w-[12rem]"
            >
              <option disabled value="">Select squad preset</option>
              <option v-for="preset in presets" :key="preset.id" :value="String(preset.id)">
                {{ preset.name }}{{ preset.short_name ? ` [${preset.short_name}]` : '' }}{{ preset.game_name ? ` · ${preset.game_name}` : '' }}
              </option>
            </select>
          </div>
        </div>

        <div
          v-if="presets.length === 0"
          class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-3 text-xs text-amber-100"
        >
          Save a squad preset first, then book from here.
          <Link href="/player/squads" class="font-bold text-amber-200 underline">My Squads → presets</Link>
          or use full register on a public scrim page.
        </div>

        <div
          v-if="sessions.length === 0"
          class="rounded-xl border border-dashed border-slate-800 bg-slate-950/40 py-8 px-4 text-center space-y-2"
        >
          <p class="text-sm font-semibold text-slate-200">No open lobbies for this date</p>
          <p class="text-xs text-slate-500">
            Try another day
            <span v-if="filters.series_id"> or clear the series filter</span>,
            or browse public scrims.
          </p>
          <Link
            href="/tournaments?type=scrims"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl tx-gold-btn-flat text-xs font-bold mt-1"
          >
            Browse Scrims
          </Link>
        </div>

        <div v-else class="space-y-3">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div
              v-for="session in sessions"
              :key="session.id"
              class="rounded-xl border border-slate-800 bg-slate-950/50 p-4 flex flex-col gap-3"
            >
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                  <span v-if="session.game" class="text-[10px] font-semibold text-slate-400">{{ session.game }}</span>
                  <span v-if="session.mode" class="text-[10px] uppercase text-slate-500">· {{ session.mode }}</span>
                  <span
                    v-if="session.is_full"
                    class="text-[9px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded bg-rose-500/10 border border-rose-500/30 text-rose-300"
                  >
                    Full
                  </span>
                </div>
                <p class="text-sm font-bold text-white truncate">{{ session.series_name }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">
                  {{ session.slot_label }} · {{ session.starts_at }}
                  · {{ session.confirmed_count }}/{{ session.capacity }} booked
                  <span v-if="session.spots_left != null"> · {{ session.spots_left }} left</span>
                </p>
                <p v-if="session.booking_closes_at" class="text-[10px] text-slate-500 mt-0.5">
                  Closes {{ session.booking_closes_at }}
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2 mt-auto">
                <button
                  type="button"
                  :disabled="!selectedPresetId || booking || session.is_full || presets.length === 0"
                  class="px-3 py-2 rounded-xl tx-gold-btn-flat disabled:opacity-40 text-xs cursor-pointer"
                  @click="book(session.id)"
                >
                  {{ session.is_full ? 'Lobby full' : (booking ? 'Booking…' : 'Book preset') }}
                </button>
                <a
                  :href="session.register_url"
                  class="px-3 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:text-white hover:border-slate-500"
                >
                  Full register
                </a>
                <WhatsAppChatButton
                  v-if="session.whatsapp_number"
                  :whatsapp-number="session.whatsapp_number"
                  event-type="scrim"
                  :event-name="session.series_name"
                  :page-path="session.series_url"
                  variant="compact"
                />
              </div>
            </div>
          </div>

          <div
            v-if="pagination.last_page > 1"
            class="bg-slate-950/50 border border-slate-800 rounded-xl px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
          >
            <p class="text-[11px] text-slate-400 tabular-nums">
              Page {{ pagination.current_page }} of {{ pagination.last_page }}
              · {{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total }}
            </p>
            <div class="flex items-center gap-1.5">
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer"
                :disabled="pagination.current_page <= 1"
                @click="goToPage(pagination.current_page - 1)"
              >
                Prev
              </button>
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 cursor-pointer"
                :disabled="pagination.current_page >= pagination.last_page"
                @click="goToPage(pagination.current_page + 1)"
              >
                Next
              </button>
            </div>
          </div>
        </div>
      </section>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PlayerLayout from '@/Layouts/PlayerLayout.vue';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';

const props = defineProps({
  series: { type: Array, default: () => [] },
  sessions: { type: Array, default: () => [] },
  presets: { type: Array, default: () => [] },
  pagination: {
    type: Object,
    default: () => ({ current_page: 1, last_page: 1, per_page: 10, total: 0, from: null, to: null }),
  },
  filters: { type: Object, default: () => ({ date: '', series_id: null, page: 1 }) },
});

const defaultPreset = props.presets.find((p) => p.is_default) || props.presets[0] || null;
const selectedPresetId = ref(defaultPreset ? String(defaultPreset.id) : '');
const booking = ref(false);

const pagination = computed(() => ({
  current_page: Number(props.pagination?.current_page ?? 1),
  last_page: Number(props.pagination?.last_page ?? 1),
  per_page: Number(props.pagination?.per_page ?? 10),
  total: Number(props.pagination?.total ?? 0),
  from: props.pagination?.from ?? null,
  to: props.pagination?.to ?? null,
}));

function changeFilters(partial) {
  const next = {
    date: props.filters.date,
    series_id: props.filters.series_id || undefined,
    page: 1,
    ...partial,
  };
  if (!next.series_id) delete next.series_id;
  if (!next.page || next.page <= 1) delete next.page;
  router.get('/player/scrims', next, { preserveState: true, replace: true, preserveScroll: true });
}

function goToPage(page) {
  if (page < 1 || page > pagination.value.last_page) return;
  changeFilters({ page });
}

function book(sessionId) {
  if (!selectedPresetId.value) return;
  booking.value = true;
  router.post('/player/scrims/book', {
    session_id: sessionId,
    preset_id: Number(selectedPresetId.value),
  }, {
    onFinish: () => { booking.value = false; },
  });
}
</script>
