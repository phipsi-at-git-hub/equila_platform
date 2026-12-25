import { computed } from 'vue';
import { useTheme } from 'vuetify';

import {
    APP_THEME_FAMILIES,
    type AppThemeFamily,
    type AppThemeName,
} from '@Core/Theme/themes';

import { changeAppTheme } from '@Modules/Identity/UserSettings/Composables/useUserSettings';

export function useAppTheme() {
    const vuetifyTheme = useTheme();

    const currentTheme = computed(
        () => vuetifyTheme.global.name.value as AppThemeName,
    );

    const currentThemeFamily = computed<AppThemeFamily>(() => {
        const family = currentTheme.value.replace(/-(light|dark)$/, '');

        return Object.hasOwn(APP_THEME_FAMILIES, family)
            ? family as AppThemeFamily
            : 'meadow';
    });

    function applyTheme(family: AppThemeFamily): void {
        changeAppTheme(family);
    }

    return {
        currentTheme,
        currentThemeFamily,
        themes: APP_THEME_FAMILIES,
        applyTheme,
    };
}
