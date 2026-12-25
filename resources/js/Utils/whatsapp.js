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

export function resolvePublicUrl(path) {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  if (typeof window !== 'undefined' && window.location?.origin) {
    return `${window.location.origin}${path.startsWith('/') ? path : `/${path}`}`;
  }
  return path;
}

export function buildInquiryWhatsAppMessage({
  eventType = 'tournament',
  eventName = '',
  pageUrl = '',
} = {}) {
  const typeLabel = eventType === 'scrim' ? 'scrim' : 'tournament';
  const lines = [
    eventName
      ? `[TournaX] Hi! I saw your ${typeLabel} "${eventName}" on TournaX and have a question.`
      : `[TournaX] Hi! I found your ${typeLabel} on TournaX and have a question.`,
  ];

  if (pageUrl) {
    lines.push('', `Link: ${pageUrl}`);
  }

  return lines.join('\n');
}

export function buildInquiryWhatsAppUrl({
  whatsappNumber,
  eventType = 'tournament',
  eventName = '',
  pagePath = '',
} = {}) {
  const pageUrl = resolvePublicUrl(pagePath);
  return buildWhatsAppShareUrl(
    whatsappNumber,
    buildInquiryWhatsAppMessage({ eventType, eventName, pageUrl }),
  );
}

