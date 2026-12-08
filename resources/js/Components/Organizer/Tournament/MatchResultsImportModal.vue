<template>
  <div v-if="match" class="fixed inset-0 z-50 flex items-center justify-center bg-canvas/80 backdrop-blur-sm p-4">
    <div class="w-full max-w-lg bg-surface border border-line rounded-2xl shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-center justify-center">
            <i class="bi bi-file-earmark-spreadsheet-fill text-base"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold text-white">
              Import Match #{{ match.match_number }} Results
            </h3>
            <p class="text-[11px] text-zinc-400">
              {{ match.name || `Match ${match.match_number}` }} • <span class="text-zinc-200 font-semibold">{{ groupName }}</span>
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="closeModal"
          class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
          aria-label="Close modal"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Body -->
      <form @submit.prevent="submitImport" class="p-4 sm:p-5 space-y-4 text-xs">
        <div
          v-if="slottedCount === 0"
          class="p-3 rounded-xl bg-amber-950/30 border border-amber-500/35 text-amber-200 text-[11px]"
        >
          No squads have been assigned slots in this match yet. Assign squads in <strong>Lineup &amp; Slots</strong> first before importing results.
        </div>

        <!-- Step 1: 2-Sheet Sample Download -->
        <div class="p-3.5 rounded-xl bg-canvas border border-line space-y-2.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <div class="font-bold text-zinc-200">1. Download 2-Sheet Sample Template</div>
              <p class="text-[11px] text-zinc-400 mt-0.5">
                Pre-filled with slotted squads &amp; players from this match.
              </p>
            </div>
            <a
              :href="`/organizer/matches/${match.id}/results/import-template`"
              class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-elevated hover:bg-line border border-line text-zinc-100 font-semibold whitespace-nowrap"
            >
              <i class="bi bi-download text-accent"></i>
              <span>Sample .xlsx</span>
            </a>
          </div>

          <div class="text-[10px] text-zinc-400 bg-surface border border-line rounded-lg px-2.5 py-2 space-y-1">
            <div>
              <strong class="text-zinc-200">Sheet 1 (Team Results):</strong>
              <code class="text-zinc-300">team_name, rank, kills, bonus_points, penalty_points, survival_time</code>
            </div>
            <div>
              <strong class="text-zinc-200">Sheet 2 (Player Results):</strong>
              <code class="text-zinc-300">team_name, player_name, game_uid, kills, assists, damage, headshots, revives, healing, survival_time, finishes</code>
            </div>
          </div>
        </div>

        <!-- Step 2: File Picker -->
        <div class="space-y-2">
          <label class="block font-bold text-zinc-200">
            2. Upload 2-Sheet Workbook (.xlsx or .csv) <span class="text-red-400">*</span>
          </label>
          <SpreadsheetDropzone
            input-id="match-results-import-file"
            :file="form.file"
            @update:file="handleFileSelected"
            @validation-error="handleFileValidationError"
          />
        </div>

        <!-- Error / Import Report Box -->
        <ImportReportPanel
          v-if="modalReport"
          :report="modalReport"
          :compact="true"
          :dismissible="false"
        />
        <div
          v-else-if="displayError"
          class="p-3 rounded-xl bg-red-950/30 border border-red-500/35 text-red-300 text-[11px] whitespace-pre-line max-h-40 overflow-y-auto leading-relaxed"
        >
          {{ displayError }}
        </div>

        <!-- Actions -->
        <div class="pt-2 border-t border-line flex items-center justify-end gap-2">
          <button
            type="button"
            @click="closeModal"
            :disabled="form.processing"
            class="px-4 py-2 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-300 font-semibold cursor-pointer disabled:opacity-50"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="form.processing || !form.file || slottedCount === 0"
            class="px-5 py-2 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-semibold cursor-pointer inline-flex items-center gap-2"
          >
            <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>{{ form.processing ? 'Importing...' : 'Import Results' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import ImportReportPanel from './ImportReportPanel.vue';
import SpreadsheetDropzone from './SpreadsheetDropzone.vue';

const props = defineProps({
  match: { type: Object, default: null },
  groupName: { type: String, default: '' },
  slottedCount: { type: Number, default: 0 },
});

const emit = defineEmits(['close']);

const page = usePage();
const localError = ref('');
const submittedInModal = ref(false);

const form = useForm({
  match_id: props.match?.id || null,
  file: null,
});

watch(
  () => props.match,
  (m) => {
    form.match_id = m?.id || null;
    localError.value = '';
    submittedInModal.value = false;
    form.clearErrors();
    form.file = null;
  },
);

const modalReport = computed(() => {
  if (!submittedInModal.value) return null;
  const r = page.props.flash?.import_report;
  return r && r.scope === 'match_results' && Number(r.failed || 0) > 0 ? r : null;
});

const displayError = computed(() => localError.value || form.errors.file || form.errors.match_id || '');

const handleFileSelected = (file) => {
  localError.value = '';
  form.clearErrors();
  form.file = file;
};

const handleFileValidationError = (message) => {
  localError.value = message;
  if (message) {
    form.file = null;
  }
};

const closeModal = () => {
  localError.value = '';
  submittedInModal.value = false;
  form.clearErrors();
  form.file = null;
  emit('close');
};

const submitImport = () => {
  if (!form.file) {
    localError.value = 'Please select or drop a 2-sheet Excel (.xlsx) results file first.';
    return;
  }

  localError.value = '';
  submittedInModal.value = true;
  form.match_id = props.match?.id || null;

  form.post('/organizer/matches/results/import', {
    forceFormData: true,
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => closeModal(),
  });
};
</script>

