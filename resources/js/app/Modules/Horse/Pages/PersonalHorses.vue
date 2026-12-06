<script setup lang="ts">
import { useHorses, type PersonalHorse } from '../Composables/useHorses';

import AppLayout from '@Core/Layouts/AppLayout.vue';

const props = defineProps<{
    horses: PersonalHorse[];
}>();

const {
    horseCount,
    mares,
    geldings,
    stallions,
    getGenderLabel,
    getBirthYear,
    getBirthdate,
} = useHorses(props.horses);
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
                        prepend-icon="mdi-horse-variant"
                    >
                        {{ horseCount }} {{ horseCount === 1 ? 'Pferd' : 'Pferde' }}
                    </v-chip>
                </div>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Pferdeübersicht</h2>
                        <p>Alle mit deinem Profil verknüpften Pferde.</p>
                    </div>

                    <v-icon icon="mdi-horse-variant" size="24" />
                </div>

                <div v-if="horses.length" class="horses-grid">
                    <article
                        v-for="horse in horses"
                        :key="horse.id"
                        class="sm-panel"
                    >
                        <div class="horse-card__visual">
                            <v-avatar color="primary" variant="tonal" size="76">
                                <v-icon icon="mdi-horse-variant" size="42" />
                            </v-avatar>
                        </div>

                        <div class="sm-panel__heading">
                            <div>
                                <h2>{{ horse.name }}</h2>
                                <p>{{ horse.breed }}</p>
                            </div>
                        </div>

                        <v-list bg-color="transparent" density="compact">
                            <v-list-item
                                title="Geschlecht"
                                :subtitle="getGenderLabel(horse.gender)"
                                prepend-icon="mdi-gender-male-female"
                            />

                            <v-list-item
                                title="Geburtsdatum"
                                :subtitle="getBirthdate(horse.birthdate)"
                                prepend-icon="mdi-calendar-outline"
                            />

                            <v-list-item
                                title="Geburtsjahr"
                                :subtitle="getBirthYear(horse.birthdate)"
                                prepend-icon="mdi-calendar-month-outline"
                            />

                            <v-list-item
                                title="Stall"
                                :subtitle="horse.stable?.name ?? 'Keinem Stall zugeordnet'"
                                prepend-icon="mdi-home-group"
                            />

                            <v-list-item
                                title="Mutter"
                                :subtitle="horse.mother.name ?? 'Nicht angegeben'"
                                prepend-icon="mdi-horse"
                            />

                            <v-list-item
                                title="Vater"
                                :subtitle="horse.father.name ?? 'Nicht angegeben'"
                                prepend-icon="mdi-horse"
                            />
                        </v-list>
                    </article>
                </div>

                <div v-else class="sm-panel horses-empty">
                    <v-icon
                        icon="mdi-horse-variant"
                        size="48"
                        color="medium-emphasis"
                    />

                    <h3>Noch keine Pferde vorhanden</h3>

                    <p>
                        Deinem persönlichen Profil sind bisher keine Pferde zugeordnet.
                    </p>
                </div>
            </section>

            <section v-if="horses.length" class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Zusammenfassung</h2>
                        <p>Die Verteilung deiner Pferde nach Geschlecht.</p>
                    </div>

                    <v-icon icon="mdi-chart-donut" size="24" />
                </div>

                <div class="horses-summary">
                    <div class="sm-panel horses-summary__item">
                        <v-icon icon="mdi-horse" size="28" color="primary" />
                        <div>
                            <strong>{{ mares.length }}</strong>
                            <span>Stuten</span>
                        </div>
                    </div>

                    <div class="sm-panel horses-summary__item">
                        <v-icon icon="mdi-horse-variant" size="28" color="primary" />
                        <div>
                            <strong>{{ geldings.length }}</strong>
                            <span>Wallache</span>
                        </div>
                    </div>

                    <div class="sm-panel horses-summary__item">
                        <v-icon icon="mdi-horse-variant-fast" size="28" color="primary" />
                        <div>
                            <strong>{{ stallions.length }}</strong>
                            <span>Hengste</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.horses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
    gap: 1rem;
    align-items: stretch;
}

.horses-grid > .sm-panel {
    min-width: 0;
    height: 100%;
}

.horse-card__visual {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 132px;
    background: rgba(var(--v-theme-on-surface), .035);
}

.horses-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .75rem;
    padding: 3rem 1.5rem;
    text-align: center;
}

.horses-empty h3 {
    font-size: 1.1rem;
    font-weight: 600;
}

.horses-empty p {
    color: rgba(var(--v-theme-on-surface), .65);
}

.horses-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
    gap: 1rem;
}

.horses-summary__item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.25rem;
}

.horses-summary__item > div {
    display: flex;
    flex-direction: column;
}

.horses-summary__item strong {
    font-size: 1.5rem;
    line-height: 1.2;
}

.horses-summary__item span {
    font-size: .875rem;
    color: rgba(var(--v-theme-on-surface), .65);
}
</style>