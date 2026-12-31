<template>
  <div
    :class="[
      'w-full pointer-events-none select-none flex justify-center',
      preview ? 'px-2 py-3' : 'fixed inset-0 px-6',
      positionClass,
    ]"
  >
    <Transition :name="transitionName">
      <!-- DESIGN 1: CRIMSON CREST (Default Winged Banner) -->
      <div
        v-if="alert && normalizedStyle === 'crest'"
        :key="`crest-${alert.alertId}`"
        :class="['tx-elim-stage relative flex items-center justify-center', preview ? 'w-full max-w-[680px]' : 'w-full max-w-[780px]']"
      >
        <div class="hidden sm:flex items-center gap-1.5 mr-3 shrink-0" aria-hidden="true">
          <span class="tx-elim-slashes"><i></i><i></i><i></i><i></i></span>
        </div>

        <div class="tx-elim-card relative w-full overflow-hidden text-zinc-100">
          <div class="tx-elim-rim-top"></div>
          <div class="tx-elim-hazard pointer-events-none absolute inset-0 opacity-40"></div>
          <div class="tx-elim-sweep pointer-events-none absolute inset-y-0 w-32"></div>

          <svg class="pointer-events-none absolute -right-4 -top-4 h-24 w-24 text-rose-500/20" viewBox="0 0 64 64" fill="none">
            <circle cx="32" cy="32" r="20" stroke="currentColor" stroke-width="1.3" />
            <circle cx="32" cy="32" r="10" stroke="currentColor" stroke-width="1.1" />
            <path d="M32 4v14M32 46v14M4 32h14M46 32h14" stroke="currentColor" stroke-width="1.3" />
          </svg>

          <div :class="['relative z-10 flex items-center gap-3 sm:gap-5', preview ? 'px-4 py-3' : 'px-6 py-4']">
            <div class="tx-elim-hex shrink-0 flex flex-col items-center justify-center">
              <span class="text-[8px] font-black uppercase tracking-[0.2em] text-rose-100/90 leading-none">RANK</span>
              <span :class="['tx-teko font-bold leading-[0.86] tabular-nums text-white', preview ? 'text-[28px]' : 'text-[36px]']">
                #{{ alert.rank }}
              </span>
            </div>

            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2 mb-0.5">
                <span class="tx-skew-stamp bg-gradient-to-r from-rose-600 via-red-500 to-orange-500 px-2.5 py-[2px] shadow-[0_0_16px_rgba(244,63,94,0.65)]">
                  <span class="tx-unskew-stamp text-[10px] font-black uppercase tracking-[0.22em] text-white inline-flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                    ELIMINATED
                  </span>
                </span>
                <span class="text-[9px] font-extrabold uppercase tracking-[0.2em] text-amber-300/90 truncate">
                  {{ alert.scope_label || 'LIVE MATCH' }}
                </span>
                <span
                  v-if="alert.alive_squads !== undefined && alert.alive_squads !== null"
                  class="hidden sm:inline-flex items-center gap-1 px-2 py-[1px] bg-black/55 border border-sky-400/35 text-[9px] font-mono font-bold uppercase tracking-wider text-sky-300 tx-cut-xs"
                >
                  {{ alert.alive_squads }} {{ Number(alert.alive_squads) === 1 ? 'SQUAD' : 'SQUADS' }} LEFT
                </span>
              </div>

              <div class="flex items-center gap-2.5 min-w-0">
                <img
                  v-if="alert.team_logo"
                  :src="alert.team_logo"
                  :alt="alert.team_short_name"
                  :class="['rounded-[4px] object-cover shrink-0 bg-black/60 ring-1 ring-rose-400/45', preview ? 'h-8 w-8' : 'h-11 w-11']"
                />
                <span
                  v-else
                  :class="['inline-flex items-center justify-center bg-rose-500/20 border border-rose-400/45 font-mono font-black text-rose-200 shrink-0 tx-cut-xs', preview ? 'h-8 min-w-[40px] px-1.5 text-[10px]' : 'h-10 min-w-[50px] px-2 text-xs']"
                >
                  {{ alert.team_short_name || shortTag(alert.team_name) }}
                </span>
                <h2 :class="['tx-teko font-bold uppercase tracking-wide text-white leading-[0.88] truncate drop-shadow-[0_2px_12px_rgba(0,0,0,0.85)]', preview ? 'text-[30px]' : 'text-[44px]']">
                  {{ alert.team_name }}
                </h2>
              </div>
            </div>

            <div :class="['shrink-0 flex items-center gap-2', preview ? 'hidden sm:flex' : 'flex']">
              <div class="tx-stat-tile px-2.5 py-1.5 text-center min-w-[54px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-zinc-400">FIN</div>
                <div :class="['tx-teko leading-none font-bold text-white tabular-nums', preview ? 'text-[22px]' : 'text-[28px]']">{{ alert.kills ?? 0 }}</div>
              </div>
              <div class="tx-stat-tile px-2.5 py-1.5 text-center min-w-[54px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-zinc-400">PLC</div>
                <div :class="['tx-teko leading-none font-bold text-zinc-200 tabular-nums', preview ? 'text-[22px]' : 'text-[28px]']">{{ alert.placement_points ?? 0 }}</div>
              </div>
              <div class="tx-stat-total px-3 py-1.5 text-center min-w-[64px]">
                <div class="text-[8px] font-black uppercase tracking-[0.18em] text-amber-200/90">TOTAL</div>
                <div :class="['tx-teko leading-none font-bold text-amber-300 tabular-nums', preview ? 'text-[24px]' : 'text-[30px]']">{{ alert.points ?? 0 }}</div>
              </div>
            </div>
          </div>

          <div class="relative h-[3px] w-full bg-black/60 overflow-hidden">
            <div
              class="tx-elim-progress h-full bg-gradient-to-r from-rose-500 via-orange-400 to-amber-300"
              :style="{ animationDuration: `${safeDuration}s` }"
            ></div>
          </div>
        </div>

        <div class="hidden sm:flex items-center gap-1.5 ml-3 shrink-0" aria-hidden="true">
          <span class="tx-elim-slashes tx-elim-slashes-rev"><i></i><i></i><i></i><i></i></span>
        </div>
      </div>

      <!-- DESIGN 2: TACTICAL STRIKE BAR (Ultra-Sleek Low-Profile Esports Ribbon) -->
      <div
        v-else-if="alert && normalizedStyle === 'strike'"
        :key="`strike-${alert.alertId}`"
        :class="['relative flex flex-col items-center', preview ? 'w-full max-w-[680px]' : 'w-full max-w-[820px]']"
      >
        <div class="tx-strike-shell relative w-full overflow-hidden">
          <div class="tx-strike-sweep pointer-events-none absolute inset-y-0 w-40"></div>

          <div class="relative z-10 flex items-center gap-0">
            <!-- Left Angled Elimination Spike Block -->
            <div class="tx-strike-left shrink-0 flex items-center gap-2 pl-5 pr-6 py-2.5">
              <span class="tx-strike-diamond flex items-center justify-center bg-black/45 border border-white/30">
                <span class="tx-strike-diamond-inner tx-teko text-[22px] leading-none font-bold text-white tabular-nums">
                  #{{ alert.rank }}
                </span>
              </span>
              <div class="hidden sm:flex flex-col leading-none">
                <span class="text-[11px] font-black uppercase tracking-[0.24em] text-white">WIPED</span>
                <span class="text-[8px] font-bold uppercase tracking-[0.2em] text-rose-100/80 mt-0.5">SQUAD OUT</span>
              </div>
            </div>

            <!-- Middle Team Identity Strip -->
            <div class="flex-1 min-w-0 flex items-center gap-2.5 px-3 sm:px-5 py-2">
              <img
                v-if="alert.team_logo"
                :src="alert.team_logo"
                :alt="alert.team_short_name"
                :class="['rounded-[3px] object-cover shrink-0 bg-black/60 ring-1 ring-sky-400/45', preview ? 'h-7 w-7' : 'h-9 w-9']"
              />
              <span
                v-else
                class="inline-flex h-7 min-w-[38px] items-center justify-center px-1.5 bg-sky-500/15 border border-sky-400/40 font-mono text-[10px] font-black text-sky-200 shrink-0 tx-cut-xs"
              >
                {{ alert.team_short_name || shortTag(alert.team_name) }}
              </span>

              <div class="min-w-0 flex-1">
                <h2 :class="['tx-teko font-bold uppercase tracking-wider text-white leading-[0.86] truncate', preview ? 'text-[28px]' : 'text-[38px]']">
                  {{ alert.team_name }}
                </h2>
                <div class="flex items-center gap-2 text-[9px] font-extrabold uppercase tracking-[0.18em] text-sky-300/85 leading-none mt-0.5 truncate">
                  <span>{{ alert.scope_label || 'LIVE MATCH' }}</span>
                  <span v-if="alert.alive_squads !== undefined && alert.alive_squads !== null" class="text-zinc-500">&middot;</span>
                  <span v-if="alert.alive_squads !== undefined && alert.alive_squads !== null" class="text-amber-300">
                    {{ alert.alive_squads }} LEFT
                  </span>
                </div>
              </div>
            </div>

            <!-- Right Inline Stat Pills -->
            <div :class="['shrink-0 items-center gap-3 pr-5 pl-3 border-l border-white/10', preview ? 'hidden sm:flex' : 'flex']">
              <div class="text-center leading-none">
                <div class="text-[8px] font-black uppercase tracking-[0.16em] text-zinc-400">FIN</div>
                <div class="tx-teko text-[24px] leading-none font-bold text-white tabular-nums mt-0.5">{{ alert.kills ?? 0 }}</div>
              </div>
              <div class="text-center leading-none">
                <div class="text-[8px] font-black uppercase tracking-[0.16em] text-zinc-400">PLC</div>
                <div class="tx-teko text-[24px] leading-none font-bold text-zinc-200 tabular-nums mt-0.5">{{ alert.placement_points ?? 0 }}</div>
              </div>
              <div class="text-center leading-none pl-2 border-l border-amber-400/25">
                <div class="text-[8px] font-black uppercase tracking-[0.16em] text-amber-300">PTS</div>
                <div class="tx-teko text-[28px] leading-none font-bold text-amber-300 tabular-nums mt-0.5">{{ alert.points ?? 0 }}</div>
              </div>
            </div>
          </div>

          <!-- Burning Ember Bottom Rail -->
          <div class="relative h-[3px] w-full bg-black/70 overflow-hidden">
            <div
              class="tx-elim-progress h-full bg-gradient-to-r from-sky-400 via-rose-500 to-amber-300"
              :style="{ animationDuration: `${safeDuration}s` }"
            ></div>
          </div>
        </div>
      </div>

      <!-- DESIGN 3: LAN STAGE SHIELD (Dramatic Stacked Trophy-Grade Card) -->
      <div
        v-else-if="alert && normalizedStyle === 'shield'"
        :key="`shield-${alert.alertId}`"
        :class="['relative flex flex-col items-center', preview ? 'w-full max-w-[380px]' : 'w-full max-w-[460px]']"
      >
        <!-- Top Crown Warning Crest -->
        <div class="tx-shield-crown relative z-20 -mb-3 px-6 py-1 flex items-center gap-2">
          <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
          <span class="text-[10px] font-black uppercase tracking-[0.28em] text-white">
            SQUAD ELIMINATED
          </span>
          <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
        </div>

        <!-- Main Shielded Vertical Plate -->
        <div class="tx-shield-card relative w-full overflow-hidden text-center text-zinc-100">
          <div class="tx-shield-diag pointer-events-none absolute inset-0 opacity-35"></div>
          <div class="pointer-events-none absolute left-1/2 -top-12 h-36 w-56 -translate-x-1/2 rounded-full bg-rose-500/25 blur-2xl"></div>

          <div :class="['relative z-10 flex flex-col items-center', preview ? 'px-5 pt-5 pb-3.5' : 'px-7 pt-7 pb-5']">
            <!-- Double-Ringed Hex Placement Shield -->
            <div class="tx-shield-hex-outer flex items-center justify-center mb-2">
              <div class="tx-shield-hex-inner flex flex-col items-center justify-center">
                <span class="text-[8px] font-black uppercase tracking-[0.22em] text-rose-200/90 leading-none">PLACE</span>
                <span :class="['tx-teko font-bold leading-[0.84] tabular-nums text-white', preview ? 'text-[34px]' : 'text-[44px]']">
                  #{{ alert.rank }}
                </span>
              </div>
            </div>

            <!-- Team Logo + Name -->
            <div class="flex items-center justify-center gap-2.5 max-w-full">
              <img
                v-if="alert.team_logo"
                :src="alert.team_logo"
                :alt="alert.team_short_name"
                :class="['rounded object-cover shrink-0 bg-black/60 ring-1 ring-amber-400/50', preview ? 'h-7 w-7' : 'h-9 w-9']"
              />
              <span
                v-else
                class="inline-flex h-7 min-w-[38px] items-center justify-center px-1.5 bg-amber-400/15 border border-amber-400/45 font-mono text-[10px] font-black text-amber-200 shrink-0 tx-cut-xs"
              >
                {{ alert.team_short_name || shortTag(alert.team_name) }}
              </span>
              <h2 :class="['tx-teko font-bold uppercase tracking-wider text-white leading-[0.88] truncate drop-shadow-[0_3px_14px_rgba(0,0,0,0.9)]', preview ? 'text-[32px]' : 'text-[46px]']">
                {{ alert.team_name }}
              </h2>
            </div>

            <!-- Context Eyebrow -->
            <p class="mt-1 text-[10px] font-extrabold uppercase tracking-[0.22em] text-sky-300/90 truncate max-w-full">
              {{ alert.scope_label || 'LIVE MATCH' }}
              <template v-if="alert.alive_squads !== undefined && alert.alive_squads !== null">
                &middot; {{ alert.alive_squads }} {{ Number(alert.alive_squads) === 1 ? 'SQUAD' : 'SQUADS' }} LEFT
              </template>
            </p>

            <!-- 3-Column Dark Glass Stat Bar -->
            <div class="tx-shield-stats mt-3.5 w-full overflow-hidden">
              <div class="grid grid-cols-3 divide-x divide-white/10">
                <div class="py-1.5 px-2">
                  <div class="text-[8px] font-black uppercase tracking-[0.18em] text-zinc-400">FINISHES</div>
                  <div :class="['tx-teko font-bold leading-none text-white tabular-nums mt-0.5', preview ? 'text-[24px]' : 'text-[30px]']">
                    {{ alert.kills ?? 0 }}
                  </div>
                </div>
                <div class="py-1.5 px-2">
                  <div class="text-[8px] font-black uppercase tracking-[0.18em] text-zinc-400">PLACE PTS</div>
                  <div :class="['tx-teko font-bold leading-none text-zinc-200 tabular-nums mt-0.5', preview ? 'text-[24px]' : 'text-[30px]']">
                    {{ alert.placement_points ?? 0 }}
                  </div>
                </div>
                <div class="py-1.5 px-2 bg-amber-500/10">
                  <div class="text-[8px] font-black uppercase tracking-[0.18em] text-amber-300">TOTAL</div>
                  <div :class="['tx-teko font-bold leading-none text-amber-300 tabular-nums mt-0.5', preview ? 'text-[26px]' : 'text-[32px]']">
                    {{ alert.points ?? 0 }}
                  </div>
                </div>
              </div>
              <div class="relative h-[3px] w-full bg-black/70 overflow-hidden">
                <div
                  class="tx-elim-progress h-full bg-gradient-to-r from-amber-300 via-rose-500 to-orange-500"
                  :style="{ animationDuration: `${safeDuration}s` }"
                ></div>
              </div>
            </div>
          </div>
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
  alertStyle: { type: String, default: 'crest' },
  preview: { type: Boolean, default: false },
});

