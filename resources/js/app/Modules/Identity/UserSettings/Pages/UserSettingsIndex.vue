<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

const { t } = useI18n();

interface UserSettings {
    locale_language: string;
    locale_date_format: string;
    locale_number_format: string;

    preferred_theme: string | null;
    preferred_theme_mode: string;

    notification_in_app: boolean;
    notification_email: boolean;
    notification_push: boolean;

    privacy_profile: string;
    privacy_profile_data: string;
    default_privacy_calendar: string;
}

const props = defineProps<{
    settings: UserSettings;
}>();

const form = useForm<UserSettings>({
    ...props.settings,
});

const localeOptions = [
    { title: 'Deutsch', value: 'de-DE' },
    { title: 'English (US)', value: 'en-US' },
];

const themeOptions = [
    { title: 'Equila Standard', value: null },
    { title: 'Theme 1', value: 'theme-1' },
    { title: 'Theme 2', value: 'theme-2' },
    { title: 'Theme 3', value: 'theme-3' },
    { title: 'Vice', value: 'vice' },
];

const themeModeOptions = [
    { title: 'Systemstandard', value: 'system' },
    { title: 'Hell', value: 'light' },
    { title: 'Dunkel', value: 'dark' },
];

const privacyOptions = [
    {
        title: 'Öffentlich',
        value: 'public',
        description: 'Für alle sichtbar.',
    },
    {
        title: 'Geschützt',
        value: 'protected',
        description: 'Für verbundene Mitglieder innerhalb der Community sichtbar.',
    },
    {
        title: 'Privat',
        value: 'private',
        description: 'Nur für dich sichtbar.',
    },
];

