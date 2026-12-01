<template>
  <div v-if="renderedHtml" class="space-y-4 min-w-0">
    <!-- Optional Quick-Jump Section Pills for Long Structured Documents -->
    <div
      v-if="showToc && headings.length >= 2"
      class="p-3 sm:p-3.5 rounded-xl bg-canvas border border-line space-y-2 min-w-0"
    >
      <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500 flex items-center gap-1.5">
        <i class="bi bi-list-nested text-accent"></i>
        <span>Quick Sections</span>
      </p>
      <div class="flex flex-wrap gap-1.5 min-w-0">
        <button
          v-for="item in headings"
          :key="item.id"
          type="button"
          @click="scrollToSection(item.id)"
          class="px-2.5 py-1 rounded-lg bg-surface hover:bg-elevated border border-line hover:border-accent/60 text-[11px] font-medium text-zinc-300 hover:text-zinc-100 transition-colors cursor-pointer text-left max-w-full break-words [overflow-wrap:anywhere]"
        >
          {{ item.text }}
        </button>
      </div>
    </div>

    <div
      :class="['tournax-prose min-w-0', compact ? 'tournax-prose-compact' : '']"
      v-html="renderedHtml"
    ></div>
  </div>
  <p v-else-if="emptyText" class="text-xs text-zinc-500 italic">
    {{ emptyText }}
  </p>
</template>

<script setup>
import { computed, useId } from 'vue';
import { extractHeadings, toSafeHtml } from '../../Utils/richText';

const props = defineProps({
  content: {
    type: String,
    default: '',
  },
  compact: {
    type: Boolean,
    default: false,
  },
  showToc: {
    type: Boolean,
    default: false,
  },
  emptyText: {
    type: String,
    default: '',
  },
});

const instanceId = useId();
const renderedHtml = computed(() =>
  toSafeHtml(props.content, {
    withHeadingIds: props.showToc,
    headingPrefix: `rt-${instanceId}`,
  }),
);

const headings = computed(() =>
  props.showToc ? extractHeadings(renderedHtml.value) : [],
);

const scrollToSection = (id) => {
  if (typeof document === 'undefined') return;
  const el = document.getElementById(id);
  el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
</script>
