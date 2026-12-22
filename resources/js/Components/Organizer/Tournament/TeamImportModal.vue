<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="w-full max-w-lg tx-panel rounded-2xl shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-500 flex items-center justify-center">
            <i class="bi bi-file-earmark-spreadsheet-fill text-base"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold tx-ink">Import Squads &amp; Players</h3>
            <p class="text-[11px] tx-muted">Upload an Excel (.xlsx) or CSV (.csv) sheet to enroll teams in bulk.</p>
          </div>
        </div>

        <button
          type="button"
          @click="closeModal"
          class="p-2 rounded-lg tx-muted hover:tx-ink hover:tx-elevated cursor-pointer"
          aria-label="Close modal"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Body -->
      <form @submit.prevent="submitImport" class="p-4 sm:p-5 space-y-4 text-xs">
        <!-- Step 1: Sample Download -->
        <div class="p-3.5 rounded-xl tx-well space-y-2.5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <div class="font-bold tx-ink">1. Download Sample Template</div>
              <p class="text-[11px] tx-muted mt-0.5">
                Use one row per player. Rows with the same <code class="tx-ink">team_name</code> are grouped into one squad.
              </p>
            </div>
            <a
              :href="resolvedTemplateUrl"
              class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg tx-elevated hover:opacity-90 border tx-divider tx-ink font-semibold whitespace-nowrap"
            >
              <i class="bi bi-download text-blue-500"></i>
              <span>Sample .xlsx</span>
            </a>
          </div>

          <div class="text-[10px] tx-subtle tx-panel rounded-lg px-2.5 py-2 space-y-1">
            <div>
              <strong class="tx-muted">Columns:</strong>
              <code class="tx-muted">team_name</code>, <code class="tx-muted">short_name</code>, <code class="tx-muted">country</code>, <code class="tx-muted">player_name</code>, <code class="tx-muted">game_uid</code>, <code class="tx-muted">role</code>
            </div>
            <div>
              Roles: <span class="tx-muted">igl, fragger, support, sniper, scout</span> • Max players/squad: <strong class="tx-muted">{{ maxPlayers }}</strong> • Slots left: <strong class="tx-muted">{{ remainingSlots }}</strong>
            </div>
          </div>
        </div>

        <!-- Step 2: File Picker -->
        <div class="space-y-2">
          <label class="block font-bold tx-ink">
            2. Upload Spreadsheet (.xlsx or .csv) <span class="text-red-400">*</span>
          </label>
          <SpreadsheetDropzone
            input-id="excel-import-file"
            :file="form.file"
            @update:file="handleFileSelected"
            @validation-error="handleFileValidationError"
          />
        </div>

        <!-- Options -->
        <label class="flex items-center gap-2.5 p-3 rounded-xl tx-well cursor-pointer">
          <input
            v-model="form.skip_existing"
            type="checkbox"
            class="h-4 w-4 rounded tx-panel tx-divider text-blue-500 focus:ring-0 cursor-pointer"
          />
          <div>
            <span class="font-semibold tx-ink block">Skip squads already in {{ contextLabel }}</span>
            <span class="text-[10px] tx-subtle">Uncheck if you want duplicate squad names to fail with an error.</span>
          </div>
        </label>

        <!-- Error / Import Report Box -->
        <ImportReportPanel
          v-if="modalReport"
          :report="modalReport"
          :compact="true"
          :dismissible="false"
        />
        <div
          v-else-if="displayError"
          class="p-3 rounded-xl bg-red-950/30 border border-red-500/35 text-rose-500 text-[11px] whitespace-pre-line max-h-40 overflow-y-auto leading-relaxed"
        >
          {{ displayError }}
        </div>

        <!-- Actions -->
        <div class="pt-2 border-t tx-divider flex items-center justify-end gap-2">
          <button
            type="button"
            @click="closeModal"
            :disabled="form.processing"
            class="px-4 py-2 rounded-xl tx-elevated hover:opacity-90 border tx-divider tx-muted font-semibold cursor-pointer disabled:opacity-50"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="form.processing || !form.file"
            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white font-semibold cursor-pointer inline-flex items-center gap-2"
          >
            <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>{{ form.processing ? 'Importing...' : 'Import Squads & Players' }}</span>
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
  open: { type: Boolean, default: false },
  tournamentId: { type: Number, default: 0 },
  templateUrl: { type: String, default: '' },
  submitUrl: { type: String, default: '' },
  contextLabel: { type: String, default: 'this tournament' },
  maxPlayers: { type: Number, default: 4 },
  remainingSlots: { type: Number, default: 0 },
});

const emit = defineEmits(['close']);

const resolvedTemplateUrl = computed(() =>
  props.templateUrl || `/organizer/tournaments/${props.tournamentId}/teams/import-template`,
);
const resolvedSubmitUrl = computed(() =>
  props.submitUrl || '/organizer/teams/import',
);

const page = usePage();
const localError = ref('');
const submittedInModal = ref(false);

const form = useForm({
  tournament_id: props.tournamentId,
  file: null,
  skip_existing: true,
});

watch(
  () => props.tournamentId,
  (id) => {
    form.tournament_id = id;
  },
);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      submittedInModal.value = false;
    }
  },
);

const modalReport = computed(() => {
  if (!submittedInModal.value) return null;
  const r = page.props.flash?.import_report;
  return r && r.scope === 'teams' && Number(r.failed || 0) > 0 ? r : null;
});

const displayError = computed(() => localError.value || form.errors.file || form.errors.tournament_id || '');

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
    localError.value = 'Please select or drop an Excel (.xlsx) or CSV (.csv) file first.';
    return;
  }

  localError.value = '';
  submittedInModal.value = true;
  form.tournament_id = props.tournamentId;

  form.post(resolvedSubmitUrl.value, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => closeModal(),
  });
};
</script>

