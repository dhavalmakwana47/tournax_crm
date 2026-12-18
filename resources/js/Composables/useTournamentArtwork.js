const BG_COUNT = 8;

/**
 * Resolve a deterministic, text-free background artwork path from public/tournament_bg.
 *
 * @param {number|string|null|undefined} seed
 * @param {number} offset
 * @returns {string}
 */
function resolveBgPath(seed, offset = 0) {
  const numeric = Math.abs(Number(seed) || 0);
  const index = ((numeric + offset) % BG_COUNT) + 1;
  return `/tournament_bg/bgmi_notext_${index}.png`;
}

export function getTournamentBgUrl(tournamentId) {
  return resolveBgPath(tournamentId, 0);
}

export function getScrimBgUrl(seriesId) {
  return resolveBgPath(seriesId, 3);
}

