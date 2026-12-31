<template>
  <div
    :class="[
      'w-full pointer-events-none select-none flex justify-center',
      preview ? 'px-2 py-3' : 'fixed inset-0 px-6',
      positionClass,
    ]"
  >
    <Transition name="tx-winter-elim">
      <div
        v-if="alert"
        :key="`winter-${alert.alertId}`"
        :class="['relative flex items-center justify-center', preview ? 'w-full max-w-[680px]' : 'w-full max-w-[790px]']"
      >
        <!-- Left Ice Shard Wing -->
        <div class="hidden sm:flex items-center gap-1.5 mr-3 shrink-0" aria-hidden="true">
          <span class="tx-wi-slashes"><i></i><i></i><i></i><i></i></span>
        </div>

        <!-- Frosted Glacial Elimination Plate -->
        <div class="tx-wi-card relative w-full overflow-hidden text-slate-100">
          <div class="tx-wi-rim"></div>
          <div class="tx-wi-frost pointer-events-none absolute inset-0"></div>
          <div class="tx-wi-sweep pointer-events-none absolute inset-y-0 w-40"></div>

          <!-- Drifting Snow Particles -->
          <div class="tx-wi-snow pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <span style="left:6%; animation-delay:0s; animation-duration:4.6s;"></span>
            <span style="left:19%; animation-delay:1.1s; animation-duration:5.5s;"></span>
            <span style="left:38%; animation-delay:0.4s; animation-duration:4.2s;"></span>
            <span style="left:58%; animation-delay:1.6s; animation-duration:5.8s;"></span>
            <span style="left:77%; animation-delay:0.8s; animation-duration:4.9s;"></span>
            <span style="left:92%; animation-delay:1.9s; animation-duration:5.2s;"></span>
          </div>

          <!-- Snowflake Watermark -->
          <svg class="pointer-events-none absolute -right-5 -top-5 h-28 w-28 text-sky-200/20" viewBox="0 0 64 64" fill="none">
            <path d="M32 4v56M4 32h56M12 12l40 40M52 12L12 52" stroke="currentColor" stroke-width="1.5" />
            <polygon points="32,20 42,26 42,38 32,44 22,38 22,26" stroke="currentColor" stroke-width="1.3" />
          </svg>

          <div :class="['relative z-10 flex items-center gap-3 sm:gap-5', preview ? 'px-4 py-3' : 'px-6 py-4']">
            <!-- Frosted Crystal Placement Hex -->
            <div class="tx-wi-hex-outer shrink-0 flex items-center justify-center">
              <div class="tx-wi-hex-inner flex flex-col items-center justify-center">
                <span class="text-[8px] font-black uppercase tracking-[0.2em] text-sky-200 leading-none">RANK</span>
                <span :class="['tx-teko font-bold leading-[0.85] tabular-nums text-white', preview ? 'text-[28px]' : 'text-[36px]']">
                  #{{ alert.rank }}
                </span>
              </div>
            </div>

            <!-- Team Identity & Glacial Stamp -->
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2 mb-0.5">
                <span class="tx-wi-skew bg-gradient-to-r from-white via-sky-200 to-cyan-300 px-2.5 py-[2px] shadow-[0_0_16px_rgba(125,211,252,0.75)]">
                  <span class="tx-wi-unskew text-[10px] font-black uppercase tracking-[0.22em] text-slate-950 inline-flex items-center gap-1.5">
                    <svg class="h-3 w-3 text-sky-700" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M12 2l2.1 5.2L19 5l-2.2 4.9L22 12l-5.2 2.1L19 19l-4.9-2.2L12 22l-2.1-5.2L5 19l2.2-4.9L2 12l5.2-2.1L5 5l4.9 2.2z" />
                    </svg>
                    ELIMINATED
                  </span>
                </span>

                <span class="text-[9px] font-extrabold uppercase tracking-[0.2em] text-sky-200/90 truncate">
                  {{ alert.scope_label || 'WINTER MATCH' }}
                </span>

                <span
                  v-if="alert.alive_squads !== undefined && alert.alive_squads !== null"
                  class="hidden sm:inline-flex items-center px-2 py-[1px] bg-slate-950/60 border border-sky-300/40 text-[9px] font-mono font-bold uppercase tracking-wider text-sky-200 tx-wi-cut-xs"
                >
                  {{ alert.alive_squads }} {{ Number(alert.alive_squads) === 1 ? 'SQUAD' : 'SQUADS' }} LEFT
                </span>
              </div>

              <div class="flex items-center gap-2.5 min-w-0">
                <img
                  v-if="alert.team_logo"
                  :src="alert.team_logo"
                  :alt="alert.team_short_name"
                  :class="['rounded-[4px] object-cover shrink-0 bg-slate-950/60 ring-1 ring-sky-200/50', preview ? 'h-8 w-8' : 'h-11 w-11']"
                />
                <span
                  v-else
                  :class="['inline-flex items-center justify-center bg-sky-300/20 border border-sky-200/50 font-mono font-black text-white shrink-0 tx-wi-cut-xs', preview ? 'h-8 min-w-[40px] px-1.5 text-[10px]' : 'h-10 min-w-[50px] px-2 text-xs']"
                >
                  {{ alert.team_short_name || shortTag(alert.team_name) }}
                </span>
                <h2 :class="['tx-teko font-bold uppercase tracking-wide text-white leading-[0.88] truncate drop-shadow-[0_2px_14px_rgba(125,211,252,0.45)]', preview ? 'text-[30px]' : 'text-[44px]']">
                  {{ alert.team_name }}
                </h2>
              </div>
            </div>

            <!-- Crystalline Stat Cluster -->
            <div :class="['shrink-0 flex items-center gap-2', preview ? 'hidden sm:flex' : 'flex']">
              <div class="tx-wi-tile px-2.5 py-1.5 text-center min-w-[54px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-sky-200/75">FIN</div>
                <div :class="['tx-teko leading-none font-bold text-white tabular-nums', preview ? 'text-[22px]' : 'text-[28px]']">{{ alert.kills ?? 0 }}</div>
              </div>
              <div class="tx-wi-tile px-2.5 py-1.5 text-center min-w-[54px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-sky-200/75">PLC</div>
                <div :class="['tx-teko leading-none font-bold text-sky-100 tabular-nums', preview ? 'text-[22px]' : 'text-[28px]']">{{ alert.placement_points ?? 0 }}</div>
              </div>
              <div class="tx-wi-total px-3 py-1.5 text-center min-w-[66px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-slate-900/80">TOTAL</div>
                <div :class="['tx-teko leading-none font-bold text-slate-950 tabular-nums', preview ? 'text-[24px]' : 'text-[30px]']">{{ alert.points ?? 0 }}</div>
              </div>
            </div>
          </div>

          <!-- Glowing Ice Countdown Rail -->
          <div class="relative h-[3px] w-full bg-slate-950/70 overflow-hidden">
            <div
              class="tx-wi-progress h-full bg-gradient-to-r from-white via-sky-300 to-blue-500"
              :style="{ animationDuration: `${safeDuration}s` }"
            ></div>
          </div>
        </div>

        <!-- Right Ice Shard Wing -->
        <div class="hidden sm:flex items-center gap-1.5 ml-3 shrink-0" aria-hidden="true">
          <span class="tx-wi-slashes tx-wi-slashes-rev"><i></i><i></i><i></i><i></i></span>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  alert: { type: Object, default: null },
  position: { type: String, default: 'top' },
  duration: { type: Number, default: 5 },
  preview: { type: Boolean, default: false },
});

