<script setup lang="ts">
import { useI18n } from 'vue-i18n';

import { useCalendarView } from '../Composables/useCalendarView';
import type {
    Appointment,
    AppointmentCalendarAccess,
    AppointmentContext,
} from '../Composables/useAppointments';

const props = defineProps<{
    context: AppointmentContext;
    calendars: AppointmentCalendarAccess[];
    appointments: Appointment[];
}>();

const { t } = useI18n();

const {
    today,
    selectedDate,
    selectedCalendarIds,
    calendarWeekdays,
    displayedMonthLabel,
    calendarDays,
    selectedDayAppointments,
    hasAppointment,
    previousMonth,
    nextMonth,
    selectCalendarDate,
    toggleCalendar,
    selectAllCalendars,
    deselectAllCalendars,
    selectedDateLabel,
    appointmentTime,
    visibilityLabel,
} = useCalendarView(
    () => props.appointments,
    () => props.calendars,
    () => props.context,
);
</script>

<template>
    <section class="sm-dashboard-section">
        <div class="sm-section-heading">
            <div>
                <h2>{{ t('appointment.calendar.title') }}</h2>
                <p>{{ t('appointment.calendar.description') }}</p>
            </div>

            <v-icon icon="mdi-calendar-month-outline" size="24" />
        </div>

        <div class="appointments-layout">
            <v-card variant="outlined">
                <v-card-text>
                    <div class="d-flex align-center justify-space-between mb-4">
                        <div class="text-h6 font-weight-medium">
                            {{ displayedMonthLabel }}
                        </div>

                        <div class="d-flex ga-1">
                            <v-btn
                                icon="mdi-chevron-left"
                                variant="text"
                                size="small"
                                :aria-label="t('appointment.calendar.previousMonth')"
                                @click="previousMonth"
                            />

                            <v-btn
                                icon="mdi-chevron-right"
                                variant="text"
                                size="small"
                                :aria-label="t('appointment.calendar.nextMonth')"
                                @click="nextMonth"
                            />
                        </div>
                    </div>

                    <div class="calendar-grid">
                        <div
                            v-for="weekday in calendarWeekdays"
                            :key="weekday"
                            class="calendar-weekday"
                        >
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
                            @click="selectCalendarDate(day.date)"
                        >
                            <span>{{ day.day }}</span>

                            <span
                                v-if="hasAppointment(day.date)"
                                class="calendar-day__dot"
                            />
                        </button>
                    </div>

                    <div class="calendar-legend mt-4">
                        <span>
                            <i class="calendar-day__dot" />
                            {{ t('appointment.calendar.hasAppointments') }}
                        </span>

                        <span>
                            <i class="calendar-day__sample-today" />
                            {{ t('appointment.calendar.today') }}
                        </span>
                    </div>
                </v-card-text>
            </v-card>

            <v-card variant="outlined">
                <v-card-text class="pb-2">
                    <div class="d-flex align-center justify-space-between">
                        <div>
                            <div class="text-h6 font-weight-medium">
                                {{ t('appointment.calendar.selectedDay') }}
                            </div>

                            <div class="text-body-2 text-medium-emphasis">
                                {{ selectedDateLabel }}
                            </div>
                        </div>

                        <v-avatar color="primary" variant="tonal">
                            <v-icon icon="mdi-calendar-check-outline" />
                        </v-avatar>
                    </div>
                </v-card-text>

                <v-divider />

                <v-list
                    v-if="selectedDayAppointments.length"
                    bg-color="transparent"
                    lines="three"
                >
                    <v-list-item
                        v-for="appointment in selectedDayAppointments"
                        :key="appointment.id"
                    >
                        <template #prepend>
                            <v-avatar color="primary" variant="tonal" size="40">
                                <v-icon icon="mdi-calendar-clock-outline" />
                            </v-avatar>
                        </template>

                        <v-list-item-title class="font-weight-medium">
                            {{ appointment.title }}
                        </v-list-item-title>

                        <v-list-item-subtitle class="mt-1">
                            {{ appointmentTime(appointment) }} Uhr

                            <template v-if="appointment.location">
                                · {{ appointment.location }}
                            </template>
                        </v-list-item-subtitle>

                        <template #append>
                            <v-chip
                                size="x-small"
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
                            v-if="appointment.horseParticipants.length"
                            class="d-flex flex-wrap ga-2 mt-2"
                        >
                            <span
                                v-for="horse in appointment.horseParticipants"
                                :key="`calendar-horse-${horse.id}`"
                                class="text-body-2 text-medium-emphasis"
                            >
                                <v-icon icon="mdi-horse-variant" size="small" />
                                {{ horse.name }}
                            </span>
                        </div>

                        <div
                            v-if="appointment.sourceCalendar"
                            class="text-body-2 text-medium-emphasis mt-2"
                        >
                            <v-icon icon="mdi-calendar-text-outline" size="small" />
                            {{ appointment.sourceCalendar.name }}
                        </div>
                    </v-list-item>
                </v-list>

                <v-card-text
                    v-else
                    class="text-body-2 text-medium-emphasis py-8 text-center"
                >
                    {{ t('appointment.calendar.noAppointments') }}
                </v-card-text>
            </v-card>
        </div>

        <v-card
            v-if="context.type === 'personal' && calendars.length"
            variant="outlined"
            class="mt-4"
        >
            <v-card-text>
                <div class="d-flex flex-wrap align-center ga-2 mb-3">
                    <div class="text-body-2 font-weight-medium">
                        {{ t('appointment.calendar.filters.title') }}
                    </div>

                    <v-spacer />

                    <v-btn
                        size="small"
                        variant="text"
                        color="primary"
                        @click="selectAllCalendars"
                    >
                        {{ t('appointment.calendar.filters.selectAll') }}
                    </v-btn>

                    <v-btn
                        size="small"
                        variant="text"
                        color="secondary"
                        @click="deselectAllCalendars"
                    >
                        {{ t('appointment.calendar.filters.deselectAll') }}
                    </v-btn>
                </div>

                <div class="d-flex flex-wrap ga-2">
                    <v-chip
                        v-for="calendar in calendars"
                        :key="calendar.id"
                        :color="selectedCalendarIds.includes(calendar.id) ? 'primary' : 'default'"
                        :variant="selectedCalendarIds.includes(calendar.id) ? 'tonal' : 'outlined'"
                        prepend-icon="mdi-calendar-text"
                        class="cursor-pointer"
                        @click="toggleCalendar(calendar.id)"
                    >
                        {{ calendar.name }}
                    </v-chip>
                </div>
            </v-card-text>
        </v-card>
    </section>
