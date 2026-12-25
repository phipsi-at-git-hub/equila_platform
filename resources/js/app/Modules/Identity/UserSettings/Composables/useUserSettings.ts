import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

import { useAppFeedback } from '@Core/Feedback/Composables/useAppFeedback';

import type {
    AppThemeFamily,
    AppThemeMode,
} from '@Core/Theme/themes';

export type LocaleValue = 'de-DE' | 'en-US';

export type ThemeValue = AppThemeFamily;

export type ThemeModeValue = AppThemeMode;

export type PrivacyValue = 'public' | 'protected' | 'private';

export interface UserSettings {
    locale_language: LocaleValue;
    locale_date_format: LocaleValue;
    locale_number_format: LocaleValue;

    preferred_theme: ThemeValue;
    preferred_theme_mode: ThemeModeValue;

    notification_in_app: boolean;
    notification_email: boolean;
    notification_push: boolean;

    privacy_profile: PrivacyValue;
    privacy_profile_data: PrivacyValue;
    default_privacy_calendar: PrivacyValue;
}

export interface AuthUserSettings {
    id: string;
    settings: UserSettings | null;
}

export type NotificationSetting =
    | 'notification_in_app'
    | 'notification_email'
    | 'notification_push';

export type SavingState =
    | 'idle'
    | 'saving'
    | 'saved'
    | 'error';

type ValidationErrors = Record<string, string>;
type Translate = (key: string) => string;
type LocaleChangeHandler = (locale: LocaleValue) => void;
type ThemeChangeHandler = (
    family: ThemeValue,
    mode: ThemeModeValue,
) => void;

const SAVE_DEBOUNCE_MS = 500;
const SETTINGS_URL = '/personal/settings';

const EMPTY_SETTINGS: UserSettings = {
    locale_language: 'de-DE',
    locale_date_format: 'de-DE',
    locale_number_format: 'de-DE',

    preferred_theme: 'meadow',
    preferred_theme_mode: 'system',

    notification_in_app: true,
    notification_email: true,
    notification_push: false,

    privacy_profile: 'protected',
    privacy_profile_data: 'protected',
    default_privacy_calendar: 'protected',
};

const settings = reactive<UserSettings>({
    ...EMPTY_SETTINGS,
});

const active = ref(false);
const savingState = ref<SavingState>('idle');
const validationErrors = ref<ValidationErrors>({});

const { show, update, dismiss } = useAppFeedback();

let activeUserId: string | null = null;
let savedSnapshot = '';
let savedLocale: LocaleValue = EMPTY_SETTINGS.locale_language;
let saveTimer: ReturnType<typeof setTimeout> | null = null;
let isSaving = false;
let changedDuringRequest = false;
let feedbackId: number | null = null;
let requestGeneration = 0;
let suppressWatch = false;
let initialized = false;
let translate: Translate = key => key;
let onLocaleChange: LocaleChangeHandler = () => {};
let onThemeChange: ThemeChangeHandler = () => {};

function createSettingsSnapshot(source: UserSettings): UserSettings {
    return { ...source };
}

function serializeSettings(source: UserSettings): string {
    return JSON.stringify(createSettingsSnapshot(source));
}

function clearSaveTimer(): void {
    if (saveTimer !== null) {
        clearTimeout(saveTimer);
        saveTimer = null;
    }
}

function clearFeedback(): void {
    if (feedbackId !== null) {
        dismiss(feedbackId);
        feedbackId = null;
    }
}

function resetState(): void {
    requestGeneration++;

    clearSaveTimer();
    clearFeedback();

    active.value = false;
    activeUserId = null;
    savingState.value = 'idle';
    validationErrors.value = {};

    isSaving = false;
    changedDuringRequest = false;

    suppressWatch = true;
    Object.assign(settings, EMPTY_SETTINGS);
    suppressWatch = false;

    savedSnapshot = serializeSettings(settings);
    savedLocale = settings.locale_language;
}

function hasUnsavedChanges(): boolean {
    return serializeSettings(settings) !== savedSnapshot;
}

function scheduleSave(): void {
    clearSaveTimer();

    if (!active.value || !hasUnsavedChanges()) {
        return;
    }

    if (isSaving) {
        changedDuringRequest = true;
        return;
    }

    saveTimer = setTimeout(() => {
        saveTimer = null;
        save();
    }, SAVE_DEBOUNCE_MS);
}

function showSavingFeedback(): number {
    return show(translate('identity.settings.status.saving'), {
        status: 'idle',
        duration: 0,
    });
}

function updateFeedback(
    id: number,
    key: string,
    status: 'success' | 'fail',
): void {
    update(id, translate(key), {
        status,
        duration: 1800,
    });
}

