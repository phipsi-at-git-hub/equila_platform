<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const tasks = [
    { title: 'Fütterungsplan aktualisieren', responsible: 'Thomas', due: 'Heute · 10:00' },
    { title: 'Sattelkammer kontrollieren', responsible: 'Lisa', due: 'Heute · 14:00' },
    { title: 'Außenplatz prüfen', responsible: 'Martin', due: 'Morgen' },
];

const schedule = [
    { time: '08:00', title: 'Pferdeversorgung', detail: 'Stallteam' },
    { time: '10:00', title: 'Dressurunterricht', detail: 'Reithalle' },
    { time: '15:00', title: 'Springtraining', detail: 'Außenplatz' },
    { time: '17:00', title: 'Reitstunde', detail: 'Reithalle' },
];

const horses = [
    { name: 'Fiona', owner: 'Philipp B.', box: 'Box 12' },
    { name: 'Max', owner: 'Anna M.', box: 'Box 14' },
    { name: 'Bella', owner: 'Thomas K.', box: 'Box 18' },
];
</script>

<template>
    <AppLayout title="Stall Sonnental">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">STALLBEREICH</div>
                    <h1>Stall Sonnental</h1>
                    <p>Die aktuelle Übersicht für Betrieb, Pferde und Tagesorganisation.</p>
                </div>

                <v-chip color="info" variant="tonal" prepend-icon="mdi-flask-outline">
                    Beispieldaten
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Stallstatus</h2>
                        <p>Die wichtigsten Kennzahlen auf einen Blick.</p>
                    </div>
                </div>

                <v-row>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-horse-variant" size="26" />
                            <div class="text-h4 mt-3">28</div>
                            <div class="text-body-2 text-medium-emphasis">Eingestellte Pferde</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-home-group" size="26" />
                            <div class="text-h4 mt-3">32</div>
                            <div class="text-body-2 text-medium-emphasis">Boxen insgesamt</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-home-plus-outline" size="26" />
                            <div class="text-h4 mt-3">4</div>
                            <div class="text-body-2 text-medium-emphasis">Freie Boxen</div>
                        </v-card>
                    </v-col>
                    <v-col cols="6" md="3">
                        <v-card variant="tonal" class="pa-4 h-100">
                            <v-icon icon="mdi-clipboard-check-outline" size="26" />
                            <div class="text-h4 mt-3">12</div>
                            <div class="text-body-2 text-medium-emphasis">Offene Aufgaben</div>
                        </v-card>
                    </v-col>
                </v-row>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Stallorganisation</h2>
                        <p>Die wichtigsten Verwaltungs- und Arbeitsbereiche.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/stable/horses" icon="mdi-horse-variant" title="Pferde" description="Pferdebestand und zugehörige Informationen." eyebrow="PFERDEVERWALTUNG" />
                    <NavigationCard href="/stable/boxes" icon="mdi-home-group" title="Boxen" description="Boxenplan und Belegungsübersicht." eyebrow="UNTERBRINGUNG" />
                    <NavigationCard href="/stable/schedule" icon="mdi-calendar-clock-outline" title="Tagesplanung" description="Unterricht, Belegung und Stallabläufe." eyebrow="TAGESBETRIEB" />
                    <NavigationCard href="/stable/tasks" icon="mdi-clipboard-check-outline" title="Aufgaben" description="Stallarbeiten und Verantwortlichkeiten." eyebrow="ARBEITSORGANISATION" />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Heutiger Tagesplan</h2>
                            <p>Die wichtigsten geplanten Aktivitäten.</p>
                        </div>
                        <v-icon icon="mdi-calendar-today" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="item in schedule"
                            :key="item.time"
                            :title="item.title"
                            :subtitle="`${item.time} Uhr · ${item.detail}`"
                            prepend-icon="mdi-calendar-clock-outline"
                        />
                    </v-list>

                    <v-btn href="/stable/schedule" variant="text" append-icon="mdi-arrow-right">
                        Zur Tagesplanung
                    </v-btn>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Offene Aufgaben</h2>
                            <p>Aktuelle Aufgaben im Stallbetrieb.</p>
                        </div>
                        <v-icon icon="mdi-clipboard-list-outline" size="24" />
                    </div>

                    <v-list bg-color="transparent">
                        <v-list-item
                            v-for="task in tasks"
                            :key="task.title"
                            :title="task.title"
                            :subtitle="`${task.due} · Zuständig: ${task.responsible}`"
                            prepend-icon="mdi-checkbox-blank-circle-outline"
                        />
                    </v-list>

                    <v-btn href="/stable/tasks" variant="text" append-icon="mdi-arrow-right">
                        Alle Aufgaben
                    </v-btn>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Aktueller Pferdebestand</h2>
                        <p>Ein kleiner Einblick in die eingestellten Pferde.</p>
                    </div>
                    <v-btn href="/stable/horses" variant="text" append-icon="mdi-arrow-right">
                        Alle Pferde
                    </v-btn>
                </div>

                <v-table>
                    <thead>
                        <tr>
                            <th>Pferd</th>
                            <th>Besitzer</th>
                            <th>Box</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="horse in horses" :key="horse.name">
                            <td>{{ horse.name }}</td>
                            <td>{{ horse.owner }}</td>
                            <td>{{ horse.box }}</td>
                        </tr>
                    </tbody>
                </v-table>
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
                    <NavigationCard href="/club" icon="mdi-domain" title="Reitverein Sonnental" description="Zur Vereinsorganisation." eyebrow="VEREIN" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
