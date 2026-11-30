
<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { usePage } from '@inertiajs/vue3';

type ContextType = 'personal' | 'club' | 'stable';

interface NavigationItem {
    title: string;
    icon: string;
    href: string;
}

const { t } = useI18n();

const props = defineProps<{
    context: ContextType;
}>();

const page = usePage();

const currentPath = computed(() => {
    const path = page.url.split('?')[0];

    return path.replace(/\/+$/, '') || '/';
});

/**
 * Resolve the active context from the current route.
 *
 * On global pages, fall back to the context provided
 * by the parent component.
 */
const activeContext = computed<ContextType>(() => {
    if (
        currentPath.value === '/personal' ||
        currentPath.value.startsWith('/personal/')
    ) {
        return 'personal';
    }

    if (
        currentPath.value === '/club' ||
        currentPath.value.startsWith('/club/')
    ) {
        return 'club';
    }

    if (
        currentPath.value === '/stable' ||
        currentPath.value.startsWith('/stable/')
    ) {
        return 'stable';
    }

    return props.context;
});

const personalItems = computed<NavigationItem[]>(() => [
    {
        title: t('navigation.section.personal.category.overview.title'),
        icon: 'mdi-view-dashboard-outline',
        href: '/personal',
    },
    {
        title: t('navigation.section.personal.category.profile.title'),
        icon: 'mdi-account-outline',
        href: '/profile',
    },
    {
        title: t('navigation.section.personal.category.community.title'),
        icon: 'mdi-account-group-outline',
        href: '/community',
    },
]);

const clubItems = computed<NavigationItem[]>(() => [
    {
        title: t('navigation.section.club.category.overview.title'),
        icon: 'mdi-view-dashboard-outline',
        href: '/club',
    },
    {
        title: t('navigation.section.club.category.people.title'),
        icon: 'mdi-account-multiple-outline',
        href: '/club/people',
    },
    {
        title: t('navigation.section.club.category.activities.title'),
        icon: 'mdi-calendar-star',
        href: '/club/activities',
    },
    {
        title: t('navigation.section.club.category.information.title'),
        icon: 'mdi-information-outline',
        href: '/club/information',
    },
]);

const stableItems = computed<NavigationItem[]>(() => [
    {
        title: t('navigation.section.stable.category.overview.title'),
        icon: 'mdi-view-dashboard-outline',
        href: '/stable',
    },
    {
        title: t('navigation.section.stable.category.people.title'),
        icon: 'mdi-account-multiple-outline',
        href: '/stable/people',
    },
    {
        title: t('navigation.section.stable.category.horses.title'),
        icon: 'mdi-horse-variant',
        href: '/stable/horses',
    },
    {
        title: t('navigation.section.stable.category.riding.title'),
        icon: 'mdi-calendar-clock-outline',
        href: '/stable/riding',
    },
    {
        title: t('navigation.section.stable.category.facilities.title'),
        icon: 'mdi-map-marker-outline',
        href: '/stable/facilities',
    },
    {
        title: t('navigation.section.stable.category.tasks.title'),
        icon: 'mdi-clipboard-check-outline',
        href: '/stable/tasks',
    },
    {
        title: t('navigation.section.stable.category.appointments.title'),
        icon: 'mdi-calendar-month-outline',
        href: '/stable/appointments',
    },
]);

const items = computed<NavigationItem[]>(() => {
    switch (activeContext.value) {
        case 'club':
            return clubItems.value;

        case 'stable':
            return stableItems.value;

        default:
            return personalItems.value;
    }
});

const sectionTitle = computed(() => {
    switch (activeContext.value) {
        case 'club':
            return t('navigation.section.club.title').toUpperCase();

        case 'stable':
            return t('navigation.section.stable.title').toUpperCase();

        default:
            return t('navigation.section.personal.title').toUpperCase();
    }
});

function isActive(path: string): boolean {
    return currentPath.value === path;
}
</script>

<template>
    <aside class="sm-sidebar">
        <div class="sm-sidebar__section-label">
            {{ sectionTitle }}
        </div>

        <v-list nav density="comfortable" class="sm-sidebar__list">
            <v-list-item
                v-for="item in items"
                :key="item.href"
                class="navigation-item navigation-item--full-width"
                :class="{ 'navigation-item--active': isActive(item.href) }"
                :title="item.title"
                :prepend-icon="item.icon"
                :href="item.href"
                rounded="lg"
            />
        </v-list>

        <div class="sm-sidebar__bottom">
            <v-divider class="mb-3" />

            <v-list nav density="compact">
                <v-list-item
                    class="navigation-item navigation-item--full-width"
                    :class="{ 'navigation-item--active': isActive('/settings') }"
                    :title="t('navigation.general.label.settings')"
                    prepend-icon="mdi-cog-outline"
                    href="/settings"
                    rounded="lg"
                />
            </v-list>

            <div class="sm-sidebar__version">
                {{ t('application.general.label.dev') }}
            </div>
        </div>
    </aside>
</template>
