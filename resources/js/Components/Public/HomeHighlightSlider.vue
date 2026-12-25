<template>
  <section
    v-if="slides.length > 0"
    ref="sliderRef"
    class="relative w-full overflow-hidden border-b border-line bg-surface select-none"
    :class="[
      slides.length > 1 ? (isDragging ? 'cursor-grabbing' : 'cursor-grab') : '',
    ]"
    style="touch-action: pan-y;"
    aria-label="Recent tournaments and scrims slider"
    tabindex="0"
    @keydown.left.prevent="prevSlide"
    @keydown.right.prevent="nextSlide"
    @mouseenter="isPaused = true"
    @mouseleave="onMouseLeave"
    @focusin="isPaused = true"
    @focusout="isPaused = false"
    @pointerdown="onPointerDown"
    @pointermove="onPointerMove"
    @pointerup="onPointerUp"
    @pointercancel="onPointerCancel"
    @dragstart.prevent
    @click.capture="onClickCapture"
  >
    <!-- Horizontal Sliding Track -->
    <div
      class="flex w-full"
      :class="isDragging ? 'transition-none' : 'transition-transform duration-500 ease-out'"
      :style="trackStyle"
    >
      <div
        v-for="(slide, idx) in slides"
        :key="slide.key"
        class="relative w-full shrink-0 overflow-hidden"
      >
        <!-- Full-Bleed Real Background Photo -->
        <img
          :src="slide.image"
          :alt="slide.title"
          draggable="false"
          class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none"
        />

        <!-- Tactical Dark Gradient Overlays -->
        <div class="absolute inset-0 bg-gradient-to-r from-canvas/95 via-canvas/75 to-canvas/30 pointer-events-none"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-canvas via-canvas/25 to-canvas/50 pointer-events-none"></div>

        <!-- Slide Content -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 md:px-16 lg:px-20 min-h-[420px] sm:min-h-[480px] lg:min-h-[540px] py-8 sm:py-10 lg:py-12 pb-20 sm:pb-20 flex flex-col justify-between gap-8">
          <!-- Top Row: Type / Status / Game Badges + Counter -->
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
              <span
                :class="[
                  'tx-tag-cut inline-flex items-center gap-1.5 text-[11px] font-mono font-bold uppercase tracking-wider px-3 py-1.5 border backdrop-blur-sm',
                  slide.type === 'scrim'
                    ? 'bg-canvas/85 border-zinc-400/45 text-zinc-100'
                    : 'bg-gold/15 border-gold/45 text-gold-light',
                ]"
              >
                <i :class="['bi', slide.type === 'scrim' ? 'bi-calendar2-week' : 'bi-trophy-fill']"></i>
                {{ slide.type === 'scrim' ? 'Recent Scrim' : 'Recent Tournament' }}
              </span>

              <span
                :class="[
                  'tx-tag-cut inline-flex items-center gap-1.5 text-[11px] font-mono font-bold uppercase tracking-wider px-3 py-1.5 border backdrop-blur-sm',
                  slide.statusTone,
                ]"
              >
                <span :class="['w-1.5 h-1.5', slide.statusDot]"></span>
                {{ slide.statusLabel }}
              </span>

              <span
                v-if="slide.gameName"
                class="tx-tag-cut text-[11px] font-mono font-semibold uppercase tracking-wider px-3 py-1.5 bg-canvas/80 border border-line text-zinc-200 backdrop-blur-sm"
              >
                {{ slide.gameName }}
              </span>
            </div>

            <span class="tx-tag-cut text-xs font-mono text-zinc-200 px-3 py-1 bg-canvas/75 border border-line backdrop-blur-sm tabular-nums shrink-0">
              {{ String(idx + 1).padStart(2, '0') }} / {{ String(slides.length).padStart(2, '0') }}
            </span>
          </div>

          <!-- Center Content -->
          <div class="space-y-5 max-w-3xl">
            <h2 class="font-display text-3xl sm:text-5xl lg:text-6xl font-bold text-white leading-[1.08] tracking-tight line-clamp-2">
              {{ slide.title }}
            </h2>

            <p v-if="slide.description" class="text-sm sm:text-base lg:text-lg text-zinc-200/90 leading-relaxed line-clamp-2 max-w-2xl">
              {{ slide.description }}
            </p>

            <div v-if="slide.organizerName" class="flex items-center gap-2.5 text-xs sm:text-sm text-zinc-300">
              <img
                v-if="slide.organizerLogo"
                :src="slide.organizerLogo"
                :alt="slide.organizerName"
                draggable="false"
                class="w-6 h-6 rounded-md object-cover border border-line bg-elevated shrink-0 pointer-events-none"
              />
              <i v-else class="bi bi-shield-check text-gold"></i>
              <span class="truncate">Hosted by <strong class="text-white font-semibold">{{ slide.organizerName }}</strong></span>
            </div>

            <!-- Meta Pills -->
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
              <span
                v-for="item in slide.meta"
                :key="item.label"
                class="tx-tag-cut inline-flex items-center gap-1.5 px-3 py-1.5 bg-canvas/75 border border-line/90 text-zinc-200 backdrop-blur-sm"
              >
                <i :class="['bi text-gold text-xs', item.icon]"></i>
                <span class="text-zinc-400">{{ item.label }}:</span>
                <span class="font-semibold text-white">{{ item.value }}</span>
              </span>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-3 pt-1">
              <Link
                :href="slide.detailUrl"
                draggable="false"
                class="tx-gold-btn font-bold text-xs sm:text-sm px-6 py-3 rounded-xl transition-all inline-flex items-center gap-2"
              >
                <span>{{ slide.type === 'scrim' ? 'View Scrim' : 'View Tournament' }}</span>
                <i class="bi bi-arrow-right"></i>
              </Link>

              <Link
                v-if="slide.registerUrl"
                :href="slide.registerUrl"
                draggable="false"
                class="tx-btn-cut bg-elevated/90 hover:bg-line border border-gold/35 hover:border-gold/60 text-gold-light font-semibold text-xs sm:text-sm px-6 py-3 transition-colors inline-flex items-center gap-2 backdrop-blur-sm"
              >
                <i :class="['bi', slide.type === 'scrim' ? 'bi-calendar-plus' : 'bi-person-plus']"></i>
                <span>{{ slide.type === 'scrim' ? 'Book Lobby' : 'Register Squad' }}</span>
              </Link>

              <WhatsAppChatButton
                v-if="slide.whatsappNumber"
                :whatsapp-number="slide.whatsappNumber"
                :event-type="slide.type"
                :event-name="slide.title"
                :page-path="slide.detailUrl"
                variant="slider"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Desktop Side Prev / Next Arrows -->
    <button
      v-if="slides.length > 1"
      type="button"
      @click="prevSlide"
      aria-label="Previous slide"
      class="hidden md:flex absolute left-4 lg:left-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-canvas/70 hover:bg-canvas/95 border border-line hover:border-zinc-500 text-zinc-100 items-center justify-center transition-colors cursor-pointer backdrop-blur-sm"
    >
      <i class="bi bi-chevron-left text-base"></i>
    </button>
    <button
      v-if="slides.length > 1"
      type="button"
      @click="nextSlide"
      aria-label="Next slide"
      class="hidden md:flex absolute right-4 lg:right-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-canvas/70 hover:bg-canvas/95 border border-line hover:border-zinc-500 text-zinc-100 items-center justify-center transition-colors cursor-pointer backdrop-blur-sm"
    >
      <i class="bi bi-chevron-right text-base"></i>
    </button>

    <!-- Fixed Bottom Control Bar -->
    <div class="absolute bottom-0 inset-x-0 z-20 pointer-events-none">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-16 lg:px-20 py-5 flex flex-wrap items-center justify-between gap-4">
        <div v-if="slides.length > 1" class="flex items-center gap-2 pointer-events-auto">
          <button
            type="button"
            @click="prevSlide"
            aria-label="Previous slide"
            class="md:hidden w-8 h-8 rounded-lg bg-canvas/80 hover:bg-elevated border border-line text-zinc-200 flex items-center justify-center transition-colors cursor-pointer backdrop-blur-sm"
          >
            <i class="bi bi-chevron-left text-xs"></i>
          </button>

          <div class="flex items-center gap-2">
            <button
              v-for="(slide, idx) in slides"
              :key="`dot-${slide.key}`"
              type="button"
              @click="goToSlide(idx)"
              :aria-label="`Go to slide ${idx + 1}: ${slide.title}`"
              :title="`${slide.type === 'scrim' ? 'Scrim' : 'Tournament'}: ${slide.title}`"
              :class="[
                'h-1.5 transition-all cursor-pointer',
                idx === activeIndex
                  ? 'w-8 bg-gold'
                  : 'w-2.5 bg-zinc-400/45 hover:bg-zinc-200',
              ]"
            ></button>
          </div>

          <button
            type="button"
            @click="nextSlide"
            aria-label="Next slide"
            class="md:hidden w-8 h-8 rounded-lg bg-canvas/80 hover:bg-elevated border border-line text-zinc-200 flex items-center justify-center transition-colors cursor-pointer backdrop-blur-sm"
          >
            <i class="bi bi-chevron-right text-xs"></i>
          </button>
        </div>

        <div class="flex items-center gap-3 text-xs pointer-events-auto">
          <span class="hidden sm:inline text-zinc-400">
            {{ tournamentCount }} {{ tournamentCount === 1 ? 'Tournament' : 'Tournaments' }}
            <template v-if="scrimCount > 0">
              &middot; {{ scrimCount }} {{ scrimCount === 1 ? 'Scrim' : 'Scrims' }}
            </template>
          </span>
          <span class="hidden sm:inline text-zinc-600">|</span>
          <Link href="/tournaments" class="text-zinc-200 hover:text-white font-semibold transition-colors">
            All Tournaments
          </Link>
          <span class="text-zinc-600">&middot;</span>
          <Link href="/tournaments?type=scrims" class="text-zinc-200 hover:text-white font-semibold transition-colors">
            All Scrims
          </Link>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import WhatsAppChatButton from '@/Components/Public/WhatsAppChatButton.vue';