const normalizedStyle = computed(() => {
  if (props.alertStyle === 'strike' || props.alertStyle === 'shield') {
    return props.alertStyle;
  }
  return 'crest';
});

const safeDuration = computed(() => Math.max(2, Number(props.duration || 5)));

const transitionName = computed(() => {
  if (normalizedStyle.value === 'strike') return 'tx-strike-anim';
  if (normalizedStyle.value === 'shield') return 'tx-shield-anim';
  return 'tx-elim-banner';
});

const positionClass = computed(() => {
  if (props.preview) return 'items-center';
  if (props.position === 'center') return 'items-center';
  if (props.position === 'bottom') return 'items-end pb-12';
  return 'items-start pt-10';
});

const shortTag = (name) =>
  String(name || 'TEAM')
    .replace(/[^A-Za-z0-9]/g, '')
    .slice(0, 4)
    .toUpperCase() || 'TEAM';
</script>

<style scoped>
.tx-teko {
  font-family: 'Teko', 'Rajdhani', sans-serif;
}

/* ===== Shared Utilities ===== */
.tx-cut-xs {
  clip-path: polygon(4px 0, 100% 0, 100% calc(100% - 4px), calc(100% - 4px) 100%, 0 100%, 0 4px);
}
.tx-elim-progress {
  width: 100%;
  transform-origin: left center;
  animation-name: txElimCountdown;
  animation-timing-function: linear;
  animation-fill-mode: forwards;
}

