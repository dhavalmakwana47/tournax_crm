/**
 * Registry of standalone/event OBS Browser Source layers (separate from standings layouts).
 * Add future broadcast layers (e.g., wwcd, mvp, kill_feed, next_match) here as a single entry
 * and register the corresponding component inside resources/js/Pages/Obs/Overlay.vue.
 */
export const OBS_EXTRA_LAYERS = [
  {
    key: 'elimination',
    name: 'Team Eliminated Alert',
    category: 'Alerts',
    badge: 'NEW',
    icon: 'bi-skull',
    fallbackIcon: 'bi-exclamation-octagon-fill',
    resolution: '1920×1080',
    description:
      'Transparent broadcast alert banner that triggers automatically whenever a squad is wiped out during a live match. Rapid eliminations play smoothly in a FIFO queue.',
    supportsPosition: true,
    defaultPosition: 'top',
    supportsDuration: true,
    defaultDuration: 5,
    supportsStyle: true,
    defaultStyle: 'crest',
    styles: [
      { value: 'crest', label: 'Crimson Crest' },
      { value: 'strike', label: 'Tactical Strike Bar' },
      { value: 'shield', label: 'LAN Stage Shield' },
      { value: 'winter', label: 'Glacial Frost (Winter)' },
    ],
    accentClass: 'text-rose-400',
    badgeClass: 'bg-rose-500/20 border-rose-500/40 text-rose-300',
  },
];

export const OBS_LAYER_POSITIONS = [
  { value: 'top', label: 'Top Center' },
  { value: 'center', label: 'Center Stage' },
  { value: 'bottom', label: 'Bottom Center' },
];

export const OBS_LAYER_DURATIONS = [
  { value: 4, label: '4 sec' },
  { value: 5, label: '5 sec' },
  { value: 7, label: '7 sec' },
  { value: 10, label: '10 sec' },
];

export function buildObsLayerUrl({
  origin = '',
  token,
  layerKey,
  matchId,
  position = 'top',
  duration = 5,
  style = 'crest',
  demo = false,
}) {
  const params = new URLSearchParams({
    layer: String(layerKey),
    scope: 'match',
    target_id: String(matchId),
  });
  if (style && style !== 'crest') {
    params.set('style', String(style));
  }
  if (position && position !== 'top') {
    params.set('position', String(position));
  }
  if (duration && Number(duration) !== 5) {
    params.set('duration', String(duration));
  }
  if (demo) {
    params.set('demo', '1');
  }
  return `${origin}/obs/${token}?${params.toString()}`;
}

export function createDemoEliminationPayload(eventData = null) {
  const sampleSquad = eventData?.standings?.[0] || null;
  const rank = sampleSquad?.eliminated_rank || Math.max(2, Number(eventData?.total_squads || 12));
  return {
    alertId: `demo-${Date.now()}`,
    team_id: sampleSquad?.team_id || 999,
    team_name: sampleSquad?.team_name || 'TEAM SOUL',
    team_short_name: sampleSquad?.team_short_name || 'SOUL',
    team_logo: sampleSquad?.team_logo || null,
    rank,
    kills: sampleSquad?.match_kills ?? sampleSquad?.kills ?? 6,
    placement_points: sampleSquad?.placement_points ?? 2,
    points: sampleSquad?.points ?? 8,
    alive_squads: Math.max(1, Number(eventData?.alive_squads ?? 10) - 1),
    total_squads: Number(eventData?.total_squads ?? 16),
    scope_label: eventData?.scope_label || 'MATCH 1',
    organizer_name: eventData?.organizer_name || 'TOURNAX ESPORTS',
    isDemo: true,
  };
}

