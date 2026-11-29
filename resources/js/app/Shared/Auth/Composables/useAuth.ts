import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import type { SharedPageProps } from '@Shared/Inertia/Types/shared-page.types';

export function useAuth() {
    const page = usePage<SharedPageProps>();

    const user = computed(
        () => page.props.auth.user,
    );

    const isAuthenticated = computed(
        () => user.value !== null,
    );

    return {
        user,
        isAuthenticated,
    };
}
