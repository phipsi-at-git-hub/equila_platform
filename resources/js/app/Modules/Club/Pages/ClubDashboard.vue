<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const events = [
    { date: '07. Dezember', title: 'Weihnachtsfeier', location: 'Vereinsheim' },
    { date: '12. Dezember', title: 'Vorstandssitzung', location: 'Besprechungsraum' },
    { date: '18. Dezember', title: 'Arbeitseinsatz', location: 'Vereinsgelände' },
];

const tasks = [
    { title: 'Einladungen zur Weihnachtsfeier versenden', responsible: 'Anna Müller', due: 'Bis 03. Dezember' },
    { title: 'Protokoll der letzten Sitzung freigeben', responsible: 'Philipp B.', due: 'Bis 05. Dezember' },
    { title: 'Helferliste für Arbeitseinsatz erstellen', responsible: 'Thomas Weber', due: 'Bis 10. Dezember' },
];

const announcements = [
    { title: 'Weihnachtsfeier – Anmeldung geöffnet', time: 'Heute' },
    { title: 'Neue Trainingszeiten ab Januar', time: 'Gestern' },
];
</script>

<template>
    <AppLayout title="Reitverein Sonnental">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">VEREINSBEREICH</div>
                    <h1>Reitverein Sonnental</h1>
                    <p>Vereinsleben, Mitglieder und organisatorische Aufgaben im Überblick.</p>
                </div>

                <v-chip color="info" variant="tonal" prepend-icon="mdi-flask-outline">
                    Beispieldaten
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Vereinsübersicht</h2>
                        <p>Die wichtigsten Informationen zum Verein.</p>
                    </div>
                </div>

                <v-row>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-account-group-outline" size="26" />
                            <div class="text-h4 mt-3">146</div>
                            <div class="text-body-2 text-medium-emphasis">Mitglieder</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-account-plus-outline" size="26" />
                            <div class="text-h4 mt-3">3</div>
                            <div class="text-body-2 text-medium-emphasis">Neue Anfragen</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-calendar-star" size="26" />
                            <div class="text-h4 mt-3">5</div>
                            <div class="text-body-2 text-medium-emphasis">Kommende Veranstaltungen</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-clipboard-check-outline" size="26" />
                            <div class="text-h4 mt-3">8</div>
                            <div class="text-body-2 text-medium-emphasis">Offene Aufgaben</div>
                        </v-card>
                    </v-col>
                </v-row>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Vereinsorganisation</h2>
                        <p>Die zentralen Bereiche der Vereinsverwaltung.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/club/members" icon="mdi-account-group-outline" title="Mitglieder" description="Mitglieder und Mitgliedschaften verwalten." eyebrow="MITGLIEDERVERWALTUNG" />
                    <NavigationCard href="/club/events" icon="mdi-calendar-star" title="Veranstaltungen" description="Vereinsveranstaltungen und Anmeldungen." eyebrow="VEREINSLEBEN" />
                    <NavigationCard href="/club/tasks" icon="mdi-clipboard-check-outline" title="Aufgaben" description="Organisatorische Aufgaben und Zuständigkeiten." eyebrow="ORGANISATION" />
                    <NavigationCard href="/club/announcements" icon="mdi-bullhorn-outline" title="Mitteilungen" description="Informationen und Bekanntmachungen." eyebrow="KOMMUNIKATION" />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Kommende Veranstaltungen</h2>
                            <p>Was im Vereinsleben bevorsteht.</p>
                        </div>
                        <v-icon icon="mdi-calendar-star" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="event in events"
                            :key="event.title"
                            :title="event.title"
                            :subtitle="`${event.date} · ${event.location}`"
                            prepend-icon="mdi-calendar-outline"
                        />
                    </v-list>

                    <v-btn href="/club/events" variant="text" append-icon="mdi-arrow-right">
                        Alle Veranstaltungen
                    </v-btn>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Offene Vereinsaufgaben</h2>
                            <p>Aktuelle organisatorische Aufgaben.</p>
                        </div>
                        <v-icon icon="mdi-clipboard-list-outline" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="task in tasks"
                            :key="task.title"
                            :title="task.title"
                            :subtitle="`${task.due} · ${task.responsible}`"
                            prepend-icon="mdi-checkbox-blank-circle-outline"
                        />
                    </v-list>

                    <v-btn href="/club/tasks" variant="text" append-icon="mdi-arrow-right">
                        Alle Aufgaben
                    </v-btn>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Aktuelle Mitteilungen</h2>
                        <p>Neuigkeiten aus dem Vereinsleben.</p>
                    </div>
                    <v-btn href="/club/announcements" variant="text" append-icon="mdi-arrow-right">
                        Alle Mitteilungen
                    </v-btn>
                </div>

                <v-list bg-color="transparent">
                    <v-list-item
                        v-for="announcement in announcements"
                        :key="announcement.title"
                        :title="announcement.title"
                        :subtitle="announcement.time"
                        prepend-icon="mdi-bullhorn-outline"
                    />
                </v-list>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Weitere Bereiche</h2>
                        <p>Wechsle zu deinen anderen Equila-Bereichen.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/" icon="mdi-home-outline" title="Start" description="Zur Gesamtübersicht." eyebrow="ÜBERGREIFEND" />
                    <NavigationCard href="/personal" icon="mdi-account-outline" title="Persönlich" description="Deine persönlichen Angelegenheiten." eyebrow="PERSÖNLICH" />
                    <NavigationCard href="/community" icon="mdi-account-group-outline" title="Community" description="Austausch und Vernetzung." eyebrow="COMMUNITY" />
                    <NavigationCard href="/stable" icon="mdi-horse-variant" title="Stall Sonnental" description="Zur Stallorganisation." eyebrow="STALL" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
