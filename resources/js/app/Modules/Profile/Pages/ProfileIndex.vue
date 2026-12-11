
<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Link } from '@inertiajs/vue3';

import {
    useProfile,
    type ProfileUser,
    type ProfilePerson,
} from '../Composables/useProfile';

import AppLayout from '@Core/Layouts/AppLayout.vue';

const { t } = useI18n();

const props = defineProps<{
    user: ProfileUser;
    person: ProfilePerson | null;
}>();

const {
    fullName,
    displayName,
    initials,
    formattedBirthDate,
    formattedAddresses,
} = useProfile(
    () => props.user,
    () => props.person,
);
</script>

<style scoped>
.profile-data-grid {
    align-items: stretch;
}

.profile-data-grid > .sm-panel {
    height: 100%;
    min-width: 0;
}

.profile-address {
    white-space: pre-line;
}
</style>

<template>
    <AppLayout :title="t('profile.label.title')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        {{ t('profile.label.eyebrow').toUpperCase() }}
                    </div>

                    <h1>{{ t('profile.label.title') }}</h1>
                    <h2>{{ displayName }}</h2>

                    <p>{{ t('profile.label.description') }}</p>
                </div>
            </header>

            <!-- Profilübersicht -->
            <section class="sm-dashboard-section">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Persönliche Übersicht</h2>
                            <p>Deine persönlichen Angaben bei Equila.</p>
                        </div>

                        <v-icon icon="mdi-account-circle-outline" size="24" />
                    </div>

                    <div class="d-flex align-center ga-5 flex-wrap pa-4">
                        <v-avatar size="88" color="primary" variant="tonal">
                            <span class="text-h4">
                                {{ initials }}
                            </span>
                        </v-avatar>

                        <div>
                            <h3 class="text-h5 font-weight-semibold">
                                {{ user.username }}
                            </h3>

                            <p class="text-medium-emphasis">
                                {{ user.login_email?.email ?? '–' }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Persönliche Daten -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Persönliche Daten</h2>
                        <p>Deine persönlichen Stammdaten und Kontaktdaten.</p>
                    </div>

                    <Link href="/profile/edit">
                        <v-btn
                            variant="text"
                            prepend-icon="mdi-pencil-outline"
                        >
                            Bearbeiten
                        </v-btn>
                    </Link>
                </div>

                <div class="sm-dashboard-lower profile-data-grid">
                    <!-- Stammdaten -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Stammdaten</h2>
                                <p>Deine grundlegenden persönlichen Angaben.</p>
                            </div>

                            <v-icon icon="mdi-card-account-details-outline" size="24" />
                        </div>

                        <v-list v-if="person" bg-color="transparent">
                            <v-list-item
                                title="Vorname"
                                :subtitle="person.first_name || '–'"
                                prepend-icon="mdi-account-outline"
                            />

                            <v-list-item
                                title="Nachname"
                                :subtitle="person.last_name || '–'"
                                prepend-icon="mdi-account-outline"
                            />

                            <v-list-item
                                title="Geburtsdatum"
                                :subtitle="formattedBirthDate ?? t('application.general.label.not_specified')"
                                prepend-icon="mdi-calendar-outline"
                            />

                            <v-list-item
                                title="Geschlecht"
                                :subtitle="t('application.general.label.' + person.gender) || t('application.general.label.not_specified')"
                                prepend-icon="mdi-account-outline"
                            />
                        </v-list>

                        <div v-else class="pa-4 text-medium-emphasis">
                            Keine Personendaten vorhanden.
                        </div>
                    </div>

                    <!-- Kontaktdaten -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Kontaktdaten</h2>
                                <p>So kannst du erreicht werden.</p>
                            </div>

                            <v-icon icon="mdi-card-account-phone-outline" size="24" />
                        </div>

                        <div v-if="person">
                            <v-list bg-color="transparent">
                                <!-- E-Mail-Adressen -->
                                <v-list-subheader>
                                    E-Mail-Adressen
                                </v-list-subheader>

                                <v-list-item
                                    v-for="email in person.emails"
                                    :key="email.id"
                                    :title="email.email"
                                    prepend-icon="mdi-email-outline"
                                >
                                    <template #append>
                                        <div class="d-flex ga-1">
                                            <v-chip
                                                v-if="email.is_primary"
                                                size="x-small"
                                                color="primary"
                                                variant="tonal"
                                            >
                                                Primär
                                            </v-chip>

                                            <v-chip
                                                v-if="email.is_login"
                                                size="x-small"
                                                color="success"
                                                variant="tonal"
                                            >
                                                Login
                                            </v-chip>
                                        </div>
                                    </template>
                                </v-list-item>

                                <v-list-item
                                    v-if="person.emails.length === 0"
                                    title="Keine E-Mail-Adressen hinterlegt"
                                    prepend-icon="mdi-email-outline"
                                />

                                <!-- Telefonnummern -->
                                <v-divider class="my-2" />

                                <v-list-subheader>
                                    Telefonnummern
                                </v-list-subheader>

                                <v-list-item
                                    v-for="phone in person.phone_numbers"
                                    :key="phone.id"
                                    :title="phone.phone_number"
                                    prepend-icon="mdi-phone-outline"
                                >
                                    <template #append>
                                        <v-chip
                                            v-if="phone.is_primary"
                                            size="x-small"
                                            color="primary"
                                            variant="tonal"
                                        >
                                            Primär
                                        </v-chip>
                                    </template>
                                </v-list-item>

                                <v-list-item
                                    v-if="person.phone_numbers.length === 0"
                                    title="Keine Telefonnummern hinterlegt"
                                    prepend-icon="mdi-phone-outline"
                                />

                                <!-- Anschriften -->
                                <v-divider class="my-2" />

                                <v-list-subheader>
                                    Anschriften
                                </v-list-subheader>

                                <v-list-item
                                    v-for="address in formattedAddresses"
                                    :key="address.id"
                                    prepend-icon="mdi-map-marker-outline"
                                >
                                    <template #title>
                                        <span class="profile-address">
                                            {{ address.formatted.replace(/, /g, '\n') }}
                                        </span>
                                    </template>

                                    <template #append>
                                        <v-chip
                                            v-if="address.is_primary"
                                            size="x-small"
                                            color="primary"
                                            variant="tonal"
                                        >
                                            Primär
                                        </v-chip>
                                    </template>
                                </v-list-item>

                                <v-list-item
                                    v-if="person.addresses.length === 0"
                                    title="Keine Anschriften hinterlegt"
                                    prepend-icon="mdi-map-marker-outline"
                                />
                            </v-list>
                        </div>

                        <div v-else class="pa-4 text-medium-emphasis">
                            Keine Kontaktdaten vorhanden.
                        </div>
                    </div>
                </div>
            </section>

            <!-- Account -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Account und Sicherheit</h2>
                        <p>Verwalte deinen Equila-Zugang.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <!-- Login-E-Mail -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>E-Mail-Adresse</h2>
                                <p>Deine Adresse für den Equila-Zugang.</p>
                            </div>

                            <v-icon icon="mdi-email-edit-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <p class="font-weight-medium">
                                {{ user.login_email?.email ?? '–' }}
                            </p>

                            <Link href="/profile/email">
                                <v-btn
                                    class="mt-3"
                                    variant="text"
                                    append-icon="mdi-arrow-right"
                                >
                                    E-Mail ändern
                                </v-btn>
                            </Link>
                        </div>
                    </div>

                    <!-- Passwort -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Passwort</h2>
                                <p>Schütze deinen persönlichen Zugang.</p>
                            </div>

                            <v-icon icon="mdi-lock-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <p class="text-medium-emphasis">
                                Ändere dein Passwort regelmäßig, um deinen Account zu schützen.
                            </p>

                            <Link href="/profile/password">
                                <v-btn
                                    class="mt-3"
                                    variant="text"
                                    append-icon="mdi-arrow-right"
                                >
                                    Passwort ändern
                                </v-btn>
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Einstellungen -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Persönliche Einstellungen</h2>
                        <p>Gestalte deine Equila-Nutzung nach deinen Bedürfnissen.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <!-- Sprache -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Sprache</h2>
                                <p>Die Sprache deiner Equila-Oberfläche.</p>
                            </div>

                            <v-icon icon="mdi-translate" size="24" />
                        </div>

                        <div class="pa-4">
                            <p class="text-medium-emphasis">
                                Verwalte deine bevorzugte Anwendungssprache.
                            </p>

                            <Link href="/personal/settings">
                                <v-btn
                                    class="mt-3"
                                    variant="text"
                                    append-icon="mdi-arrow-right"
                                >
                                    Einstellungen öffnen
                                </v-btn>
                            </Link>
                        </div>
                    </div>

                    <!-- Benachrichtigungen -->
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Benachrichtigungen</h2>
                                <p>Lege fest, worüber Equila dich informiert.</p>
                            </div>

                            <v-icon icon="mdi-bell-outline" size="24" />
                        </div>

                        <div class="pa-4">
                            <p class="text-medium-emphasis">
                                Verwalte deine persönlichen Benachrichtigungseinstellungen.
                            </p>

                            <Link href="/personal/settings/notifications">
                                <v-btn
                                    class="mt-3"
                                    variant="text"
                                    append-icon="mdi-arrow-right"
                                >
                                    Benachrichtigungen verwalten
                                </v-btn>
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
