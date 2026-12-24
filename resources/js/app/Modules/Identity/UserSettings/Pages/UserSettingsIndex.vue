<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';
import {
    useUserSettings,
    type UserSettings,
} from '../Composables/useUserSettings';

const props = defineProps<{
    settings: UserSettings;
}>();

const { t } = useI18n();

const {
    settings,
    savingState,
    validationErrors,
    toggleNotification,
} = useUserSettings(props.settings);

const localeLanguageOptions = computed(() => [
    {
        title: t('identity.settings.language.languages.german'),
        value: 'de-DE',
    },
    {
        title: t('identity.settings.language.languages.english_us'),
        value: 'en-US',
    },
]);

const dateFormatOptions = computed(() => {
    const exampleDate = new Date(2026, 11, 24);

    return [
        {
            title: `${new Intl.DateTimeFormat('de-DE').format(exampleDate)} – ${t('identity.settings.language.formats.german')}`,
            value: 'de-DE',
        },
        {
            title: `${new Intl.DateTimeFormat('en-US').format(exampleDate)} – ${t('identity.settings.language.formats.english_us')}`,
            value: 'en-US',
        },
    ];
});

const numberFormatOptions = computed(() => [
    {
        title: `${new Intl.NumberFormat('de-DE').format(1234.56)} – ${t('identity.settings.language.formats.german')}`,
        value: 'de-DE',
    },
    {
        title: `${new Intl.NumberFormat('en-US').format(1234.56)} – ${t('identity.settings.language.formats.english_us')}`,
        value: 'en-US',
    },
]);

const themeOptions = computed(() => [
    {
        title: t('identity.settings.appearance.themes.default'),
        value: null,
    },
    {
        title: 'Theme 1',
        value: 'theme-1',
    },
    {
        title: 'Theme 2',
        value: 'theme-2',
    },
    {
        title: 'Theme 3',
        value: 'theme-3',
    },
    {
        title: 'Vice',
        value: 'vice',
    },
]);

const themeModeOptions = computed(() => [
    {
        title: t('identity.settings.appearance.modes.system'),
        value: 'system',
    },
    {
        title: t('identity.settings.appearance.modes.light'),
        value: 'light',
    },
    {
        title: t('identity.settings.appearance.modes.dark'),
        value: 'dark',
    },
]);

const privacyOptions = computed(() => [
    {
        title: t('identity.settings.privacy.levels.public'),
        value: 'public',
    },
    {
        title: t('identity.settings.privacy.levels.protected'),
        value: 'protected',
    },
    {
        title: t('identity.settings.privacy.levels.private'),
        value: 'private',
    },
]);

const profilePrivacyHint = computed(() => {
    const value = settings.privacy_profile;

    return t(`identity.settings.privacy.profile_descriptions.${value}`);
});

const profileDataPrivacyHint = computed(() => {
    const value = settings.privacy_profile_data;

    return t(`identity.settings.privacy.profile_data_descriptions.${value}`);
});

const calendarPrivacyHint = computed(() => {
    const value = settings.default_privacy_calendar;

    return t(`identity.settings.privacy.calendar_descriptions.${value}`);
});

const savingStatus = computed(() => {
    switch (savingState.value) {
        case 'saving':
            return {
                icon: 'mdi-sync',
                text: t('identity.settings.status.saving'),
                class: 'is-saving',
            };

        case 'saved':
            return {
                icon: 'mdi-check-circle-outline',
                text: t('identity.settings.status.saved'),
                class: 'is-saved',
            };

        case 'error':
            return {
                icon: 'mdi-alert-circle-outline',
                text: t('identity.settings.status.error'),
                class: 'has-error',
            };

        default:
            return {
                icon: 'mdi-check-circle-outline',
                text: t('identity.settings.status.up_to_date'),
                class: 'is-idle',
            };
    }
});
</script>

