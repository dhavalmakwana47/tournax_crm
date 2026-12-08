<template>
  <label
    :for="inputId"
    @dragenter.prevent="onDragEnter"
    @dragover.prevent="onDragOver"
    @dragleave.prevent="onDragLeave"
    @drop.prevent="onDrop"
    :class="[
      'flex flex-col items-center justify-center gap-1.5 p-5 rounded-xl border-2 border-dashed cursor-pointer transition-all text-center select-none',
      isDragging
        ? 'border-accent bg-accent/10 ring-2 ring-accent/25'
        : 'border-line hover:border-accent/60 bg-canvas',
    ]"
  >
    <i :class="['bi text-2xl transition-transform', isDragging ? 'bi-file-earmark-arrow-down text-accent scale-110' : 'bi-cloud-arrow-up text-accent']"></i>

    <span v-if="isDragging" class="text-accent font-bold">
      Drop your .xlsx or .csv file here
    </span>
    <span v-else-if="file" class="font-semibold text-emerald-300 break-all">
      {{ file.name }} ({{ formatFileSize(file.size) }})
    </span>
    <span v-else class="text-zinc-300 font-semibold">
      Drag &amp; drop or click to choose .xlsx / .csv file
    </span>

    <span class="text-[10px] text-zinc-500">Maximum file size: 5 MB</span>

    <input
      :id="inputId"
      ref="fileInputRef"
      type="file"
      accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
      class="sr-only"
      @change="onInputChange"
    />
  </label>
</template>

<script setup>
import { ref, watch } from 'vue';

const MAX_BYTES = 5 * 1024 * 1024;
const ALLOWED_EXTENSIONS = ['xlsx', 'csv'];

const props = defineProps({
  inputId: { type: String, required: true },
  file: { type: Object, default: null },
});

const emit = defineEmits(['update:file', 'validation-error']);

const fileInputRef = ref(null);
const isDragging = ref(false);
let dragDepth = 0;

watch(
  () => props.file,
  (val) => {
    if (!val && fileInputRef.value) {
      fileInputRef.value.value = '';
    }
    if (!val) {
      dragDepth = 0;
      isDragging.value = false;
    }
  },
);

const applySelectedFile = (candidate) => {
  if (!candidate) {
    emit('update:file', null);
    return;
  }

  const ext = (candidate.name.split('.').pop() || '').toLowerCase();
  if (!ALLOWED_EXTENSIONS.includes(ext)) {
    emit('validation-error', 'Only .xlsx or .csv spreadsheet files are supported.');
    return;
  }

  if (candidate.size > MAX_BYTES) {
    emit('validation-error', 'The spreadsheet file must not exceed 5 MB.');
    return;
  }

  emit('validation-error', '');
  emit('update:file', candidate);
};

const onInputChange = (event) => {
  const picked = event.target?.files?.[0] || null;
  applySelectedFile(picked);
};

const onDragEnter = () => {
  dragDepth += 1;
  isDragging.value = true;
};

const onDragOver = (event) => {
  if (event.dataTransfer) {
    event.dataTransfer.dropEffect = 'copy';
  }
  isDragging.value = true;
};

const onDragLeave = () => {
  dragDepth = Math.max(0, dragDepth - 1);
  if (dragDepth === 0) {
    isDragging.value = false;
  }
};

const onDrop = (event) => {
  dragDepth = 0;
  isDragging.value = false;
  const dropped = event.dataTransfer?.files?.[0] || null;
  applySelectedFile(dropped);
};

const formatFileSize = (bytes) => {
  if (!bytes) return '0 B';
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>