/* ===== DESIGN 1: Crimson Crest ===== */
.tx-elim-card {
  background: linear-gradient(112deg, rgba(46, 10, 18, 0.96) 0%, rgba(11, 14, 24, 0.97) 52%, rgba(28, 12, 14, 0.96) 100%);
  border: 1px solid rgba(244, 63, 94, 0.72);
  clip-path: polygon(16px 0, calc(100% - 16px) 0, 100% 16px, 100% calc(100% - 16px), calc(100% - 16px) 100%, 16px 100%, 0 calc(100% - 16px), 0 16px);
  box-shadow: 0 26px 64px -14px rgba(0, 0, 0, 0.92), 0 0 42px -12px rgba(244, 63, 94, 0.65);
  backdrop-filter: blur(12px);
}
.tx-elim-rim-top {
  height: 3px;
  background: linear-gradient(90deg, #fb7185 0%, #f43f5e 40%, #f97316 72%, #fbbf24 100%);
}
.tx-elim-hazard {
  background-image: repeating-linear-gradient(-55deg, rgba(244, 63, 94, 0.14) 0px, rgba(244, 63, 94, 0.14) 12px, transparent 12px, transparent 26px);
}
.tx-elim-sweep {
  background: linear-gradient(90deg, transparent, rgba(251, 113, 133, 0.25), transparent);
  animation: txElimSweep 1.3s ease-out forwards;
}
.tx-elim-hex {
  width: 68px;
  height: 60px;
  background: linear-gradient(155deg, #fb7185 0%, #e11d48 52%, #9a3412 100%);
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
  box-shadow: 0 0 24px rgba(244, 63, 94, 0.7);
}
.tx-stat-tile {
  background: rgba(6, 10, 18, 0.75);
  border: 1px solid rgba(255, 255, 255, 0.14);
  clip-path: polygon(6px 0, 100% 0, 100% calc(100% - 6px), calc(100% - 6px) 100%, 0 100%, 0 6px);
}
.tx-stat-total {
  background: linear-gradient(160deg, rgba(66, 32, 6, 0.88), rgba(28, 14, 8, 0.92));
  border: 1px solid rgba(251, 191, 36, 0.55);
  clip-path: polygon(6px 0, 100% 0, 100% calc(100% - 6px), calc(100% - 6px) 100%, 0 100%, 0 6px);
}
.tx-skew-stamp {
  transform: skewX(-14deg);
}
.tx-unskew-stamp {
  transform: skewX(14deg);
}
.tx-elim-slashes {
  display: inline-flex;
  gap: 5px;
}
.tx-elim-slashes i {
  display: block;
  width: 7px;
  height: 22px;
  transform: skewX(-24deg);
  background: linear-gradient(180deg, #fb7185, #ea580c);
  opacity: 0.88;
}
.tx-elim-slashes-rev i {
  transform: skewX(24deg);
}

/* ===== DESIGN 2: Tactical Strike Bar ===== */
.tx-strike-shell {
  background: linear-gradient(90deg, rgba(10, 16, 28, 0.97) 0%, rgba(12, 20, 34, 0.97) 65%, rgba(28, 16, 14, 0.97) 100%);
  border: 1px solid rgba(56, 189, 248, 0.45);
  border-top: 2px solid #f43f5e;
  clip-path: polygon(0 0, calc(100% - 18px) 0, 100% 50%, calc(100% - 18px) 100%, 18px 100%, 0 50%);
  box-shadow: 0 22px 54px -14px rgba(0, 0, 0, 0.92), 0 0 36px -14px rgba(244, 63, 94, 0.65);
  backdrop-filter: blur(12px);
}
.tx-strike-left {
  background: linear-gradient(125deg, #e11d48 0%, #dc2626 55%, #ea580c 100%);
  clip-path: polygon(0 0, 100% 0, calc(100% - 18px) 100%, 0 100%);
}
.tx-strike-diamond {
  width: 34px;
  height: 34px;
  transform: rotate(45deg);
}
.tx-strike-diamond-inner {
  transform: rotate(-45deg);
}
.tx-strike-sweep {
  background: linear-gradient(90deg, transparent, rgba(56, 189, 248, 0.25), rgba(244, 63, 94, 0.22), transparent);
  animation: txElimSweep 1.2s ease-out forwards;
}

/* ===== DESIGN 3: LAN Stage Shield ===== */
.tx-shield-crown {
  background: linear-gradient(90deg, #e11d48 0%, #f43f5e 50%, #ea580c 100%);
  clip-path: polygon(12px 0, calc(100% - 12px) 0, 100% 100%, 0 100%);
  box-shadow: 0 0 24px rgba(244, 63, 94, 0.75);
}
.tx-shield-card {
  background: linear-gradient(180deg, rgba(28, 12, 20, 0.97) 0%, rgba(9, 13, 24, 0.98) 55%, rgba(6, 10, 18, 0.98) 100%);
  border: 1px solid rgba(251, 191, 36, 0.55);
  border-top: 2px solid #f43f5e;
  clip-path: polygon(22px 0, calc(100% - 22px) 0, 100% 22px, 100% calc(100% - 28px), 50% 100%, 0 calc(100% - 28px), 0 22px);
  box-shadow: 0 30px 72px -16px rgba(0, 0, 0, 0.94), 0 0 48px -14px rgba(244, 63, 94, 0.6);
  backdrop-filter: blur(14px);
}
.tx-shield-diag {
  background-image: repeating-linear-gradient(-45deg, rgba(255, 255, 255, 0.04) 0px, rgba(255, 255, 255, 0.04) 2px, transparent 2px, transparent 10px);
}
.tx-shield-hex-outer {
  width: 92px;
  height: 80px;
  background: linear-gradient(155deg, #fde047 0%, #f43f5e 52%, #ea580c 100%);
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
  box-shadow: 0 0 28px rgba(244, 63, 94, 0.72);
}
.tx-shield-hex-inner {
  width: 82px;
  height: 70px;
  background: linear-gradient(160deg, #881337 0%, #1c0f1b 100%);
  clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
}
.tx-shield-stats {
  background: rgba(5, 9, 16, 0.78);
  border: 1px solid rgba(255, 255, 255, 0.12);
  clip-path: polygon(10px 0, calc(100% - 10px) 0, 100% 10px, 100% calc(100% - 10px), calc(100% - 10px) 100%, 10px 100%, 0 calc(100% - 10px), 0 10px);
}

/* ===== Transitions & Keyframes ===== */
.tx-elim-banner-enter-active { animation: txElimIn 0.45s cubic-bezier(0.16, 1, 0.3, 1); }
.tx-elim-banner-leave-active { animation: txElimOut 0.38s cubic-bezier(0.7, 0, 0.84, 0) forwards; }
.tx-strike-anim-enter-active { animation: txStrikeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1); }
.tx-strike-anim-leave-active { animation: txStrikeOut 0.35s cubic-bezier(0.7, 0, 0.84, 0) forwards; }
.tx-shield-anim-enter-active { animation: txShieldIn 0.48s cubic-bezier(0.16, 1, 0.3, 1); }
.tx-shield-anim-leave-active { animation: txShieldOut 0.38s cubic-bezier(0.7, 0, 0.84, 0) forwards; }

@keyframes txElimIn {
  0% { opacity: 0; transform: translateY(-28px) scale(0.92); filter: brightness(1.9); }
  55% { opacity: 1; transform: translateY(3px) scale(1.015); filter: brightness(1.15); }
  100% { opacity: 1; transform: translateY(0) scale(1); filter: brightness(1); }
}
@keyframes txElimOut {
  0% { opacity: 1; transform: translateY(0) scale(1); }
  100% { opacity: 0; transform: translateY(-18px) scale(0.95); }
}
@keyframes txStrikeIn {
  0% { opacity: 0; transform: translateX(-64px) skewX(-6deg); filter: brightness(1.8); }
  100% { opacity: 1; transform: translateX(0) skewX(0); filter: brightness(1); }
}
@keyframes txStrikeOut {
  0% { opacity: 1; transform: translateX(0); }
  100% { opacity: 0; transform: translateX(64px); }
}
@keyframes txShieldIn {
  0% { opacity: 0; transform: scale(0.72) translateY(20px); filter: brightness(2); }
  60% { opacity: 1; transform: scale(1.03) translateY(0); filter: brightness(1.15); }
  100% { opacity: 1; transform: scale(1) translateY(0); filter: brightness(1); }
}
@keyframes txShieldOut {
  0% { opacity: 1; transform: scale(1); }
  100% { opacity: 0; transform: scale(0.86) translateY(-16px); }
}
@keyframes txElimSweep {
  0% { transform: translateX(-140%); opacity: 0; }
  30% { opacity: 1; }
  100% { transform: translateX(780%); opacity: 0; }
}
@keyframes txElimCountdown {
  from { transform: scaleX(1); }
  to { transform: scaleX(0); }
}
</style>
