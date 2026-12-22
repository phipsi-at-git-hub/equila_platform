import { ref, type Ref } from 'vue';
import type { Appointment, Calendar, CalendarView } from '../Types/appointment';
import {
    addMinutesToTime,
    appointmentDuration,
    parseDate,
    timeToMinutes,
} from './appointmentDate';

interface AppointmentFormOptions {
    appointments: Ref<Appointment[]>;
    calendars: Ref<Calendar[]>;
    selectedDate: Ref<string>;
    displayedDate: Ref<Date>;
    calendarView: Ref<CalendarView>;
    calendarFor: (id: string) => Calendar | undefined;
}

export function useAppointmentForm(options: AppointmentFormOptions) {
    const {
        appointments,
        calendars,
        selectedDate,
        displayedDate,
        calendarView,
        calendarFor,
    } = options;

    const appointmentDialogOpen = ref(false);
    const editingAppointmentId = ref<string | null>(null);
    const appointmentDurationMinutes = ref(60);
    const appointmentTitle = ref('');
    const appointmentDate = ref(selectedDate.value);
    const appointmentTime = ref('09:00');
    const appointmentEndTime = ref('10:00');
    const appointmentCalendarId = ref('');
    const appointmentLocation = ref('');
    const appointmentDescription = ref('');
    const detailDialogOpen = ref(false);
    const selectedAppointment = ref<Appointment | null>(null);

    function openAppointmentDetails(appointment: Appointment): void {
        selectedAppointment.value = appointment;
        detailDialogOpen.value = true;
    }

    function openEditAppointmentDialog(appointment: Appointment): void {
        editingAppointmentId.value = appointment.id;
        appointmentTitle.value = appointment.title;
        appointmentDate.value = appointment.date;
        appointmentTime.value = appointment.time;
        appointmentEndTime.value = appointment.endTime;
        appointmentDurationMinutes.value = appointmentDuration(
            appointment.time,
            appointment.endTime,
        );
        appointmentCalendarId.value = appointment.calendarId;
        appointmentLocation.value = appointment.location;
        appointmentDescription.value = appointment.description ?? '';

        detailDialogOpen.value = false;
        appointmentDialogOpen.value = true;
    }

    function updateAppointmentStartTime(value: string | null): void {
        if (!value) return;

        appointmentTime.value = value;
        appointmentEndTime.value = addMinutesToTime(
            value,
            appointmentDurationMinutes.value,
        );
    }

    function updateAppointmentEndTime(value: string | null): void {
        if (!value) return;

        appointmentEndTime.value = value;
        const duration = timeToMinutes(value) - timeToMinutes(appointmentTime.value);

        if (duration > 0) {
            appointmentDurationMinutes.value = duration;
        }
    }

    function openNativePicker(event: MouseEvent): void {
        const icon = event.currentTarget as HTMLElement | null;
        const input = icon?.closest('.v-input')?.querySelector('input');

        if (!(input instanceof HTMLInputElement)) return;

        if (typeof input.showPicker === 'function') {
            input.showPicker();
            return;
        }

        input.focus();
        input.click();
    }

    function openAppointmentDialog(): void {
        editingAppointmentId.value = null;
        appointmentDurationMinutes.value = 60;
        appointmentTitle.value = '';
        appointmentDate.value = selectedDate.value;
        appointmentTime.value = '09:00';
        appointmentEndTime.value = '10:00';
        appointmentCalendarId.value =
            calendars.value.find(calendar => calendar.enabled)?.id
            ?? calendars.value[0]?.id
            ?? '';
        appointmentLocation.value = '';
        appointmentDescription.value = '';
        appointmentDialogOpen.value = true;
    }

    function saveAppointment(): void {
        if (
            !appointmentTitle.value.trim()
            || !appointmentCalendarId.value
            || !appointmentDate.value
            || timeToMinutes(appointmentEndTime.value) <= timeToMinutes(appointmentTime.value)
        ) {
            return;
        }

        const appointmentData = {
            title: appointmentTitle.value.trim(),
            date: appointmentDate.value,
            time: appointmentTime.value,
            endTime: appointmentEndTime.value,
            calendarId: appointmentCalendarId.value,
            location: appointmentLocation.value.trim(),
            description: appointmentDescription.value.trim(),
        };

        if (editingAppointmentId.value !== null) {
            const existingAppointment = appointments.value.find(
                appointment => appointment.id === editingAppointmentId.value,
            );

            if (existingAppointment) {
                Object.assign(existingAppointment, appointmentData);
            }
        } else {
            appointments.value.push({
                id: String(Date.now()),
                ...appointmentData,
                participants: [],
                visibility: 'protected',
                canEdit: true,
                canComment: false,
            });
        }

        const date = parseDate(appointmentDate.value);
        selectedDate.value = appointmentDate.value;
        displayedDate.value = calendarView.value === 'month'
            ? new Date(date.getFullYear(), date.getMonth(), 1)
            : new Date(date);

        const calendar = calendarFor(appointmentCalendarId.value);
        if (calendar) calendar.enabled = true;

        appointmentDialogOpen.value = false;
    }

    function deleteAppointment(id: string): void {
        appointments.value = appointments.value.filter(
            appointment => appointment.id !== id,
        );
        detailDialogOpen.value = false;
        selectedAppointment.value = null;
    }

    return {
        appointmentDialogOpen,
        editingAppointmentId,
        appointmentDurationMinutes,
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
    };
}
