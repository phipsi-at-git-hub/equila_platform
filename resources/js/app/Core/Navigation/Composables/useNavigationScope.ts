import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export type NavigationScope =
    | 'personal'
    | 'community'
    | 'stable'
    | 'club';

export function useNavigationScope() {
    const page = usePage();

    const currentPath = computed(() => {
        const path = page.url.split('?')[0];

        return path.replace(/\/+$/, '') || '/';
    });

    const scope = computed<NavigationScope>(() => {
        const path = currentPath.value;

        if (path === '/community' || path.startsWith('/community/')) {
            return 'community';
        }

        if (path === '/stable' || path.startsWith('/stable/')) {
            return 'stable';
        }

        if (path === '/club' || path.startsWith('/club/')) {
            return 'club';
        }

        return 'personal';
    });

    return {
        currentPath,
        scope,
    };
}
