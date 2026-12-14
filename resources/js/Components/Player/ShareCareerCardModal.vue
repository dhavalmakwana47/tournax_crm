<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-sm">
    <div class="w-full max-w-3xl bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0">
            <i class="bi bi-card-image"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm sm:text-base font-extrabold text-white truncate">
              Share Career Card &amp; Resume
            </h3>
            <p class="text-[11px] text-slate-400 truncate">
              Export a high-res 1200&times;675 PNG card for Instagram, WhatsApp, Discord &amp; team scouts.
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="emit('close')"
          class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 cursor-pointer shrink-0"
          aria-label="Close career card modal"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Canvas Preview -->
      <div class="p-4 sm:p-5 overflow-y-auto space-y-4">
        <div class="rounded-xl border border-slate-800 bg-slate-950 overflow-hidden shadow-inner">
          <canvas
            ref="canvasRef"
            width="1200"
            height="675"
            class="w-full h-auto block"
          ></canvas>
        </div>

        <!-- Copy Share URL Row -->
        <div v-if="resumeUrl" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
          <input
            :value="resumeUrl"
            readonly
            class="flex-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs font-mono text-slate-300 focus:outline-none"
          />
          <button
            type="button"
            @click="copyUrl"
            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-white cursor-pointer inline-flex items-center justify-center gap-1.5 shrink-0"
          >
            <i class="bi" :class="copied ? 'bi-check2 text-emerald-400' : 'bi-clipboard'"></i>
            <span>{{ copied ? 'Link Copied!' : 'Copy Resume URL' }}</span>
          </button>
        </div>
      </div>

      <!-- Footer Actions -->
      <div class="px-5 py-4 border-t border-slate-800 bg-slate-900/90 flex flex-wrap items-center justify-end gap-2.5">
        <button
          type="button"
          @click="emit('close')"
          class="px-4 py-2 rounded-xl border border-slate-700 bg-slate-950 hover:bg-slate-800 text-slate-300 text-xs font-bold cursor-pointer"
        >
          Close
        </button>

        <button
          v-if="canWebShare"
          type="button"
          @click="shareCard"
          class="px-4 py-2 rounded-xl border border-cyan-500/40 bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-300 text-xs font-bold cursor-pointer inline-flex items-center gap-1.5"
        >
          <i class="bi bi-share-fill"></i>
          <span>Share</span>
        </button>

        <button
          type="button"
          @click="downloadPng"
          class="px-5 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-extrabold cursor-pointer inline-flex items-center gap-1.5"
        >
          <i class="bi bi-download"></i>
          <span>Download Career Card (PNG)</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  resume: { type: Object, required: true },
  resumeUrl: { type: String, default: '' },
});

const emit = defineEmits(['close']);

const canvasRef = ref(null);
const copied = ref(false);
const canWebShare = typeof navigator !== 'undefined' && typeof navigator.share === 'function';

watch(
  () => [props.show, props.resume],
  async ([isOpen]) => {
    if (!isOpen) return;
    await nextTick();
    renderCareerCard();
  },
  { deep: true },
);

function drawRoundRect(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.roundRect(x, y, w, h, r);
}