function save(): void {
    form.put('/personal/settings', {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout :title="t('personal.settings.label.title')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        PERSÖNLICHES
                    </div>

                    <h1>Einstellungen</h1>
                    <h2>Deine Equila-Nutzung</h2>

                    <p>
                        Passe Equila an deine persönlichen Bedürfnisse an.
                    </p>
                </div>
            </header>

            <form @submit.prevent="save">
                <!-- Sprache und Region -->
                <section class="sm-dashboard-section">
                    <div class="sm-section-heading">
                        <div>
                            <h2>Sprache & Region</h2>
                            <p>
                                Lege fest, in welcher Sprache und mit welchen
                                regionalen Formaten Equila Inhalte darstellt.
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Regionale Einstellungen</h2>
                                <p>
                                    Die Formate können unabhängig voneinander
                                    festgelegt werden.
                                </p>
                            </div>

                            <v-icon icon="mdi-translate" size="24" />
                        </div>

                        <div class="pa-4">
                            <v-row>
                                <v-col cols="12" md="4">
                                    <v-select
                                        v-model="form.locale_language"
                                        :items="localeOptions"
                                        label="Anzeigesprache"
                                        variant="outlined"
                                        density="comfortable"
                                        :error-messages="form.errors.locale_language"
                                    />
                                </v-col>

                                <v-col cols="12" md="4">
                                    <v-select
                                        v-model="form.locale_date_format"
                                        :items="localeOptions"
                                        label="Datumsformat"
                                        variant="outlined"
                                        density="comfortable"
                                        :error-messages="form.errors.locale_date_format"
                                    />
                                </v-col>

                                <v-col cols="12" md="4">
                                    <v-select
                                        v-model="form.locale_number_format"
                                        :items="localeOptions"
                                        label="Zahlenformat"
                                        variant="outlined"
                                        density="comfortable"
                                        :error-messages="form.errors.locale_number_format"
                                    />
                                </v-col>
                            </v-row>
                        </div>
                    </div>
                </section>

                <!-- Erscheinungsbild -->
                <section class="sm-dashboard-section">
                    <div class="sm-section-heading">
                        <div>
                            <h2>Erscheinungsbild</h2>
                            <p>
                                Bestimme das Farbthema und den Darstellungsmodus
                                deiner Anwendung.
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Theme</h2>
                                <p>
                                    Wähle dein bevorzugtes Equila-Farbthema.
                                </p>
                            </div>

                            <v-icon icon="mdi-palette-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <v-row>
                                <v-col cols="12" md="6">
                                    <v-select
                                        v-model="form.preferred_theme"
                                        :items="themeOptions"
                                        label="Farbthema"
                                        variant="outlined"
                                        density="comfortable"
                                        :error-messages="form.errors.preferred_theme"
                                    />
                                </v-col>

                                <v-col cols="12" md="6">
                                    <v-select
                                        v-model="form.preferred_theme_mode"
                                        :items="themeModeOptions"
                                        label="Darstellungsmodus"
                                        variant="outlined"
                                        density="comfortable"
                                        :error-messages="form.errors.preferred_theme_mode"
                                    />
                                </v-col>
                            </v-row>

                            <p class="text-body-2 text-medium-emphasis">
                                Beim Systemstandard richtet sich der
                                Darstellungsmodus nach den Einstellungen
                                deines Betriebssystems.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Benachrichtigungen -->
                <section class="sm-dashboard-section">
                    <div class="sm-section-heading">
                        <div>
                            <h2>Benachrichtigungen</h2>
                            <p>
                                Entscheide, über welche Kanäle Equila dich
                                informieren darf.
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Benachrichtigungskanäle</h2>
                                <p>
                                    Du kannst die Kanäle unabhängig voneinander
                                    aktivieren oder deaktivieren.
                                </p>
                            </div>

                            <v-icon icon="mdi-bell-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <v-switch
                                v-model="form.notification_in_app"
                                label="In-App-Benachrichtigungen"
                                color="primary"
                                hide-details
                                inset
                            />

                            <v-divider class="my-2" />

                            <v-switch
                                v-model="form.notification_email"
                                label="E-Mail-Benachrichtigungen"
                                color="primary"
                                hide-details
                                inset
                            />

                            <v-divider class="my-2" />

                            <v-switch
                                v-model="form.notification_push"
                                label="Push-Benachrichtigungen"
                                color="primary"
                                hide-details
                                inset
                            />

                            <p class="mt-3 text-body-2 text-medium-emphasis">
                                Push-Benachrichtigungen setzen ein
                                entsprechend registriertes Endgerät voraus.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Datenschutz -->
                <section class="sm-dashboard-section">
                    <div class="sm-section-heading">
                        <div>
                            <h2>Datenschutz & Privatsphäre</h2>
                            <p>
                                Lege fest, wie deine persönlichen Informationen
                                und neu angelegte Kalender standardmäßig
                                sichtbar sein sollen.
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Sichtbarkeit</h2>
                                <p>
                                    Diese Einstellungen legen deine persönlichen
                                    Standardwerte fest.
                                </p>
                            </div>

                            <v-icon icon="mdi-shield-lock-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <v-select
                                v-model="form.privacy_profile"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                label="Sichtbarkeit meines Profils"
                                variant="outlined"
                                density="comfortable"
                                :error-messages="form.errors.privacy_profile"
                            />

                            <v-select
                                v-model="form.privacy_profile_data"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                label="Sichtbarkeit meiner Profildaten"
                                variant="outlined"
                                density="comfortable"
                                :error-messages="form.errors.privacy_profile_data"
                            />

                            <v-select
                                v-model="form.default_privacy_calendar"
                                :items="privacyOptions"
                                item-title="title"
                                item-value="value"
                                label="Standardsichtbarkeit neuer Kalender"
                                variant="outlined"
                                density="comfortable"
                                :error-messages="form.errors.default_privacy_calendar"
                            />

                            <p class="text-body-2 text-medium-emphasis">
                                Die Standardsichtbarkeit gilt beim Anlegen
                                neuer Kalender. Bereits vorhandene Kalender
                                werden dadurch nicht verändert.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Speichern -->
                <div class="d-flex justify-end align-center ga-3 mt-6">
                    <span
                        v-if="form.recentlySuccessful"
                        class="text-body-2 text-success"
                    >
                        Einstellungen gespeichert.
                    </span>

                    <v-btn
                        type="submit"
                        color="primary"
                        prepend-icon="mdi-content-save-outline"
                        :loading="form.processing"
                        :disabled="!form.isDirty"
                    >
                        Änderungen speichern
                    </v-btn>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
