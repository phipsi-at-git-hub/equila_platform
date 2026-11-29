<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useAuth } from '@Shared/Auth/Composables/useAuth'; 
import AppLayout from '@Core/Layouts/AppLayout.vue';
import NavigationCard from '@Core/Navigation/Components/NavigationCard.vue';

const { t } = useI18n();
const { user } = useAuth(); 

interface DashboardProps {
    person: {
        first_name: string;
        last_name: string;
    } | null; 
}

const props = defineProps<DashboardProps>(); 

const greetingName = computed(() => {
    return props.person?.first_name
        || user.props.auth?.user?.username
        || '';
});

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 6) return t('application.general.label.goodNight') 
    if (hour < 11) return t('application.general.label.goodMorning') 
    if (hour < 18) return t('application.general.label.goodAfternoon') 
    return t('application.general.label.goodEvening') 
});
</script>

<template>
    <AppLayout :title="t('application.general.label.overview')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">{{ t('application.general.label.your_overview').toUpperCase() }}</div>
                    <h1>{{ greeting }}!</h1>
                    <p>
                        {{ t('application.general.label.welcome') }} {{ greetingName }}!
                    </p>
                </div>

                <v-chip color="success" variant="tonal" prepend-icon="mdi-check-circle-outline">
                    {{ t('application.general.label.in_sight') }}
                </v-chip>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('application.general.label.your_sections') }}</h2>
                        <p>{{ t('application.general.label.directly_to_sections') }}</p>
                    </div>
                </div>

                <div class="sm-navigation-grid">
                    <NavigationCard
                        href="/community"
                        icon="mdi-account-group-outline"
                        :title="t('navigation.general.label.community')"
                        :description="t('navigation.general.description.community')"
                        :eyebrow="t('navigation.general.eyebrow.community').toUpperCase()"
                    />
                    <NavigationCard
                        href="/stable"
                        icon="mdi-horse-variant"
                        :title="t('navigation.general.label.stable')"
                        :description="t('navigation.general.description.stable')"
                        :eyebrow="t('navigation.general.eyebrow.stable').toUpperCase()"
                    />
                    <NavigationCard
                        href="/club"
                        icon="mdi-domain"
                        :title="t('navigation.general.label.club')"
                        :description="t('navigation.general.description.club')"
                        :eyebrow="t('navigation.general.eyebrow.club').toUpperCase()"
                    />
                    <NavigationCard
                        href="/appointments"
                        icon="mdi-calendar-month-outline"
                        :title="t('navigation.general.label.appointments')"
                        :description="t('navigation.general.description.appointments')"
                        :eyebrow="t('navigation.general.eyebrow.appointments').toUpperCase()"
                    />
                </div>
            </section>

            <section class="sm-dashboard-lower">
                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>{{ t('dashboard.module.upcoming.title') }}</h2>
                            <p>{{ t('dashboard.module.upcoming.description') }}</p>
                        </div>
                        <v-icon icon="mdi-calendar-clock-outline" size="24" />
                    </div>
                    <div class="sm-empty-state">
                        <v-icon icon="mdi-calendar-blank-outline" size="30" />
                        <span>{{ t('dashboard.module.upcoming.label.empty') }}</span>
                    </div>
                </div>

                <div class="sm-panel">
                    <div class="sm-panel__heading">
                        <div>
                            <h2>{{ t('dashboard.module.upcoming.title') }}</h2>
                            <p>{{ t('dashboard.module.news.description') }}</p>
                        </div>
                        <v-icon icon="mdi-bell-outline" size="24" />
                    </div>
                    <div class="sm-empty-state">
                        <v-icon icon="mdi-message-text-outline" size="30" />
                        <span>{{ t('dashboard.module.news.label.empty') }}</span>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
