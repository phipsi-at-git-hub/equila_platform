<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import { useNavigationScope } from '@Core/Navigation/Composables/useNavigationScope';

interface NavigationItem {
    title: string;
    icon: string;
    href: string;
}

const { t } = useI18n();

const { currentPath, scope, scopeId } = useNavigationScope();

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
        title: t('navigation.section.personal.category.tasks.title'),
        icon: 'mdi-checkbox-marked-circle-outline',
        href: '/personal/tasks',
    },
    {
        title: t('navigation.section.personal.category.appointments.title'),
        icon: 'mdi-calendar-month-outline',
        href: '/personal/appointments',
    },
    {
        title: t('navigation.section.personal.category.journal.title'),
        icon: 'mdi-notebook-edit-outline',
        href: '/personal/journal',
    },
    {
        title: t('navigation.section.personal.category.lesson_pass.title'),
        icon: 'mdi-ticket-confirmation-outline',
        href: '/personal/lesson_passes',
    },
    {
        title: t('navigation.section.personal.category.horses.title'),
        icon: 'mdi-horse-variant',
        href: '/personal/horses',
    },
    {
        title: t('navigation.section.personal.category.stables.title'),
        icon: 'mdi-home-group',
        href: '/personal/stables',
    },
    {
        title: t('navigation.section.personal.category.clubs.title'),
        icon: 'mdi-domain',
        href: '/personal/clubs',
    },
    {
        title: t('navigation.section.personal.category.photos.title'),
        icon: 'mdi-image-multiple-outline',
        href: '/personal/photos',
    },
    {
        title: t('navigation.section.personal.category.achievements.title'),
        icon: 'mdi-trophy-outline',
        href: '/achievements',
    },
]);

const communityItems = computed<NavigationItem[]>(() => [
    {
        title: t('navigation.section.community.category.overview.title'),
        icon: 'mdi-view-dashboard-outline',
        href: '/community',
    },
    {
        title: t('navigation.section.community.category.feed.title'),
        icon: 'mdi-newspaper-variant-outline',
        href: '/community/feed',
    },
    {
        title: t('navigation.section.community.category.groups.title'),
        icon: 'mdi-account-group-outline',
        href: '/community/groups',
    },
    {
        title: t('navigation.section.community.category.people.title'),
        icon: 'mdi-account-multiple-outline',
        href: '/community/people',
    },
    {
        title: t('navigation.section.community.category.events.title'),
        icon: 'mdi-calendar-star',
        href: '/community/events',
    },
]);

const clubItems = computed<NavigationItem[]>(() => {
    if (!scopeId.value) {
        return []; 
    }

    const basePath = `/club/${scopeId.value}`; 

    return [
        {
            title: t('navigation.section.club.category.overview.title'),
            icon: 'mdi-view-dashboard-outline',
            href: basePath,
        },
        {
            title: t('navigation.section.community.category.feed.title'),
            icon: 'mdi-newspaper-variant-outline',
            href: `${basePath}/feed`,
        },
        {
            title: t('navigation.section.community.category.groups.title'),
            icon: 'mdi-account-group-outline',
            href: `${basePath}/groups`,
        },
        {
            title: t('navigation.section.club.category.people.title'),
            icon: 'mdi-account-multiple-outline',
            href: `${basePath}/people`,
        },
        {
            title: t('navigation.section.club.category.activities.title'),
            icon: 'mdi-calendar-star',
            href: `${basePath}/activities`,
        },
        {
            title: t('navigation.section.club.category.information.title'),
            icon: 'mdi-information-outline',
            href: `${basePath}/information`,
        },
        {
            title: t('navigation.section.club.category.appointments.title'),
            icon: 'mdi-calendar-month-outline',
            href: `${basePath}/appointments`,
        },
    ];
});

const stableItems = computed<NavigationItem[]>(() => {
    if (!scopeId.value) {
        return [];
    }

    const basePath = `/stable/${scopeId.value}`;

    return [
        {
            title: t('navigation.section.stable.category.overview.title'),
            icon: 'mdi-view-dashboard-outline',
            href: basePath,
        },
        {
            title: t('navigation.section.community.category.feed.title'),
            icon: 'mdi-newspaper-variant-outline',
            href: `${basePath}/feed`,
        },
        {
            title: t('navigation.section.community.category.groups.title'),
            icon: 'mdi-account-group-outline',
            href: `${basePath}/groups`,
        },
        {
            title: t('navigation.section.stable.category.people.title'),
            icon: 'mdi-account-multiple-outline',
            href: `${basePath}/people`,
        },
        {
            title: t('navigation.section.stable.category.horses.title'),
            icon: 'mdi-horse-variant',
            href: `${basePath}/horses`,
        },
        {
            title: t('navigation.section.stable.category.riding.title'),
            icon: 'mdi-calendar-clock-outline',
            href: `${basePath}/riding`,
        },
        {
            title: t('navigation.section.stable.category.facilities.title'),
            icon: 'mdi-map-marker-outline',
            href: `${basePath}/facilities`,
        },
        {
            title: t('navigation.section.stable.category.tasks.title'),
            icon: 'mdi-clipboard-check-outline',
            href: `${basePath}/tasks`,
        },
        {
            title: t('navigation.section.stable.category.appointments.title'),
            icon: 'mdi-calendar-month-outline',
            href: `${basePath}/appointments`,
        },
    ];
});

const items = computed<NavigationItem[]>(() => {
    switch (scope.value) {
        case 'community':
            return communityItems.value;

        case 'club':
            return clubItems.value;

        case 'stable':
            return stableItems.value;

        default:
            return personalItems.value;
    }
});

const sectionTitle = computed(() => {
    switch (scope.value) {
        case 'community':
            return t('navigation.section.community.title').toUpperCase();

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
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                class="navigation-item navigation-item--full-width"
                :class="{ 'navigation-item--active': isActive(item.href) }" >
                <v-list-item
                    :title="item.title"
                    :prepend-icon="item.icon"
                    rounded="lg"
                />
            </Link>
        </v-list>

        <div class="sm-sidebar__bottom">
            <v-divider class="mb-3" />

            <v-list nav density="compact">
                <Link
                    href="/personal/settings"
                    class="navigation-item navigation-item--full-width"
                    :class="{ 'navigation-item--active': isActive('/settings') }" >
                    <v-list-item
                        :title="t('navigation.general.label.settings')"
                        prepend-icon="mdi-cog-outline"
                        rounded="lg"
                    />
                </Link>
            </v-list>

            <div class="sm-sidebar__version">
                {{ t('application.general.label.dev') }}
            </div>
        </div>
    </aside>
</template>
