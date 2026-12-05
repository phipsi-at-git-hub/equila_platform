<script setup lang="ts">
import { computed, ref } from 'vue';

import AppLayout from '@Core/Layouts/AppLayout.vue';

interface Club {
    id: number;
    name: string;
    location: string;
    role: string;
    memberSince: string;
    initials: string;
}

interface ClubSearchResult {
    id: number;
    name: string;
    location: string;
    description: string;
    initials: string;
    isFollowed: boolean;
    membershipStatus: 'none' | 'pending';
}

const emit = defineEmits<{
    openClub: [clubId: number];
    openSettings: [clubId: number];
}>();

const memberships = ref<Club[]>([
    {
        id: 1,
        name: 'Reitverein München e. V.',
        location: 'München · Bayern',
        role: 'Mitglied',
        memberSince: '10.06.2022',
        initials: 'RM',
    },
    {
        id: 2,
        name: 'Pferdesportfreunde Isartal',
        location: 'Isartal · Bayern',
        role: 'Turnierreiter',
        memberSince: '01.09.2023',
        initials: 'PI',
    },
]);

const searchResults = ref<ClubSearchResult[]>([
    {
        id: 3,
        name: 'Reitclub Dachau',
        location: 'Dachau · Bayern',
        description: 'Reitsport, Training und Vereinsveranstaltungen',
        initials: 'RD',
        isFollowed: false,
        membershipStatus: 'none',
    },
    {
        id: 4,
        name: 'Reitgemeinschaft Erding',
        location: 'Erding · Bayern',
        description: 'Gemeinschaftliches Vereinsleben und Aktivitäten',
        initials: 'RE',
        isFollowed: true,
        membershipStatus: 'none',
    },
    {
        id: 5,
        name: 'Reitverein Alpenblick',
        location: 'Starnberg · Bayern',
        description: 'Reitsportverein mit vielfältigem Vereinsangebot',
        initials: 'RA',
        isFollowed: false,
        membershipStatus: 'pending',
    },
]);

const search = ref('');

const filteredSearchResults = computed(() => {
    const term = search.value.trim().toLocaleLowerCase('de');

    if (!term) {
        return searchResults.value;
    }

    return searchResults.value.filter((club) =>
        `${club.name} ${club.location} ${club.description}`
            .toLocaleLowerCase('de')
            .includes(term),
    );
});

const followedClubs = computed(() =>
    searchResults.value.filter((club) => club.isFollowed),
);

function toggleFollow(club: ClubSearchResult) {
    club.isFollowed = !club.isFollowed;
}

function requestMembership(club: ClubSearchResult) {
    club.membershipStatus = 'pending';
}
</script>

