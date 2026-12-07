
<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

import {
    useHorses,
    type Horse,
} from '../Composables/useHorses';

const { t } = useI18n();

const props = defineProps<{
    context: 'personal' | 'stable';
    horses: Horse[];
}>();

const search = ref('');

const selectedGender = ref<'all' | 'mare' | 'gelding' | 'stallion'>('all');

const {
    horseCount,
    mares,
    geldings,
    stallions,
    formatDate,
    genderLabel,
} = useHorses(() => props.horses);

const pageTitle = computed(() =>
    t(`horse.${props.context}.title`),
);

const pageEyebrow = computed(() =>
    t(`horse.${props.context}.eyebrow`),
);

const pageDescription = computed(() =>
    t(`horse.${props.context}.description`),
);

const filteredHorses = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();

    return props.horses.filter((horse) => {
        const matchesSearch =
            !query ||
            horse.name.toLocaleLowerCase().includes(query) ||
            (horse.breed ?? '').toLocaleLowerCase().includes(query) ||
            (horse.stable?.name ?? '').toLocaleLowerCase().includes(query) ||
            (horse.mother.name ?? '').toLocaleLowerCase().includes(query) ||
            (horse.father.name ?? '').toLocaleLowerCase().includes(query);

        const matchesGender =
            selectedGender.value === 'all' ||
            horse.gender === selectedGender.value;

        return matchesSearch && matchesGender;
    });
});

const emptyTitle = computed(() =>
    t(`horse.${props.context}.empty.title`),
);

const emptyDescription = computed(() =>
    t(`horse.${props.context}.empty.description`),
);

const hasActiveFilters = computed(() =>
    search.value.trim() !== '' || selectedGender.value !== 'all',
);
</script>

<template>
    <AppLayout :title="pageTitle">
        <Head :title="pageTitle" />

        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        {{ pageEyebrow.toUpperCase() }}
                    </div>

                    <h1>{{ pageTitle }}</h1>

                    <p>{{ pageDescription }}</p>
                </div>

                <div class="sm-page-heading__actions">
                    <v-chip
                        color="primary"
                        variant="tonal"
                        prepend-icon="mdi-horse-variant"
                    >
                        {{ t('horse.statistics.total', { count: horseCount }) }}
                    </v-chip>
                </div>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('horse.overview.title') }}</h2>
                        <p>{{ t('horse.overview.description') }}</p>
                    </div>
                </div>

                <v-row>
                    <v-col cols="12" sm="4">
                        <v-card variant="tonal" color="pink" class="h-100">
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="pink" variant="tonal">
                                    <v-icon icon="mdi-gender-female" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ mares.length }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('horse.statistics.mares') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="4">
                        <v-card variant="tonal" color="info" class="h-100">
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="info" variant="tonal">
                                    <v-icon icon="mdi-horse-variant" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ geldings.length }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('horse.statistics.geldings') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="4">
                        <v-card variant="tonal" color="deep-orange" class="h-100">
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="deep-orange" variant="tonal">
                                    <v-icon icon="mdi-horse" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ stallions.length }}
                                    </div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('horse.statistics.stallions') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>
                </v-row>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('horse.list.title') }}</h2>
                        <p>{{ t('horse.list.description') }}</p>
                    </div>

                    <v-chip
                        color="primary"
                        variant="tonal"
                    >
                        {{ filteredHorses.length }}
                    </v-chip>
                </div>

                <v-card variant="outlined">
                    <v-card-text>
                        <v-row align="center">
                            <v-col cols="12" md="7">
                                <v-text-field
                                    v-model="search"
                                    :placeholder="t('horse.list.search')"
                                    prepend-inner-icon="mdi-magnify"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                    clearable
                                />
                            </v-col>

                            <v-col cols="12" md="5">
                                <v-select
                                    v-model="selectedGender"
                                    :items="[
                                        { title: t('horse.filters.all'), value: 'all' },
                                        { title: t('horse.gender.mare'), value: 'mare' },
                                        { title: t('horse.gender.gelding'), value: 'gelding' },
                                        { title: t('horse.gender.stallion'), value: 'stallion' },
                                    ]"
                                    :label="t('horse.filters.gender')"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                />
                            </v-col>
                        </v-row>
                    </v-card-text>

                    <v-divider />

                    <v-list
                        v-if="filteredHorses.length"
                        bg-color="transparent"
                        lines="three"
                        class="pa-0"
                    >
                        <template
                            v-for="(horse, index) in filteredHorses"
                            :key="horse.id"
                        >
                            <v-list-item>
                                <template #prepend>
                                    <v-avatar
                                        color="primary"
                                        variant="tonal"
                                        size="48"
                                    >
                                        <v-icon icon="mdi-horse-variant" size="24" />
                                    </v-avatar>
                                </template>

                                <v-list-item-title class="font-weight-medium">
                                    {{ horse.name }}
                                </v-list-item-title>

                                <v-list-item-subtitle class="mt-1">
                                    <div class="d-flex flex-wrap ga-2">
                                        <span>{{ genderLabel(horse.gender) }}</span>

                                        <span v-if="horse.breed">
                                            {{ horse.breed }}
                                        </span>

                                        <span v-if="horse.birthdate">
                                            {{ formatDate(horse.birthdate) }}
                                        </span>
                                    </div>
                                </v-list-item-subtitle>

                                <template #append>
                                    <v-btn
                                        icon="mdi-chevron-right"
                                        variant="text"
                                        color="medium-emphasis"
                                        disabled
                                        :aria-label="t('horse.actions.showDetails', { name: horse.name })"
                                    />
                                </template>

                                <div class="d-flex flex-wrap ga-4 mt-3">
                                    <div
                                        v-if="horse.stable"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon icon="mdi-home-group" size="small" />
                                        {{ horse.stable.name }}
                                    </div>

                                    <div
                                        v-if="horse.mother.name"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon icon="mdi-gender-female" size="small" />
                                        {{ t('horse.fields.mother') }}:
                                        {{ horse.mother.name }}
                                    </div>

                                    <div
                                        v-if="horse.father.name"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon icon="mdi-gender-male" size="small" />
                                        {{ t('horse.fields.father') }}:
                                        {{ horse.father.name }}
                                    </div>
                                </div>
                            </v-list-item>

                            <v-divider
                                v-if="index < filteredHorses.length - 1"
                                inset
                            />
                        </template>
                    </v-list>

                    <v-card-text
                        v-else
                        class="d-flex flex-column align-center text-center py-10"
                    >
                        <v-avatar
                            color="secondary"
                            variant="tonal"
                            size="64"
                            class="mb-4"
                        >
                            <v-icon icon="mdi-horse-variant" size="32" />
                        </v-avatar>

                        <h3 class="text-h6 mb-2">
                            {{ hasActiveFilters
                                ? t('horse.list.noResults.title')
                                : emptyTitle
                            }}
                        </h3>

                        <p class="text-body-2 text-medium-emphasis mb-0">
                            {{ hasActiveFilters
                                ? t('horse.list.noResults.description')
                                : emptyDescription
                            }}
                        </p>

                        <v-btn
                            v-if="hasActiveFilters"
                            class="mt-4"
                            variant="text"
                            color="primary"
                            @click="search = ''; selectedGender = 'all'"
                        >
                            {{ t('horse.list.resetFilters') }}
                        </v-btn>
                    </v-card-text>
                </v-card>
            </section>
        </div>
    </AppLayout>
</template>
