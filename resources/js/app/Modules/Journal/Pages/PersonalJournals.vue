<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';

const entries = [
    { id: 1, date: '03. Dezember 2026', title: 'Eine konzentrierte Dressureinheit', horse: 'Fibonacci', category: 'Training', icon: 'mdi-school-outline', text: 'Heute haben die Übergänge wunderbar funktioniert. Besonders die halben Paraden wurden von Einheit zu Einheit klarer.' },
    { id: 2, date: '29. November 2026', title: 'Ein entspannter Ausritt', horse: 'Luna', category: 'Ausritt', icon: 'mdi-tree-outline', text: 'Eine schöne Runde über die Feldwege. Luna war aufmerksam und gelassen, obwohl es an einigen Stellen recht windig war.' },
    { id: 3, date: '24. November 2026', title: 'Kleine Fortschritte beim Seitengang', horse: 'Fibonacci', category: 'Training', icon: 'mdi-horse-variant', text: 'Wir konnten die ersten Schritte Schulterherein auf beiden Händen sauber vorbereiten.' },
];
</script>

<template>
    <AppLayout title="Reittagebuch">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Reittagebuch</h1>
                    <h2>Erlebnisse und Fortschritte festhalten</h2>
                    <p>Dokumentiere Trainingseinheiten, Ausritte und besondere Momente mit deinen Pferden.</p>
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
                    <div><h2>Letzte Einträge</h2><p>Deine persönlichen Notizen und Erinnerungen.</p></div>
                    <v-icon icon="mdi-notebook-edit-outline" size="24" />
                </div>
                <div class="journal-list">
                    <article v-for="entry in entries" :key="entry.id" class="sm-panel journal-entry">
                        <div class="sm-panel__heading">
                            <div>
                                <div class="text-caption text-medium-emphasis">{{ entry.date }}</div>
                                <h2>{{ entry.title }}</h2>
                                <p>{{ entry.horse }}</p>
                            </div>
                            <v-avatar color="primary" variant="tonal" size="44"><v-icon :icon="entry.icon" /></v-avatar>
                        </div>
                        <div class="pa-4">
                            <p>{{ entry.text }}</p>
                            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mt-4">
                                <v-chip size="small" variant="tonal" color="primary">{{ entry.category }}</v-chip>
                                <v-btn variant="text" append-icon="mdi-arrow-right">Eintrag ansehen</v-btn>
                            </div>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.journal-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 1rem; align-items: start; }
.journal-entry { min-width: 0; height: 100%; }
</style>
