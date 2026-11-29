import type { AppLocale, TranslationTree } from '@Core/Localization';

export interface LocalizationProps {
    locale: AppLocale;
    fallbackLocale: AppLocale;
    availableLocales: AppLocale[];
    messages: Record<AppLocale, TranslationTree>;
}
