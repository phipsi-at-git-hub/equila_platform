import {
    onBeforeUnmount,
    reactive,
    ref,
    watch,
} from 'vue';

import { router } from '@inertiajs/vue3';

export type LocaleValue = 'de-DE' | 'en-US';

export type ThemeValue =
    | 'theme-1'
    | 'theme-2'
    | 'theme-3'
    | 'vice'
    | null;

export type ThemeModeValue = 'system' | 'light' | 'dark';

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

const SAVE_DEBOUNCE_MS = 500;

const SETTINGS_URL = '/personal/settings';

function createSettingsSnapshot(settings: UserSettings): UserSettings {
    return {
        locale_language: settings.locale_language,
        locale_date_format: settings.locale_date_format,
        locale_number_format: settings.locale_number_format,

        preferred_theme: settings.preferred_theme,
        preferred_theme_mode: settings.preferred_theme_mode,

        notification_in_app: settings.notification_in_app,
        notification_email: settings.notification_email,
        notification_push: settings.notification_push,

        privacy_profile: settings.privacy_profile,
        privacy_profile_data: settings.privacy_profile_data,
        default_privacy_calendar: settings.default_privacy_calendar,
    };
}

function serializeSettings(settings: UserSettings): string {
    return JSON.stringify(createSettingsSnapshot(settings));
}

export function useUserSettings(initialSettings: UserSettings) {
    const settings = reactive<UserSettings>(
        createSettingsSnapshot(initialSettings),
    );

    const savingState = ref<SavingState>('idle');

    const validationErrors = ref<ValidationErrors>({});

    let savedSnapshot = serializeSettings(settings);
    let saveTimer: ReturnType<typeof setTimeout> | null = null;

    let isSaving = false;
    let changedDuringRequest = false;

    function clearSaveTimer(): void {
        if (saveTimer !== null) {
            clearTimeout(saveTimer);
            saveTimer = null;
        }
    }

    function hasUnsavedChanges(): boolean {
        return serializeSettings(settings) !== savedSnapshot;
    }

    function scheduleSave(): void {
        clearSaveTimer();

        if (!hasUnsavedChanges()) {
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

    function save(): void {
        if (isSaving || !hasUnsavedChanges()) {
            return;
        }

        const requestSnapshot = createSettingsSnapshot(settings);

        isSaving = true;
        changedDuringRequest = false;

        savingState.value = 'saving';
        validationErrors.value = {};

        router.put(SETTINGS_URL, requestSnapshot, {
            preserveScroll: true,
            preserveState: true,

            onSuccess: () => {
                savedSnapshot = serializeSettings(requestSnapshot);

                savingState.value = 'saved';
                validationErrors.value = {};
            },

            onError: (errors) => {
                validationErrors.value = errors as ValidationErrors;
                savingState.value = 'error';
            },

            onFinish: () => {
                isSaving = false;

                /*
                 * Während des Requests vorgenommene Änderungen
                 * werden anschließend als eigener Request übertragen.
                 *
                 * Bei einem fehlgeschlagenen Request ohne weitere
                 * Änderungen wird dagegen nicht endlos erneut versucht,
                 * dieselben ungültigen Daten zu speichern.
                 */
                if (
                    changedDuringRequest
                    && hasUnsavedChanges()
                ) {
                    scheduleSave();
                }
            },
        });
    }

    function toggleNotification(
        key: NotificationSetting,
        value?: boolean,
    ): void {
        settings[key] = typeof value === 'boolean'
            ? value
            : !settings[key];
    }

    watch(
        settings,
        () => {
            validationErrors.value = {};

            if (!isSaving) {
                savingState.value = 'idle';
            }

            scheduleSave();
        },
        {
            deep: true,
        },
    );

    onBeforeUnmount(() => {
        clearSaveTimer();
    });

    return {
        settings,
        savingState,
        validationErrors,
        toggleNotification,
    };
}
