<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';

import { ref } from 'vue';

// ToDo: Is this still needed? 

const language = ref('de');
const dateFormat = ref('locale');
const emailNotifications = ref(true);
const appointmentReminders = ref(true);
const journalReminders = ref(false);
const profileVisibility = ref('private');
</script>

<template>
    <AppLayout title="Einstellungen">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Einstellungen</h1>
                    <h2>Deine persönliche Equila-Nutzung</h2>
                    <p>Lege fest, wie Equila dargestellt wird und welche Informationen du erhalten möchtest.</p>
                </div>

                <div class="sm-page-heading__badges">
                    <v-chip
                        color="info"
                        variant="tonal"
                        prepend-icon="mdi-flask-outline"
                    >
                        Beispieldaten
                    </v-chip>

                    <v-chip
                        color="warning"
                        variant="tonal"
                        prepend-icon="mdi-file-document-edit-outline"
                    >
                        Entwurf
                    </v-chip>
                </div>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div><h2>Sprache und Darstellung</h2><p>Allgemeine Einstellungen für deine Anwendung.</p></div>
                    <v-icon icon="mdi-tune-variant" size="24" />
                </div>
                <div class="settings-grid">
                    <div class="sm-panel">
                        <div class="sm-panel__heading"><div><h2>Sprache</h2><p>Sprache der Equila-Oberfläche.</p></div><v-icon icon="mdi-translate" size="24" /></div>
                        <div class="pa-4">
                            <v-select v-model="language" label="Bevorzugte Sprache" :items="[{ title: 'Deutsch', value: 'de' }, { title: 'English', value: 'en' }]" variant="outlined" density="comfortable" />
                        </div>
                    </div>
                    <div class="sm-panel">
                        <div class="sm-panel__heading"><div><h2>Datumsformat</h2><p>Darstellung von Datumsangaben.</p></div><v-icon icon="mdi-calendar-text-outline" size="24" /></div>
                        <div class="pa-4">
                            <v-select v-model="dateFormat" label="Datumsformat" :items="[{ title: 'Automatisch nach Sprache', value: 'locale' }, { title: 'TT.MM.JJJJ', value: 'dmy' }, { title: 'JJJJ-MM-TT', value: 'ymd' }]" variant="outlined" density="comfortable" />
                        </div>
                    </div>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div><h2>Benachrichtigungen</h2><p>Wähle aus, worüber Equila dich informieren soll.</p></div>
                    <v-icon icon="mdi-bell-outline" size="24" />
                </div>
                <div class="sm-panel">
                    <v-list bg-color="transparent">
                        <v-list-item title="E-Mail-Benachrichtigungen" subtitle="Allgemeine Informationen und Hinweise per E-Mail.">
                            <template #append><v-switch v-model="emailNotifications" color="primary" hide-details /></template>
                        </v-list-item>
                        <v-divider />
                        <v-list-item title="Terminerinnerungen" subtitle="Erinnerungen an bevorstehende Termine.">
                            <template #append><v-switch v-model="appointmentReminders" color="primary" hide-details /></template>
                        </v-list-item>
                        <v-divider />
                        <v-list-item title="Reittagebuch" subtitle="Erinnerung, neue Trainingseinheiten zu dokumentieren.">
                            <template #append><v-switch v-model="journalReminders" color="primary" hide-details /></template>
                        </v-list-item>
                    </v-list>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div><h2>Privatsphäre</h2><p>Bestimme die Sichtbarkeit deiner persönlichen Inhalte.</p></div>
                    <v-icon icon="mdi-shield-account-outline" size="24" />
                </div>
                <div class="sm-panel pa-4">
                    <v-select v-model="profileVisibility" label="Sichtbarkeit des Profils" :items="[{ title: 'Privat – nur für mich', value: 'private' }, { title: 'Für berechtigte Mitglieder sichtbar', value: 'members' }]" variant="outlined" density="comfortable" />
                    <p class="text-caption text-medium-emphasis">Diese Auswahl ist zunächst nur ein UI-Prototyp. Die tatsächlichen Sichtbarkeitsregeln werden später im Backend festgelegt.</p>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.settings-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 1rem; align-items: stretch; }
.settings-grid > .sm-panel { min-width: 0; height: 100%; }
</style>
