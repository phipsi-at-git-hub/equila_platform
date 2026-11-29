import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import type { SharedPageProps } from '@Shared/Inertia/Types/shared-page.types';

export function useLocalization() {
    const page = usePage<SharedPageProps>();

    const locale = computed(
        () => page.props.localization.locale,
    );

    const fallbackLocale = computed(
        () => page.props.localization.fallbackLocale,
    );

    const availableLocales = computed(
        () => page.props.localization.availableLocales,
    );

    const messages = computed(
        () => page.props.localization.messages,
    );

    return {
        locale,
        fallbackLocale,
        availableLocales,
        messages,
    };
}
