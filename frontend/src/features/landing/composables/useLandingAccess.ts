import { computed } from 'vue';
import { useAuthStore } from '@/features/auth/stores/authStore';

export function useLandingAccess() {
  const auth = useAuthStore();
  const action = computed(() =>
    auth.isAuthenticated
      ? {
          label: 'Ir a mi panel',
          to: { name: auth.user?.role === 'admin' ? 'admin.dashboard' : 'dashboard' },
        }
      : { label: 'Crear cuenta', to: { name: 'register' } },
  );
  return { action, isAuthenticated: computed(() => auth.isAuthenticated) };
}
