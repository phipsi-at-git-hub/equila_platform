import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

import { createEquilaVuetify } from './Core/UI/Vuetify';
import type { AppThemeName } from './Core/UI/Vuetify';

import {
    createAppI18n,
    type LocalizationPayload,
} from './Core/Localization';

import {
    initializeUserSettings,
    type AuthUserSettings,
} from './Modules/Identity/UserSettings/Composables/useUserSettings';

import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import '@Core/UI/vuetify-component-styles';
import '../../css/app.css';

const pages = import.meta.glob<{ default: DefineComponent }>(
    './Modules/**/*.vue',
);

const DEFAULT_THEME: AppThemeName = 'meadow-light';
const THEME_STORAGE_KEY = 'app-theme';

function getThemeName(
    settings: AuthUserSettings['settings'],
): AppThemeName {
    const family = settings?.preferred_theme ?? 'meadow';
    const mode = settings?.preferred_theme_mode ?? 'system';

    const prefersDark = window.matchMedia(
        '(prefers-color-scheme: dark)',
    ).matches;

    const dark = mode === 'dark' || (mode === 'system' && prefersDark);

    const normalizedFamily = (
        ['meadow', 'pulse', 'vice'].includes(family)
            ? family
            : 'meadow'
    );

    return `${normalizedFamily}-${dark ? 'dark' : 'light'}` as AppThemeName;
}

createInertiaApp({
    resolve: async (name) => {
        const path = `./Modules/${name}.vue`;
        const importPage = pages[path];

        if (!importPage) {
            throw new Error(`Inertia page not found: ${path}`);
        }

        const page = await importPage();

        return page.default;
    },

    setup({ el, App, props, plugin }) {
        const localization = props.initialPage.props
            .localization as LocalizationPayload;

        const i18n = createAppI18n(localization);
        const vuetify = createEquilaVuetify(localization);

        const defaultLocale = localization.locale;

        function resetGuestPreferences(): void {
            i18n.global.locale.value = defaultLocale;
            vuetify.locale.current.value = defaultLocale;
            vuetify.theme.global.name.value = DEFAULT_THEME;

            window.localStorage.removeItem(THEME_STORAGE_KEY);
        }

        function applyUserPreferences(
            user: AuthUserSettings,
        ): void {
            const settings = user.settings;

            if (!settings) {
                resetGuestPreferences();
                return;
            }

            i18n.global.locale.value = settings.locale_language;
            vuetify.locale.current.value = settings.locale_language;

            const theme = getThemeName(settings);

            vuetify.theme.global.name.value = theme;
            window.localStorage.setItem(THEME_STORAGE_KEY, theme);
        }

        function syncUserSettings(
            pageProps: Record<string, unknown>,
        ): void {
            const auth = pageProps.auth as {
                user?: AuthUserSettings | null;
            } | undefined;

            const user = auth?.user ?? null;

            initializeUserSettings(
                user,
                key => String(i18n.global.t(key)),
                locale => {
                    i18n.global.locale.value = locale;
                    vuetify.locale.current.value = locale;
                },
            );

            if (user) {
                applyUserPreferences(user);
            } else {
                resetGuestPreferences();
            }
        }

        syncUserSettings(
            props.initialPage.props as Record<string, unknown>,
        );

        router.on('navigate', (event) => {
            syncUserSettings(
                event.detail.page.props as Record<string, unknown>,
            );
        });

        createApp({
            render: () => h(App, props),
        })
            .use(plugin)
            .use(vuetify)
            .use(i18n)
            .mount(el);
    },
});
