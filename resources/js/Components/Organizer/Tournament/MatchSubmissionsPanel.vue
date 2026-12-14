<template>
  <div v-if="submissions.length > 0" class="rounded-xl border border-amber-500/30 bg-canvas overflow-hidden">
    <!-- Panel Header -->
    <div
      @click="expanded = !expanded"
      class="px-3.5 py-2.5 bg-amber-500/10 border-b border-amber-500/20 flex items-center justify-between gap-2 cursor-pointer"
    >
      <div class="flex flex-wrap items-center gap-2">
        <i class="bi bi-shield-exclamation text-amber-400 text-sm"></i>
        <span class="text-xs font-bold text-zinc-100">
          Player Match Proofs &amp; Disputes ({{ submissions.length }})
        </span>
        <span
          v-if="pendingCount > 0"
          class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-500 text-zinc-950"
        >
          {{ pendingCount }} Pending
        </span>
      </div>
      <div class="flex items-center gap-2 text-[11px] text-zinc-400">
        <span>{{ expanded ? 'Hide' : 'Review' }}</span>
        <i class="bi" :class="expanded ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
      </div>
    </div>

    <!-- Submissions List -->
    <div v-if="expanded" class="p-3 space-y-3">
      <!-- OCR Engine Selector -->
      <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-surface border border-line">
        <div class="text-[11px] text-zinc-400">
          <strong class="text-zinc-200">1-Click Proof OCR:</strong> Scan a squad's screenshots directly into the scoreboard below.
        </div>
        <div class="flex items-center gap-1.5">
          <button
            type="button"
            @click="ocrDriver = 'tesseract'"
            :class="[
              'px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer transition',
              ocrDriver === 'tesseract'
                ? 'bg-sky-500/20 border-sky-400 text-sky-200'
                : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
            ]"
          >
            Offline OCR
          </button>
          <button
            type="button"
            @click="ocrDriver = 'gemini'"
            :class="[
              'px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer transition inline-flex items-center gap-1',
              ocrDriver === 'gemini'
                ? 'bg-purple-500/20 border-purple-400 text-purple-200'
                : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
            ]"
          >
            <i class="bi bi-stars text-[10px]"></i>
            AI Vision (Gemini)
          </button>
        </div>
      </div>

      <p v-if="actionError" class="p-2.5 rounded-lg bg-red-950/40 border border-red-500/30 text-red-300 text-[11px]">
        {{ actionError }}
      </p>

      <div
        v-for="sub in submissions"
        :key="sub.id"
        :class="[
          'p-3 rounded-xl border space-y-2.5',
          sub.type === 'dispute' && sub.status === 'pending'
            ? 'bg-amber-500/5 border-amber-500/35'
            : 'bg-surface border-line',
        ]"
      >
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="text-xs font-bold text-white">
                {{ sub.team?.name || `Team #${sub.team_id}` }}
              </span>
              <span
                :class="[
                  'text-[10px] font-bold uppercase px-1.5 py-0.5 rounded border',
                  sub.type === 'dispute'
                    ? 'bg-amber-500/15 border-amber-500/35 text-amber-300'
                    : 'bg-sky-500/15 border-sky-500/35 text-sky-300',
                ]"
              >
                {{ sub.type === 'dispute' ? 'Score Dispute' : 'Match Proof' }}
              </span>
              <span
                :class="[
                  'text-[10px] font-bold uppercase px-1.5 py-0.5 rounded border',
                  sub.status === 'approved'
                    ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300'
                    : sub.status === 'rejected'
                      ? 'bg-red-500/15 border-red-500/35 text-red-300'
                      : 'bg-zinc-800 border-zinc-700 text-zinc-300',
                ]"
              >
                {{ sub.status }}
              </span>
            </div>

            <div class="text-[11px] text-zinc-400 flex flex-wrap items-center gap-2">
              <span v-if="sub.submitter">By {{ sub.submitter.name }}</span>
              <span v-if="sub.claimed_rank !== null" class="text-zinc-200 font-semibold">
                Claimed Rank: #{{ sub.claimed_rank }}
              </span>
              <span v-if="sub.claimed_kills !== null" class="text-zinc-200 font-semibold">
                Claimed Kills: {{ sub.claimed_kills }}
              </span>
            </div>
          </div>

          <!-- Scan Proof via OCR -->
          <button
            v-if="sub.images?.length > 0"
            type="button"
            :disabled="scanningId === sub.id"
            @click="scanWithOcr(sub)"
            class="px-2.5 py-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500/25 border border-sky-500/35 text-sky-300 text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50"
          >
            <i v-if="scanningId === sub.id" class="bi bi-arrow-repeat animate-spin"></i>
            <i v-else class="bi bi-camera-fill"></i>
            <span>{{ scanningId === sub.id ? 'Scanning...' : 'Scan Proof with OCR' }}</span>
          </button>
        </div>

        <p v-if="sub.reason" class="text-xs text-zinc-200 bg-canvas border border-line rounded-lg px-2.5 py-2">
          {{ sub.reason }}
        </p>

        <!-- Thumbnails -->
        <div v-if="sub.images?.length > 0" class="flex flex-wrap gap-2">
          <button
            v-for="img in sub.images"
            :key="img.index"
            type="button"
            @click="previewImageUrl = img.url"
            class="w-20 h-14 rounded-lg overflow-hidden border border-line hover:border-accent transition cursor-pointer"
          >
            <img :src="img.url" alt="Player proof screenshot" class="w-full h-full object-cover" />
          </button>
        </div>

        <!-- Review Controls -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
          <input
            v-model="noteById[sub.id]"
            type="text"
            maxlength="1000"
            :placeholder="sub.organizer_note || 'Optional organizer note for squad...'"
            class="flex-1 px-2.5 py-1.5 rounded-lg bg-canvas border border-line text-[11px] text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
          />
          <div class="flex items-center gap-1.5 shrink-0">
            <button
              type="button"
              :disabled="reviewingId === sub.id"
              @click="review(sub, 'approved')"
              class="px-2.5 py-1.5 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/35 text-emerald-300 text-[11px] font-semibold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1"
            >
              <i class="bi bi-check2-circle"></i>
              <span>Verify</span>
            </button>
            <button
              type="button"
              :disabled="reviewingId === sub.id"
              @click="review(sub, 'rejected')"
              class="px-2.5 py-1.5 rounded-lg bg-red-950/40 hover:bg-red-950/70 border border-red-500/30 text-red-300 text-[11px] font-semibold cursor-pointer disabled:opacity-50 inline-flex items-center gap-1"
            >
              <i class="bi bi-x-circle"></i>
              <span>Decline</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Lightbox -->
    <div
      v-if="previewImageUrl"
      @click="previewImageUrl = ''"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-canvas/90 backdrop-blur-sm"
    >
      <img :src="previewImageUrl" alt="Proof screenshot preview" class="max-w-full max-h-[88vh] rounded-xl border border-line shadow-2xl" />
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  submissions: { type: Array, default: () => [] },
});

