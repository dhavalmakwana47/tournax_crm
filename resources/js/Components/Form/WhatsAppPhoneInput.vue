<template>
  <div class="min-w-0">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
      <label
        :for="inputId"
        :class="labelClass"
      >
        <i :class="['bi bi-whatsapp mr-1', isPortal ? 'text-emerald-500' : 'text-emerald-400']"></i>
        <span>{{ label }}</span>
      </label>
      <span :class="hintClass">Default +91 · Change country code anytime</span>
    </div>

    <div
      :class="[
        'flex items-stretch rounded-xl overflow-hidden transition-all focus-within:ring-2',
        wrapperClass,
        error
          ? 'border border-rose-500/70 focus-within:ring-rose-500/30 focus-within:border-rose-500'
          : 'focus-within:ring-emerald-500/40 focus-within:border-emerald-500',
      ]"
    >
      <select
        v-model="selectedCode"
        :aria-label="`${label} country code`"
        :class="selectClass"
        @change="emitValue"
      >
        <option
          v-for="country in countryCodes"
          :key="country.code"
          :value="country.code"
        >
          {{ country.flag }} {{ country.code }}
        </option>
      </select>

      <input
        :id="inputId"
        v-model="localNumber"
        type="tel"
        inputmode="numeric"
        maxlength="15"
        :placeholder="placeholder"
        :class="inputClass"
        @input="onNumberInput"
      />
    </div>

    <p
      v-if="showNotice"
      :class="['mt-1.5 flex items-start gap-1.5 text-[11px] font-medium', isPortal ? 'text-rose-500' : 'text-red-400']"
    >
      <i class="bi bi-info-circle-fill mt-0.5 shrink-0"></i>
      <span>{{ noticeText }}</span>
    </p>

    <p
      v-if="error"
      :class="['text-[11px] mt-1', isPortal ? 'text-rose-500' : 'text-red-400']"
    >
      {{ error }}
    </p>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  inputId: { type: String, default: 'whatsapp_number' },
  label: { type: String, default: 'WhatsApp Number (Optional)' },
  placeholder: { type: String, default: '9876543210' },
  error: { type: String, default: '' },
  variant: { type: String, default: 'dark' }, // 'dark' | 'portal'
  showNotice: { type: Boolean, default: true },
  noticeText: {
    type: String,
    default: 'After registration, players get a 1-tap button to send their team details and reference code to this WhatsApp number.',
  },
});

const emit = defineEmits(['update:modelValue', 'change']);

const countryCodes = [
  { code: '+91', flag: 'IN' },
  { code: '+1', flag: 'US' },
  { code: '+44', flag: 'UK' },
  { code: '+971', flag: 'AE' },
  { code: '+966', flag: 'SA' },
  { code: '+92', flag: 'PK' },
  { code: '+880', flag: 'BD' },
  { code: '+977', flag: 'NP' },
  { code: '+94', flag: 'LK' },
  { code: '+60', flag: 'MY' },
  { code: '+62', flag: 'ID' },
  { code: '+63', flag: 'PH' },
  { code: '+65', flag: 'SG' },
  { code: '+66', flag: 'TH' },
  { code: '+81', flag: 'JP' },
  { code: '+82', flag: 'KR' },
  { code: '+61', flag: 'AU' },
  { code: '+49', flag: 'DE' },
];

// Match longest prefix first so +971 doesn't match +91/+9
const sortedCodes = [...countryCodes].sort((a, b) => b.code.length - a.code.length);

const selectedCode = ref('+91');
const localNumber = ref('');

function parseIncoming(raw) {
  const cleaned = String(raw ?? '').replace(/[\s\-()]+/g, '');
  if (!cleaned) {
    return { code: selectedCode.value || '+91', number: '' };
  }

  const withPlus = cleaned.startsWith('+') ? cleaned : `+${cleaned}`;
  for (const entry of sortedCodes) {
    if (withPlus.startsWith(entry.code)) {
      const rest = withPlus.slice(entry.code.length).replace(/\D+/g, '');
      return { code: entry.code, number: rest };
    }
  }

  return { code: '+91', number: cleaned.replace(/\D+/g, '') };
}

watch(
  () => props.modelValue,
  (next) => {
    const currentCombined = localNumber.value ? `${selectedCode.value}${localNumber.value}` : '';
    const nextCleaned = String(next ?? '').replace(/[\s\-()]+/g, '');
    if (nextCleaned === currentCombined) return;
    const parsed = parseIncoming(next);
    selectedCode.value = parsed.code;
    localNumber.value = parsed.number;
  },
  { immediate: true },
);

function onNumberInput(event) {
  const digits = String(event?.target?.value ?? '').replace(/\D+/g, '').slice(0, 15);
  localNumber.value = digits;
  emitValue();
}

function emitValue() {
  const digits = localNumber.value.replace(/\D+/g, '');
  const combined = digits ? `${selectedCode.value}${digits}` : '';
  emit('update:modelValue', combined);
  emit('change', combined);
}

const isPortal = computed(() => props.variant === 'portal');

const labelClass = computed(() => (
  isPortal.value
    ? 'block text-[11px] font-bold tx-subtle uppercase tracking-wider'
    : 'block text-xs font-semibold text-zinc-400 uppercase tracking-wider'
));

const hintClass = computed(() => (
  isPortal.value ? 'text-[10px] tx-subtle' : 'text-[11px] text-zinc-500'
));

const wrapperClass = computed(() => (
  isPortal.value
    ? 'tx-well h-10'
    : 'bg-canvas border border-line h-11'
));

const selectClass = computed(() => (
  isPortal.value
    ? 'shrink-0 bg-transparent border-r tx-divider px-2.5 text-xs font-mono font-bold tx-ink focus:outline-none cursor-pointer'
    : 'shrink-0 bg-surface border-r border-line px-2.5 text-xs font-mono font-bold text-zinc-100 focus:outline-none cursor-pointer'
));

const inputClass = computed(() => (
  isPortal.value
    ? 'flex-1 min-w-0 bg-transparent px-3 text-sm font-mono tx-ink placeholder:text-[var(--tx-ink-subtle)] focus:outline-none'
    : 'flex-1 min-w-0 bg-transparent px-3.5 text-sm font-mono text-zinc-100 placeholder-zinc-500 focus:outline-none'
));
</script>

