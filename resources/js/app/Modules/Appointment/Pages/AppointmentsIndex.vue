<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import AppointmentCalendar from '../Components/AppointmentCalendar.vue';
import AppointmentCalendarManagement from '../Components/AppointmentCalendarManagement.vue';

import AppLayout from '@Core/Layouts/AppLayout.vue';

import {
    useAppointments,
    type Appointment,
    type AppointmentCalendarAccess,
    type AppointmentContext,
} from '../Composables/useAppointments';

const { t } = useI18n();

const props = defineProps<{
    context: AppointmentContext;
    calendars: AppointmentCalendarAccess[];
    appointments: Appointment[];
}>();

const search = ref('');

const selectedPeriod = ref<'all' | 'upcoming' | 'past'>('all');

const {
    appointmentCount,
    upcomingAppointments,
    pastAppointments,
    formatDateTime,
    visibilityLabel,
    personName,
    durationLabel,
} = useAppointments(() => props.appointments);


/**
 * Site Overview and list of appointments
 */
const pageTitle = computed(() =>
    t(`appointment.${props.context.type}.title`),
);

const pageEyebrow = computed(() =>
    t(`appointment.${props.context.type}.eyebrow`),
);

const pageDescription = computed(() =>
    t(`appointment.${props.context.type}.description`),
);

const filteredAppointments = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();

    let source = props.appointments;

    if (selectedPeriod.value === 'upcoming') {
        source = upcomingAppointments.value;
    } else if (selectedPeriod.value === 'past') {
        source = pastAppointments.value;
    }

    return [...source]
        .filter((appointment) => {
            if (!query) {
                return true;
            }

            const matchesTitle =
                appointment.title.toLocaleLowerCase().includes(query);

            const matchesDescription =
                (appointment.description ?? '')
                    .toLocaleLowerCase()
                    .includes(query);

            const matchesLocation =
                (appointment.location ?? '')
                    .toLocaleLowerCase()
                    .includes(query);

            const matchesCalendar =
                appointment.calendars.some((calendar) =>
                    calendar.name.toLocaleLowerCase().includes(query),
                );

            const matchesHorses =
                appointment.horseParticipants.some((horse) =>
                    (horse.name ?? '').toLocaleLowerCase().includes(query),
                );

            const matchesPeople =
                appointment.personParticipants.some((person) =>
                    personName(person).toLocaleLowerCase().includes(query),
                );

            const matchesAuthor =
                personName(appointment.author)
                    .toLocaleLowerCase()
                    .includes(query);

            return (
                matchesTitle ||
                matchesDescription ||
                matchesLocation ||
                matchesCalendar ||
                matchesHorses ||
                matchesPeople ||
                matchesAuthor
            );
        })
        .sort((a, b) => {
            const startA = a.startAt
                ? new Date(a.startAt).getTime()
                : 0;

            const startB = b.startAt
                ? new Date(b.startAt).getTime()
                : 0;

            return startA - startB;
        });
});

const emptyTitle = computed(() =>
    t(`appointment.${props.context.type}.empty.title`),
);

const emptyDescription = computed(() =>
    t(`appointment.${props.context.type}.empty.description`),
);

const hasActiveFilters = computed(() =>
    search.value.trim() !== '' || selectedPeriod.value !== 'all',
);

/*
const writableCalendarCount = computed(() =>
    props.calendars.filter((calendar) => calendar.canWrite).length,
);

const manageableCalendarCount = computed(() =>
    props.calendars.filter((calendar) => calendar.canManage).length,
);
*/

