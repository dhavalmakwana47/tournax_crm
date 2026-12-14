<template>
  <div v-if="match" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
    <div class="w-full max-w-2xl bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-800 flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400">
              <i class="bi bi-camera-fill text-sm"></i>
            </span>
            <h3 class="text-sm sm:text-base font-extrabold text-white truncate">
              Match Proof &amp; Score Dispute — {{ match.name }}
            </h3>
          </div>
          <p class="text-[11px] text-slate-400 mt-1">
            {{ match.tournament?.name }} &middot; {{ match.team?.name }} &middot; Upload up to {{ maxImages }} images (max {{ maxImageKb }} KB each)
          </p>
        </div>
        <button
          type="button"
          @click="emit('close')"
          class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 cursor-pointer shrink-0"
          aria-label="Close modal"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Body -->
      <form @submit.prevent="submit" class="p-5 overflow-y-auto space-y-4 text-xs">
        <!-- Submission Mode Switch -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          <button
            type="button"
            @click="submissionType = 'proof'"
            :class="[
              'p-3 rounded-xl border text-left transition cursor-pointer flex items-start gap-2.5',
              submissionType === 'proof'
                ? 'bg-cyan-500/15 border-cyan-500/50 text-white'
                : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:border-slate-700',
            ]"
          >
            <i class="bi bi-cloud-arrow-up-fill text-cyan-400 text-base shrink-0 mt-0.5"></i>
            <div>
              <div class="text-xs font-bold text-white">Submit Match Proof</div>
              <div class="text-[10px] text-slate-400 mt-0.5">Send end-match scoreboard screenshots for score verification.</div>
            </div>
          </button>

          <button
            type="button"
            :disabled="hasPendingDispute"
            @click="submissionType = 'dispute'"
            :class="[
              'p-3 rounded-xl border text-left transition flex items-start gap-2.5',
              hasPendingDispute
                ? 'bg-slate-950/30 border-slate-800/60 text-slate-500 cursor-not-allowed opacity-60'
                : submissionType === 'dispute'
                  ? 'bg-amber-500/15 border-amber-500/50 text-white cursor-pointer'
                  : 'bg-slate-950/60 border-slate-800 text-slate-400 hover:border-slate-700 cursor-pointer',
            ]"
          >
            <i class="bi bi-flag-fill text-amber-400 text-base shrink-0 mt-0.5"></i>
            <div>
              <div class="text-xs font-bold text-white">Flag Score / Kill Dispute</div>
              <div class="text-[10px] text-slate-400 mt-0.5">
                {{ hasPendingDispute ? 'Pending dispute already under review.' : 'Report wrong placement rank or squad kills before standings lock.' }}
              </div>
            </div>
          </button>
        </div>

        <!-- Claimed Rank & Kills -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-300 mb-1">
              Claimed Placement Rank <span class="text-slate-500 font-normal">(optional)</span>
            </label>
            <input
              v-model="claimedRank"
              type="number"
              min="1"
              max="100"
              placeholder="e.g. 2"
              class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 focus:border-cyan-500/60 focus:outline-none text-white"
            />
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-300 mb-1">
              Claimed Squad Kills <span class="text-slate-500 font-normal">(optional)</span>
            </label>
            <input
              v-model="claimedKills"
              type="number"
              min="0"
              max="200"
              placeholder="e.g. 11"
              class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 focus:border-cyan-500/60 focus:outline-none text-white"
            />
          </div>
        </div>

        <!-- Reason / Notes -->
        <div>
          <label class="block text-[11px] font-bold text-slate-300 mb-1">
            {{ submissionType === 'dispute' ? 'Dispute Details (Required)' : 'Notes for Organizer (Optional)' }}
          </label>
          <textarea
            v-model="reason"
            rows="2"
            maxlength="1000"
            :required="submissionType === 'dispute'"
            :placeholder="submissionType === 'dispute'
              ? 'Explain which placement, team kills, or player kills are wrong in the recorded scoreboard...'
              : 'Optional note (e.g., Screenshot 1 shows squad total, Screenshot 2 shows player kills)...'"
            class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 focus:border-cyan-500/60 focus:outline-none text-white placeholder-slate-500 resize-none"
          ></textarea>
        </div>

        <!-- Screenshot Upload Dropzone -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="text-[11px] font-bold text-slate-300">
              Scoreboard Screenshots ({{ files.length }}/{{ maxImages }})
            </label>
            <span class="text-[10px] text-slate-400">
              JPG, PNG, WEBP &middot; Max {{ maxImageKb }} KB per image
            </span>
          </div>

          <div
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleDrop"
            @click="files.length < maxImages && fileInput?.click()"
            :class="[
              'rounded-xl border-2 border-dashed p-5 text-center transition',
              files.length >= maxImages
                ? 'border-slate-800 bg-slate-950/30 opacity-60 cursor-not-allowed'
                : isDragging
                  ? 'border-cyan-400 bg-cyan-500/10 cursor-pointer'
                  : 'border-slate-800 bg-slate-950/60 hover:border-slate-600 cursor-pointer',
            ]"
          >
            <input
              ref="fileInput"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              multiple
              class="hidden"
              @change="handleFileSelect"
            />
            <i class="bi bi-images text-2xl text-cyan-400 block mb-1.5"></i>
            <p class="text-xs font-bold text-white">
              {{ files.length >= maxImages ? `Limit reached (${maxImages} images selected)` : 'Drop match screenshots here or click to browse' }}
            </p>
            <p class="text-[10px] text-slate-400 mt-0.5">
              Up to {{ maxImages }} images, strictly under {{ maxImageKb }} KB each.
            </p>
          </div>

          <!-- Previews -->
          <div v-if="files.length > 0" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-3">
            <div
              v-for="(item, idx) in files"
              :key="item.id"
              class="relative group rounded-xl border border-slate-800 bg-slate-950 overflow-hidden"
            >
              <img :src="item.preview" :alt="item.file.name" class="w-full h-24 object-cover" />
              <button
                type="button"
                @click.stop="removeFile(idx)"
                class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-950/90 hover:bg-red-600 text-white text-[11px] flex items-center justify-center cursor-pointer transition"
                title="Remove image"
              >
                <i class="bi bi-x"></i>
              </button>
              <div class="px-2 py-1 text-[10px] text-slate-300 truncate bg-slate-900/90 border-t border-slate-800">
                {{ Math.ceil(item.file.size / 1024) }} KB
              </div>
            </div>
          </div>
        </div>

        <!-- Validation / API Errors -->
        <div v-if="errorMessage" class="p-3 rounded-xl bg-red-950/40 border border-red-500/35 text-red-300 text-xs flex items-start gap-2">
          <i class="bi bi-exclamation-triangle-fill text-red-400 shrink-0 mt-0.5"></i>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Footer -->
        <div class="pt-2 border-t border-slate-800 flex items-center justify-end gap-2.5">
          <button
            type="button"
            @click="emit('close')"
            class="px-4 py-2 rounded-xl border border-slate-700 bg-slate-900 hover:bg-slate-800 text-slate-300 font-bold cursor-pointer"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="isSubmitting || files.length === 0"
            :class="[
              'px-5 py-2 rounded-xl font-bold inline-flex items-center gap-2 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
              submissionType === 'dispute'
                ? 'bg-amber-500 hover:bg-amber-400 text-slate-950'
                : 'bg-cyan-500 hover:bg-cyan-400 text-slate-950',
            ]"
          >
            <i v-if="isSubmitting" class="bi bi-arrow-repeat animate-spin"></i>
            <i v-else class="bi" :class="submissionType === 'dispute' ? 'bi-flag-fill' : 'bi-cloud-upload-fill'"></i>
            <span>{{ isSubmitting ? 'Uploading...' : (submissionType === 'dispute' ? 'Submit Score Dispute' : 'Upload Match Proof') }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
  match: { type: Object, default: null },
});

