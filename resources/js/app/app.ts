import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

import { createEquilaVuetify } from './Core/UI/Vuetify';

import { initializeAppThemes } from './Core/Theme/themes';

import {
    createAppI18n,
    type LocalizationPayload,
} from './Core/Localization';

import {
    APP_THEME_FAMILIES,
    APP_THEMES,
    DEFAULT_APP_THEME,
    resolveAppTheme,
    type AppThemeFamily,
    type AppThemeMode,
} from './Core/Theme/themes';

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

const THEME_STORAGE_KEY = 'app-theme';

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
        initializeAppThemes(
            props.initialPage.props.systemThemes, 
            props.initialPage.props.systemSettings, 
        ); 

        const localization = props.initialPage.props
            .localization as LocalizationPayload;

        const i18n = createAppI18n(localization);
        const vuetify = createEquilaVuetify(localization);

        const defaultLocale = localization.locale;

        let activeThemeFamily: AppThemeFamily = DEFAULT_APP_THEME;
        let activeThemeMode: AppThemeMode = 'system';

        const colorSchemeQuery = window.matchMedia(
            '(prefers-color-scheme: dark)',
        );

        function applyThemePreferences(
            family: AppThemeFamily,
            mode: AppThemeMode,
        ): void {
            activeThemeFamily = family;
            activeThemeMode = mode;

            const theme = resolveAppTheme(
                family,
                mode,
                colorSchemeQuery.matches,
            );

            vuetify.theme.change(theme);

            window.localStorage.setItem(THEME_STORAGE_KEY, theme);

            document.documentElement.dataset.smTheme = theme;
            document.documentElement.style.colorScheme =
                theme.endsWith('-dark') ? 'dark' : 'light';
        }

        colorSchemeQuery.addEventListener('change', () => {
            if (activeThemeMode === 'system') {
                applyThemePreferences(
                    activeThemeFamily,
                    activeThemeMode,
                );
            }
        });

        function resetGuestPreferences(): void {
            i18n.global.locale.value = defaultLocale;
            vuetify.locale.current.value = defaultLocale;

            const storedTheme = window.localStorage.getItem(
                THEME_STORAGE_KEY,
            );

            const storedFamily = storedTheme
                && Object.hasOwn(APP_THEMES, storedTheme)
                ? storedTheme.replace(/-(light|dark)$/, '')
                : DEFAULT_APP_THEME;

            const family = Object.hasOwn(APP_THEME_FAMILIES, storedFamily)
                ? storedFamily as AppThemeFamily
                : DEFAULT_APP_THEME;

            applyThemePreferences(family, 'system');
        }

        function applyUserPreferences(user: AuthUserSettings): void {
            const settings = user.settings;

            if (!settings) {
                resetGuestPreferences();
                return;
            }

            i18n.global.locale.value = settings.locale_language;
            vuetify.locale.current.value = settings.locale_language;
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
                applyThemePreferences,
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

        router.on('navigate', event => {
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
