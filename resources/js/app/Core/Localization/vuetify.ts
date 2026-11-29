import { de, en } from 'vuetify/locale';
import type { AppLocale } from './i18n';

type VuetifyLocaleMessages = {
    [key: string]: string | VuetifyLocaleMessages;
};

const vuetifyMessages: Record<string, VuetifyLocaleMessages> = {
    'en-US': en,
    'de-DE': de,
};

export function getVuetifyLocale(
    locale: AppLocale,
    fallbackLocale: AppLocale,
    availableLocales: AppLocale[],
) {
    /*
    const messages = Object.fromEntries(
        Object.entries(vuetifyMessages).filter(
            ([locale]) => availableLocales.includes(locale),
        ),
    );
    */
    const messages: Record<string, VuetifyLocaleMessages> = {}; 

    for (const availableLocale of availableLocales) {
        const localMessages = vuetifyMessages[availableLocale]; 
        if (localMessages) {
            messages[availableLocale] = localMessages;
        }
    }

    const supportedVuetifyLocales = Object.keys(messages);
    const firstSupportedLocale = supportedVuetifyLocales[0]; 

    /*
    if (supportedVuetifyLocales.length === 0) {
        throw new Error('No supported Vuetify locale packages are available.',);
    }
    */
    
    if (!firstSupportedLocale) {
        throw new Error('No supported Vuetify locale packages are available.'); 
    }

    const resolvedFallbackLocale = messages[fallbackLocale] 
        ? fallbackLocale
        : firstSupportedLocale; 
    
    const resolvedLocale = messages[locale]
        ? locale
        : resolvedFallbackLocale; 
    
    return {
        locale: resolvedLocale,
        fallback: resolvedFallbackLocale,
        messages,
    };
}
