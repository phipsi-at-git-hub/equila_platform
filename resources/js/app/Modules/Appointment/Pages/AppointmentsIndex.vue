<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@Core/Layouts/AppLayout.vue';
import AppointmentCalendarSidebar from '../Components/AppointmentCalendarSidebar.vue';
import AppointmentCalendar from '../Components/AppointmentCalendar.vue';
import { useAppointments } from '../Composables/useAppointments';
import { useAppointmentForm } from '../Composables/useAppointmentForm';
import { useCalendarFilters } from '../Composables/useCalendarFilters';
import { useCalendarManagement } from '../Composables/useCalendarManagement';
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

const {
    calendarDialogOpen,
    calendarName,
    calendarColor,
    editingCalendarId,
    openAddCalendarDialog,
    openEditCalendarDialog,
    saveCalendar,
    removeCalendar,
} = useCalendarManagement(calendars, calendarFor, appointments);

const {
    appointmentDialogOpen,
    editingAppointmentId,
    appointmentTitle,
    appointmentDate,
    appointmentTime,
    appointmentEndTime,
    appointmentCalendarId,
    appointmentLocation,
    appointmentDescription,
    detailDialogOpen,
    selectedAppointment,
    openAppointmentDetails,
    openEditAppointmentDialog,
    updateAppointmentStartTime,
    updateAppointmentEndTime,
    openNativePicker,
    openAppointmentDialog,
    saveAppointment,
    deleteAppointment,
    timeToMinutes,
} = useAppointmentForm({
    appointments,
    calendars,
    selectedDate,
    displayedDate,
    calendarView,
    calendarFor,
});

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

            <v-dialog v-model="appointmentDialogOpen" max-width="520">
                <v-card>
                    <v-card-title>
                        {{ editingAppointmentId !== null
                            ? t('appointment.dialog.editTitle')
                            : t('appointment.dialog.createTitle')
                        }}
                    </v-card-title>

                    <v-card-text>
                        <v-text-field
                            v-model="appointmentTitle"
                            :label="t('appointment.dialog.title')"
                            variant="outlined"
                            autofocus
                        />

                        <v-text-field
                            v-model="appointmentDate"
                            :label="t('appointment.dialog.date')"
                            type="date"
                            variant="outlined"
                            class="appointment-picker-field"
                        >
                            <template #append-inner>
                                <v-icon
                                    icon="mdi-calendar-month-outline"
                                    class="appointment-picker-trigger"
                                    @click="openNativePicker($event)"
                                />
                            </template>
                        </v-text-field>

                        <div class="dialog-time-fields">
                            <v-text-field
                                :model-value="appointmentTime"
                                :label="t('appointment.dialog.start')"
                                type="time"
                                variant="outlined"
                                class="appointment-picker-field"
                                @update:model-value="updateAppointmentStartTime"
                            >
                                <template #append-inner>
                                    <v-icon
                                        icon="mdi-clock-time-four-outline"
                                        class="appointment-picker-trigger"
                                        @click="openNativePicker($event)"
                                    />
                                </template>
                            </v-text-field>

                            <v-text-field
                                :model-value="appointmentEndTime"
                                :label="t('appointment.dialog.end')"
                                type="time"
                                variant="outlined"
                                class="appointment-picker-field"
                                @update:model-value="updateAppointmentEndTime"
                            >
                                <template #append-inner>
                                    <v-icon
                                        icon="mdi-clock-time-four-outline"
                                        class="appointment-picker-trigger"
                                        @click="openNativePicker($event)"
                                    />
                                </template>
                            </v-text-field>
                        </div>

                        <v-select
                            v-model="appointmentCalendarId"
                            :items="calendars"
                            item-title="name"
                            item-value="id"
                            :label="t('appointment.dialog.calendar')"
                            variant="outlined"
                        />

                        <v-text-field
                            v-model="appointmentLocation"
                            :label="t('appointment.dialog.location')"
                            variant="outlined"
                        />

                        <v-textarea
                            v-model="appointmentDescription"
                            :label="t('appointment.dialog.description')"
                            variant="outlined"
                            rows="3"
                        />
                    </v-card-text>

                    <v-card-actions>
                        <v-spacer />
                        <v-btn
                            variant="text"
                            @click="appointmentDialogOpen = false"
                         >
                            {{ t('appointment.dialog.cancel') }}
                        </v-btn>
                        <v-btn
                            color="primary"
                            :disabled="
                                !appointmentTitle.trim()
                                || !appointmentCalendarId
                                || !appointmentDate
                                || timeToMinutes(appointmentEndTime) <= timeToMinutes(appointmentTime)
                            "
                            @click="saveAppointment"
                        >
                            {{ editingAppointmentId !== null
                                ? t('appointment.dialog.saveChanges')
                                : t('appointment.dialog.save')
                            }}
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>

            <v-dialog v-model="detailDialogOpen" max-width="520">
                <v-card v-if="selectedAppointment">
                    <v-card-title class="detail-dialog__title">
                        {{ selectedAppointment.title }}
                    </v-card-title>

                    <v-card-text>
                        <div class="detail-row">
                            <v-icon>mdi-calendar-outline</v-icon>
                            <span>
                                {{ formatDate(
                                    parseDate(selectedAppointment.date),
                                    {
                                        weekday: 'long',
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    },
                                ) }}
                            </span>
                        </div>

                        <div class="detail-row">
                            <v-icon>mdi-clock-outline</v-icon>
                            <span>
                                {{ selectedAppointment.time }} – {{ selectedAppointment.endTime }}
                            </span>
                        </div>

                        <div class="detail-row">
                            <v-icon>mdi-calendar-blank</v-icon>
                            <span>
                                {{ calendarFor(selectedAppointment.calendarId)?.name }}
                            </span>
                        </div>

                        <div
                            v-if="selectedAppointment.location"
                            class="detail-row"
                        >
                            <v-icon>mdi-map-marker-outline</v-icon>
                            <span>{{ selectedAppointment.location }}</span>
                        </div>

                        <div class="detail-row">
                            <v-icon>mdi-account-group-outline</v-icon>
                            <span>{{ selectedAppointment.participants.join(', ') }}</span>
                        </div>

                        <div class="detail-permissions">
                            <v-chip
                                :color="selectedAppointment.visibility === 'public'
                                    ? 'success'
                                    : selectedAppointment.visibility === 'protected'
                                        ? 'info'
                                        : 'warning'"
                                size="small"
                                variant="tonal"
                            >
                                {{ t(`appointment.visibility.${selectedAppointment.visibility}`) }}
                            </v-chip>

                            <v-chip
                                :color="selectedAppointment.canEdit ? 'primary' : 'warning'"
                                size="small"
                                variant="tonal"
                            >
                                {{ t(selectedAppointment.canEdit
                                    ? 'appointment.permissions.write'
                                    : 'appointment.permissions.writeDenied'
                                ) }}
                            </v-chip>

                            <v-chip
                                :color="selectedAppointment.canComment ? 'info' : 'warning'"
                                size="small"
                                variant="tonal"
                            >
                                {{ t(selectedAppointment.canComment
                                    ? 'appointment.permissions.comment'
                                    : 'appointment.permissions.commentDenied'
                                ) }}
                            </v-chip>
                        </div>

                        <div
                            v-if="selectedAppointment.description"
                            class="detail-description"
                        >
                            <h4>{{ t('appointment.dialog.description') }}</h4>
                            <p>{{ selectedAppointment.description }}</p>
                        </div>
                    </v-card-text>

                    <v-card-actions>
                        <v-btn
                            color="primary"
                            variant="text"
                            prepend-icon="mdi-pencil-outline"
                            @click="openEditAppointmentDialog(selectedAppointment)"
                         >
                            {{ t('appointment.actions.edit') }}
                        </v-btn>

                        <v-btn
                            color="error"
                            variant="text"
                            prepend-icon="mdi-delete-outline"
                            @click="deleteAppointment(selectedAppointment.id)"
                         >
                            {{ t('appointment.actions.delete') }}
                        </v-btn>

                        <v-spacer />

                        <v-btn
                            color="primary"
                            variant="text"
                            @click="detailDialogOpen = false"
                         >
                            {{ t('appointment.dialog.close') }}
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>

            <v-dialog v-model="calendarDialogOpen" max-width="420">
                <v-card>
                    <v-card-title>
                        {{ editingCalendarId
                            ? t('appointment.dialog.calendarEditTitle')
                            : t('appointment.dialog.calendarCreateTitle')
                        }}
                    </v-card-title>

                    <v-card-text>
                        <v-text-field
                            v-model="calendarName"
                             :label="t('appointment.dialog.calendarName')"
                            variant="outlined"
                            autofocus
                            @keydown.enter="saveCalendar"
                        />

                        <div class="color-picker">
                            <span>{{ t('appointment.dialog.calendarColor') }}</span>

                            <div class="color-picker__options">
                                <button
                                    v-for="color in [
                                        '#5276B8',
                                        '#4C957A',
                                        '#C58B45',
                                        '#8873B7',
                                        '#B56C79',
                                        '#568F9E',
                                    ]"
                                    :key="color"
                                    type="button"
                                    class="color-picker__option"
                                    :class="{
                                        'color-picker__option--selected':
                                            calendarColor === color,
                                    }"
                                    :style="{ backgroundColor: color }"
                                    :aria-label="t('appointment.dialog.chooseColor', { color })"
                                    @click="calendarColor = color"
                                />
                            </div>
                        </div>

                        <v-btn
                            v-if="editingCalendarId"
                            class="mt-5"
                            color="error"
                            variant="text"
                            prepend-icon="mdi-delete-outline"
                            @click="removeCalendar"
                         >
                            {{ t('appointment.dialog.removeCalendar') }}
                        </v-btn>
                    </v-card-text>

                    <v-card-actions>
                        <v-spacer />
                        <v-btn
                            variant="text"
                            @click="calendarDialogOpen = false"
                         >
                            {{ t('appointment.dialog.cancel') }}
                        </v-btn>
                        <v-btn
                            color="primary"
                            :disabled="!calendarName.trim()"
                            @click="saveCalendar"
                        >
                            {{ t('appointment.dialog.save') }}
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>
        </div>
    </AppLayout>
</template>