const emit = defineEmits(['close', 'submitted']);

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const maxImages = computed(() => props.match?.proofSubmission?.maxImages ?? 4);
const maxImageKb = computed(() => props.match?.proofSubmission?.maxImageKb ?? 500);
const maxSizeBytes = computed(() => maxImageKb.value * 1024);
const hasPendingDispute = computed(() => Boolean(props.match?.proofSubmission?.hasPendingDispute));

const fileInput = ref(null);
const files = ref([]);
const isDragging = ref(false);
const isSubmitting = ref(false);
const errorMessage = ref('');
const submissionType = ref('proof');
const claimedRank = ref('');
const claimedKills = ref('');
const reason = ref('');

watch(
  () => props.match,
  (nextMatch) => {
    clearFiles();
    errorMessage.value = '';
    reason.value = '';
    submissionType.value = 'proof';
    claimedRank.value = nextMatch?.scorecard?.placement ?? '';
    claimedKills.value = nextMatch?.scorecard?.kills ?? '';
  },
  { immediate: true },
);

function clearFiles() {
  files.value.forEach((f) => URL.revokeObjectURL(f.preview));
  files.value = [];
}

onBeforeUnmount(() => {
  clearFiles();
});

function handleFileSelect(event) {
  addFiles(Array.from(event.target.files || []));
  if (event.target) {
    event.target.value = '';
  }
}

