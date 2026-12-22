<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="w-full max-w-lg tx-panel rounded-2xl shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b tx-divider flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-500 flex items-center justify-center">
            <i class="bi bi-diagram-3-fill text-base"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold tx-ink">Import Lobby Seeding</h3>
            <p class="text-[11px] tx-muted">
              Assign squads to groups for <span class="tx-ink font-semibold">{{ roundLabel }}</span> via .xlsx or .csv.
            </p>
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
                Pre-filled with this round's lobby groups and sample tournament squads.
              </p>
            </div>
            <a
              v-if="roundId"
              :href="`/organizer/rounds/${roundId}/seeding/import-template`"
              class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg tx-elevated hover:opacity-90 border tx-divider tx-ink font-semibold whitespace-nowrap"
            >
              <i class="bi bi-download text-blue-500"></i>
              <span>Sample .xlsx</span>
            </a>
          </div>

          <div class="text-[10px] tx-subtle tx-panel rounded-lg px-2.5 py-2 space-y-1">
            <div>
              <strong class="tx-muted">Columns:</strong>
              <code class="tx-muted">group_name</code>, <code class="tx-muted">team_name</code>,
              <code class="tx-muted">short_name</code> <span class="tx-subtle">(optional)</span>,
              <code class="tx-muted">seed</code> <span class="tx-subtle">(optional)</span>
            </div>
            <div>
              Active groups: <strong class="tx-muted">{{ groupCount }}</strong> • Unassigned squads: <strong class="tx-muted">{{ unassignedCount }}</strong>
            </div>
          </div>
        </div>

        <!-- Step 2: File Picker -->
        <div class="space-y-2">
          <label class="block font-bold tx-ink">
            2. Upload Spreadsheet (.xlsx or .csv) <span class="text-red-400">*</span>
          </label>
          <SpreadsheetDropzone
            input-id="seeding-import-file"
            :file="form.file"
            @update:file="handleFileSelected"
            @validation-error="handleFileValidationError"
          />
        </div>

        <!-- Options -->
        <label class="flex items-center gap-2.5 p-3 rounded-xl tx-well cursor-pointer">
          <input
            v-model="form.replace_existing"
            type="checkbox"
            class="h-4 w-4 rounded tx-panel tx-divider text-blue-500 focus:ring-0 cursor-pointer"
          />
          <div>
            <span class="font-semibold tx-ink block">Move/update squads already seeded in this round</span>
            <span class="text-[10px] tx-subtle">Enable this after editing an exported seeding sheet to reassign groups or seed numbers.</span>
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
            :disabled="form.processing || !form.file || !roundId"
            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white font-semibold cursor-pointer inline-flex items-center gap-2"
          >
            <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span>{{ form.processing ? 'Importing...' : 'Import Seeding' }}</span>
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
  roundId: { type: Number, default: null },
  roundLabel: { type: String, default: '' },
  groupCount: { type: Number, default: 0 },
  unassignedCount: { type: Number, default: 0 },
});

const emit = defineEmits(['close']);

const page = usePage();
const localError = ref('');
const submittedInModal = ref(false);

const form = useForm({
  round_id: props.roundId,
  file: null,
  replace_existing: false,
});

watch(
  () => props.roundId,
  (id) => {
    form.round_id = id;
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
  return r && r.scope === 'seeding' && Number(r.failed || 0) > 0 ? r : null;
});

const displayError = computed(() => localError.value || form.errors.file || form.errors.round_id || '');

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
    localError.value = 'Please select or drop an Excel (.xlsx) or CSV (.csv) seeding file first.';
    return;
  }

  localError.value = '';
  submittedInModal.value = true;
  form.round_id = props.roundId;

  form.post('/organizer/rounds/seeding/import', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => closeModal(),
  });
};
</script>

