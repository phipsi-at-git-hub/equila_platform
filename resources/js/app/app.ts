import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

import { createEquilaVuetify } from './Core/UI/Vuetify';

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

createInertiaApp({
    resolve: async name => {
        const path = `./Modules/${name}.vue`;
        const importPage = pages[path];

        if (!importPage) {
            throw new Error(`Inertia page not found: ${path}`);
        }

        const page = await importPage();

        return page.default;
    },

    setup({ el, App, props, plugin }) {
        const initialProps = props.initialPage.props;

        const localization = initialProps
            .localization as LocalizationPayload;

        const i18n = createAppI18n(localization);
        const vuetify = createEquilaVuetify(localization);

        function syncUserSettings(pageProps: Record<string, unknown>): void {
            const auth = pageProps.auth as {
                user?: AuthUserSettings | null;
            } | undefined;

            initializeUserSettings(
                auth?.user ?? null,
                key => String(i18n.global.t(key)),
            );
        }

        syncUserSettings(initialProps);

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
