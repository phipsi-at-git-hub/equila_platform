<script setup lang="ts">
import { computed, mergeProps, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();

interface ClubOption {
    id: string;
    name: string;
    subtitle: string | null;
    href: string;
}

const clubs = ref<ClubOption[]>([]);

const currentPath = computed(() => {
    const path = page.url.split('?')[0];

    return path.replace(/\/+$/, '') || '/';
});

const selectedClub = computed(() => {
    return clubs.value.find((club) => {
        return currentPath.value === club.href ||
            currentPath.value.startsWith(`${club.href}/`);
    });
});

//const isActive = computed(() => selectedClub.value !== undefined);
const isActive = computed(() => {
    return currentPath.value === '/club' || currentPath.value.startsWith('/club/');
});

onMounted(async () => {
    try {
        const response = await fetch('/club/selector', {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('Failed to load clubs.');
        }

        clubs.value = await response.json() as ClubOption[];
    } catch (error) {
        console.error('Could not load club selector:', error);
    }
});

function selectClub(club: ClubOption): void {
    if (selectedClub.value?.id === club.id) {
        return;
    }

    router.visit(club.href);
}
</script>

<template>
    <v-menu location="bottom start" :close-on-content-click="true">
        <template #activator="{ props: menuProps }">
            <v-tooltip
                :text="t('navigation.general.tooltip.choose_club')"
                location="bottom"
            >
                <template #activator="{ props: tooltipProps }">
                    <v-btn
                        v-bind="mergeProps(menuProps, tooltipProps)"
                        class="width-limited"
                        :class="{
                            'app-header__link navigation-item--active': isActive,
                        }"
                        variant="text"
                        prepend-icon="mdi-account-group-outline"
                        append-icon="mdi-chevron-down"
                        rounded="lg"
                    >
                        <span class="text-truncate">
                            {{ selectedClub?.name ?? t('navigation.general.label.clubs') }}
                        </span>
                    </v-btn>
                </template>
            </v-tooltip>
        </template>

        <v-list min-width="280" density="comfortable">
            <v-list-subheader>
                {{ t('navigation.general.label.clubs') }}
            </v-list-subheader>

            <v-list-item
                v-for="club in clubs"
                :key="club.id"
                :active="selectedClub?.id === club.id"
                :title="club.name"
                :subtitle="club.subtitle ?? undefined"
                prepend-icon="mdi-account-group-outline"
                @click="selectClub(club)"
            />

            <v-list-item
                v-if="clubs.length === 0"
                :title="t('navigation.general.label.no_clubs')"
                prepend-icon="mdi-information-outline"
                disabled
            />
        </v-list>
    </v-menu>
</template>
