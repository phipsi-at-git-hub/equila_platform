export const DEFAULT_APP_THEME = 'meadow' as const;
export const DEFAULT_APP_THEME_MODE = 'system' as const;

export const APP_THEME_FAMILIES = {
    meadow: {
        label: 'Meadow (Default)',
        description: 'The default Equila theme.',
    },
    pulse: {
        label: 'Pulse',
        description: 'The Pulse theme.',
    },
    vice: {
        label: 'Vice',
        description: 'The Vice theme.',
    }, 
    dune: {
        label: 'Dune', 
        description: 'The Dune theme', 
    }
} as const;

export type AppThemeFamily = keyof typeof APP_THEME_FAMILIES;

export type AppThemeMode = 'system' | 'light' | 'dark';

export type AppThemeVariant = 'light' | 'dark';

export type AppThemeName = `${AppThemeFamily}-${AppThemeVariant}`;

export const APP_THEME_OPTIONS = Object.entries(
    APP_THEME_FAMILIES,
).map(([value, details]) => ({
    title: details.label,
    value: value as AppThemeFamily,
}));

export const APP_THEMES: Record<
    AppThemeName,
    {
        label: string;
        family: string;
        dark: boolean;
    }
> = Object.fromEntries(
    Object.entries(APP_THEME_FAMILIES).flatMap(([family, details]) => [
        [
            `${family}-light`,
            {
                label: `${details.label.replace(' (Default)', '')} · Light`,
                family: details.label,
                dark: false,
            },
        ],
        [
            `${family}-dark`,
            {
                label: `${details.label.replace(' (Default)', '')} · Dark`,
                family: details.label,
                dark: true,
            },
        ],
    ]),
) as Record<
    AppThemeName,
    {
        label: string;
        family: string;
        dark: boolean;
    }
>;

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
