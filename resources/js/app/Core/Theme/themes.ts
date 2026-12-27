export let DEFAULT_APP_THEME: string;
export let DEFAULT_APP_THEME_MODE: AppThemeMode;

export interface AppThemeDefinition {
    label: string;
    description: string;
}

export interface AppThemeBackendEntry {
    name: string;
    description: string;
    is_active: boolean;
}

export interface AppThemeSettings {
    default_theme: string;
    default_theme_mode: AppThemeMode;
}

export const APP_THEME_FAMILIES: Record<string, AppThemeDefinition> = {};

export type AppThemeFamily = string;

export type AppThemeMode = 'system' | 'light' | 'dark';

export type AppThemeVariant = 'light' | 'dark';

export type AppThemeName = `${string}-${AppThemeVariant}`;

export const APP_THEME_OPTIONS: {
    title: string;
    value: AppThemeFamily;
}[] = [];

export const APP_THEMES: Record<
    string,
    {
        label: string;
        family: string;
        dark: boolean;
    }
> = {};

export function initializeAppThemes(
    themes: AppThemeBackendEntry[],
    settings: AppThemeSettings,
): void {
    if (!Array.isArray(themes)) {
        throw new Error('System themes are missing from the Inertia page props.',);
    }

    if (!settings || typeof settings.default_theme !== 'string') {
        throw new Error('System settings are missing or invalid in the Inertia page props.',); 
    }
    
    Object.keys(APP_THEME_FAMILIES).forEach((key) => {
        delete APP_THEME_FAMILIES[key];
    });

    APP_THEME_OPTIONS.splice(0, APP_THEME_OPTIONS.length);

    Object.keys(APP_THEMES).forEach((key) => {
        delete APP_THEMES[key];
    });

    DEFAULT_APP_THEME = settings.default_theme;
    DEFAULT_APP_THEME_MODE = settings.default_theme_mode;

    themes.forEach(({ name, description, is_active }) => {
        let label = name.charAt(0).toUpperCase() + name.slice(1);
        label += (name === DEFAULT_APP_THEME) ? ' (Default)' : '';

        APP_THEME_FAMILIES[name] = {
            label: name,
            description,
        };

        if (is_active) {
            APP_THEME_OPTIONS.push({
                title: label,
                value: name,
            });
        }

        const familyLabel = name;

        APP_THEMES[`${name}-light`] = {
            label: `${familyLabel} · Light`,
            family: familyLabel,
            dark: false,
        };

        APP_THEMES[`${name}-dark`] = {
            label: `${familyLabel} · Dark`,
            family: familyLabel,
            dark: true,
        };
    });
}

export function resolveAppTheme(
    family: AppThemeFamily = DEFAULT_APP_THEME,
    mode: AppThemeMode = DEFAULT_APP_THEME_MODE,
    prefersDark = false,
): AppThemeName {
    const resolvedFamily = Object.hasOwn(APP_THEME_FAMILIES, family)
        ? family
        : DEFAULT_APP_THEME;

    const dark = mode === 'dark'
        || (mode === 'system' && prefersDark);

    return `${resolvedFamily}-${dark ? 'dark' : 'light'}`;
}