function resetFilters(): void {
    search.value = '';
    selectedPeriod.value = 'all';
}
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
                        prepend-icon="mdi-calendar-month"
                    >
                        {{
                            t('appointment.statistics.total', {
                                count: appointmentCount,
                            })
                        }}
                    </v-chip>
                </div>
            </header>

            <AppointmentCalendar
                :context="context"
                :calendars="calendars"
                :appointments="appointments"
            />

            <AppointmentCalendarManagement
                :context="context" 
                :calendars="calendars"
            />

            <!-- Existing overview -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('appointment.overview.title') }}</h2>
                        <p>{{ t('appointment.overview.description') }}</p>
                    </div>
                </div>

                <v-row>
                    <v-col cols="12" sm="4">
                        <v-card
                            variant="tonal"
                            color="primary"
                            class="h-100"
                        >
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="primary" variant="tonal">
                                    <v-icon icon="mdi-calendar-check" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ upcomingAppointments.length }}
                                    </div>

                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('appointment.statistics.upcoming') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="4">
                        <v-card
                            variant="tonal"
                            color="info"
                            class="h-100"
                        >
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="info" variant="tonal">
                                    <v-icon icon="mdi-calendar-clock" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ pastAppointments.length }}
                                    </div>

                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('appointment.statistics.past') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>

                    <v-col cols="12" sm="4">
                        <v-card
                            variant="tonal"
                            color="secondary"
                            class="h-100"
                        >
                            <v-card-text class="d-flex align-center ga-3">
                                <v-avatar color="secondary" variant="tonal">
                                    <v-icon icon="mdi-calendar-multiple" />
                                </v-avatar>

                                <div>
                                    <div class="text-h5 font-weight-bold">
                                        {{ calendars.length }}
                                    </div>

                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('appointment.statistics.calendars') }}
                                    </div>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>
                </v-row>

                <v-row v-if="calendars.length">
                    <v-col cols="12">
                        <v-card variant="outlined">
                            <v-card-text>
                                <div class="d-flex flex-wrap align-center ga-3">
                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('appointment.calendars.title') }}
                                    </div>

                                    <v-spacer />

                                    <v-chip
                                        size="small"
                                        color="success"
                                        variant="tonal"
                                    >
                                        {{
                                            t('appointment.calendars.writable', {
                                                count: writableCalendarCount,
                                            })
                                        }}
                                    </v-chip>

                                    <v-chip
                                        size="small"
                                        color="info"
                                        variant="tonal"
                                    >
                                        {{
                                            t('appointment.calendars.manageable', {
                                                count: manageableCalendarCount,
                                            })
                                        }}
                                    </v-chip>
                                </div>

                                <v-divider class="my-3" />

                                <div class="d-flex flex-wrap ga-2">
                                    <v-chip
                                        v-for="calendar in calendars"
                                        :key="calendar.id"
                                        variant="tonal"
                                        :color="
                                            calendar.canManage
                                                ? 'success'
                                                : calendar.canWrite
                                                    ? 'info'
                                                    : 'default'
                                        "
                                        prepend-icon="mdi-calendar-text"
                                    >
                                        {{ calendar.name }}
                                    </v-chip>
                                </div>
                            </v-card-text>
                        </v-card>
                    </v-col>
                </v-row>
            </section>

            <!-- Existing appointment list -->
            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('appointment.list.title') }}</h2>
                        <p>{{ t('appointment.list.description') }}</p>
                    </div>

                    <v-chip color="primary" variant="tonal">
                        {{ filteredAppointments.length }}
                    </v-chip>
                </div>

                <v-card variant="outlined">
                    <v-card-text>
                        <v-row align="center">
                            <v-col cols="12" md="7">
                                <v-text-field
                                    v-model="search"
                                    :placeholder="t('appointment.list.search')"
                                    prepend-inner-icon="mdi-magnify"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                    clearable
                                />
                            </v-col>

                            <v-col cols="12" md="5">
                                <v-select
                                    v-model="selectedPeriod"
                                    :items="[
                                        {
                                            title: t('appointment.filters.all'),
                                            value: 'all',
                                        },
                                        {
                                            title: t('appointment.filters.upcoming'),
                                            value: 'upcoming',
                                        },
                                        {
                                            title: t('appointment.filters.past'),
                                            value: 'past',
                                        },
                                    ]"
                                    :label="t('appointment.filters.period')"
                                    variant="outlined"
                                    density="comfortable"
                                    hide-details
                                />
                            </v-col>
                        </v-row>
                    </v-card-text>

                    <v-divider />

                    <v-list
                        v-if="filteredAppointments.length"
                        bg-color="transparent"
                        lines="three"
                        class="pa-0"
                    >
                        <template
                            v-for="(appointment, index) in filteredAppointments"
                            :key="appointment.id"
                        >
                            <v-list-item>
                                <template #prepend>
                                    <v-avatar
                                        color="primary"
                                        variant="tonal"
                                        size="48"
                                    >
                                        <v-icon
                                            icon="mdi-calendar-month"
                                            size="24"
                                        />
                                    </v-avatar>
                                </template>

                                <v-list-item-title class="font-weight-medium">
                                    {{ appointment.title }}
                                </v-list-item-title>

                                <v-list-item-subtitle class="mt-1">
                                    <div class="d-flex flex-wrap ga-2">
                                        <span>
                                            {{ formatDateTime(appointment.startAt) }}
                                        </span>

                                        <span>–</span>

                                        <span>
                                            {{ formatDateTime(appointment.endAt) }}
                                        </span>

                                        <span>
                                            ({{ durationLabel(appointment) }})
                                        </span>
                                    </div>
                                </v-list-item-subtitle>

                                <template #append>
                                    <v-chip
                                        size="small"
                                        variant="tonal"
                                        :color="
                                            appointment.visibility === 'public'
                                                ? 'success'
                                                : appointment.visibility === 'protected'
                                                    ? 'warning'
                                                    : 'secondary'
                                        "
                                    >
                                        {{ visibilityLabel(appointment.visibility) }}
                                    </v-chip>
                                </template>

                                <div
                                    v-if="appointment.description"
                                    class="text-body-2 mt-3"
                                >
                                    {{ appointment.description }}
                                </div>

                                <div class="d-flex flex-wrap ga-4 mt-3">
                                    <div
                                        v-if="appointment.location"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon
                                            icon="mdi-map-marker-outline"
                                            size="small"
                                        />

                                        {{ appointment.location }}
                                    </div>

                                    <div
                                        v-if="appointment.sourceCalendar"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon
                                            icon="mdi-calendar-text-outline"
                                            size="small"
                                        />

                                        {{ appointment.sourceCalendar.name }}
                                    </div>

                                    <div
                                        v-if="appointment.author"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon
                                            icon="mdi-account-outline"
                                            size="small"
                                        />

                                        {{ personName(appointment.author) }}
                                    </div>
                                </div>

                                <div
                                    v-if="
                                        appointment.horseParticipants.length ||
                                        appointment.personParticipants.length
                                    "
                                    class="d-flex flex-wrap ga-4 mt-3"
                                >
                                    <div
                                        v-for="horse in appointment.horseParticipants"
                                        :key="`horse-${horse.id}`"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon
                                            icon="mdi-horse-variant"
                                            size="small"
                                        />

                                        {{ horse.name }}
                                    </div>

                                    <div
                                        v-for="person in appointment.personParticipants"
                                        :key="`person-${person.id}`"
                                        class="d-flex align-center ga-1 text-body-2 text-medium-emphasis"
                                    >
                                        <v-icon
                                            icon="mdi-account-outline"
                                            size="small"
                                        />

                                        {{ personName(person) }}
                                    </div>
                                </div>

                                <div
                                    v-if="
                                        appointment.permissions.canWrite ||
                                        appointment.permissions.canComment
                                    "
                                    class="d-flex flex-wrap ga-2 mt-3"
                                >
                                    <v-chip
                                        v-if="appointment.permissions.canWrite"
                                        size="x-small"
                                        color="success"
                                        variant="tonal"
                                    >
                                        {{ t('appointment.permissions.write') }}
                                    </v-chip>

                                    <v-chip
                                        v-if="appointment.permissions.canComment"
                                        size="x-small"
                                        color="info"
                                        variant="tonal"
                                    >
                                        {{ t('appointment.permissions.comment') }}
                                    </v-chip>
                                </div>
                            </v-list-item>

                            <v-divider
                                v-if="index < filteredAppointments.length - 1"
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
                            <v-icon
                                icon="mdi-calendar-blank"
                                size="32"
                            />
                        </v-avatar>

                        <h3 class="text-h6 mb-2">
                            {{
                                hasActiveFilters
                                    ? t('appointment.list.noResults.title')
                                    : emptyTitle
                            }}
                        </h3>

                        <p class="text-body-2 text-medium-emphasis mb-0">
                            {{
                                hasActiveFilters
                                    ? t('appointment.list.noResults.description')
                                    : emptyDescription
                            }}
                        </p>

                        <v-btn
                            v-if="hasActiveFilters"
                            class="mt-4"
                            variant="text"
                            color="primary"
                            @click="resetFilters"
                        >
                            {{ t('appointment.list.resetFilters') }}
                        </v-btn>
                    </v-card-text>
                </v-card>
            </section>
        </div>
    </AppLayout>
</template>