const props = defineProps({
  tournaments: {
    type: Array,
    default: () => [],
  },
  scrims: {
    type: Array,
    default: () => [],
  },
});

const REAL_ARENA_PHOTOS = [
  '/images/tournaments/bgmi-live-arena.jpg?v=2',
  '/images/tournaments/freefire-live-stage.jpg?v=2',
  '/images/tournaments/esports-curved-finals.jpg?v=2',
];

const AUTOPLAY_MS = 5500;
const MIN_DRAG_TO_SUPPRESS_CLICK = 8;
const SWIPE_THRESHOLD_PX = 50;

const sliderRef = ref(null);
const activeIndex = ref(0);
const isPaused = ref(false);
const isDragging = ref(false);
const dragOffset = ref(0);

let autoplayTimer = null;
let activePointerId = null;
let startX = 0;
let startY = 0;
let hasDragged = false;
let suppressNextClick = false;
let axisLocked = null;

const stripHtml = (value) => {
  if (!value) return '';
  return String(value)
    .replace(/<[^>]*>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
};

const formatDateShort = (iso) => {
  if (!iso) return 'TBA';
  const parsed = new Date(iso);
  if (Number.isNaN(parsed.getTime())) return 'TBA';
  return parsed.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
};

const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return String(mode)
    .replace(/[_-]+/g, ' ')
    .replace(/\b\w/g, (ch) => ch.toUpperCase());
};

