<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';

const passes = [
    { id: 1, name: 'Dressurunterricht', provider: 'Reitschule Sonnenhof', total: 10, used: 6, remaining: 4, validUntil: '31.03.2027', color: 'primary' },
    { id: 2, name: 'Springtraining', provider: 'Reitschule Sonnenhof', total: 5, used: 2, remaining: 3, validUntil: '30.06.2027', color: 'success' },
    { id: 3, name: 'Longenstunden', provider: 'Reitschule Sonnenhof', total: 8, used: 8, remaining: 0, validUntil: 'Abgelaufen', color: 'secondary' },
];
</script>

<template>
    <AppLayout title="Reitkarten">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Reitkarten</h1>
                    <h2>Deine Unterrichtskontingente</h2>
                    <p>Hier findest du deine Reitkarten, verfügbaren Einheiten und deren Gültigkeit.</p>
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
                    <div><h2>Übersicht</h2><p>Deine aktuell hinterlegten Reitkarten.</p></div>
                    <v-icon icon="mdi-ticket-confirmation-outline" size="24" />
                </div>
                <div class="pass-grid">
                    <article v-for="pass in passes" :key="pass.id" class="sm-panel">
                        <div class="sm-panel__heading">
                            <div><h2>{{ pass.name }}</h2><p>{{ pass.provider }}</p></div>
                            <v-icon icon="mdi-ticket-confirmation-outline" size="24" />
                        </div>
                        <div class="pa-4">
                            <div class="d-flex align-end justify-space-between mb-2">
                                <div><span class="text-h4 font-weight-semibold">{{ pass.remaining }}</span><span class="text-medium-emphasis"> / {{ pass.total }} Einheiten</span></div>
                                <v-chip size="small" :color="pass.remaining ? pass.color : 'secondary'" variant="tonal">{{ pass.remaining ? 'Aktiv' : 'Aufgebraucht' }}</v-chip>
                            </div>
                            <v-progress-linear :model-value="(pass.used / pass.total) * 100" :color="pass.color" height="9" rounded />
                            <div class="d-flex justify-space-between text-caption text-medium-emphasis mt-2">
                                <span>{{ pass.used }} genutzt</span><span>{{ pass.remaining }} verfügbar</span>
                            </div>
                            <v-divider class="my-4" />
                            <div class="d-flex align-center justify-space-between">
                                <span class="text-medium-emphasis">Gültig bis</span>
                                <span class="font-weight-medium">{{ pass.validUntil }}</span>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading"><div><h2>Hinweise</h2><p>Wichtige Informationen zu deinen Reitkarten.</p></div></div>
                <div class="sm-panel pa-4 d-flex align-start ga-3">
                    <v-icon icon="mdi-information-outline" color="info" size="24" />
                    <p class="text-medium-emphasis">Die angezeigten Kontingente und Gültigkeiten sind Beispieldaten. Die spätere Übersicht kann hier auch Buchungen und die Nutzung einzelner Unterrichtseinheiten nachvollziehbar machen.</p>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.pass-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 1rem; align-items: stretch; }
.pass-grid > .sm-panel { min-width: 0; height: 100%; }
</style>
