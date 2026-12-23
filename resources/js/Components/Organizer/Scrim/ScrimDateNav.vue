<template>
  <div class="flex items-center justify-between sm:justify-start gap-2 flex-nowrap min-w-0 w-full sm:w-auto">
    <span class="hidden sm:inline text-xs tx-muted font-semibold shrink-0">{{ label }}</span>
    <div class="inline-flex items-center rounded-xl tx-well overflow-hidden min-w-0 flex-1 sm:flex-initial">
      <button
        type="button"
        class="h-8 px-2 tx-muted hover:tx-ink hover:bg-[var(--tx-elevated)] cursor-pointer border-r tx-divider transition-colors shrink-0"
        title="Previous day"
        @click="shift(-1)"
      >
        <i class="bi bi-chevron-left text-[11px]"></i>
      </button>
      <input
        :value="date"
        type="date"
        class="bg-transparent border-0 h-8 px-2 text-xs font-mono tx-ink focus:outline-none min-w-0 flex-1 sm:flex-initial sm:w-[8.75rem]"
        @change="emit('change', $event.target.value)"
      />
      <button
        type="button"
        class="h-8 px-2 tx-muted hover:tx-ink hover:bg-[var(--tx-elevated)] cursor-pointer border-l tx-divider transition-colors shrink-0"
        title="Next day"
        @click="shift(1)"
      >
        <i class="bi bi-chevron-right text-[11px]"></i>
      </button>
    </div>
    <button
      type="button"
      class="h-8 px-2.5 rounded-lg bg-blue-600/12 border border-blue-500/25 text-[11px] font-bold text-blue-500 hover:bg-blue-600/20 cursor-pointer shrink-0 transition-colors"
      @click="emit('change', today())"
    >
      Today
    </button>
  </div>
</template>

<script setup>
const props = defineProps({
  date: { type: String, default: '' },
  label: { type: String, default: 'Lobby date' },
});

const emit = defineEmits(['change']);

function today() {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function shift(days) {
  const base = props.date || today();
  const [y, m, d] = base.split('-').map(Number);
  const next = new Date(y, m - 1, d);
  next.setDate(next.getDate() + days);
  const yy = next.getFullYear();
  const mm = String(next.getMonth() + 1).padStart(2, '0');
  const dd = String(next.getDate()).padStart(2, '0');
  emit('change', `${yy}-${mm}-${dd}`);
}
</script>