<template>
    <AppLayout>
        <div class="sm-page">
            <div class="sm-page-heading">
                <div>
                    <h1>{{ t('identity.settings.title') }}</h1>
                    <p>
                        {{ t('identity.settings.description') }}
                    </p>
                </div>

                <div
                    class="settings-save-status"
                    :class="savingStatus.class"
                    role="status"
                    aria-live="polite"
                >
                    <v-icon
                        :icon="savingStatus.icon"
                        size="small"
                    />

                    <span>{{ savingStatus.text }}</span>
                </div>
            </div>

            <div class="settings-grid">
                <!-- Sprache & Region -->
                <section class="sm-panel settings-card">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>
                                {{ t('identity.settings.language.title') }}
                            </h2>

                            <p>
                                {{ t('identity.settings.language.description') }}
                            </p>
                        </div>

                        <v-icon
                            icon="mdi-translate"
                            size="large"
                        />
                    </div>

                    <div class="settings-card__content">
                        <v-select
                            v-model="settings.locale_language"
                            :label="t('identity.settings.language.display_language')"
                            :items="localeLanguageOptions"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                            :error-messages="validationErrors.locale_language"
                        />

                        <v-select
                            v-model="settings.locale_date_format"
                            :label="t('identity.settings.language.date_format')"
                            :items="dateFormatOptions"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                            :error-messages="validationErrors.locale_date_format"
                        />

                        <v-select
                            v-model="settings.locale_number_format"
                            :label="t('identity.settings.language.number_format')"
                            :items="numberFormatOptions"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                            :error-messages="validationErrors.locale_number_format"
                        />
                    </div>
                </section>

                <!-- Erscheinungsbild -->
                <section class="sm-panel settings-card">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>
                                {{ t('identity.settings.appearance.title') }}
                            </h2>

                            <p>
                                {{ t('identity.settings.appearance.description') }}
                            </p>
                        </div>

                        <v-icon
                            icon="mdi-palette-outline"
                            size="large"
                        />
                    </div>

                    <div class="settings-card__content">
                        <v-select
                            v-model="settings.preferred_theme"
                            :label="t('identity.settings.appearance.theme')"
                            :items="themeOptions"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                            :error-messages="validationErrors.preferred_theme"
                        />

                        <v-select
                            v-model="settings.preferred_theme_mode"
                            :label="t('identity.settings.appearance.mode')"
                            :items="themeModeOptions"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                            :error-messages="validationErrors.preferred_theme_mode"
                        />

                        <p class="settings-card__hint">
                            {{ t('identity.settings.appearance.mode_hint') }}
                        </p>
                    </div>
                </section>

                <!-- Benachrichtigungen -->
                <section class="sm-panel settings-card">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>
                                {{ t('identity.settings.notifications.title') }}
                            </h2>

                            <p>
                                {{ t('identity.settings.notifications.description') }}
                            </p>
                        </div>

                        <v-icon
                            icon="mdi-bell-outline"
                            size="large"
                        />
                    </div>

                    <div class="settings-card__content settings-toggle-list">
                        <div
                            class="settings-toggle-row"
                            role="button"
                            tabindex="0"
                            @click="toggleNotification('notification_in_app')"
                            @keydown.enter.prevent="toggleNotification('notification_in_app')"
                            @keydown.space.prevent="toggleNotification('notification_in_app')"
                        >
                            <v-switch
                                :model-value="settings.notification_in_app"
                                :aria-label="t('identity.settings.notifications.in_app')"
                                color="primary"
                                density="comfortable"
                                hide-details
                                @click.stop
                                @update:model-value="toggleNotification('notification_in_app', $event)"
                            />

                            <div class="settings-toggle-row__content">
                                <span>
                                    {{ t('identity.settings.notifications.in_app') }}
                                </span>

                                <small>
                                    {{ t('identity.settings.notifications.in_app_description') }}
                                </small>
                            </div>
                        </div>

                        <div
                            class="settings-toggle-row"
                            role="button"
                            tabindex="0"
                            @click="toggleNotification('notification_email')"
                            @keydown.enter.prevent="toggleNotification('notification_email')"
                            @keydown.space.prevent="toggleNotification('notification_email')"
                        >
                            <v-switch
                                :model-value="settings.notification_email"
                                :aria-label="t('identity.settings.notifications.email')"
                                color="primary"
                                density="comfortable"
                                hide-details
                                @click.stop
                                @update:model-value="toggleNotification('notification_email', $event)"
                            />

                            <div class="settings-toggle-row__content">
                                <span>
                                    {{ t('identity.settings.notifications.email') }}
                                </span>

                                <small>
                                    {{ t('identity.settings.notifications.email_description') }}
                                </small>
                            </div>
                        </div>

                        <div
                            class="settings-toggle-row"
                            role="button"
                            tabindex="0"
                            @click="toggleNotification('notification_push')"
                            @keydown.enter.prevent="toggleNotification('notification_push')"
                            @keydown.space.prevent="toggleNotification('notification_push')"
                        >
                            <v-switch
                                :model-value="settings.notification_push"
                                :aria-label="t('identity.settings.notifications.push')"
                                color="primary"
                                density="comfortable"
                                hide-details
                                @click.stop
                                @update:model-value="toggleNotification('notification_push', $event)"
                            />

                            <div class="settings-toggle-row__content">
                                <span>
                                    {{ t('identity.settings.notifications.push') }}
                                </span>

                                <small>
                                    {{ t('identity.settings.notifications.push_description') }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="validationErrors.notification_in_app || validationErrors.notification_email || validationErrors.notification_push"
                        class="settings-card__error"
                    >
                        {{ t('identity.settings.status.validation_error') }}
                    </p>
                </section>

                <!-- Datenschutz -->
                <section class="sm-panel settings-card">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>
                                {{ t('identity.settings.privacy.title') }}
                            </h2>

                            <p>
                                {{ t('identity.settings.privacy.description') }}
                            </p>
                        </div>

                        <v-icon
                            icon="mdi-shield-lock-outline"
                            size="large"
                        />
                    </div>

                    <div class="settings-card__content">
                        <div>
                            <v-select
                                v-model="settings.privacy_profile"
                                :label="t('identity.settings.privacy.profile')"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                variant="outlined"
                                density="comfortable"
                                hide-details
                                :error-messages="validationErrors.privacy_profile"
                            />

                            <p class="settings-card__hint">
                                {{ profilePrivacyHint }}
                            </p>
                        </div>

                        <div>
                            <v-select
                                v-model="settings.privacy_profile_data"
                                :label="t('identity.settings.privacy.profile_data')"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                variant="outlined"
                                density="comfortable"
                                hide-details
                                :error-messages="validationErrors.privacy_profile_data"
                            />

                            <p class="settings-card__hint">
                                {{ profileDataPrivacyHint }}
                            </p>
                        </div>

                        <div>
                            <v-select
                                v-model="settings.default_privacy_calendar"
                                :label="t('identity.settings.privacy.default_calendar')"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                variant="outlined"
                                density="comfortable"
                                hide-details
                                :error-messages="validationErrors.default_privacy_calendar"
                            />

                            <p class="settings-card__hint">
                                {{ calendarPrivacyHint }}
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.25rem;
    align-items: stretch;
}

