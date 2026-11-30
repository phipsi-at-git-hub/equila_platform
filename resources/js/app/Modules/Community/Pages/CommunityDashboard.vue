<script setup lang="ts">
import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const posts = [
    {
        author: 'Anna Müller',
        context: 'Reitverein Sonnental',
        time: 'Vor 25 Minuten',
        title: 'Ein schöner Trainingstag!',
        content: 'Heute hatten wir ein tolles Training auf dem Außenplatz. Danke an alle Beteiligten!',
        likes: 12,
        comments: 4,
    },
    {
        author: 'Michael Weber',
        context: 'Community',
        time: 'Vor 2 Stunden',
        title: 'Austausch zum Thema Pferdehaltung',
        content: 'Welche Erfahrungen habt ihr mit unterschiedlichen Einstreuarten gemacht?',
        likes: 8,
        comments: 11,
    },
];

const events = [
    { date: '07. Dez.', title: 'Winterlicher Pferdetag', location: 'Stall Sonnental' },
    { date: '14. Dez.', title: 'Weihnachtliches Vereinstreffen', location: 'Reitverein Sonnental' },
];
</script>

<template>
    <AppLayout title="Community">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">EQUILA · COMMUNITY</div>
                    <h1>Community</h1>
                    <p>Entdecke, was die Equila-Gemeinschaft bewegt.</p>
                </div>

                <v-chip color="info" variant="tonal" prepend-icon="mdi-flask-outline">
                    Beispieldaten
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Entdecken und mitmachen</h2>
                        <p>Finde Menschen, Gruppen und interessante Themen.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/community/feed" icon="mdi-post-outline" title="Beiträge" description="Aktuelle Beiträge und Diskussionen." eyebrow="COMMUNITY-FEED" />
                    <NavigationCard href="/community/groups" icon="mdi-account-group-outline" title="Gruppen" description="Interessengemeinschaften entdecken." eyebrow="GEMEINSCHAFT" />
                    <NavigationCard href="/community/members" icon="mdi-account-search-outline" title="Personen" description="Andere Mitglieder kennenlernen." eyebrow="MITGLIEDER" />
                    <NavigationCard href="/community/events" icon="mdi-calendar-star" title="Veranstaltungen" description="Community-Aktivitäten entdecken." eyebrow="VERANSTALTUNGEN" />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Aktuelles aus der Community</h2>
                            <p>Beiträge und Gespräche aus der Equila-Gemeinschaft.</p>
                        </div>
                        <v-icon icon="mdi-message-text-outline" size="24" />
                    </div>

                    <v-card
                        v-for="post in posts"
                        :key="post.title"
                        variant="tonal"
                        class="mb-3"
                    >
                        <v-card-item>
                            <v-card-title>{{ post.title }}</v-card-title>
                            <v-card-subtitle>
                                {{ post.author }} · {{ post.context }} · {{ post.time }}
                            </v-card-subtitle>
                        </v-card-item>

                        <v-card-text>{{ post.content }}</v-card-text>

                        <v-card-actions>
                            <v-icon icon="mdi-heart-outline" size="small" />
                            {{ post.likes }}
                            <v-icon icon="mdi-comment-outline" size="small" class="ml-3" />
                            {{ post.comments }}
                            <v-spacer />
                            <v-btn variant="text" href="/community/feed">Diskussion ansehen</v-btn>
                        </v-card-actions>
                    </v-card>

                    <v-btn href="/community/feed" variant="text" append-icon="mdi-arrow-right">
                        Zum Community-Feed
                    </v-btn>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>Veranstaltungen</h2>
                            <p>Was in der Gemeinschaft ansteht.</p>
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

                    <v-btn href="/community/events" variant="text" append-icon="mdi-arrow-right">
                        Alle Veranstaltungen
                    </v-btn>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Deine Arbeitsbereiche</h2>
                        <p>Community und Organisation sind miteinander verbunden, bleiben aber getrennte Bereiche.</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard href="/" icon="mdi-home-outline" title="Start" description="Deine persönliche Gesamtübersicht." eyebrow="ÜBERGREIFEND" />
                    <NavigationCard href="/personal" icon="mdi-account-outline" title="Persönlich" description="Deine eigenen Angelegenheiten." eyebrow="PERSÖNLICH" />
                    <NavigationCard href="/stable" icon="mdi-horse-variant" title="Stall Sonnental" description="Die Organisation des Stalls." eyebrow="STALL" />
                    <NavigationCard href="/club" icon="mdi-domain" title="Reitverein Sonnental" description="Die Organisation des Vereins." eyebrow="VEREIN" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
