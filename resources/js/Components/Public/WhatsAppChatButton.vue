<template>
  <a
    v-if="href"
    :href="href"
    target="_blank"
    rel="noopener noreferrer"
    draggable="false"
    :title="ariaLabel"
    :aria-label="ariaLabel"
    :class="buttonClasses"
    @click.stop
  >
    <i class="bi bi-whatsapp text-sm shrink-0"></i>
    <span v-if="!iconOnly">{{ label }}</span>
  </a>
</template>

<script setup>
import { computed } from 'vue';
import { buildInquiryWhatsAppUrl } from '@/Utils/whatsapp';

const props = defineProps({
  whatsappNumber: { type: String, default: null },
  eventType: {
    type: String,
    default: 'tournament',
    validator: (v) => v === 'tournament' || v === 'scrim',
  },
  eventName: { type: String, default: '' },
  pagePath: { type: String, default: '' },
  label: { type: String, default: 'Chat via WhatsApp' },
  variant: {
    type: String,
    default: 'default',
    validator: (v) => ['default', 'hero', 'block', 'compact', 'pill', 'slider'].includes(v),
  },
  iconOnly: { type: Boolean, default: false },
});

const href = computed(() =>
  buildInquiryWhatsAppUrl({
    whatsappNumber: props.whatsappNumber,
    eventType: props.eventType,
    eventName: props.eventName,
    pagePath: props.pagePath,
  }),
);

const ariaLabel = computed(() =>
  props.eventName
    ? `Chat with organiser on WhatsApp about ${props.eventName}`
    : 'Chat with organiser on WhatsApp',
);

const baseClass =
  'inline-flex items-center justify-center gap-1.5 font-semibold bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/40 hover:border-emerald-400/60 text-emerald-300 transition-colors cursor-pointer whitespace-nowrap';

const buttonClasses = computed(() => {
  switch (props.variant) {
    case 'hero':
      return `${baseClass} w-full sm:w-auto px-4 sm:px-5 py-2 sm:py-3 rounded-xl text-xs sm:text-sm`;
    case 'slider':
      return `${baseClass} tx-btn-cut px-5 py-3 text-xs sm:text-sm backdrop-blur-sm`;
    case 'block':
      return `${baseClass} w-full px-3 py-2 rounded-xl text-xs`;
    case 'compact':
      return `${baseClass} px-3 py-2 rounded-xl text-xs min-h-[38px]`;
    case 'pill':
      return `${baseClass} px-3 py-1.5 rounded-xl text-[11px] sm:text-xs`;
    default:
      return `${baseClass} px-3.5 py-2 rounded-xl text-xs`;
  }
});
</script>