const emit = defineEmits(['apply-ocr']);

const expanded = ref(true);
const ocrDriver = ref('tesseract');
const scanningId = ref(null);
const reviewingId = ref(null);
const actionError = ref('');
const previewImageUrl = ref('');
const noteById = reactive({});

const pendingCount = computed(() =>
  props.submissions.filter((s) => s.status === 'pending').length,
);

watch(
  () => props.submissions,
  (list) => {
    expanded.value = list.some((s) => s.status === 'pending');
  },
  { immediate: true },
);

async function scanWithOcr(sub) {
  if (scanningId.value) return;
  scanningId.value = sub.id;
  actionError.value = '';

  try {
    const response = await axios.post(`/organizer/matches/submissions/${sub.id}/ocr-parse`, {
      driver: ocrDriver.value,
      starting_rank: sub.claimed_rank || 1,
    });

    emit('apply-ocr', response.data);
  } catch (err) {
    actionError.value = err.response?.data?.message || 'OCR scan failed on submitted proof images.';
  } finally {
    scanningId.value = null;
  }
}

async function review(sub, decision) {
  if (reviewingId.value) return;
  reviewingId.value = sub.id;
  actionError.value = '';

  try {
    await axios.patch(`/organizer/matches/submissions/${sub.id}/review`, {
      status: decision,
      organizer_note: noteById[sub.id] || null,
    });

    router.reload({ only: ['tournament'], preserveScroll: true });
  } catch (err) {
    actionError.value = err.response?.data?.message || 'Unable to update submission status.';
  } finally {
    reviewingId.value = null;
  }
}
</script>

