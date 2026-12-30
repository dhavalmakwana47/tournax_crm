export const unwrapList = (val) => {
  if (!val) return [];
  if (Array.isArray(val)) return val;
  return val?.data || [];
};

export const getRounds = (stage) => unwrapList(stage?.rounds);
export const getGroups = (round) => unwrapList(round?.groups);
export const getMatches = (group) => unwrapList(group?.matches);
export const getGroupTeams = (group) => unwrapList(group?.teams);
export const getGroupPointSystems = (group) => unwrapList(group?.point_systems);
export const getTeamPlayers = (team) => unwrapList(team?.players);

export const pointSystemPresets = [
  {
    key: 'bgmi_10',
    label: 'BGMI / PUBG (10-Pt)',
    name: 'BGMI 10-Point System',
    kill_point: 1,
    rules: [
      { placement: 1, placement_points: 10 },
      { placement: 2, placement_points: 6 },
      { placement: 3, placement_points: 5 },
      { placement: 4, placement_points: 4 },
      { placement: 5, placement_points: 3 },
      { placement: 6, placement_points: 2 },
      { placement: 7, placement_points: 1 },
      { placement: 8, placement_points: 1 },
    ],
  },
  {
    key: 'classic_15',
    label: 'Classic (15-Pt)',
    name: 'Classic 15-Point System',
    kill_point: 1,
    rules: [
      { placement: 1, placement_points: 15 },
      { placement: 2, placement_points: 12 },
      { placement: 3, placement_points: 10 },
      { placement: 4, placement_points: 8 },
      { placement: 5, placement_points: 6 },
      { placement: 6, placement_points: 4 },
      { placement: 7, placement_points: 2 },
      { placement: 8, placement_points: 1 },
      { placement: 9, placement_points: 1 },
      { placement: 10, placement_points: 1 },
      { placement: 11, placement_points: 1 },
      { placement: 12, placement_points: 1 },
    ],
  },
  {
    key: 'freefire_12',
    label: 'Free Fire (12-Pt)',
    name: 'Free Fire 12-Point System',
    kill_point: 1,
    rules: [
      { placement: 1, placement_points: 12 },
      { placement: 2, placement_points: 9 },
      { placement: 3, placement_points: 8 },
      { placement: 4, placement_points: 7 },
      { placement: 5, placement_points: 6 },
      { placement: 6, placement_points: 5 },
      { placement: 7, placement_points: 4 },
      { placement: 8, placement_points: 3 },
      { placement: 9, placement_points: 2 },
      { placement: 10, placement_points: 1 },
    ],
  },
];

export const popularMaps = ['Erangel', 'Miramar', 'Sanhok', 'Vikendi'];

export const defaultStageTypes = [
  { value: 'qualifier', label: 'Qualifier' },
  { value: 'league', label: 'League' },
  { value: 'semi_final', label: 'Semi Final' },
  { value: 'grand_final', label: 'Grand Final' },
  { value: 'knockout', label: 'Knockout' },
  { value: 'swiss', label: 'Swiss' },
];

export const defaultStatuses = [
  { value: 'pending', label: 'Pending' },
  { value: 'active', label: 'Active' },
  { value: 'completed', label: 'Completed' },
];

export const defaultMatchStatuses = [
  { value: 'scheduled', label: 'Scheduled' },
  { value: 'live', label: 'Live' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' },
];

export const defaultPlayerRoles = [
  { value: 'igl', label: 'In-Game Leader (IGL)' },
  { value: 'fragger', label: 'Fragger' },
  { value: 'support', label: 'Support' },
  { value: 'sniper', label: 'Sniper' },
  { value: 'scout', label: 'Scout' },
];

export const formatMode = (mode) => {
  if (!mode) return 'Squad';
  return mode.charAt(0).toUpperCase() + mode.slice(1);
};

export const formatType = (type) => {
  if (!type) return 'Battle Royale';
  return type.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

export const formatStageType = (type) => {
  if (!type) return 'Qualifier';
  return type.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
};

export const formatGroupBadge = (name, order) => {
  if (!name) return order || 'A';
  const clean = name.replace(/Group\s*/i, '').trim();
  return clean.slice(0, 3).toUpperCase() || order;
};

export const formatDate = (val) => {
  if (!val) return 'TBD';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return val;
  const hasTime = typeof val === 'string'
    ? /T|\d:\d/.test(val)
    : (d.getHours() !== 0 || d.getMinutes() !== 0 || d.getSeconds() !== 0);
  if (!hasTime) {
    return d.toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
  }
  return d.toLocaleString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
};

export const toDatetimeLocal = (val) => {
  if (!val) return '';
  const d = new Date(val);
  if (Number.isNaN(d.getTime())) return '';
  const offsetMs = d.getTimezoneOffset() * 60000;
  return new Date(d.getTime() - offsetMs).toISOString().slice(0, 16);
};

export const formatScheduleRange = (startAt, endAt) => {
  const fmt = (val) => {
    if (!val) return '';
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      hour12: true,
    });
  };
  const start = fmt(startAt);
  const end = fmt(endAt);
  if (start && end) return `${start} – ${end}`;
  if (start) return `Starts ${start}`;
  if (end) return `Ends ${end}`;
  return '';
};

export const getStatusClass = (status) => {
  switch (status) {
    case 'active':
    case 'ongoing':
    case 'live':
      return 'bg-elevated border-line text-emerald-400';
    case 'published':
    case 'completed':
      return 'bg-elevated border-line text-zinc-300';
    default:
      return 'bg-elevated border-line text-zinc-400';
  }
};

export const getMatchStatusClass = (status) => {
  switch (status) {
    case 'live':
      return 'bg-elevated border-line text-emerald-400';
    case 'completed':
      return 'bg-elevated border-line text-zinc-300';
    case 'cancelled':
      return 'bg-elevated border-line text-red-400';
    default:
      return 'bg-elevated border-line text-zinc-400';
  }
};

export const getStageTypeClass = () => 'bg-elevated border-line text-zinc-300';

export const getStageTypeIcon = (type) => {
  switch (type) {
    case 'qualifier':
      return 'bi-lightning-charge';
    case 'league':
      return 'bi-table';
    case 'semi_final':
      return 'bi-diagram-3';
    case 'grand_final':
      return 'bi-trophy';
    case 'knockout':
      return 'bi-crosshair';
    case 'swiss':
      return 'bi-grid-3x3';
    default:
      return 'bi-flag';
  }
};

export const getPlayerRoleBadge = (role) => {
  const icon = (() => {
    switch ((role || '').toLowerCase()) {
      case 'igl':
        return 'bi-crown-fill';
      case 'fragger':
        return 'bi-crosshair';
      case 'sniper':
        return 'bi-bullseye';
      case 'support':
        return 'bi-shield-fill-check';
      case 'scout':
        return 'bi-binoculars-fill';
      default:
        return 'bi-person-fill';
    }
  })();

  const label = (() => {
    switch ((role || '').toLowerCase()) {
      case 'igl':
        return 'IGL';
      case 'fragger':
        return 'Fragger';
      case 'sniper':
        return 'Sniper';
      case 'support':
        return 'Support';
      case 'scout':
        return 'Scout';
      default:
        return role ? role.toUpperCase() : 'Player';
    }
  })();

  return {
    bg: 'bg-elevated border-line text-zinc-300',
    icon,
    label,
  };
};

export const openPicker = (event) => {
  if (event?.target && typeof event.target.showPicker === 'function') {
    try {
      event.target.showPicker();
    } catch {
      // Ignored on browsers that disallow programmatic picker
    }
  }
};