const tournamentStatusMeta = (status) => {
  switch (String(status || '').toLowerCase()) {
    case 'live':
      return {
        label: 'Live Now',
        tone: 'bg-canvas/85 border-gold/40 text-zinc-100',
        dot: 'bg-emerald-400 animate-pulse',
      };
    case 'completed':
      return {
        label: 'Completed',
        tone: 'bg-canvas/85 border-zinc-600/60 text-zinc-300',
        dot: 'bg-zinc-400',
      };
    default:
      return {
        label: 'Published',
        tone: 'bg-canvas/85 border-gold/35 text-gold-light',
        dot: 'bg-gold',
      };
  }
};

const resolvePhoto = (index) => REAL_ARENA_PHOTOS[Math.abs(index) % REAL_ARENA_PHOTOS.length];

const slides = computed(() => {
  const mappedTournaments = props.tournaments.slice(0, 5).map((t, idx) => {
    const status = tournamentStatusMeta(t.status);
    const canRegister = t.status !== 'completed' && (t.registration?.is_open ?? t.settings?.registration_form_enabled ?? false);
    const org = t.organizer?.organization;

    return {
      key: `tournament-${t.id}`,
      type: 'tournament',
      title: t.name,
      description: stripHtml(t.description),
      gameName: t.game?.name || '',
      organizerName: org?.name || t.organizer?.name || '',
      organizerLogo: org?.logo_url || '',
      statusLabel: status.label,
      statusTone: status.tone,
      statusDot: status.dot,
      image: resolvePhoto(idx),
      detailUrl: `/tournaments/${t.slug}`,
      registerUrl: canRegister ? `/tournaments/${t.slug}/register` : null,
      whatsappNumber: t.whatsapp_number || null,
      meta: [
        { icon: 'bi-people-fill', label: 'Teams', value: `${t.registered_teams_count ?? 0}/${t.max_teams ?? '—'}` },
        { icon: 'bi-calendar-event', label: 'Starts', value: formatDateShort(t.start_date) },
        { icon: 'bi-controller', label: 'Mode', value: formatMode(t.mode) },
      ],
    };
  });

  const mappedScrims = props.scrims.slice(0, 2).map((s, idx) => {
    const org = s.organizer?.organization;
    const openCount = Number(s.open_sessions_count ?? 0);

    return {
      key: `scrim-${s.id}`,
      type: 'scrim',
      title: s.name,
      description: stripHtml(s.description),
      gameName: s.game?.name || '',
      organizerName: org?.name || s.organizer?.name || '',
      organizerLogo: org?.logo_url || '',
      statusLabel: openCount > 0 ? `${openCount} Open ${openCount === 1 ? 'Lobby' : 'Lobbies'}` : 'Active Series',
      statusTone: 'bg-canvas/85 border-gold/35 text-gold-light',
      statusDot: 'bg-emerald-400 animate-pulse',
      image: resolvePhoto(mappedTournaments.length + idx),
      detailUrl: s.detail_url || `/scrims/${s.slug}`,
      registerUrl: s.register_url || `/scrims/${s.slug}/register`,
      whatsappNumber: s.whatsapp_number || null,
      meta: [
        { icon: 'bi-grid-fill', label: 'Teams/Lobby', value: s.max_teams_per_slot ?? '—' },
        { icon: 'bi-layers-fill', label: 'Matches', value: s.matches_per_session ?? '—' },
        { icon: 'bi-controller', label: 'Mode', value: formatMode(s.mode) },
      ],
    };
  });

  return [...mappedTournaments, ...mappedScrims];
});

