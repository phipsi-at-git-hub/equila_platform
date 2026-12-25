import { computed } from 'vue';
import { useTheme } from 'vuetify';

import {
    APP_THEME_FAMILIES,
    type AppThemeFamily,
} from '@Core/Theme/themes';

import { changeAppTheme } from '@Modules/Identity/UserSettings/Composables/useUserSettings';

export function useAppTheme() {
    const vuetifyTheme = useTheme();

    const currentThemeFamily = computed<AppThemeFamily>(() => {
        const family = vuetifyTheme.global.name.value.replace(
            /-(light|dark)$/,
            '',
        );

        return Object.hasOwn(APP_THEME_FAMILIES, family)
            ? family as AppThemeFamily
            : 'meadow';
    });

    return {
        currentThemeFamily,
        applyTheme: changeAppTheme,
    };
}
