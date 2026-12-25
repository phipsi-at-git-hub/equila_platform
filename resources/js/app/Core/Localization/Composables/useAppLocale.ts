import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import type { AppLocale } from './index';
import {
    changeAppLocale,
} from '@Modules/Identity/UserSettings/Composables/useUserSettings';

export interface AppLocaleOption {
    value: AppLocale;
    label: string;
    subtitle: string;
}

export const APP_LOCALES: AppLocaleOption[] = [
    {
        value: 'de-DE',
        label: 'Deutsch',
        subtitle: 'German',
    },
    {
        value: 'en-US',
        label: 'English',
        subtitle: 'English',
    },
];

export function useAppLocale() {
    const { locale: i18nLocale } = useI18n({
        useScope: 'global',
    });

    const currentLocale = computed(
        () => i18nLocale.value as AppLocale,
    );

    function applyLocale(locale: AppLocale): void {
        if (currentLocale.value === locale) {
            return;
        }

        const isUserLocale = changeAppLocale(locale);

        if (isUserLocale) {
            return;
        }

        router.post('/locale', {
            locale,
        }, {
            preserveScroll: true,
            preserveState: true,
        });
    }

    return {
        locales: APP_LOCALES,
        currentLocale,
        applyLocale,
    };
}
