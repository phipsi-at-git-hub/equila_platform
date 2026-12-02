<script setup lang="ts">
import { computed, mergeProps, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();

interface StableOption {
    id: string;
    name: string;
    subtitle: string | null;
    href: string;
}

const stables = ref<StableOption[]>([]);

const currentPath = computed(() => {
    const path = page.url.split('?')[0];

    return path.replace(/\/+$/, '') || '/';
});

const selectedStable = computed(() => {
    return stables.value.find((stable) => {
        return currentPath.value === stable.href ||
            currentPath.value.startsWith(`${stable.href}/`);
    });
});

//const isActive = computed(() => selectedStable.value !== undefined);
const isActive = computed(() => {
    return currentPath.value === '/stable' || currentPath.value.startsWith('/stable/');
});

onMounted(async () => {
    try {
        const response = await fetch('/stable/selector', {
            headers: {
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('Failed to load stables.');
        }

        stables.value = await response.json() as StableOption[];
    } catch (error) {
        console.error('Could not load stable selector:', error);
    }
});

function selectStable(stable: StableOption): void {
    if (selectedStable.value?.id === stable.id) {
        return;
    }

    router.visit(stable.href);
}
</script>

<template>
    <v-menu location="bottom start" :close-on-content-click="true">
        <template #activator="{ props: menuProps }">
            <v-tooltip
                :text="t('navigation.general.tooltip.choose_stable')"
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
                        prepend-icon="mdi-horse-variant"
                        append-icon="mdi-chevron-down"
                        rounded="lg"
                    >
                        <span class="text-truncate">
                            {{ selectedStable?.name ?? t('navigation.general.label.my_stables') }}
                        </span>
                    </v-btn>
                </template>
            </v-tooltip>
        </template>

        <v-list min-width="280" density="comfortable">
            <v-list-subheader>
                {{ t('navigation.general.label.my_stables') }}
            </v-list-subheader>

            <v-list-item
                v-for="stable in stables"
                :key="stable.id"
                :active="selectedStable?.id === stable.id"
                :title="stable.name"
                :subtitle="stable.subtitle ?? undefined"
                prepend-icon="mdi-horse-variant"
                @click="selectStable(stable)"
            />

            <v-list-item
                v-if="stables.length === 0"
                :title="t('navigation.general.label.no_stables')"
                prepend-icon="mdi-information-outline"
                disabled
            />
        </v-list>
    </v-menu>
</template>
