<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

const { t } = useI18n();

type TaskPriority = 'low' | 'normal' | 'high';
type TaskStatus = 'open' | 'completed';

interface PersonalTask {
    id: number;
    title: string;
    description: string;
    category: string;
    dueDate: string | null;
    priority: TaskPriority;
    status: TaskStatus;
}

const tasks = ref<PersonalTask[]>([
    {
        id: 1,
        title: 'Reitstunde vorbereiten',
        description: 'Unterlagen und Trainingsziele für die nächste Reitstunde zusammenstellen.',
        category: 'Reitunterricht',
        dueDate: '2026-12-06',
        priority: 'high',
        status: 'open',
    },
    {
        id: 2,
        title: 'Reitbuch aktualisieren',
        description: 'Die letzten Trainingseinheiten und persönlichen Notizen ergänzen.',
        category: 'Reittagebuch',
        dueDate: '2026-12-08',
        priority: 'normal',
        status: 'open',
    },
    {
        id: 3,
        title: 'Reithelm überprüfen',
        description: 'Zustand und Prüfdatum des Reithelms kontrollieren.',
        category: 'Ausrüstung',
        dueDate: null,
        priority: 'low',
        status: 'open',
    },
    {
        id: 4,
        title: 'Termin mit dem Hufschmied abstimmen',
        description: 'Einen passenden Termin vereinbaren.',
        category: 'Pferde',
        dueDate: '2026-12-04',
        priority: 'normal',
        status: 'completed',
    },
]);

const search = ref('');
const selectedFilter = ref<'all' | 'open' | 'completed'>('all');

const filteredTasks = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('de');

    return tasks.value.filter((task) => {
        const matchesSearch =
            !query ||
            task.title.toLocaleLowerCase('de').includes(query) ||
            task.description.toLocaleLowerCase('de').includes(query) ||
            task.category.toLocaleLowerCase('de').includes(query);

        const matchesStatus =
            selectedFilter.value === 'all' ||
            task.status === selectedFilter.value;

        return matchesSearch && matchesStatus;
    });
});

const openTasks = computed(() =>
    filteredTasks.value.filter((task) => task.status === 'open'),
);

const completedTasks = computed(() =>
    filteredTasks.value.filter((task) => task.status === 'completed'),
);

const openTaskCount = computed(() =>
    tasks.value.filter((task) => task.status === 'open').length,
);

const completedTaskCount = computed(() =>
    tasks.value.filter((task) => task.status === 'completed').length,
);

function toggleTaskStatus(task: PersonalTask) {
    task.status = task.status === 'open' ? 'completed' : 'open';
}

