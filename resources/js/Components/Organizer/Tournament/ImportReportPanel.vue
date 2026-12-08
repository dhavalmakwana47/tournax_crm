<template>
  <div
    v-if="report"
    :class="[
      'rounded-2xl border p-4 space-y-3.5 text-xs',
      hasFailures
        ? 'bg-red-950/20 border-red-500/30'
        : 'bg-emerald-950/15 border-emerald-500/30',
    ]"
  >
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span
          :class="[
            'w-7 h-7 rounded-lg flex items-center justify-center border',
            hasFailures
              ? 'bg-red-500/15 border-red-500/30 text-red-300'
              : 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300',
          ]"
        >
          <i :class="['bi', hasFailures ? 'bi-exclamation-octagon-fill' : 'bi-clipboard2-check-fill']"></i>
        </span>
        <div>
          <h4 class="font-bold text-white text-xs sm:text-sm">{{ report.title || 'Import Log Report' }}</h4>
          <p class="text-[11px] text-zinc-400">
            {{ hasFailures ? 'Import blocked due to validation issues. Review failed rows below.' : 'Import completed. Review processed counts and row log below.' }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-1.5">
        <button
          v-if="(report.logs || []).length > 0"
          type="button"
          @click="copyReport"
          class="px-2.5 py-1.5 rounded-lg bg-elevated hover:bg-line border border-line text-[11px] font-semibold text-zinc-200 cursor-pointer inline-flex items-center gap-1"
        >
          <i :class="['bi', copied ? 'bi-check2 text-emerald-400' : 'bi-clipboard']"></i>
          <span>{{ copied ? 'Copied' : 'Copy Log' }}</span>
        </button>

        <button
          v-if="dismissible"
          type="button"
          @click="emit('dismiss')"
          class="p-1.5 rounded-lg text-zinc-400 hover:text-white hover:bg-elevated cursor-pointer"
          aria-label="Dismiss report"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
    </div>

    <!-- Summary Counts -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
      <div class="p-2.5 rounded-xl bg-canvas border border-line">
        <div class="text-[10px] uppercase tracking-wider font-bold text-zinc-400">Processed</div>
        <div class="text-base sm:text-lg font-black text-white mt-0.5">{{ report.processed ?? 0 }}</div>
        <div class="text-[10px] text-zinc-500">Spreadsheet rows</div>
      </div>

      <div class="p-2.5 rounded-xl bg-canvas border border-emerald-500/25">
        <div class="text-[10px] uppercase tracking-wider font-bold text-emerald-400">Succeeded</div>
        <div class="text-base sm:text-lg font-black text-emerald-300 mt-0.5">{{ report.succeeded ?? 0 }}</div>
        <div class="text-[10px] text-zinc-400 truncate">{{ successSubtitle }}</div>
      </div>

      <div class="p-2.5 rounded-xl bg-canvas border border-amber-500/25">
        <div class="text-[10px] uppercase tracking-wider font-bold text-amber-400">Skipped</div>
        <div class="text-base sm:text-lg font-black text-amber-300 mt-0.5">{{ report.skipped ?? 0 }}</div>
        <div class="text-[10px] text-zinc-500">Existing unchanged</div>
      </div>

      <div class="p-2.5 rounded-xl bg-canvas border border-red-500/25">
        <div class="text-[10px] uppercase tracking-wider font-bold text-red-400">Failed</div>
        <div class="text-base sm:text-lg font-black text-red-300 mt-0.5">{{ report.failed ?? 0 }}</div>
        <div class="text-[10px] text-zinc-500">Invalid rows</div>
      </div>
    </div>

    <!-- Row Log List -->
    <div v-if="(report.logs || []).length > 0" class="bg-canvas border border-line rounded-xl overflow-hidden">
      <div class="px-3 py-2 bg-surface border-b border-line flex items-center justify-between text-[11px] font-bold text-zinc-300">
        <span>Detailed Log ({{ report.logs.length }} {{ report.logs.length === 1 ? 'entry' : 'entries' }})</span>
        <span v-if="report.truncated_logs > 0" class="text-[10px] text-zinc-500 font-normal">
          +{{ report.truncated_logs }} more omitted
        </span>
      </div>

      <div :class="['divide-y divide-line overflow-y-auto', compact ? 'max-h-40' : 'max-h-56']">
        <div
          v-for="(entry, idx) in report.logs"
          :key="idx"
          class="px-3 py-2 flex items-start gap-2 text-[11px]"
        >
          <span
            :class="[
              'px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider flex-shrink-0 mt-0.5 border',
              badgeClass(entry.status),
            ]"
          >
            {{ entry.status }}
          </span>
          <span class="font-mono text-[10px] text-zinc-400 flex-shrink-0 mt-0.5 min-w-[54px]">
            {{ entry.row }}
          </span>
          <div class="min-w-0 flex-1">
            <span class="font-bold text-zinc-200 mr-1.5">{{ entry.label }}</span>
            <span class="text-zinc-400">{{ entry.message }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  report: { type: Object, default: null },
  compact: { type: Boolean, default: false },
  dismissible: { type: Boolean, default: true },
});

const emit = defineEmits(['dismiss']);

const copied = ref(false);

const hasFailures = computed(() => Number(props.report?.failed || 0) > 0);

const successSubtitle = computed(() => {
  const details = props.report?.details || {};
  if (props.report?.scope === 'teams') {
    return `${details.teams_created ?? 0} squad(s) • ${details.players_created ?? 0} player(s)`;
  }
  if (props.report?.scope === 'seeding') {
    return `${details.assigned ?? 0} assigned • ${details.updated ?? 0} moved`;
  }
  if (props.report?.scope === 'match_results') {
    return `${details.teams_recorded ?? 0} squad(s) • ${details.players_recorded ?? 0} player(s)`;
  }
  return 'Imported records';
});

const badgeClass = (status) => {
  if (status === 'success') {
    return 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300';
  }
  if (status === 'skipped') {
    return 'bg-amber-500/15 border-amber-500/30 text-amber-300';
  }
  return 'bg-red-500/15 border-red-500/30 text-red-300';
};

const copyReport = async () => {
  if (!props.report) return;
  const header = `${props.report.title || 'Import Report'}\nProcessed: ${props.report.processed ?? 0} | Succeeded: ${props.report.succeeded ?? 0} | Skipped: ${props.report.skipped ?? 0} | Failed: ${props.report.failed ?? 0}`;
  const lines = (props.report.logs || []).map(
    (entry) => `[${String(entry.status || '').toUpperCase()}] ${entry.row} | ${entry.label} — ${entry.message}`,
  );
  const text = [header, ...lines].join('\n');

  try {
    await navigator.clipboard.writeText(text);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    // Fallback ignored if clipboard permissions deny
  }
};
</script>

