/**
 * Resolve the bar color class for a squad's 1..maxPlayers pip in OBS overlays.
 * Standing alive bars use the layout's original active class; knocked bars render red; dead bars stay dim.
 */
export function resolvePlayerPipClass(row, pipIndex, { standingClass, knockedClass = 'bg-rose-500', deadClass = 'bg-white/15' }) {
  const alive = Math.max(0, Number(row?.alive_players) || 0);
  const knocked = Math.min(alive, Math.max(0, Number(row?.knocked_players) || 0));
  const standing = Math.max(0, alive - knocked);

  if (pipIndex <= standing) {
    return standingClass;
  }

  if (pipIndex <= standing + knocked) {
    return knockedClass;
  }

  return deadClass;
}