function formatDate(date: string | null): string {
    if (!date) {
        return 'Kein Fälligkeitsdatum';
    }

    return new Intl.DateTimeFormat('de-DE', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${date}T00:00:00`));
}

function isOverdue(task: PersonalTask): boolean {
    if (!task.dueDate || task.status === 'completed') {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const dueDate = new Date(`${task.dueDate}T00:00:00`);

    return dueDate < today;
}

function priorityLabel(priority: TaskPriority): string {
    return {
        low: 'Niedrig',
        normal: 'Normal',
        high: 'Hoch',
    }[priority];
}

function priorityColor(priority: TaskPriority): string {
    return {
        low: 'default',
        normal: 'info',
        high: 'warning',
    }[priority];
}
</script>

<template>
    <AppLayout>
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        PERSONAL
                    </div>

                    <h1>Meine Aufgaben</h1>

                    <p>
                        Behalte deine persönlichen Aufgaben und Vorhaben im Blick.
                    </p>
                </div>

                <div class="sm-page-heading__actions">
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

            <section class="sm-task-overview">
                <v-card class="sm-task-stat" variant="tonal">
                    <v-card-text>
                        <div class="sm-task-stat__icon">
                            <v-icon icon="mdi-clipboard-list-outline" />
                        </div>

                        <div class="sm-task-stat__value">
                            {{ openTaskCount }}
                        </div>

                        <div class="sm-task-stat__label">
                            Offene Aufgaben
                        </div>
                    </v-card-text>
                </v-card>

                <v-card class="sm-task-stat" variant="tonal">
                    <v-card-text>
                        <div class="sm-task-stat__icon">
                            <v-icon icon="mdi-check-circle-outline" />
                        </div>

                        <div class="sm-task-stat__value">
                            {{ completedTaskCount }}
                        </div>

                        <div class="sm-task-stat__label">
                            Erledigte Aufgaben
                        </div>
                    </v-card-text>
                </v-card>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Aufgabenübersicht</h2>
                        <p>
                            Verwalte deine persönlichen Aufgaben.
                        </p>
                    </div>

                    <v-btn
                        color="primary"
                        prepend-icon="mdi-plus"
                        disabled
                    >
                        Aufgabe erstellen
                    </v-btn>
                </div>

                <div class="sm-task-toolbar">
                    <v-text-field
                        v-model="search"
                        prepend-inner-icon="mdi-magnify"
                        placeholder="Aufgaben durchsuchen ..."
                        variant="outlined"
                        density="comfortable"
                        hide-details
                        clearable
                        class="sm-task-search"
                    />

                    <v-btn-toggle
                        v-model="selectedFilter"
                        mandatory
                        divided
                        color="primary"
                        variant="outlined"
                        density="comfortable"
                    >
                        <v-btn value="all">
                            Alle
                        </v-btn>

                        <v-btn value="open">
                            Offen
                        </v-btn>

                        <v-btn value="completed">
                            Erledigt
                        </v-btn>
                    </v-btn-toggle>
                </div>

                <div class="sm-task-list">
                    <template v-if="openTasks.length">
                        <div
                            v-for="task in openTasks"
                            :key="task.id"
                            class="sm-task-item"
                        >
                            <v-checkbox-btn
                                :model-value="task.status === 'completed'"
                                color="success"
                                @update:model-value="toggleTaskStatus(task)"
                            />

                            <div class="sm-task-item__content">
                                <div class="sm-task-item__heading">
                                    <h3>{{ task.title }}</h3>

                                    <v-chip
                                        :color="priorityColor(task.priority)"
                                        size="small"
                                        variant="tonal"
                                    >
                                        {{ priorityLabel(task.priority) }}
                                    </v-chip>
                                </div>

                                <p>{{ task.description }}</p>

                                <div class="sm-task-item__meta">
                                    <span>
                                        <v-icon
                                            icon="mdi-tag-outline"
                                            size="small"
                                        />
                                        {{ task.category }}
                                    </span>

                                    <span :class="{ 'sm-task-item__overdue': isOverdue(task) }">
                                        <v-icon
                                            icon="mdi-calendar-outline"
                                            size="small"
                                        />
                                        {{ formatDate(task.dueDate) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <v-alert
                        v-else
                        type="success"
                        variant="tonal"
                        icon="mdi-check-circle-outline"
                    >
                        Keine offenen Aufgaben vorhanden.
                    </v-alert>
                </div>
            </section>

            <section
                v-if="selectedFilter !== 'open'"
                class="sm-dashboard-section"
            >
                <div class="sm-section-heading">
                    <div>
                        <h2>Erledigte Aufgaben</h2>
                        <p>
                            Was du bereits abgeschlossen hast.
                        </p>
                    </div>

                    <v-chip
                        color="success"
                        variant="tonal"
                    >
                        {{ completedTasks.length }}
                    </v-chip>
                </div>

                <div class="sm-task-list">
                    <template v-if="completedTasks.length">
                        <div
                            v-for="task in completedTasks"
                            :key="task.id"
                            class="sm-task-item sm-task-item--completed"
                        >
                            <v-checkbox-btn
                                :model-value="true"
                                color="success"
                                @update:model-value="toggleTaskStatus(task)"
                            />

                            <div class="sm-task-item__content">
                                <div class="sm-task-item__heading">
                                    <h3>{{ task.title }}</h3>

                                    <v-chip
                                        color="success"
                                        size="small"
                                        variant="tonal"
                                    >
                                        Erledigt
                                    </v-chip>
                                </div>

                                <p>{{ task.description }}</p>

                                <div class="sm-task-item__meta">
                                    <span>
                                        <v-icon
                                            icon="mdi-tag-outline"
                                            size="small"
                                        />
                                        {{ task.category }}
                                    </span>

                                    <span>
                                        <v-icon
                                            icon="mdi-calendar-outline"
                                            size="small"
                                        />
                                        {{ formatDate(task.dueDate) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <v-alert
                        v-else
                        type="info"
                        variant="tonal"
                    >
                        Noch keine erledigten Aufgaben vorhanden.
                    </v-alert>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.sm-page {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.sm-page-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1.5rem;
}

.sm-page-heading__eyebrow {
    margin-bottom: 0.4rem;
    color: rgb(var(--v-theme-primary));
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.1em;
}

.sm-page-heading h1 {
    margin: 0;
    font-size: clamp(1.75rem, 3vw, 2.25rem);
    font-weight: 700;
}

.sm-page-heading p {
    margin-top: 0.5rem;
    color: rgba(var(--v-theme-on-surface), 0.65);
}

.sm-page-heading__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.sm-task-overview {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.sm-task-stat {
    border-radius: 0.875rem;
}

.sm-task-stat__icon {
    margin-bottom: 0.75rem;
    color: rgb(var(--v-theme-primary));
}

.sm-task-stat__value {
    font-size: 1.75rem;
    font-weight: 700;
}

.sm-task-stat__label {
    color: rgba(var(--v-theme-on-surface), 0.65);
    font-size: 0.875rem;
}

.sm-dashboard-section {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.sm-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.sm-section-heading h2 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 650;
}

.sm-section-heading p {
    margin-top: 0.35rem;
    color: rgba(var(--v-theme-on-surface), 0.65);
    font-size: 0.875rem;
}

.sm-task-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.sm-task-search {
    max-width: 24rem;
}

.sm-task-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.sm-task-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
    border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    border-radius: 0.75rem;
    background-color: var(--sm-theme-surface);
}

.sm-task-item__content {
    flex: 1;
    min-width: 0;
}

.sm-task-item__heading {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.sm-task-item__heading h3 {
    font-size: 1rem;
    font-weight: 600;
}

.sm-task-item__content > p {
    margin-top: 0.35rem;
    color: rgba(var(--v-theme-on-surface), 0.65);
    font-size: 0.875rem;
}

.sm-task-item__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-top: 0.75rem;
    color: rgba(var(--v-theme-on-surface), 0.6);
    font-size: 0.8rem;
}

.sm-task-item__meta span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

.sm-task-item__overdue {
    color: rgb(var(--v-theme-error)) !important;
}

.sm-task-item--completed .sm-task-item__heading h3 {
    color: rgba(var(--v-theme-on-surface), 0.6);
    text-decoration: line-through;
}

@media (max-width: 700px) {
    .sm-page-heading,
    .sm-section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .sm-task-overview {
        grid-template-columns: 1fr 1fr;
    }

    .sm-task-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .sm-task-search {
        max-width: none;
    }
}

@media (max-width: 450px) {
    .sm-task-overview {
        grid-template-columns: 1fr;
    }
}
</style>