const tournamentCount = computed(() => slides.value.filter((s) => s.type === 'tournament').length);
const scrimCount = computed(() => slides.value.filter((s) => s.type === 'scrim').length);

const trackStyle = computed(() => ({
  transform: `translate3d(calc(-${activeIndex.value * 100}% + ${dragOffset.value}px), 0, 0)`,
}));

const stopAutoplay = () => {
  if (autoplayTimer) {
    clearInterval(autoplayTimer);
    autoplayTimer = null;
  }
};

const startAutoplay = () => {
  stopAutoplay();
  if (slides.value.length <= 1) return;
  autoplayTimer = setInterval(() => {
    if (!isPaused.value && !isDragging.value) {
      activeIndex.value = (activeIndex.value + 1) % slides.value.length;
    }
  }, AUTOPLAY_MS);
};

const goToSlide = (idx) => {
  if (slides.value.length === 0) return;
  activeIndex.value = (idx + slides.value.length) % slides.value.length;
  startAutoplay();
};

const nextSlide = () => goToSlide(activeIndex.value + 1);
const prevSlide = () => goToSlide(activeIndex.value - 1);

const isInteractiveTarget = (target) => Boolean(target?.closest?.('a, button'));

const onPointerDown = (e) => {
  if (slides.value.length <= 1) return;
  if (e.pointerType === 'mouse' && e.button !== 0) return;
  if (isInteractiveTarget(e.target)) return;

  activePointerId = e.pointerId;
  startX = e.clientX;
  startY = e.clientY;
  dragOffset.value = 0;
  hasDragged = false;
  axisLocked = null;
  isDragging.value = true;
  isPaused.value = true;

  try {
    sliderRef.value?.setPointerCapture?.(e.pointerId);
  } catch {
    // Ignore if browser rejects pointer capture
  }
};