function save(): void {
    if (
        !active.value
        || activeUserId === null
        || isSaving
        || !hasUnsavedChanges()
    ) {
        return;
    }

    const requestSnapshot = createSettingsSnapshot(settings);
    const userId = activeUserId;
    const generation = requestGeneration;

    isSaving = true;
    changedDuringRequest = false;

    savingState.value = 'saving';
    validationErrors.value = {};

    feedbackId = showSavingFeedback();

    const currentFeedbackId = feedbackId;

    router.put(SETTINGS_URL, requestSnapshot, {
        preserveScroll: true,
        preserveState: true,

        onSuccess: () => {
            if (generation !== requestGeneration || userId !== activeUserId) {
                return;
            }

            savedSnapshot = serializeSettings(requestSnapshot);
            savedLocale = requestSnapshot.locale_language;

            savingState.value = 'saved';
            validationErrors.value = {};

            if (currentFeedbackId !== null) {
                updateFeedback(
                    currentFeedbackId,
                    'identity.settings.status.saved',
                    'success',
                );
            }
        },

        onError: errors => {
            if (generation !== requestGeneration || userId !== activeUserId) {
                return;
            }

            validationErrors.value = errors as ValidationErrors;
            savingState.value = 'error';

            if (settings.locale_language === requestSnapshot.locale_language) {
                suppressWatch = true;
                settings.locale_language = savedLocale;
                suppressWatch = false;

                onLocaleChange(savedLocale);
            }

            if (currentFeedbackId !== null) {
                updateFeedback(
                    currentFeedbackId,
                    'identity.settings.status.error',
                    'fail',
                );
            }
        },

        onFinish: () => {
            if (generation !== requestGeneration || userId !== activeUserId) {
                return;
            }

            isSaving = false;
            feedbackId = null;

            if (changedDuringRequest && hasUnsavedChanges()) {
                scheduleSave();
            }
        },
    });
}

function initializeWatcher(): void {
    if (initialized) {
        return;
    }

    initialized = true;

    watch(
        settings,
        () => {
            if (suppressWatch || !active.value) {
                return;
            }

            validationErrors.value = {};

            if (!isSaving) {
                savingState.value = 'idle';
            }

            scheduleSave();
        },
        {
            deep: true,
            flush: 'sync',
        },
    );

    watch(
        () => settings.locale_language,
        locale => {
            if (suppressWatch || !active.value) {
                return;
            }

            onLocaleChange(locale);
        },
        {
            flush: 'sync',
        },
    );

    watch(
        () => [
            settings.preferred_theme,
            settings.preferred_theme_mode,
        ] as const,
        ([family, mode]) => {
            if (suppressWatch || !active.value) {
                return;
            }

            onThemeChange(family, mode);
        },
        {
            flush: 'sync',
        },
    );
}

export function initializeUserSettings(
    user: AuthUserSettings | null,
    translator: Translate,
    localeChangeHandler: LocaleChangeHandler,
    themeChangeHandler: ThemeChangeHandler,
): void {
    translate = translator;
    onLocaleChange = localeChangeHandler;
    onThemeChange = themeChangeHandler;

    initializeWatcher();

    if (!user) {
        resetState();
        return;
    }

    if (activeUserId === user.id && active.value) {
        return;
    }

    resetState();

    if (!user.settings) {
        return;
    }

    activeUserId = user.id;

    suppressWatch = true;
    Object.assign(settings, createSettingsSnapshot(user.settings));
    suppressWatch = false;

    savedSnapshot = serializeSettings(settings);
    savedLocale = settings.locale_language;
    active.value = true;

    onLocaleChange(settings.locale_language);
    onThemeChange(
        settings.preferred_theme,
        settings.preferred_theme_mode,
    );
}

export function changeAppLocale(locale: LocaleValue): boolean {
    if (active.value && activeUserId !== null) {
        settings.locale_language = locale;

        return true;
    }

    onLocaleChange(locale);

    return false;
}

export function changeAppTheme(family: ThemeValue): boolean {
    if (active.value && activeUserId !== null) {
        settings.preferred_theme = family;

        return true;
    }

    onThemeChange(family, 'system');

    return false;
}

export function useUserSettings() {
    if (!active.value || activeUserId === null) {
        throw new Error(
            'User settings are not available for the current user.',
        );
    }

    function toggleNotification(
        key: NotificationSetting,
        value?: boolean,
    ): void {
        settings[key] = typeof value === 'boolean'
            ? value
            : !settings[key];
    }

    return {
        settings,
        savingState,
        validationErrors,
        toggleNotification,
    };
}
