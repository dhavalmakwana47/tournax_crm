import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const BLADE_DASHBOARD_PATH = '/dashboard';

/**
 * Resolve role-appropriate dashboard destination and whether it requires full browser navigation.
 */
export function useDashboardDestination() {
  const page = usePage();
  const user = computed(() => page.props.auth?.user ?? null);

  const dashboardUrl = computed(() => {
    const roles = user.value?.roles || [];
    if (roles.includes('Organizer')) return '/organizer/dashboard';
    if (roles.includes('Player')) return '/player/dashboard';
    if (roles.includes('Super Admin') || roles.includes('Admin')) return BLADE_DASHBOARD_PATH;
    return '/';
  });

  const isBladeDashboard = computed(() => dashboardUrl.value === BLADE_DASHBOARD_PATH);

  return {
    user,
    dashboardUrl,
    isBladeDashboard,
  };
}