function handleDrop(event) {
  isDragging.value = false;
  addFiles(Array.from(event.dataTransfer?.files || []));
}

function addFiles(incoming) {
  errorMessage.value = '';

  for (const file of incoming) {
    if (files.value.length >= maxImages.value) {
      errorMessage.value = `Maximum ${maxImages.value} screenshots allowed per submission.`;
      break;
    }

    if (!ALLOWED_TYPES.includes(file.type)) {
      errorMessage.value = `${file.name}: Only JPG, PNG, or WEBP images are supported.`;
      continue;
    }

    if (file.size > maxSizeBytes.value) {
      const sizeKb = Math.ceil(file.size / 1024);
      errorMessage.value = `${file.name} is ${sizeKb} KB — maximum allowed size is ${maxImageKb.value} KB per image.`;
      continue;
    }

    files.value.push({
      id: `${file.name}-${file.size}-${Math.random().toString(36).slice(2)}`,
      file,
      preview: URL.createObjectURL(file),
    });
  }
}

function removeFile(idx) {
  const removed = files.value.splice(idx, 1)[0];
  if (removed?.preview) {
    URL.revokeObjectURL(removed.preview);
  }
}

async function submit() {
  if (!props.match || files.value.length === 0 || isSubmitting.value) return;

  if (submissionType.value === 'dispute' && !reason.value.trim()) {
    errorMessage.value = 'Please explain what is incorrect about the score or kills.';
    return;
  }

  isSubmitting.value = true;
  errorMessage.value = '';

  const formData = new FormData();
  formData.append('match_id', String(props.match.id));
  formData.append('team_id', String(props.match.team?.id || ''));
  formData.append('type', submissionType.value);

  if (claimedRank.value !== '' && claimedRank.value !== null) {
    formData.append('claimed_rank', String(claimedRank.value));
  }
  if (claimedKills.value !== '' && claimedKills.value !== null) {
    formData.append('claimed_kills', String(claimedKills.value));
  }
  if (reason.value.trim()) {
    formData.append('reason', reason.value.trim());
  }

  files.value.forEach((item) => {
    formData.append('images[]', item.file);
  });

  try {
    const response = await axios.post('/player/matches/submissions', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    emit('submitted', response.data?.message || 'Submission saved.');
  } catch (err) {
    const errors = err.response?.data?.errors;
    if (errors) {
      const firstError = Object.values(errors).flat()[0];
      errorMessage.value = firstError || 'Validation failed. Check image count and 500 KB limit.';
    } else {
      errorMessage.value = err.response?.data?.message || 'Failed to upload match proof screenshots.';
    }
  } finally {
    isSubmitting.value = false;
  }
}
</script>