function renderCareerCard() {
  const canvas = canvasRef.value;
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const W = 1200;
  const H = 675;

  // Background gradient
  const bgGrad = ctx.createLinearGradient(0, 0, W, H);
  bgGrad.addColorStop(0, '#020617');
  bgGrad.addColorStop(0.55, '#0f172a');
  bgGrad.addColorStop(1, '#082f49');
  ctx.fillStyle = bgGrad;
  ctx.fillRect(0, 0, W, H);

  // Subtle tactical grid
  ctx.strokeStyle = 'rgba(148, 163, 184, 0.06)';
  ctx.lineWidth = 1;
  for (let gx = 40; gx < W; gx += 48) {
    ctx.beginPath();
    ctx.moveTo(gx, 0);
    ctx.lineTo(gx, H);
    ctx.stroke();
  }
  for (let gy = 40; gy < H; gy += 48) {
    ctx.beginPath();
    ctx.moveTo(0, gy);
    ctx.lineTo(W, gy);
    ctx.stroke();
  }

  // Glow accent circle
  const glow = ctx.createRadialGradient(980, 120, 20, 980, 120, 340);
  glow.addColorStop(0, 'rgba(6, 182, 212, 0.22)');
  glow.addColorStop(1, 'rgba(6, 182, 212, 0)');
  ctx.fillStyle = glow;
  ctx.fillRect(0, 0, W, H);

  // Outer card frame
  drawRoundRect(ctx, 28, 28, W - 56, H - 56, 26);
  ctx.strokeStyle = 'rgba(56, 189, 248, 0.28)';
  ctx.lineWidth = 2;
  ctx.stroke();

  const player = props.resume?.player ?? {};
  const telemetry = props.resume?.telemetry ?? {};
  const awards = props.resume?.awards ?? [];
  const games = props.resume?.gameProfiles ?? [];

  // Top Header: Brand + Verified Pill
  ctx.font = '900 28px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#ffffff';
  ctx.fillText('TOURNA', 64, 88);
  const tw = ctx.measureText('TOURNA').width;
  ctx.fillStyle = '#22d3ee';
  ctx.fillText('X', 64 + tw, 88);

  // Badge on right
  drawRoundRect(ctx, W - 320, 56, 256, 40, 20);
  ctx.fillStyle = 'rgba(6, 182, 212, 0.14)';
  ctx.fill();
  ctx.strokeStyle = 'rgba(34, 211, 238, 0.45)';
  ctx.lineWidth = 1.5;
  ctx.stroke();
  ctx.font = '800 13px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#67e8f9';
  ctx.textAlign = 'center';
  ctx.fillText('VERIFIED ESPORTS RESUME', W - 192, 81);
  ctx.textAlign = 'left';

  // Avatar Circle / Monogram
  const ign = String(player.primaryIgn || player.name || 'PLAYER');
  const initials = ign.slice(0, 2).toUpperCase();
  drawRoundRect(ctx, 64, 128, 98, 98, 22);
  ctx.fillStyle = 'rgba(6, 182, 212, 0.16)';
  ctx.fill();
  ctx.strokeStyle = 'rgba(34, 211, 238, 0.5)';
  ctx.lineWidth = 2;
  ctx.stroke();

  ctx.font = '900 36px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#67e8f9';
  ctx.textAlign = 'center';
  ctx.fillText(initials, 113, 190);
  ctx.textAlign = 'left';

  if (player.avatar && typeof Image !== 'undefined') {
    const avatarImg = new Image();
    avatarImg.crossOrigin = 'anonymous';
    avatarImg.onload = () => {
      ctx.save();
      drawRoundRect(ctx, 64, 128, 98, 98, 22);
      ctx.clip();
      ctx.drawImage(avatarImg, 64, 128, 98, 98);
      ctx.restore();
      drawRoundRect(ctx, 64, 128, 98, 98, 22);
      ctx.strokeStyle = 'rgba(34, 211, 238, 0.7)';
      ctx.lineWidth = 2;
      ctx.stroke();
    };
    avatarImg.src = player.avatar;
  }

  // Player IGN & Meta
  ctx.font = '900 44px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#ffffff';
  ctx.fillText(ign.slice(0, 24), 184, 174);

  const subLine = [
    player.name && player.name !== ign ? player.name : null,
    player.username ? `@${player.username}` : null,
    player.primaryRoleLabel || 'Competitor',
  ].filter(Boolean).join('  •  ');
  ctx.font = '600 18px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#94a3b8';
  ctx.fillText(subLine.slice(0, 62), 184, 210);

  // Top 6 Stat Tiles (2 rows x 3 cols or 1 row x 6 cols — 6 cols fits 1072px nicely!)
  const tiles = [
    { label: 'MATCHES', value: String(telemetry.totalMatches ?? 0), accent: '#f8fafc' },
    { label: 'CAREER KILLS', value: String(telemetry.totalKills ?? 0), accent: '#34d399' },
    { label: 'KILLS / MATCH', value: String(telemetry.killsPerMatch ?? 0), accent: '#22d3ee' },
    { label: 'MATCH WINS', value: String(telemetry.chickenDinners ?? 0), accent: '#fbbf24' },
    { label: 'BEST FINISH', value: telemetry.bestTournamentFinish ? `#${telemetry.bestTournamentFinish}` : '—', accent: '#c084fc' },
    { label: 'AWARDS & MVPS', value: String(awards.length || telemetry.mvpCount || 0), accent: '#fb7185' },
  ];

  const tileW = 168;
  const tileGap = 13;
  const startX = 64;
  const startY = 262;

  tiles.forEach((tile, idx) => {
    const x = startX + idx * (tileW + tileGap);
    drawRoundRect(ctx, x, startY, tileW, 112, 16);
    ctx.fillStyle = 'rgba(15, 23, 42, 0.9)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(51, 65, 85, 0.9)';
    ctx.lineWidth = 1.5;
    ctx.stroke();

    ctx.font = '800 11px system-ui, -apple-system, sans-serif';
    ctx.fillStyle = '#94a3b8';
    ctx.fillText(tile.label, x + 16, startY + 30);

    ctx.font = '900 32px system-ui, -apple-system, sans-serif';
    ctx.fillStyle = tile.accent;
    ctx.fillText(tile.value, x + 16, startY + 80);
  });

  // Middle Left: Verified Game UIDs
  drawRoundRect(ctx, 64, 404, 526, 164, 18);
  ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
  ctx.fill();
  ctx.strokeStyle = 'rgba(51, 65, 85, 0.85)';
  ctx.stroke();

  ctx.font = '800 13px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#38bdf8';
  ctx.fillText('VERIFIED GAME PROFILES', 86, 436);

  if (games.length > 0) {
    games.slice(0, 3).forEach((g, idx) => {
      const gy = 468 + idx * 32;
      ctx.font = '700 15px system-ui, -apple-system, sans-serif';
      ctx.fillStyle = '#ffffff';
      ctx.fillText(`${g.game_name}: ${g.in_game_name}`, 86, gy);
      ctx.font = '600 14px monospace';
      ctx.fillStyle = '#94a3b8';
      ctx.textAlign = 'right';
      ctx.fillText(`UID ${g.game_uid}`, 568, gy);
      ctx.textAlign = 'left';
    });
  } else {
    ctx.font = '500 15px system-ui, -apple-system, sans-serif';
    ctx.fillStyle = '#64748b';
    ctx.fillText('No default game UIDs added yet.', 86, 480);
  }

  // Middle Right: Competitive Honors & Awards
  drawRoundRect(ctx, 610, 404, 526, 164, 18);
  ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
  ctx.fill();
  ctx.strokeStyle = 'rgba(245, 158, 11, 0.35)';
  ctx.stroke();

  ctx.font = '800 13px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#fbbf24';
  ctx.fillText('HONORS & TOURNAMENT AWARDS', 632, 436);

  if (awards.length > 0) {
    awards.slice(0, 3).forEach((a, idx) => {
      const ay = 468 + idx * 32;
      ctx.font = '800 15px system-ui, -apple-system, sans-serif';
      ctx.fillStyle = '#fde68a';
      ctx.fillText(`★ ${a.label}`, 632, ay);
      ctx.font = '500 14px system-ui, -apple-system, sans-serif';
      ctx.fillStyle = '#cbd5e1';
      ctx.textAlign = 'right';
      ctx.fillText(String(a.tournamentName || '').slice(0, 26), 1114, ay);
      ctx.textAlign = 'left';
    });
  } else {
    ctx.font = '500 15px system-ui, -apple-system, sans-serif';
    ctx.fillStyle = '#64748b';
    ctx.fillText('Competing on TournaX verified lobbies.', 632, 480);
  }

  // Footer
  ctx.font = '600 14px monospace';
  ctx.fillStyle = '#64748b';
  ctx.fillText(props.resumeUrl || `TournaX Player Profile · @${player.username || 'player'}`, 64, 616);

  ctx.font = '700 13px system-ui, -apple-system, sans-serif';
  ctx.fillStyle = '#22d3ee';
  ctx.textAlign = 'right';
  ctx.fillText(`TOTAL DAMAGE: ${(telemetry.totalDamage ?? 0).toLocaleString()}`, W - 64, 616);
  ctx.textAlign = 'left';
}

