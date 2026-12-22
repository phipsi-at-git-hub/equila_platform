<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@Core/Layouts/AppLayout.vue';
import AppointmentCalendarSidebar from '../Components/AppointmentCalendarSidebar.vue';
import AppointmentCalendar from '../Components/AppointmentCalendar.vue';
import AppointmentForm from '../Components/AppointmentForm.vue';
import CalendarForm from '../Components/CalendarForm.vue';
import { useAppointments } from '../Composables/useAppointments';
import { useAppointmentForm } from '../Composables/useAppointmentForm';
import { useCalendarFilters } from '../Composables/useCalendarFilters';
import { useCalendarForm } from '../Composables/useCalendarForm';
import { useCalendarNavigation } from '../Composables/useCalendarNavigation';
import { useCalendarView } from '../Composables/useCalendarView';
import {
    dateKey,
    formatDate as formatDateBase,
    parseDate,
} from '../Composables/appointmentDate';
import type {
    CalendarDay,
    ControllerAppointment,
    ControllerCalendar,
    AppointmentContext,
} from '../Types/appointment';

const { t } = useI18n();

const props = defineProps<{
    context: AppointmentContext;
    calendars: ControllerCalendar[];
    appointments: ControllerAppointment[];
}>();

const today = new Date();
const todayKey = dateKey(today);

function formatDate(
    date: Date,
    options: Intl.DateTimeFormatOptions,
): string {
    return formatDateBase(date, options);
}

const { calendars, appointments } = useAppointments(
    props.calendars,
    props.appointments,
    todayKey,
);

const {
    visibleAppointments,
    calendarFor,
    toggleCalendar,
    selectAllCalendars,
    deselectAllCalendars,
} = useCalendarFilters(calendars, appointments);

const {
    selectedDate,
    displayedDate,
    calendarView,
    sidebarPosition,
    selectDate,
    shiftPeriod,
    previousYear,
    nextYear,
    goToToday,
    changeView,
} = useCalendarNavigation(today, todayKey);

const {
    hourHeight,
    selectedDateLabel,
    selectedDayAppointments,
    weekdayLabels,
    viewDays,
    periodLabel,
    listAppointmentGroups,
    appointmentsForDay,
    appointmentTimelineStyle,
} = useCalendarView({
    calendarView,
    displayedDate,
    selectedDate,
    visibleAppointments,
    todayKey,
    weekLabel: number => t('appointment.period.week', { number }),
    formatDate,
    calendarFor,
});

const calendarForm = useCalendarForm(calendars, calendarFor, appointments);
const { openAddCalendarDialog, openEditCalendarDialog } = calendarForm;

const appointmentForm = useAppointmentForm({
    appointments,
    calendars,
    selectedDate,
    displayedDate,
    calendarView,
    calendarFor,
});
const { openAppointmentDetails, openAppointmentDialog } = appointmentForm;

function handleDayClick(day: CalendarDay): void {
    if (day.key === selectedDate.value) {
        openAppointmentDialog();
        return;
    }

    selectDate(day);
}
</script>

<template>
    <Head :title="t('appointment.page.title')" />

    <AppLayout>
        <div class="appointment-demo sm-page">
            <header class="page-header">
                <div>
                    <div class="page-eyebrow">{{ t('appointment.page.eyebrow') }}</div>
                    <h1>{{ t('appointment.calendar.title') }}</h1>
                    <p>{{ t('appointment.page.description') }}</p>
                </div>

                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="openAppointmentDialog"
                >
                    {{ t('appointment.page.new') }}
                </v-btn>
            </header>

            <div class="calendar-toolbar">
                <h2>{{ t('appointment.page.overview') }}</h2>

                <div class="sidebar-position">
                    <span>{{ t('appointment.page.sidebarPosition') }}</span>

                    <v-btn-toggle
                        v-model="sidebarPosition"
                        mandatory
                        density="comfortable"
                        variant="outlined"
                    >
                        <v-btn value="left" icon="mdi-dock-left" />
                        <v-btn value="right" icon="mdi-dock-right" />
                    </v-btn-toggle>
                </div>
            </div>

            <div
                class="appointments-layout"
                :class="`appointments-layout--${sidebarPosition}`"
            >
                <AppointmentCalendar
                    :calendar-view="calendarView"
                    :period-label="periodLabel"
                    :weekday-labels="weekdayLabels"
                    :view-days="viewDays"
                    :list-appointment-groups="listAppointmentGroups"
                    :displayed-date="displayedDate"
                    :hour-height="hourHeight"
                    :appointments-for-day="appointmentsForDay"
                    :appointment-timeline-style="appointmentTimelineStyle"
                    :calendar-for="calendarFor"
                    :format-date="formatDate"
                    :handle-day-click="handleDayClick"
                    :open-appointment-details="openAppointmentDetails"
                    :go-to-today="goToToday"
                    :previous-year="previousYear"
                    :next-year="nextYear"
                    :shift-period="shiftPeriod"
                    @change-view="changeView"
                />

                <AppointmentCalendarSidebar
                    :selected-date-label="selectedDateLabel"
                    :selected-day-appointments="selectedDayAppointments"
                    :calendars="calendars"
                    :calendar-for="calendarFor"
                    :open-appointment-dialog="openAppointmentDialog"
                    :open-appointment-details="openAppointmentDetails"
                    :open-add-calendar-dialog="openAddCalendarDialog"
                    :open-edit-calendar-dialog="openEditCalendarDialog"
                    :select-all-calendars="selectAllCalendars"
                    :deselect-all-calendars="deselectAllCalendars"
                    :toggle-calendar="toggleCalendar"
                />
            </div>

            <AppointmentForm
                :form="appointmentForm"
                :calendars="calendars"
                :calendar-for="calendarFor"
                :format-date="formatDate"
                :parse-date="parseDate"
            />

            <CalendarForm :form="calendarForm" />
        </div>
    </AppLayout>
</template>
