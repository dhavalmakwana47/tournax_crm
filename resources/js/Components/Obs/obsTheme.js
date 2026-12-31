/**
 * Detect which team IDs just scored points/kills or got eliminated between snapshots.
 */
export function buildTeamFlashMap(prevRows, nextRows) {
  if (!Array.isArray(prevRows) || prevRows.length === 0) return {};
  const prevById = new Map(prevRows.map((r) => [Number(r.team_id), r]));
  const flashes = {};

  for (const row of nextRows || []) {
    const prev = prevById.get(Number(row.team_id));
    if (!prev) continue;
    const prevKills = Number(prev.match_kills ?? prev.kills ?? 0);
    const nextKills = Number(row.match_kills ?? row.kills ?? 0);
    const prevPts = Number(prev.points ?? 0);
    const nextPts = Number(row.points ?? 0);

    if (!prev.is_eliminated && row.is_eliminated) {
      flashes[row.team_id] = 'elim';
    } else if (nextKills > prevKills || nextPts > prevPts) {
      flashes[row.team_id] = 'score';
    }
  }

  return flashes;
}

export function padRank(rank) {
  const n = Number(rank);
  if (!Number.isFinite(n)) return String(rank ?? '00');
  return n >= 0 && n < 10 ? `0${n}` : String(n);
}

export const OBS_BROADCAST_FONT_HREF =
  'https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=Teko:wght@500;600;700&family=Montserrat:wght@600;700;800;900&display=swap';

export function ensureObsBroadcastFonts() {
  if (typeof document === 'undefined') return;
  if (document.querySelector('link[data-tx-obs-fonts="1"]')) return;
  const link = document.createElement('link');
  link.rel = 'stylesheet';
  link.href = OBS_BROADCAST_FONT_HREF;
  link.dataset.txObsFonts = '1';
  document.head.appendChild(link);
}