const onPointerMove = (e) => {
  if (!isDragging.value || e.pointerId !== activePointerId) return;

  const dx = e.clientX - startX;
  const dy = e.clientY - startY;

  if (axisLocked === null) {
    if (Math.abs(dx) < 5 && Math.abs(dy) < 5) return;
    axisLocked = Math.abs(dx) >= Math.abs(dy) ? 'x' : 'y';
  }

  if (axisLocked === 'y') {
    finishDrag(0, false);
    return;
  }

  if (Math.abs(dx) > MIN_DRAG_TO_SUPPRESS_CLICK) {
    hasDragged = true;
  }

  // Subtle resistance when pulling past first or last slide
  const atStart = activeIndex.value === 0 && dx > 0;
  const atEnd = activeIndex.value === slides.value.length - 1 && dx < 0;
  dragOffset.value = atStart || atEnd ? dx * 0.35 : dx;
};

const finishDrag = (deltaX, shouldNavigate = true) => {
  const pointerId = activePointerId;
  activePointerId = null;
  isDragging.value = false;
  dragOffset.value = 0;
  axisLocked = null;

  if (pointerId !== null) {
    try {
      sliderRef.value?.releasePointerCapture?.(pointerId);
    } catch {
      // Ignore if already released
    }
  }

  if (hasDragged) {
    suppressNextClick = true;
    setTimeout(() => {
      suppressNextClick = false;
    }, 50);
  }

  const width = sliderRef.value?.clientWidth || 600;
  const threshold = Math.min(Math.max(width * 0.14, SWIPE_THRESHOLD_PX), 140);

  if (shouldNavigate && Math.abs(deltaX) >= threshold) {
    if (deltaX < 0) {
      goToSlide(activeIndex.value + 1);
    } else {
      goToSlide(activeIndex.value - 1);
    }
  } else {
    startAutoplay();
  }

  hasDragged = false;
};

const onPointerUp = (e) => {
  if (!isDragging.value || e.pointerId !== activePointerId) return;
  const dx = e.clientX - startX;
  const lockedHorizontal = axisLocked === 'x';
  finishDrag(dx, lockedHorizontal);
};

const onPointerCancel = (e) => {
  if (!isDragging.value || e.pointerId !== activePointerId) return;
  finishDrag(0, false);
};

const onMouseLeave = () => {
  if (isDragging.value) {
    finishDrag(dragOffset.value, axisLocked === 'x');
  }
  isPaused.value = false;
};

const onClickCapture = (e) => {
  if (suppressNextClick) {
    e.preventDefault();
    e.stopPropagation();
    suppressNextClick = false;
  }
};

watch(
  () => slides.value.length,
  (len) => {
    if (activeIndex.value >= len) activeIndex.value = 0;
    startAutoplay();
  },
);

onMounted(startAutoplay);
onBeforeUnmount(stopAutoplay);
</script>
