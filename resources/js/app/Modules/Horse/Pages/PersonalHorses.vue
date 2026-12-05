<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';

const horses = [
    { id: 1, name: 'Fibonacci', breed: 'Hannoveraner', gender: 'Wallach', birthYear: 2015, color: 'Brauner', role: 'Dressur', status: 'Aktiv', icon: 'mdi-horse-variant' },
    { id: 2, name: 'Luna', breed: 'Deutsches Reitpony', gender: 'Stute', birthYear: 2018, color: 'Schimmel', role: 'Freizeit', status: 'Aktiv', icon: 'mdi-horse' },
    { id: 3, name: 'Amadeus', breed: 'Oldenburger', gender: 'Wallach', birthYear: 2012, color: 'Rappe', role: 'Springen', status: 'In Pause', icon: 'mdi-horse-variant-fast' },
];
</script>

<template>
    <AppLayout title="Pferde">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Pferde</h1>
                    <h2>Deine Pferde im Überblick</h2>
                    <p>Hier findest du die wichtigsten Informationen zu den Pferden, die dich begleiten.</p>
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
                    <div><h2>Pferdeübersicht</h2><p>Alle mit deinem Profil verknüpften Pferde.</p></div>
                    <v-icon icon="mdi-horse-variant" size="24" />
                </div>
                <div class="horses-grid">
                    <article v-for="horse in horses" :key="horse.id" class="sm-panel">
                        <div class="horse-card__visual">
                            <v-avatar color="primary" variant="tonal" size="76"><v-icon :icon="horse.icon" size="42" /></v-avatar>
                        </div>
                        <div class="sm-panel__heading">
                            <div><h2>{{ horse.name }}</h2><p>{{ horse.breed }}</p></div>
                            <v-chip size="small" :color="horse.status === 'Aktiv' ? 'success' : 'secondary'" variant="tonal">{{ horse.status }}</v-chip>
                        </div>
                        <v-list bg-color="transparent" density="compact">
                            <v-list-item title="Geschlecht" :subtitle="horse.gender" prepend-icon="mdi-gender-male-female" />
                            <v-list-item title="Geburtsjahr" :subtitle="String(horse.birthYear)" prepend-icon="mdi-calendar-outline" />
                            <v-list-item title="Farbe" :subtitle="horse.color" prepend-icon="mdi-palette-outline" />
                            <v-list-item title="Schwerpunkt" :subtitle="horse.role" prepend-icon="mdi-medal-outline" />
                        </v-list>
                        <div class="px-4 pb-3"><v-btn variant="text" append-icon="mdi-arrow-right">Pferdeprofil ansehen</v-btn></div>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.horses-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 1rem; align-items: stretch; }
.horses-grid > .sm-panel { min-width: 0; height: 100%; }
.horse-card__visual { display: flex; justify-content: center; align-items: center; min-height: 132px; background: rgba(var(--v-theme-on-surface), .035); }
</style>
