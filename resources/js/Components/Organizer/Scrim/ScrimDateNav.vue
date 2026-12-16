<template>
  <div class="flex flex-wrap items-center gap-2">
    <span class="text-xs text-zinc-400 font-semibold">{{ label }}</span>
    <div class="inline-flex items-center rounded-xl border border-line bg-canvas overflow-hidden">
      <button
        type="button"
        class="px-2.5 py-2 text-zinc-400 hover:text-white hover:bg-elevated cursor-pointer border-r border-line"
        title="Previous day"
        @click="shift(-1)"
      >
        <i class="bi bi-chevron-left text-sm"></i>
      </button>
      <input
        :value="date"
        type="date"
        class="bg-transparent border-0 px-2.5 py-2 text-xs text-zinc-100 focus:outline-none min-w-[9.5rem]"
        @change="emit('change', $event.target.value)"
      />
      <button
        type="button"
        class="px-2.5 py-2 text-zinc-400 hover:text-white hover:bg-elevated cursor-pointer border-l border-line"
        title="Next day"
        @click="shift(1)"
      >
        <i class="bi bi-chevron-right text-sm"></i>
      </button>
    </div>
    <button
      type="button"
      class="text-[10px] font-bold text-accent hover:underline cursor-pointer"
      @click="emit('change', today())"
    >
      Today
    </button>
  </div>
</template>

<script setup>
const props = defineProps({
  date: { type: String, default: '' },
  label: { type: String, default: 'Slot date' },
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
