<script setup lang="ts">
import { useI18n } from 'vue-i18n';

import { useDashboard, type DashboardPerson } from '../Composables/useDashboard';

import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const { t } = useI18n();

const props = defineProps<{
    person: DashboardPerson | null;
}>();

const { greeting, greetingName } = useDashboard(
    () => props.person,
);

const appointments = [
    { time: 'Heute · 17:00', title: 'Reitstunde', context: 'Stall Sonnental', icon: 'mdi-horse-variant' },
    { time: 'Morgen · 18:30', title: 'Vorstandssitzung', context: 'Reitverein Sonnental', icon: 'mdi-account-group-outline' },
    { time: 'Freitag · 10:00', title: 'Tierarzttermin', context: 'Persönlich', icon: 'mdi-medical-bag' },
];

const notifications = [
    { title: 'Neue Vereinsmitteilung', description: 'Information zum kommenden Arbeitseinsatz.', time: 'Vor 20 Minuten' },
    { title: 'Aufgabe zugewiesen', description: 'Vorbereitung der Sattelkammer.', time: 'Vor 2 Stunden' },
    { title: 'Neue Community-Antwort', description: 'Anna hat auf deinen Beitrag geantwortet.', time: 'Gestern' },
];
</script>

<template>
    <AppLayout :title="t('application.general.label.overview')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">EQUILA · START</div>
                    <h1>{{ greeting }}!</h1>
                    <p>
                        {{ t('application.general.label.welcome') }}
                        {{ greetingName }}!
                    </p>
                </div>

                <v-chip color="info" variant="tonal" prepend-icon="mdi-flask-outline">
                    Beispieldaten
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Meine Bereiche</h2>
                        <p>Deine persönlichen und organisatorischen Arbeitsbereiche.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard
                        href="/personal"
                        icon="mdi-account-outline"
                        title="Persönlich"
                        description="Deine Termine, Aufgaben und persönlichen Angelegenheiten."
                        eyebrow="MEIN BEREICH"
                    />
                    <NavigationCard
                        href="/community"
                        icon="mdi-account-group-outline"
                        title="Community"
                        description="Entdecke Beiträge, Gruppen und Veranstaltungen."
                        eyebrow="AUSTAUSCH & VERNETZUNG"
                    />
                    <NavigationCard
                        href="/stable"
                        icon="mdi-horse-variant"
                        title="Stall Sonnental"
                        description="Pferde, Boxen, Tagesplanung und Stallorganisation."
                        eyebrow="STALLBEREICH"
                    />
                    <NavigationCard
                        href="/club"
                        icon="mdi-domain"
                        title="Reitverein Sonnental"
                        description="Mitglieder, Vereinsleben und Veranstaltungen."
                        eyebrow="VEREINSBEREICH"
                    />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Meine nächsten Termine</h2>
                            <p>Kontextübergreifende Terminübersicht.</p>
                        </div>
                        <v-icon icon="mdi-calendar-clock-outline" size="24" />
                    </div>

                    <v-list lines="two" bg-color="transparent">
                        <v-list-item
                            v-for="appointment in appointments"
                            :key="appointment.title"
                            :prepend-icon="appointment.icon"
                            :title="appointment.title"
                            :subtitle="`${appointment.time} · ${appointment.context}`"
                        />
                    </v-list>

                    <v-btn variant="text" href="/appointments" append-icon="mdi-arrow-right">
                        Alle Termine
                    </v-btn>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Was gibt es Neues?</h2>
                            <p>Aktuelle Informationen aus deinen Bereichen.</p>
                        </div>
                        <v-icon icon="mdi-bell-outline" size="24" />
                    </div>

                    <v-list lines="two" bg-color="transparent">
                        <v-list-item
                            v-for="notification in notifications"
                            :key="notification.title"
                            :title="notification.title"
                            :subtitle="`${notification.description} · ${notification.time}`"
                        />
                    </v-list>

                    <v-btn variant="text" href="/community" append-icon="mdi-arrow-right">
                        Zur Community
                    </v-btn>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
