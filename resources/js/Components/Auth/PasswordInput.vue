<template>
  <div class="relative">
    <input
      :id="id"
      :value="modelValue"
      :type="visible ? 'text' : 'password'"
      :required="required"
      :autocomplete="autocomplete"
      :placeholder="placeholder"
      @input="$emit('update:modelValue', $event.target.value)"
      class="w-full rounded-xl border border-line bg-elevated pl-3.5 pr-11 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
    />
    <button
      type="button"
      @click="visible = !visible"
      :aria-label="visible ? 'Hide password' : 'Show password'"
      :aria-pressed="visible ? 'true' : 'false'"
      class="absolute inset-y-0 right-0 flex items-center justify-center px-3.5 text-zinc-400 hover:text-white transition-colors cursor-pointer"
    >
      <i :class="['bi text-base leading-none', visible ? 'bi-eye-slash' : 'bi-eye']"></i>
    </button>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  id: {
    type: String,
    required: true,
  },
  placeholder: {
    type: String,
    default: '••••••••',
  },
  autocomplete: {
    type: String,
    default: 'current-password',
  },
  required: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['update:modelValue']);

const visible = ref(false);
</script>