const safeDuration = computed(() => Math.max(2, Number(props.duration || 5)));

const positionClass = computed(() => {
  if (props.preview) return 'items-center';
  if (props.position === 'center') return 'items-center';
  if (props.position === 'bottom') return 'items-end pb-12';
  return 'items-start pt-10';
});

const shortTag = (name) =>
  String(name || 'TEAM').replace(/[^A-Za-z0-9]/g, '').slice(0, 4).toUpperCase() || 'TEAM';
</script>

<style scoped>
.tx-teko { font-family: 'Teko', 'Rajdhani', sans-serif; }
.tx-wi-card {
  background: linear-gradient(112deg, rgba(12, 42, 78, 0.96) 0%, rgba(6, 18, 36, 0.97) 52%, rgba(14, 46, 84, 0.96) 100%);
  border: 1px solid rgba(186, 230, 253, 0.72);
  clip-path: polygon(16px 0, calc(100% - 16px) 0, 100% 16px, 100% calc(100% - 16px), calc(100% - 16px) 100%, 16px 100%, 0 calc(100% - 16px), 0 16px);
  box-shadow: 0 26px 64px -14px rgba(0, 0, 0, 0.9), 0 0 44px -10px rgba(125, 211, 252, 0.65);
  backdrop-filter: blur(14px);
}
.tx-wi-rim {
  height: 3px;
  background: linear-gradient(90deg, #0284c7 0%, #7dd3fc 30%, #ffffff 50%, #7dd3fc 70%, #0284c7 100%);
}
.tx-wi-frost {
  background: radial-gradient(ellipse at 18% 0%, rgba(224, 242, 254, 0.22), transparent 55%),
              repeating-linear-gradient(-55deg, rgba(186, 230, 253, 0.08) 0px, rgba(186, 230, 253, 0.08) 12px, transparent 12px, transparent 26px);
}
.tx-wi-sweep {
  background: linear-gradient(90deg, transparent, rgba(240, 249, 255, 0.35), transparent);
  animation: txWiSweep 1.35s ease-out forwards;
}
.tx-wi-hex-outer {
  width: 72px;
  height: 64px;
  background: linear-gradient(155deg, #ffffff 0%, #7dd3fc 52%, #0284c7 100%);
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
  box-shadow: 0 0 24px rgba(125, 211, 252, 0.78);
}
.tx-wi-hex-inner {
  width: 64px;
  height: 56px;
  background: linear-gradient(160deg, #0c4a6e 0%, #08203a 100%);
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-wi-tile {
  background: rgba(5, 16, 32, 0.76);
  border: 1px solid rgba(186, 230, 253, 0.28);
  clip-path: polygon(6px 0, 100% 0, 100% calc(100% - 6px), calc(100% - 6px) 100%, 0 100%, 0 6px);
}
.tx-wi-total {
  background: linear-gradient(155deg, #ffffff 0%, #bae6fd 52%, #38bdf8 100%);
  clip-path: polygon(6px 0, 100% 0, 100% calc(100% - 6px), calc(100% - 6px) 100%, 0 100%, 0 6px);
  box-shadow: 0 0 18px rgba(125, 211, 252, 0.55);
}
.tx-wi-cut-xs { clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px); }
.tx-wi-skew { transform: skewX(-14deg); }
.tx-wi-unskew { transform: skewX(14deg); }
.tx-wi-slashes { display: inline-flex; gap: 5px; }
.tx-wi-slashes i { display: block; width: 7px; height: 22px; transform: skewX(-24deg); background: linear-gradient(180deg, #f0f9ff, #38bdf8); opacity: 0.92; }
.tx-wi-slashes-rev i { transform: skewX(24deg); }
.tx-wi-progress { width: 100%; transform-origin: left center; animation-name: txWiCountdown; animation-timing-function: linear; animation-fill-mode: forwards; }
.tx-wi-snow span {
  position: absolute;
  top: -8px;
  width: 4px;
  height: 4px;
  border-radius: 9999px;
  background: rgba(248, 250, 252, 0.85);
  box-shadow: 0 0 7px rgba(186, 230, 253, 0.95);
  animation-name: txWiSnow;
  animation-timing-function: linear;
  animation-iteration-count: infinite;
}
.tx-winter-elim-enter-active { animation: txWiIn 0.45s cubic-bezier(0.16, 1, 0.3, 1); }
.tx-winter-elim-leave-active { animation: txWiOut 0.38s cubic-bezier(0.7, 0, 0.84, 0) forwards; }
@keyframes txWiIn {
  0% { opacity: 0; transform: translateY(-26px) scale(0.92); filter: brightness(1.85); }
  55% { opacity: 1; transform: translateY(3px) scale(1.015); filter: brightness(1.15); }
  100% { opacity: 1; transform: translateY(0) scale(1); filter: brightness(1); }
}
@keyframes txWiOut {
  0% { opacity: 1; transform: translateY(0) scale(1); }
  100% { opacity: 0; transform: translateY(-16px) scale(0.95); }
}
@keyframes txWiSweep {
  0% { transform: translateX(-140%); opacity: 0; }
  30% { opacity: 1; }
  100% { transform: translateX(780%); opacity: 0; }
}
@keyframes txWiSnow {
  0% { transform: translateY(-6px) translateX(0); opacity: 0; }
  20% { opacity: 0.95; }
  100% { transform: translateY(115px) translateX(16px); opacity: 0; }
}
@keyframes txWiCountdown {
  from { transform: scaleX(1); }
  to { transform: scaleX(0); }
}
</style>

