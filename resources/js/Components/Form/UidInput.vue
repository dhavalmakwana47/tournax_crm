<template>
  <input
    :id="id || undefined"
    :value="modelValue"
    type="text"
    inputmode="numeric"
    pattern="[0-9]*"
    :maxlength="maxLength"
    :required="required"
    :placeholder="placeholder"
    autocomplete="off"
    @keydown="onKeyDown"
    @input="onInput"
    @paste="onPaste"
    :class="inputClass"
  />
</template>

<script setup>
import { sanitizeNumericDigits } from '../../Utils/formValidation';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  id: {
    type: String,
    default: '',
  },
  maxLength: {
    type: Number,
    default: 18,
  },
  required: {
    type: Boolean,
    default: false,
  },
  placeholder: {
    type: String,
    default: 'e.g. 5123456789 (numbers only)',
  },
  inputClass: {
    type: String,
    default: 'w-full px-3 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-xs font-mono text-white placeholder-slate-500 focus:border-cyan-500/50 focus:outline-none',
  },
});

const emit = defineEmits(['update:modelValue']);

const ALLOWED_CONTROL_KEYS = new Set([
  'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
  'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End',
]);

function onKeyDown(event) {
  if (event.ctrlKey || event.metaKey || event.altKey || ALLOWED_CONTROL_KEYS.has(event.key)) {
    return;
  }
  if (!/^\d$/.test(event.key)) {
    event.preventDefault();
  }
}

function onInput(event) {
  const cleaned = sanitizeNumericDigits(event.target.value, props.maxLength);
  if (event.target.value !== cleaned) {
    event.target.value = cleaned;
  }
  emit('update:modelValue', cleaned);
}

function onPaste(event) {
  const text = event.clipboardData?.getData('text') ?? '';
  if (/\D/.test(text)) {
    event.preventDefault();
    const cleaned = sanitizeNumericDigits(text, props.maxLength);
    event.target.value = cleaned;
    emit('update:modelValue', cleaned);
  }
}
</script>