.settings-card {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.settings-card__content {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.settings-card__hint {
    margin: 0.4rem 0 0;
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.8rem;
    line-height: 1.4;
}

.settings-card__error {
    margin: 0;
    color: rgb(var(--v-theme-error));
    font-size: 0.8rem;
}

.settings-save-status {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.45rem;
    flex-shrink: 0;
    font-size: 0.85rem;
    transition: color 160ms ease;
}

.settings-save-status.is-idle {
    color: rgb(var(--v-theme-on-surface-variant));
}

.settings-save-status.is-saving {
    color: rgb(var(--v-theme-primary));
}

.settings-save-status.is-saved {
    color: rgb(var(--v-theme-success));
}

.settings-save-status.has-error {
    color: rgb(var(--v-theme-error));
}

.settings-toggle-list {
    gap: 0.5rem;
}

.settings-toggle-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.55rem 0.75rem;
    margin: 0 -0.75rem;
    border-radius: 0.65rem;
    cursor: pointer;
    transition:
        background-color 160ms ease,
        box-shadow 160ms ease,
        transform 160ms ease;
}

.settings-toggle-row:hover {
    background-color: rgba(var(--v-theme-primary), 0.07);
    box-shadow: 0 2px 9px rgba(0, 0, 0, 0.07);
}

.settings-toggle-row:active {
    transform: scale(0.995);
}

.settings-toggle-row:focus-visible {
    outline: 2px solid rgb(var(--v-theme-primary));
    outline-offset: 2px;
}

.settings-toggle-row :deep(.v-selection-control) {
    flex: 0 0 auto;
    min-height: auto;
}

.settings-toggle-row__content {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}

.settings-toggle-row__content span {
    font-size: 0.925rem;
    font-weight: 500;
}

.settings-toggle-row__content small {
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.775rem;
    line-height: 1.4;
}

@media (max-width: 767px) {
    .settings-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .sm-page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .settings-save-status {
        justify-content: flex-start;
    }
}
</style>
