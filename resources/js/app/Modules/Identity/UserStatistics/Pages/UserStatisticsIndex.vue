<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

interface UserStatistics {
    successful_login_count: number;
    first_login_at: string | null;
    last_login_at: string | null;
}

const props = defineProps<{
    statistics: UserStatistics;
}>();

const { locale } = useI18n();

function formatDate(value: string | null): string {
    if (!value) {
        return 'Noch nicht verfügbar';
    }

    return new Intl.DateTimeFormat(locale.value, {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(new Date(value));
}

const firstLogin = computed(() =>
    formatDate(props.statistics.first_login_at),
);

const lastLogin = computed(() =>
    formatDate(props.statistics.last_login_at),
);
</script>

<template>
    <AppLayout title="Meine Statistiken">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        PERSÖNLICHES
                    </div>

                    <h1>Meine Statistiken</h1>
                    <h2>Deine Aktivitäten bei Equila</h2>

                    <p>
                        Hier findest du eine Übersicht über deine bisherige
                        Nutzung von Equila.
                    </p>
                </div>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Account-Aktivität</h2>
                        <p>
                            Informationen über deine Anmeldung und
                            Nutzung deines Accounts.
                        </p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Erfolgreiche Anmeldungen</h2>
                                <p>
                                    Anzahl deiner erfolgreichen Logins.
                                </p>
                            </div>

                            <v-icon
                                icon="mdi-login-variant"
                                size="24"
                            />
                        </div>

                        <div class="pa-4">
                            <div class="text-h3 font-weight-semibold">
                                {{ statistics.successful_login_count }}
                            </div>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Erste Anmeldung</h2>
                                <p>
                                    Deine erste erfolgreiche Anmeldung.
                                </p>
                            </div>

                            <v-icon
                                icon="mdi-calendar-check-outline"
                                size="24"
                            />
                        </div>

                        <div class="pa-4">
                            <p class="font-weight-medium">
                                {{ firstLogin }}
                            </p>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Letzte Anmeldung</h2>
                                <p>
                                    Deine zuletzt erfasste Anmeldung.
                                </p>
                            </div>

                            <v-icon
                                icon="mdi-clock-check-outline"
                                size="24"
                            />
                        </div>

                        <div class="pa-4">
                            <p class="font-weight-medium">
                                {{ lastLogin }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Weitere Statistiken</h2>
                            <p>
                                Deine persönlichen Aktivitäten und
                                Nutzungsstatistiken werden hier zukünftig
                                ergänzt.
                            </p>
                        </div>

                        <v-icon
                            icon="mdi-chart-box-outline"
                            size="24"
                        />
                    </div>

                    <div class="pa-4 text-medium-emphasis">
                        Für diesen Bereich stehen aktuell noch keine
                        weiteren Statistiken zur Verfügung.
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