function downloadPng() {
  const canvas = canvasRef.value;
  if (!canvas) return;
  const username = props.resume?.player?.username || 'player';
  const link = document.createElement('a');
  link.download = `tournax-${username}-career-card.png`;
  link.href = canvas.toDataURL('image/png');
  link.click();
}

async function copyUrl() {
  if (!props.resumeUrl || typeof navigator === 'undefined' || !navigator.clipboard) return;
  await navigator.clipboard.writeText(props.resumeUrl);
  copied.value = true;
  setTimeout(() => {
    copied.value = false;
  }, 2000);
}

async function shareCard() {
  if (!canWebShare) return;
  try {
    const canvas = canvasRef.value;
    if (canvas && navigator.canShare) {
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
      if (blob) {
        const file = new File([blob], 'tournax-career-card.png', { type: 'image/png' });
        if (navigator.canShare({ files: [file] })) {
          await navigator.share({
            title: `${props.resume?.player?.primaryIgn || 'Player'} — TournaX Esports Resume`,
            url: props.resumeUrl || window.location.href,
            files: [file],
          });
          return;
        }
      }
    }

    await navigator.share({
      title: `${props.resume?.player?.primaryIgn || 'Player'} — TournaX Esports Resume`,
      url: props.resumeUrl || window.location.href,
    });
  } catch (_) {}
}
</script>