<template>
    <AppLayout>
        <div class="sm-page">
            <!-- Page heading -->
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        PERSONAL
                    </div>

                    <h1>Meine Vereine</h1>

                    <p>
                        Verwalte deine Vereinsmitgliedschaften und entdecke weitere Reitvereine.
                    </p>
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

            <!-- Memberships -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Meine Mitgliedschaften</h2>
                        <p>
                            Vereine, denen du bereits angehörst.
                        </p>
                    </div>

                    <v-chip color="secondary" variant="tonal">
                        {{ memberships.length }} Vereine
                    </v-chip>
                </div>

                <div class="sm-organization-grid">
                    <v-card
                        v-for="club in memberships"
                        :key="club.id"
                        class="sm-organization-card"
                        variant="outlined"
                    >
                        <v-card-text class="sm-organization-card__body">
                            <div class="sm-organization-card__identity">
                                <v-avatar
                                    color="primary"
                                    size="58"
                                    rounded="lg"
                                >
                                    <span class="text-h6">
                                        {{ club.initials }}
                                    </span>
                                </v-avatar>

                                <div class="sm-organization-card__details">
                                    <h3>{{ club.name }}</h3>

                                    <div class="text-medium-emphasis text-body-2">
                                        <v-icon
                                            icon="mdi-map-marker-outline"
                                            size="small"
                                        />
                                        {{ club.location }}
                                    </div>
                                </div>

                                <v-chip
                                    color="success"
                                    size="small"
                                    variant="tonal"
                                >
                                    Mitglied
                                </v-chip>
                            </div>

                            <v-divider />

                            <div class="sm-organization-card__meta">
                                <div>
                                    <span>Deine Rolle</span>
                                    <strong>{{ club.role }}</strong>
                                </div>

                                <div>
                                    <span>Mitglied seit</span>
                                    <strong>{{ club.memberSince }}</strong>
                                </div>
                            </div>

                            <div class="sm-organization-card__actions">
                                <v-btn
                                    color="secondary"
                                    variant="outlined"
                                    prepend-icon="mdi-cog-outline"
                                    size="small"
                                    @click="emit('openSettings', club.id)"
                                >
                                    Einstellungen
                                </v-btn>

                                <v-spacer />

                                <v-btn
                                    color="primary"
                                    variant="tonal"
                                    append-icon="mdi-arrow-right"
                                    size="small"
                                    @click="emit('openClub', club.id)"
                                >
                                    Öffnen
                                </v-btn>
                            </div>
                        </v-card-text>
                    </v-card>
                </div>
            </section>

            <!-- Discovery -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Vereine entdecken</h2>
                        <p>
                            Suche nach Vereinen, folge ihnen oder beantrage eine Mitgliedschaft.
                        </p>
                    </div>
                </div>

                <v-card class="sm-panel" variant="outlined">
                    <v-card-text>
                        <v-text-field
                            v-model="search"
                            label="Verein oder Standort suchen"
                            placeholder="Zum Beispiel: München oder Reitverein"
                            prepend-inner-icon="mdi-magnify"
                            variant="outlined"
                            density="comfortable"
                            hide-details
                            clearable
                        />

                        <div class="sm-discovery-heading">
                            <h3>Suchergebnisse</h3>

                            <span class="text-medium-emphasis text-body-2">
                                {{ filteredSearchResults.length }} Ergebnisse
                            </span>
                        </div>

                        <div
                            v-if="filteredSearchResults.length"
                            class="sm-discovery-list"
                        >
                            <div
                                v-for="club in filteredSearchResults"
                                :key="club.id"
                                class="sm-discovery-item"
                            >
                                <div class="sm-discovery-item__identity">
                                    <v-avatar
                                        color="secondary"
                                        size="48"
                                        rounded="lg"
                                    >
                                        <span class="text-body-1 font-weight-medium">
                                            {{ club.initials }}
                                        </span>
                                    </v-avatar>

                                    <div>
                                        <h4>{{ club.name }}</h4>

                                        <div class="text-medium-emphasis text-body-2">
                                            <v-icon
                                                icon="mdi-map-marker-outline"
                                                size="small"
                                            />
                                            {{ club.location }}
                                        </div>

                                        <p class="text-medium-emphasis text-body-2">
                                            {{ club.description }}
                                        </p>
                                    </div>
                                </div>

                                <div class="sm-discovery-item__actions">
                                    <v-btn
                                        color="secondary"
                                        variant="outlined"
                                        size="small"
                                        :prepend-icon="club.isFollowed
                                            ? 'mdi-check'
                                            : 'mdi-plus'"
                                        @click="toggleFollow(club)"
                                    >
                                        {{ club.isFollowed ? 'Gefolgt' : 'Folgen' }}
                                    </v-btn>

                                    <v-btn
                                        v-if="club.membershipStatus === 'none'"
                                        color="primary"
                                        variant="tonal"
                                        size="small"
                                        prepend-icon="mdi-account-plus-outline"
                                        @click="requestMembership(club)"
                                    >
                                        Mitgliedschaft beantragen
                                    </v-btn>

                                    <v-chip
                                        v-else
                                        color="info"
                                        variant="tonal"
                                        size="small"
                                    >
                                        Antrag ausstehend
                                    </v-chip>
                                </div>
                            </div>
                        </div>

                        <v-alert
                            v-else
                            type="info"
                            variant="tonal"
                            class="mt-4"
                        >
                            Keine passenden Vereine gefunden.
                        </v-alert>
                    </v-card-text>
                </v-card>
            </section>

            <!-- Followed clubs -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Gefolgte Vereine</h2>
                        <p>
                            Vereine, deren Neuigkeiten du unabhängig von einer Mitgliedschaft verfolgst.
                        </p>
                    </div>

                    <v-chip color="secondary" variant="tonal">
                        {{ followedClubs.length }} gefolgt
                    </v-chip>
                </div>

                <v-card
                    v-if="followedClubs.length"
                    class="sm-panel"
                    variant="outlined"
                >
                    <v-list lines="two">
                        <v-list-item
                            v-for="club in followedClubs"
                            :key="club.id"
                            :title="club.name"
                            :subtitle="`${club.location} · ${club.description}`"
                            prepend-icon="mdi-account-group-outline"
                        >
                            <template #append>
                                <v-btn
                                    color="secondary"
                                    variant="text"
                                    size="small"
                                    prepend-icon="mdi-check"
                                    @click="toggleFollow(club)"
                                >
                                    Gefolgt
                                </v-btn>
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card>

                <v-card v-else class="sm-panel" variant="outlined">
                    <v-card-text class="text-medium-emphasis">
                        Du folgst derzeit noch keinen weiteren Vereinen.
                    </v-card-text>
                </v-card>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.sm-page {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    padding: 1.5rem;
}

