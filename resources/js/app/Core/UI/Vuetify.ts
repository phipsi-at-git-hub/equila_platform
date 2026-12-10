
import { createVuetify } from 'vuetify';

import { getVuetifyLocale } from '@Core/Localization';
import type { LocalizationPayload } from '@Core/Localization';

export type AppThemeName =
    | 'meadow-light'
    | 'meadow-dark'
    | 'pulse-light'
    | 'pulse-dark'
    | 'vice-light'
    | 'vice-dark';

export const APP_THEMES: Record<AppThemeName, {
    label: string;
    family: string;
    dark: boolean;
}> = {
    'meadow-light': { label: 'Meadow · Light', family: 'Meadow', dark: false },
    'meadow-dark': { label: 'Meadow · Dark', family: 'Meadow', dark: true },
    'pulse-light': { label: 'Pulse · Light', family: 'Pulse', dark: false },
    'pulse-dark': { label: 'Pulse · Dark', family: 'Pulse', dark: true },
    'vice-light': { label: 'Vice · Light', family: 'Vice', dark: false },
    'vice-dark': { label: 'Vice · Dark', family: 'Vice', dark: true },
};

const THEME_COLOR_TOKENS = {
    background: '--sm-theme-background-rgb',
    surface: '--sm-theme-surface-rgb',
    'surface-variant': '--sm-theme-surface-soft-rgb',

    primary: '--sm-theme-primary-rgb',
    secondary: '--sm-theme-secondary-rgb',
    accent: '--sm-theme-accent-rgb',

    success: '--sm-theme-success-rgb',
    warning: '--sm-theme-warning-rgb',
    error: '--sm-theme-error-rgb',
    info: '--sm-theme-info-rgb',

    'on-background': '--sm-theme-text-rgb',
    'on-surface': '--sm-theme-text-rgb',
    'on-surface-variant': '--sm-theme-text-muted-rgb',

    'on-primary': '--sm-theme-on-primary-rgb',
    'on-secondary': '--sm-theme-on-secondary-rgb',
    'on-accent': '--sm-theme-on-accent-rgb',

    'on-success': '--sm-theme-on-primary-rgb',
    'on-warning': '--sm-theme-on-primary-rgb',
    'on-error': '--sm-theme-on-error-rgb',
    'on-info': '--sm-theme-on-info-rgb',

    'surface-tint': '--sm-theme-primary-rgb',
} as const;

type VuetifyThemeColors = Record<string, string>;

function getThemeColors(themeName: AppThemeName): VuetifyThemeColors {
    if (typeof document === 'undefined') {
        return {};
    }

    const themeElement = document.createElement('div');

    themeElement.className = `v-theme--${themeName}`;
    document.body.appendChild(themeElement);

    const styles = window.getComputedStyle(themeElement);

    const colors = Object.fromEntries(
        Object.entries(THEME_COLOR_TOKENS)
            .filter((entry): entry is [string, string] => entry[1] !== null)
            .map(([colorName, token]) => {
                const value = styles.getPropertyValue(token).trim();

                if (!value) {
                    throw new Error(
                        `Missing theme token "${token}" for theme "${themeName}".`,
                    );
                }

                return [colorName, `rgb(${value})`];
            }),
    );

    const onError = styles.getPropertyValue('--sm-theme-text-rgb').trim();
    const onInfo = styles.getPropertyValue('--sm-theme-text-rgb').trim();

    colors['on-error'] = `rgb(${onError})`;
    colors['on-info'] = `rgb(${onInfo})`;

    document.body.removeChild(themeElement);

    return colors;
}

function getInitialTheme(): AppThemeName {
    if (typeof window === 'undefined') {
        return 'meadow-light';
    }

    const stored = window.localStorage.getItem('app-theme');

    return stored && Object.hasOwn(APP_THEMES, stored)
        ? stored as AppThemeName
        : 'meadow-light';
}

export function createEquilaVuetify(localization: LocalizationPayload) {
    const defaultTheme = getInitialTheme();

    const themes = Object.fromEntries(
        Object.entries(APP_THEMES).map(([name, theme]) => [
            name,
            {
                dark: theme.dark,
                colors: getThemeColors(name as AppThemeName),
            },
        ]),
    );

    return createVuetify({
        theme: {
            defaultTheme,
            themes,
        },

        locale: getVuetifyLocale(
            localization.locale,
            localization.fallbackLocale,
            localization.availableLocales,
        ),

        defaults: {
            VCard: {
                rounded: 'lg',
            },
            VTextField: {
                variant: 'outlined',
                density: 'comfortable',
            },
            VSelect: {
                variant: 'outlined',
                density: 'comfortable',
            },
        },
    });
}
