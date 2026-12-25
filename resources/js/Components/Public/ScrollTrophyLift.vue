<template>
  <section
    ref="sectionRef"
    class="relative w-full border-t border-b border-line bg-canvas"
    style="overflow-x: clip;"
    aria-label="Championship trophy lift showcase"
  >
    <!-- Tall Sticky Scroll Track for Smooth Forward & Reverse Lifting -->
    <div class="relative h-[135vh] min-h-[760px] max-h-[1150px]">
      <div class="sticky top-16 h-[calc(100vh-4rem)] min-h-[500px] max-h-[740px] w-full overflow-hidden flex items-center justify-center bg-canvas">
        <!-- Real Esports Champions Lifting the Trophy (Scroll-Lifted & Lit) -->
        <div
          class="absolute inset-0 will-change-transform"
          :style="photoStyle"
        >
          <img
            :src="trophyPhoto"
            alt="Indian esports championship squad lifting a gold trophy on stage amidst falling confetti"
            draggable="false"
            class="w-full h-full object-cover object-[center_18%]"
          />
        </div>

        <!-- Sweeping Golden Stadium Spotlight Beams -->
        <div
          aria-hidden="true"
          class="pointer-events-none absolute inset-0 transition-opacity duration-75"
          :style="spotlightStyle"
        >
          <div
            class="absolute -top-24 left-[12%] w-[38%] h-[130%] origin-top"
            style="background: linear-gradient(180deg, rgba(245,212,135,0.32) 0%, rgba(212,168,83,0.08) 55%, transparent 100%); filter: blur(18px); transform: rotate(-18deg);"
          ></div>
          <div
            class="absolute -top-24 right-[12%] w-[38%] h-[130%] origin-top"
            style="background: linear-gradient(180deg, rgba(245,212,135,0.32) 0%, rgba(212,168,83,0.08) 55%, transparent 100%); filter: blur(18px); transform: rotate(18deg);"
          ></div>
        </div>

        <!-- Dark Obsidian Cinema Vignette -->
        <div
          aria-hidden="true"
          class="pointer-events-none absolute inset-0"
          style="background: linear-gradient(180deg, rgba(11,12,16,0.88) 0%, rgba(11,12,16,0.22) 38%, rgba(11,12,16,0.42) 68%, rgba(11,12,16,0.96) 100%);"
        ></div>

        <!-- Deterministic Scroll-Synced Golden Confetti & Sparks Canvas -->
        <canvas
          ref="canvasRef"
          aria-hidden="true"
          class="pointer-events-none absolute inset-0 w-full h-full"
        ></canvas>

        <!-- Foreground Typography & Notched Ticket Milestone HUD -->
        <div class="relative z-10 w-full max-w-7xl mx-auto h-full px-4 sm:px-6 py-8 sm:py-12 flex flex-col justify-between">
          <!-- Top Eyebrow & Scroll Badge -->
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-2">
              <span class="tx-eyebrow-bar">The Championship Moment</span>
              <div class="tx-gold-rule max-w-[180px]"></div>
            </div>
            <span class="tx-tag-cut px-3 py-1 bg-canvas/80 border border-gold/40 text-gold-light text-[11px] font-mono font-bold uppercase tracking-wider backdrop-blur-sm tabular-nums">
              {{ stageLabel }} · {{ progressPct }}%
            </span>
          </div>

          <!-- Bottom Rising Headline + 4-Stage Lift Meter -->
          <div class="space-y-5 max-w-3xl will-change-transform" :style="textStyle">
            <div class="space-y-2">
              <h2 class="font-display text-3xl sm:text-5xl lg:text-6xl font-bold text-white leading-[1.06] tracking-tight">
                From First Drop to
                <span class="tx-gold-text block sm:inline">Lifting the Trophy.</span>
              </h2>
              <p class="text-xs sm:text-base text-zinc-200/90 max-w-xl leading-relaxed">
                Every scrim, lobby point, and elimination builds toward one unforgettable moment on stage. Run the whole road to glory inside TournaX.
              </p>
            </div>

            <!-- Milestone Progress Track -->
            <div class="space-y-2.5 max-w-2xl">
              <div class="h-1.5 w-full bg-canvas/85 border border-gold/25 overflow-hidden">
                <div
                  class="h-full"
                  :style="{
                    width: `${progress * 100}%`,
                    background: 'linear-gradient(90deg, #b88a32, #d4a853, #f5d487)',
                  }"
                ></div>
              </div>
              <div class="grid grid-cols-4 gap-2 text-[10px] sm:text-xs font-mono uppercase tracking-wider">
                <span
                  v-for="(step, idx) in milestones"
                  :key="step"
                  :class="[
                    'transition-colors truncate',
                    progress >= idx * 0.30 ? 'text-gold-light font-bold' : 'text-zinc-400',
                  ]"
                >
                  0{{ idx + 1 }} {{ step }}
                </span>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
              <Link
                href="/portal/register?role=organizer"
                class="tx-gold-btn font-bold text-xs sm:text-sm px-6 py-3 inline-flex items-center gap-2 transition-all"
              >
                <i class="bi bi-trophy-fill"></i>
                <span>Host Your Championship</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
              <Link
                href="/tournaments"
                class="tx-btn-cut bg-canvas/80 hover:bg-elevated border border-gold/35 hover:border-gold/60 text-gold-light font-semibold text-xs sm:text-sm px-5 py-3 inline-flex items-center gap-2 backdrop-blur-sm transition-colors"
              >
                <span>Browse Live Events</span>
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const trophyPhoto = '/images/tournaments/champions-trophy-lift.jpg?v=2';

const sectionRef = ref(null);
const canvasRef = ref(null);
const progress = ref(0);