</template>

<style scoped>
.appointments-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 1fr);
    gap: 1rem;
    align-items: stretch;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 0.35rem;
}

.calendar-weekday {
    text-align: center;
    color: rgba(var(--v-theme-on-surface), 0.6);
    font-size: 0.8rem;
    font-weight: 600;
    padding: 0.4rem 0;
}

.calendar-day {
    min-height: 48px;
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    background: rgba(var(--v-theme-on-surface), 0.035);
    cursor: pointer;
    border: 1px solid transparent;
    color: inherit;
    font: inherit;
}

.calendar-day:hover {
    background: rgba(var(--v-theme-primary), 0.1);
}

.calendar-day--outside {
    opacity: 0.35;
}

.calendar-day--selected {
    background: rgba(var(--v-theme-primary), 0.16);
    border-color: rgb(var(--v-theme-primary));
}

.calendar-day--today {
    font-weight: 700;
}

.calendar-day__dot {
    display: inline-block;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: rgb(var(--v-theme-primary));
}

.calendar-legend {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    color: rgba(var(--v-theme-on-surface), 0.65);
    font-size: 0.8rem;
}

.calendar-legend span {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.calendar-day__sample-today {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    border: 1px solid rgb(var(--v-theme-primary));
}

@media (max-width: 900px) {
    .appointments-layout {
        grid-template-columns: 1fr;
    }
}
</style>
