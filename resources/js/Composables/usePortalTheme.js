import { onMounted, ref } from 'vue';

const THEME_STORAGE_KEY = 'tournax_portal_theme';

const theme = ref('dark');
let initialized = false;

function applyThemeClass(nextTheme) {
  if (typeof document === 'undefined') return;
  const root = document.documentElement;
  root.classList.toggle('theme-light', nextTheme === 'light');
  root.dataset.theme = nextTheme;
}

export function usePortalTheme() {
  const setTheme = (nextTheme) => {
    const normalized = nextTheme === 'light' ? 'light' : 'dark';
    theme.value = normalized;
    applyThemeClass(normalized);
    try {
      window.localStorage.setItem(THEME_STORAGE_KEY, normalized);
    } catch {
      // Ignore storage access issues
    }
  };

  const toggleTheme = () => {
    setTheme(theme.value === 'dark' ? 'light' : 'dark');
  };

  onMounted(() => {
    if (initialized) {
      applyThemeClass(theme.value);
      return;
    }
    initialized = true;
    try {
      const saved = window.localStorage.getItem(THEME_STORAGE_KEY);
      if (saved === 'light' || saved === 'dark') {
        theme.value = saved;
      }
    } catch {
      theme.value = 'dark';
    }
    applyThemeClass(theme.value);
  });

  return {
    theme,
    isLight: () => theme.value === 'light',
    setTheme,
    toggleTheme,
  };
}

