export function normalizeWhatsAppDigits(phone) {
  const digits = String(phone ?? '').replace(/\D+/g, '');
  return digits.length >= 7 ? digits : null;
}

export function buildRegistrationWhatsAppMessage({
  eventType = 'event',
  eventName = '',
  teamName = '',
  shortName = '',
  playerCount = 0,
  referenceCode = '',
  statusLabel = 'Pending Approval',
  lobbyLabel = '',
  lobbyDate = '',
}) {
  const typeLabel = eventType === 'scrim' ? 'Scrim' : 'Tournament';
  const teamDisplay = shortName ? `${teamName} [${shortName}]` : teamName;
  const lines = [
    `Hi! I have registered my squad on TournaX.`,
    '',
    `*${typeLabel}:* ${eventName}`,
  ];

  if (lobbyLabel || lobbyDate) {
    const lobbyParts = [lobbyLabel, lobbyDate].filter(Boolean).join(' · ');
    lines.push(`*Lobby:* ${lobbyParts}`);
  }

  lines.push(`*Team:* ${teamDisplay}`);
  lines.push(`*Players:* ${playerCount}`);

  if (referenceCode) {
    lines.push(`*Reg Code:* ${referenceCode}`);
  }

  lines.push(`*Status:* ${statusLabel}`);
  lines.push('');
  lines.push('Please confirm my registration. Thanks!');

  return lines.join('\n');
}

export function buildWhatsAppShareUrl(whatsappNumber, message) {
  const digits = normalizeWhatsAppDigits(whatsappNumber);
  if (!digits) return null;
  return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

