<template>
  <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1 min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
            <i class="bi bi-link-45deg text-accent text-base"></i>
            <span>Open Participation Form Link</span>
          </h3>

          <span :class="statusBadgeClass">
            {{ registrationSummary.organizer_label }}
          </span>
        </div>

        <p class="text-xs text-zinc-400 leading-relaxed">
          Share this public link so squads can submit participation requests (max {{ maxTeams }} teams, up to {{ maxPlayers }} player{{ maxPlayers === 1 ? '' : 's' }} per team). Accepted teams join your official lineup.
        </p>
      </div>

      <!-- Toggle Switch -->
      <div class="flex items-center gap-3 flex-shrink-0">
        <span class="text-xs font-semibold" :class="isToggleOn ? 'text-emerald-400' : 'text-zinc-400'">
          {{ isToggleOn ? 'Form Active' : 'Form Closed' }}
        </span>

        <button
          type="button"
          role="switch"
          :aria-checked="isToggleOn"
          :disabled="toggleForm.processing"
          @click="toggleRegistration"
          :class="[
            'relative inline-flex h-6 w-11 items-center rounded-full border transition-colors cursor-pointer disabled:opacity-50',
            isToggleOn ? 'bg-emerald-500 border-emerald-400' : 'bg-canvas border-line',
          ]"
        >
          <span
            :class="[
              'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
              isToggleOn ? 'translate-x-6' : 'translate-x-1',
            ]"
          />
        </button>
      </div>
    </div>

    <!-- Error feedback (e.g., Registration Window not configured) -->
    <div
      v-if="toggleForm.errors.enabled"
      class="p-3 rounded-xl bg-red-500/10 border border-red-500/30 text-xs text-red-300 flex flex-wrap items-center justify-between gap-2"
    >
      <span class="flex items-center gap-2">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span>{{ toggleForm.errors.enabled }}</span>
      </span>

      <Link
        :href="`/organizer/tournaments/${tournament.id}/edit`"
        class="px-2.5 py-1 rounded-lg bg-elevated hover:bg-canvas border border-line text-zinc-100 font-semibold"
      >
        Configure Window →
      </Link>
    </div>

    <!-- Warning if Window Not Set -->
    <div
      v-else-if="!registrationSummary.has_window"
      class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs text-amber-200 flex flex-wrap items-center justify-between gap-2"
    >
      <span class="flex items-center gap-2">
        <i class="bi bi-calendar-x"></i>
        <span>Player Registration Window is not configured yet, so public registration shows as Closed.</span>
      </span>

      <Link
        :href="`/organizer/tournaments/${tournament.id}/edit`"
        class="px-2.5 py-1 rounded-lg bg-canvas hover:bg-elevated border border-line text-amber-200 font-semibold"
      >
        Set Dates →
      </Link>
    </div>

    <!-- Copyable Link Row -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-2.5 rounded-xl bg-canvas border border-line">
      <div class="flex-1 min-w-0 px-2 py-1 text-xs font-mono text-zinc-300 truncate">
        {{ fullShareUrl }}
      </div>

      <div class="flex items-center gap-2 flex-shrink-0">
        <button
          type="button"
          @click="copyLink"
          class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-xs font-semibold text-zinc-200 transition-colors cursor-pointer"
        >
          <i :class="['bi', copied ? 'bi-check2 text-emerald-400' : 'bi-clipboard']"></i>
          <span>{{ copied ? 'Copied!' : 'Copy Link' }}</span>
        </button>

        <a
          v-if="registrationSummary.public_register_url"
          :href="registrationSummary.public_register_url"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-xs font-semibold text-white transition-colors"
        >
          <span>Open</span>
          <i class="bi bi-box-arrow-up-right text-[10px]"></i>
        </a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
  tournament: { type: Object, required: true },
});

const copied = ref(false);
const toggleForm = useForm({ enabled: false });

const registrationSummary = computed(() => props.tournament?.registration || {
  state: 'not_configured',
  is_open: false,
  organizer_label: 'Closed (Window Not Configured)',
  form_enabled: Boolean(props.tournament?.settings?.registration_form_enabled),
  has_window: Boolean(props.tournament?.settings?.registration_start && props.tournament?.settings?.registration_end),
  public_register_url: props.tournament?.slug ? `/tournaments/${props.tournament.slug}/register` : '',
});

const isToggleOn = computed(() => Boolean(registrationSummary.value.form_enabled));
const maxTeams = computed(() => Number(props.tournament?.max_teams || 16));
const maxPlayers = computed(() => Number(props.tournament?.max_players_per_team || 4));

const fullShareUrl = computed(() => {
  const path = registrationSummary.value.public_register_url || '';
  if (!path) return '';
  if (typeof window === 'undefined') return path;
  return `${window.location.origin}${path}`;
});

const statusBadgeClass = computed(() => {
  const state = registrationSummary.value.state;
  const base = 'text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-lg border';
  if (state === 'open') return `${base} bg-emerald-500/15 border-emerald-500/30 text-emerald-300`;
  if (state === 'upcoming') return `${base} bg-amber-500/15 border-amber-500/30 text-amber-300`;
  if (state === 'full') return `${base} bg-red-500/15 border-red-500/30 text-red-300`;
  return `${base} bg-elevated border-line text-zinc-300`;
});

const toggleRegistration = () => {
  toggleForm.clearErrors();
  toggleForm.enabled = !isToggleOn.value;
  toggleForm.patch(`/organizer/tournaments/${props.tournament.id}/registration-toggle`, {
    preserveScroll: true,
  });
};

const copyLink = async () => {
  if (!fullShareUrl.value || typeof navigator === 'undefined') return;
  try {
    await navigator.clipboard.writeText(fullShareUrl.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    copied.value = false;
  }
};
</script>

