/**
 * Load all Vuetify component styles eagerly.
 *
 * JavaScript components remain lazy-loaded.
 * Only their CSS is loaded globally during application startup.
 */
import.meta.glob(
    '/node_modules/vuetify/lib/components/**/*.css',
    { eager: true },
);
