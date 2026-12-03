<script setup lang="ts">
import { useI18n } from 'vue-i18n';

import { usePersonalDashboard, type PersonalDashboardPerson } from '../Composables/usePersonalDashboard';

import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const { t } = useI18n();

const props = defineProps<{
    person: PersonalDashboardPerson | null;
}>();

const { greeting, greetingName } = usePersonalDashboard(
    () => props.person,
);

const tasks = [
    { title: 'Reitkarte verlängern', due: 'Bis morgen', priority: 'Hoch' },
    { title: 'Tierarzttermin bestätigen', due: 'Bis Freitag', priority: 'Normal' },
    { title: 'Reitstunde vorbereiten', due: 'Heute', priority: 'Normal' },
];

const horses = [
    { name: 'Fiona', detail: 'Warmblut · Stall Sonnental', icon: 'mdi-horse-variant' },
    { name: 'Max', detail: 'Haflinger · Stall Sonnental', icon: 'mdi-horse-variant' },
];

const appointments = [
    { time: 'Heute · 17:00', title: 'Reitstunde mit Lisa' },
    { time: 'Freitag · 10:00', title: 'Tierarzttermin Fiona' },
    { time: 'Samstag · 09:30', title: 'Freies Training' },
];
</script>

<template>
    <AppLayout :title="t('personal.dashboard.app_layout.title')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">{{ t('personal.dashboard.label.my_area').toUpperCase() }}</div>
                    <h1>{{ t('personal.dashboard.label.title') }}</h1>
                    <h2>{{ greeting }}!</h2>
                    <p>
                        {{ t('personal.dashboard.label.welcome') }} {{ greetingName }}!
                    </p>
                    <p>{{ t('personal.dashboard.label.description') }}</p>
                </div>

                <v-chip color="success" variant="tonal" prepend-icon="mdi-check-circle-outline">
                    {{ t('application.general.label.in_sight') }}
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Meine Angelegenheiten</h2>
                        <p>Deine wichtigsten persönlichen Funktionen.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard
                        href="/appointments"
                        icon="mdi-calendar-month-outline"
                        title="Meine Termine"
                        description="Deine persönlichen Termine und Aktivitäten."
                        eyebrow="KALENDER"
                    />
                    <NavigationCard
                        href="/personal/tasks"
                        icon="mdi-checkbox-marked-circle-outline"
                        title="Meine Aufgaben"
                        description="Offene Aufgaben und persönliche Erinnerungen."
                        eyebrow="ORGANISATION"
                    />
                    <NavigationCard
                        href="/personal/horses"
                        icon="mdi-horse-variant"
                        title="Meine Pferde"
                        description="Pferde, für die du verantwortlich bist."
                        eyebrow="PFERDE"
                    />
                    <NavigationCard
                        href="/personal/profile"
                        icon="mdi-account-cog-outline"
                        title="Mein Profil"
                        description="Persönliche Angaben und Einstellungen."
                        eyebrow="PERSÖNLICHES"
                    />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Meine nächsten Termine</h2>
                            <p>Deine kommenden Aktivitäten.</p>
                        </div>
                        <v-icon icon="mdi-calendar-clock-outline" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="appointment in appointments"
                            :key="appointment.title"
                            :title="appointment.title"
                            :subtitle="appointment.time"
                            prepend-icon="mdi-calendar-outline"
                        />
                    </v-list>

                    <v-btn href="/appointments" variant="text" append-icon="mdi-arrow-right">
                        Zum Kalender
                    </v-btn>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Meine Aufgaben</h2>
                            <p>Was noch zu erledigen ist.</p>
                        </div>
                        <v-icon icon="mdi-checkbox-marked-circle-outline" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="task in tasks"
                            :key="task.title"
                            :title="task.title"
                            :subtitle="`${task.due} · Priorität: ${task.priority}`"
                            prepend-icon="mdi-checkbox-blank-circle-outline"
                        />
                    </v-list>

                    <v-btn href="/personal/tasks" variant="text" append-icon="mdi-arrow-right">
                        Alle Aufgaben
                    </v-btn>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Meine Pferde</h2>
                        <p>Eine Übersicht deiner persönlichen Pferdebeziehungen.</p>
                    </div>
                    <v-btn href="/personal/horses" variant="text" append-icon="mdi-arrow-right">
                        Alle anzeigen
                    </v-btn>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard
                        v-for="horse in horses"
                        :key="horse.name"
                        href="/personal/horses"
                        :icon="horse.icon"
                        :title="horse.name"
                        :description="horse.detail"
                        eyebrow="MEIN PFERD"
                    />
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Weitere Bereiche</h2>
                        <p>Wechsle direkt in deine anderen Equila-Bereiche.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/" icon="mdi-home-outline" title="Start" description="Zur persönlichen Gesamtübersicht." eyebrow="ÜBERGREIFEND" />
                    <NavigationCard href="/community" icon="mdi-account-group-outline" title="Community" description="Austausch und Vernetzung." eyebrow="COMMUNITY" />
                    <NavigationCard href="/stable" icon="mdi-horse-variant" title="Stall Sonnental" description="Zur Stallorganisation." eyebrow="STALL" />
                    <NavigationCard href="/club" icon="mdi-domain" title="Reitverein Sonnental" description="Zur Vereinsorganisation." eyebrow="VEREIN" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
