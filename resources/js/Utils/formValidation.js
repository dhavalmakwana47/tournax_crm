export function sanitizeNumericDigits(value, maxLength = 18) {
  return String(value ?? '').replace(/\D+/g, '').slice(0, maxLength);
}

export function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(email ?? '').trim());
}

export function validateStrongPassword(password) {
  const value = String(password ?? '');
  if (value.length < 8) {
    return 'Password must be at least 8 characters long.';
  }
  if (!/[a-z]/.test(value) || !/[A-Z]/.test(value) || !/\d/.test(value) || !/[^A-Za-z0-9]/.test(value)) {
    return 'Password must include uppercase, lowercase, a number, and a symbol.';
  }

  return null;
}

export function validateNumericUid(value, { required = true, min = 2, max = 18 } = {}) {
  const trimmed = String(value ?? '').trim();
  if (trimmed === '') {
    return required ? `Game UID is required (${min}–${max} digits).` : null;
  }
  if (!new RegExp(`^\\d{${min},${max}}$`).test(trimmed)) {
    return `Game UID must contain only ${min} to ${max} digits (numbers only).`;
  }

  return null;
}

export function validatePlayerIgn(value, { required = true, max = 20 } = {}) {
  const trimmed = String(value ?? '').trim();
  if (trimmed === '') {
    return required ? 'Player In-Game Name (IGN) is required.' : null;
  }
  if (trimmed.length > max) {
    return `Player In-Game Name (IGN) must not exceed ${max} characters.`;
  }

  return null;
}

export function validateUsernameHandle(value, { required = true, min = 3, max = 50, allowDot = false } = {}) {
  const trimmed = String(value ?? '').trim();
  if (trimmed === '') {
    return required ? 'Username is required.' : null;
  }
  if (trimmed.length < min || trimmed.length > max) {
    return `Username must be between ${min} and ${max} characters.`;
  }
  const regex = allowDot ? /^[A-Za-z0-9._-]+$/ : /^[A-Za-z0-9_-]+$/;
  if (!regex.test(trimmed)) {
    return allowDot
      ? 'Username may only contain letters, numbers, dots, underscores, or hyphens.'
      : 'Username may only contain letters, numbers, underscores, or hyphens.';
  }

  return null;
}

export function applyValidationErrors(form, errors) {
  form.clearErrors();
  const entries = Object.entries(errors).filter(([, msg]) => Boolean(msg));
  if (entries.length === 0) {
    return true;
  }

  for (const [field, message] of entries) {
    form.setError(field, message);
  }

  return false;
}

