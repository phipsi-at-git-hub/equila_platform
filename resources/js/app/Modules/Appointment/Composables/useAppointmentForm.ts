import { ref, type Ref } from 'vue';
import { router } from '@inertiajs/vue3';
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

        const duration = timeToMinutes(value)
            - timeToMinutes(appointmentTime.value);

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

    function createDateTime(date: string, time: string): string | null {
        const value = new Date(`${date}T${time}:00`);

        if (Number.isNaN(value.getTime())) {
            return null;
        }

        return value.toISOString();
    }

    function closeAppointmentDialogs(): void {
        appointmentDialogOpen.value = false;
        detailDialogOpen.value = false;
        selectedAppointment.value = null;
    }

    function updateCalendarAndDate(): void {
        const date = parseDate(appointmentDate.value);

        selectedDate.value = appointmentDate.value;
        displayedDate.value = calendarView.value === 'month'
            ? new Date(date.getFullYear(), date.getMonth(), 1)
            : new Date(date);

        const calendar = calendarFor(appointmentCalendarId.value);

        if (calendar) {
            calendar.enabled = true;
        }
    }

    function getCsrfToken(): string {
        const cookie = document.cookie
            .split('; ')
            .find(value => value.startsWith('XSRF-TOKEN='));

        return cookie
            ? decodeURIComponent(cookie.substring('XSRF-TOKEN='.length))
            : '';
    }

    async function sendEventRequest<T>(
        url: string,
        method: 'POST' | 'PUT' | 'DELETE',
        data?: Record<string, unknown>,
    ): Promise<T> {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            body: data ? JSON.stringify(data) : undefined,
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                result.message ?? 'Die Anfrage konnte nicht ausgeführt werden.',
            );
        }

        return result as T;
    }

    interface ServerAppointment {
        id: string;
        title: string;
        description: string | null;
        startAt: string;
        endAt: string | null;
        location: string | null;
        visibility: string;
        sourceCalendar: {
            id: string;
        };
        personParticipants: Array<{
            person: {
                first_name: string;
                last_name: string;
            } | null;
        }>;
        horseParticipants: Array<{
            horse: {
                name: string;
            } | null;
        }>;
        permissions?: {
            canWrite: boolean;
            canComment: boolean;
        };
    }

    function mapServerAppointment(event: ServerAppointment): Appointment {
        const start = new Date(event.startAt);
        const end = event.endAt ? new Date(event.endAt) : null;

        const localDate = [
            start.getFullYear(),
            String(start.getMonth() + 1).padStart(2, '0'),
            String(start.getDate()).padStart(2, '0'),
        ].join('-');

        const formatTime = (date: Date): string =>
            `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;

        const participants = [
            ...event.personParticipants
                .map(participant => participant.person)
                .filter((person): person is NonNullable<typeof person> => person !== null)
                .map(person => `${person.first_name} ${person.last_name}`.trim()),
            ...event.horseParticipants
                .map(participant => participant.horse)
                .filter((horse): horse is NonNullable<typeof horse> => horse !== null)
                .map(horse => horse.name),
        ];

        return {
            id: event.id,
            title: event.title,
            description: event.description ?? '',
            date: localDate,
            time: formatTime(start),
            endTime: end ? formatTime(end) : formatTime(start),
            calendarId: event.sourceCalendar.id,
            location: event.location ?? '',
            participants,
            visibility: event.visibility as Appointment['visibility'],
            canEdit: event.permissions?.canWrite ?? false,
            canComment: event.permissions?.canComment ?? false,
        };
    }

    async function saveAppointment(): Promise<void> {
        if (
            !appointmentTitle.value.trim()
            || !appointmentCalendarId.value
            || !appointmentDate.value
            || timeToMinutes(appointmentEndTime.value)
                <= timeToMinutes(appointmentTime.value)
        ) {
            return;
        }

        const startAt = createDateTime(
            appointmentDate.value,
            appointmentTime.value,
        );

        const endAt = createDateTime(
            appointmentDate.value,
            appointmentEndTime.value,
        );

        if (!startAt || !endAt) {
            return;
        }

        const appointmentData = {
            title: appointmentTitle.value.trim(),
            description: appointmentDescription.value.trim() || null,
            startAt,
            endAt,
            location: appointmentLocation.value.trim() || null,
            calendarId: appointmentCalendarId.value,
        };

        const isEditing = editingAppointmentId.value !== null;

        const response = await sendEventRequest<{
            appointment: ServerAppointment;
        }>(
            isEditing
                ? `/appointments/events/${editingAppointmentId.value}`
                : '/appointments/events',
            isEditing ? 'PUT' : 'POST',
            appointmentData,
        );

        const appointment = mapServerAppointment(response.appointment);

        const existingIndex = appointments.value.findIndex(
            item => item.id === appointment.id,
        );

        if (existingIndex !== -1) {
            appointments.value.splice(existingIndex, 1, appointment);
        } else {
            appointments.value.push(appointment);
        }

        updateCalendarAndDate();
        closeAppointmentDialogs();
    }

    async function deleteAppointment(id: string): Promise<void> {
        await sendEventRequest<{ id: string }>(
            `/appointments/events/${id}`,
            'DELETE',
        );

        const index = appointments.value.findIndex(
            appointment => appointment.id === id,
        );

        if (index !== -1) {
            appointments.value.splice(index, 1);
        }

        closeAppointmentDialogs();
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
