<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';

const achievements = [
    { id: 1, title: 'Erste Turnierteilnahme', date: '12. September 2026', description: 'Die erste gemeinsame Turniererfahrung mit Fibonacci.', category: 'Turnier', icon: 'mdi-trophy-outline', color: 'warning' },
    { id: 2, title: 'Reitabzeichen bestanden', date: '18. Juni 2026', description: 'Erfolgreich abgelegte Prüfung zum Reitabzeichen.', category: 'Abzeichen', icon: 'mdi-medal-outline', color: 'primary' },
    { id: 3, title: '100 gemeinsame Reitstunden', date: '02. Mai 2026', description: 'Ein besonderer Meilenstein im Training mit Fibonacci.', category: 'Meilenstein', icon: 'mdi-flag-checkered', color: 'success' },
];
</script>

<template>
    <AppLayout title="Erfolge">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Erfolge</h1>
                    <h2>Besondere Meilensteine deiner Reitlaufbahn</h2>
                    <p>Halte Prüfungen, Auszeichnungen und persönliche Fortschritte fest.</p>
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
                    <div><h2>Deine Meilensteine</h2><p>Eine Sammlung besonderer Momente und erreichter Ziele.</p></div>
                    <v-icon icon="mdi-trophy-outline" size="24" />
                </div>
                <div class="achievement-list">
                    <article v-for="achievement in achievements" :key="achievement.id" class="sm-panel achievement-card">
                        <div class="achievement-card__icon">
                            <v-avatar :color="achievement.color" variant="tonal" size="64"><v-icon :icon="achievement.icon" size="32" /></v-avatar>
                        </div>
                        <div class="achievement-card__content">
                            <div class="text-caption text-medium-emphasis">{{ achievement.date }}</div>
                            <h2>{{ achievement.title }}</h2>
                            <p class="text-medium-emphasis">{{ achievement.description }}</p>
                            <v-chip class="mt-3" size="small" :color="achievement.color" variant="tonal">{{ achievement.category }}</v-chip>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.achievement-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 330px), 1fr)); gap: 1rem; }
.achievement-card { display: flex; align-items: flex-start; gap: 1rem; padding: 1.25rem; min-width: 0; }
.achievement-card__icon { flex: 0 0 auto; }
.achievement-card__content { min-width: 0; }
.achievement-card__content h2 { font-size: 1.05rem; font-weight: 600; margin: .25rem 0; }
</style>
