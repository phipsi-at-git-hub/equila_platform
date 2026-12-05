<script setup lang="ts">
import { computed, ref } from 'vue';
import AppLayout from '@Core/Layouts/AppLayout.vue';

type Appointment = {
    id: number;
    date: string;
    time: string;
    title: string;
    horse: string;
    location: string;
    type: string;
    color: string;
};

const today = '2026-12-05';
const selectedDate = ref(today);
const monthLabel = 'Dezember 2026';

const appointments: Appointment[] = [
    { id: 1, date: '2026-12-05', time: '10:00', title: 'Dressurunterricht', horse: 'Fibonacci', location: 'Reithalle', type: 'Unterricht', color: 'primary' },
    { id: 2, date: '2026-12-08', time: '16:30', title: 'Springtraining', horse: 'Fibonacci', location: 'Springplatz', type: 'Training', color: 'success' },
    { id: 3, date: '2026-12-12', time: '09:00', title: 'Hufschmied', horse: 'Fibonacci', location: 'Stallgasse', type: 'Gesundheit', color: 'warning' },
    { id: 4, date: '2026-12-17', time: '18:00', title: 'Dressurunterricht', horse: 'Fibonacci', location: 'Reithalle', type: 'Unterricht', color: 'primary' },
    { id: 5, date: '2026-12-21', time: '11:00', title: 'Ausritt', horse: 'Luna', location: 'Hof', type: 'Freizeit', color: 'info' },
];

const calendarDays = [
    { date: '2026-11-30', day: 30, outside: true },
    ...Array.from({ length: 31 }, (_, index) => ({ date: `2026-12-${String(index + 1).padStart(2, '0')}`, day: index + 1, outside: false })),
    ...Array.from({ length: 3 }, (_, index) => ({ date: `2027-01-${String(index + 1).padStart(2, '0')}`, day: index + 1, outside: true })),
];

const selectedAppointments = computed(() =>
    appointments.filter(appointment => appointment.date === selectedDate.value),
);
const upcomingAppointments = computed(() =>
    appointments.filter(appointment => appointment.date >= today).slice(0, 4),
);
const hasAppointment = (date: string) =>
    appointments.some(appointment => appointment.date === date);
</script>

<template>
    <AppLayout title="Termine">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">PERSONAL</div>
                    <h1>Termine</h1>
                    <h2>Deine persönliche Terminübersicht</h2>
                    <p>Behalte Reitstunden, Trainings und weitere wichtige Termine im Blick.</p>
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

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Kalender</h2>
                        <p>Deine Termine im Überblick.</p>
                    </div>
                    <v-icon icon="mdi-calendar-month-outline" size="24" />
                </div>

                <div class="appointments-layout">
                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>{{ monthLabel }}</h2>
                                <p>Dezember 2026</p>
                            </div>
                            <v-icon icon="mdi-calendar-month-outline" size="24" />
                        </div>

                        <div class="calendar-grid pa-4">
                            <div v-for="weekday in ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So']" :key="weekday" class="calendar-weekday">
                                {{ weekday }}
                            </div>
                            <button
                                v-for="day in calendarDays"
                                :key="day.date"
                                type="button"
                                class="calendar-day"
                                :class="{
                                    'calendar-day--outside': day.outside,
                                    'calendar-day--selected': selectedDate === day.date,
                                    'calendar-day--today': today === day.date,
                                }"
                                @click="selectedDate = day.date"
                            >
                                <span>{{ day.day }}</span>
                                <span v-if="hasAppointment(day.date)" class="calendar-day__dot" />
                            </button>
                        </div>
                        <div class="calendar-legend px-4 pb-4">
                            <span><i class="calendar-day__dot" /> Termin vorhanden</span>
                            <span><i class="calendar-day__sample-today" /> Heute</span>
                        </div>
                    </div>

                    <div class="sm-panel">
                        <div class="sm-panel__heading">
                            <div>
                                <h2>Ausgewählter Tag</h2>
                                <p>{{ selectedDate }}</p>
                            </div>
                            <v-icon icon="mdi-calendar-check-outline" size="24" />
                        </div>
                        <v-list v-if="selectedAppointments.length" bg-color="transparent">
                            <v-list-item v-for="appointment in selectedAppointments" :key="appointment.id">
                                <template #prepend>
                                    <v-avatar :color="appointment.color" variant="tonal" size="40">
                                        <v-icon icon="mdi-calendar-clock-outline" />
                                    </v-avatar>
                                </template>
                                <v-list-item-title>{{ appointment.title }}</v-list-item-title>
                                <v-list-item-subtitle>{{ appointment.time }} Uhr · {{ appointment.horse }} · {{ appointment.location }}</v-list-item-subtitle>
                                <template #append>
                                    <v-chip size="small" :color="appointment.color" variant="tonal">{{ appointment.type }}</v-chip>
                                </template>
                            </v-list-item>
                        </v-list>
                        <div v-else class="pa-4 text-medium-emphasis">
                            Für diesen Tag sind keine Termine eingetragen.
                        </div>
                    </div>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>Demnächst</h2>
                        <p>Deine nächsten anstehenden Termine.</p>
                    </div>
                </div>
                <div class="sm-panel">
                    <v-list bg-color="transparent">
                        <v-list-item v-for="appointment in upcomingAppointments" :key="appointment.id" :title="appointment.title" :subtitle="`${appointment.date} · ${appointment.time} Uhr · ${appointment.horse} · ${appointment.location}`" prepend-icon="mdi-calendar-arrow-right">
                            <template #append>
                                <v-chip size="small" :color="appointment.color" variant="tonal">{{ appointment.type }}</v-chip>
                            </template>
                        </v-list-item>
                    </v-list>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.appointments-layout { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(280px, 1fr); gap: 1rem; align-items: stretch; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .35rem; }
.calendar-weekday { text-align: center; color: rgba(var(--v-theme-on-surface), .6); font-size: .8rem; font-weight: 600; padding: .4rem 0; }
.calendar-day { min-height: 48px; border-radius: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; background: rgba(var(--v-theme-on-surface), .035); }
.calendar-day--outside { opacity: .35; }
.calendar-day--selected { background: rgba(var(--v-theme-primary), .16); outline: 1px solid rgb(var(--v-theme-primary)); }
.calendar-day--today { font-weight: 700; }
.calendar-day__dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: rgb(var(--v-theme-primary)); }
.calendar-legend { display: flex; gap: 1rem; flex-wrap: wrap; color: rgba(var(--v-theme-on-surface), .65); font-size: .8rem; }
.calendar-legend span { display: inline-flex; align-items: center; gap: .4rem; }
.calendar-day__sample-today { width: 8px; height: 8px; border-radius: 50%; border: 1px solid rgb(var(--v-theme-primary)); }
@media (max-width: 900px) { .appointments-layout { grid-template-columns: 1fr; } }
</style>