.sm-page-heading,
.sm-section-heading,
.sm-organization-card__identity,
.sm-organization-card__actions,
.sm-discovery-item,
.sm-discovery-item__identity,
.sm-discovery-item__actions {
    display: flex;
    align-items: center;
}

.sm-page-heading,
.sm-section-heading {
    justify-content: space-between;
    gap: 1rem;
}

.sm-page-heading h1 {
    margin: 0.25rem 0;
}

.sm-page-heading p,
.sm-section-heading p {
    margin: 0;
}

.sm-page-heading__eyebrow {
    color: rgb(var(--v-theme-primary));
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.1em;
}

.sm-page-heading__badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.sm-dashboard-section {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.sm-section-heading h2,
.sm-discovery-heading h3 {
    margin: 0 0 0.25rem;
}

.sm-organization-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr));
    gap: 1rem;
}

.sm-organization-card__body {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.sm-organization-card__identity {
    gap: 1rem;
    align-items: flex-start;
}

.sm-organization-card__details {
    flex: 1;
    min-width: 0;
}

.sm-organization-card__details h3,
.sm-discovery-item h4 {
    margin: 0 0 0.35rem;
    font-size: 1rem;
    font-weight: 600;
}

.sm-organization-card__meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.sm-organization-card__meta div {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    font-size: 0.875rem;
}

.sm-organization-card__actions {
    gap: 0.5rem;
    flex-wrap: wrap;
}

.sm-panel {
    overflow: hidden;
}

.sm-discovery-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin: 1.5rem 0 0.75rem;
}

.sm-discovery-list {
    display: flex;
    flex-direction: column;
}

.sm-discovery-item {
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem 0;
    border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.sm-discovery-item__identity {
    align-items: flex-start;
    gap: 1rem;
    min-width: 0;
}

.sm-discovery-item__identity > div:last-child {
    min-width: 0;
}

.sm-discovery-item p {
    margin: 0.25rem 0 0;
}

.sm-discovery-item__actions {
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 0.5rem;
}

@media (max-width: 700px) {
    .sm-page {
        padding: 1rem;
    }

    .sm-page-heading,
    .sm-section-heading,
    .sm-discovery-item {
        align-items: flex-start;
        flex-direction: column;
    }

    .sm-discovery-item__actions {
        justify-content: flex-start;
        width: 100%;
        padding-left: 4rem;
    }

    .sm-organization-card__identity {
        flex-wrap: wrap;
    }
}
</style>