const milestones = ['Qualifiers', 'Semis', 'Finals', 'Champions'];

let rafId = null;
let targetProgress = 0;
let currentProgress = 0;
let reducedMotion = false;

const clamp = (v, min = 0, max = 1) => Math.max(min, Math.min(max, v));

const CONFETTI = Array.from({ length: 58 }, (_, i) => ({
  x: ((i * 53.7) % 100) / 100,
  startY: 0.72 + ((i * 19.3) % 35) / 100,
  rise: 0.55 + (i % 7) * 0.14,
  drift: ((i % 2 === 0 ? 1 : -1) * (0.04 + (i % 5) * 0.025)),
  w: 4 + (i % 4) * 2.4,
  h: 2 + (i % 3) * 1.4,
  spin: (i % 2 === 0 ? 1 : -1) * (2.5 + (i % 5) * 1.2),
  phase: (i * 1.7) % (Math.PI * 2),
  color: i % 5 === 0 ? '#f5f3ee' : i % 3 === 0 ? '#f5d487' : i % 2 === 0 ? '#d4a853' : '#b88a32',
}));

const progressPct = computed(() => Math.round(progress.value * 100));

const stageLabel = computed(() => {
  const p = progress.value;
  if (p < 0.25) return '01 Qualifiers';
  if (p < 0.55) return '02 Semi-Finals';
  if (p < 0.82) return '03 Grand Finals';
  return '★ Champions Crowned';
});

const photoStyle = computed(() => {
  const p = progress.value;
  const liftY = (1 - p) * 58;
  const scale = 1.14 - p * 0.14;
  const brightness = 0.42 + p * 0.62;
  return {
    transform: `translate3d(0, ${liftY.toFixed(1)}px, 0) scale(${scale.toFixed(3)})`,
    filter: `brightness(${brightness.toFixed(2)}) contrast(${(1 + p * 0.08).toFixed(2)})`,
  };
});

const spotlightStyle = computed(() => ({
  opacity: (0.2 + progress.value * 0.8).toFixed(2),
}));

const textStyle = computed(() => {
  const lift = (1 - Math.min(1, progress.value * 1.25)) * 28;
  return {
    transform: `translate3d(0, ${lift.toFixed(1)}px, 0)`,
    opacity: (0.65 + Math.min(1, progress.value * 1.35) * 0.35).toFixed(2),
  };
});

const renderConfetti = (p) => {
  const canvas = canvasRef.value;
  if (!canvas) return;
  const rect = canvas.getBoundingClientRect();
  const w = Math.max(1, Math.round(rect.width));
  const h = Math.max(1, Math.round(rect.height));
  const dpr = Math.min(window.devicePixelRatio || 1, 2);

  if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
  }

  const ctx = canvas.getContext('2d');
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  ctx.clearRect(0, 0, w, h);

  const burst = clamp((p - 0.18) / 0.82);
  if (burst <= 0.01) return;

  CONFETTI.forEach((c) => {
    const px = (c.x + Math.sin(burst * 3.5 + c.phase) * c.drift) * w;
    const py = (c.startY - burst * c.rise) * h;
    if (py < -20 || py > h + 20) return;

    const alpha = Math.min(1, burst * 2.4) * (0.45 + 0.55 * Math.sin(burst * 6 + c.phase));
    ctx.save();
    ctx.translate(px, py);
    ctx.rotate(c.phase + burst * c.spin * Math.PI);
    ctx.globalAlpha = Math.max(0.15, alpha);
    ctx.fillStyle = c.color;
    ctx.fillRect(-c.w / 2, -c.h / 2, c.w, c.h);
    ctx.restore();
  });

  if (p > 0.72) {
    const flare = clamp((p - 0.72) / 0.28);
    const tx = w * 0.47;
    const ty = h * 0.22;
    const r = 20 + flare * 95;
    const grad = ctx.createRadialGradient(tx, ty, 0, tx, ty, r);
    grad.addColorStop(0, `rgba(245, 212, 135, ${(0.45 * flare).toFixed(2)})`);
    grad.addColorStop(0.5, `rgba(212, 168, 83, ${(0.16 * flare).toFixed(2)})`);
    grad.addColorStop(1, 'transparent');
    ctx.fillStyle = grad;
    ctx.beginPath();
    ctx.arc(tx, ty, r, 0, Math.PI * 2);
    ctx.fill();
  }
};

const updateTargetProgress = () => {
  const el = sectionRef.value;
  if (!el) return;
  const rect = el.getBoundingClientRect();
  const totalScroll = Math.max(1, el.offsetHeight - window.innerHeight * 0.65);
  const traveled = window.innerHeight * 0.45 - rect.top;
  targetProgress = clamp(traveled / totalScroll);
};

const tick = () => {
  const easing = reducedMotion ? 1 : 0.14;
  const diff = targetProgress - currentProgress;
  if (Math.abs(diff) > 0.0005) {
    currentProgress += diff * easing;
    progress.value = currentProgress;
    renderConfetti(currentProgress);
  }
  rafId = requestAnimationFrame(tick);
};

const onResize = () => renderConfetti(currentProgress);

onMounted(() => {
  reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;
  updateTargetProgress();
  currentProgress = targetProgress;
  progress.value = currentProgress;
  renderConfetti(currentProgress);

  window.addEventListener('scroll', updateTargetProgress, { passive: true });
  window.addEventListener('resize', onResize, { passive: true });
  rafId = requestAnimationFrame(tick);
});

onBeforeUnmount(() => {
  window.removeEventListener('scroll', updateTargetProgress);
  window.removeEventListener('resize', onResize);
  if (rafId !== null) cancelAnimationFrame(rafId);
});
</script>
