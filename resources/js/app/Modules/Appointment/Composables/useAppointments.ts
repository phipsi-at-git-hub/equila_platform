import { ref } from 'vue';
import type {
    Appointment,
    ControllerAppointment,
    ControllerCalendar,
    Calendar,
} from '../Types/appointment';
import { dateKey } from './appointmentDate';

function createCalendarColor(): string {
    const hue = Math.floor(Math.random() * 360);
    return `hsl(${hue} 38% 48%)`;
}

function toLocalDateTime(value?: string | null): Date | null {
    if (!value) return null;

    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function useAppointments(
    sourceCalendars: ControllerCalendar[],
    sourceAppointments: ControllerAppointment[],
    todayKey: string,
) {
    const calendars = ref<Calendar[]>(sourceCalendars.map(calendar => ({
        id: String(calendar.id),
        name: calendar.name,
        color: calendar.color || createCalendarColor(),
        enabled: true,
    })));

    const appointments = ref<Appointment[]>(sourceAppointments.map(appointment => {
        const assignedCalendar = appointment.sourceCalendar
            ?? appointment.calendars?.[0]
            ?? null;
        const participants = [
            ...(appointment.personParticipants ?? []).map(person =>
                [person.firstName, person.lastName].filter(Boolean).join(' '),
            ),
            ...(appointment.horseParticipants ?? []).map(horse => horse.name ?? ''),
        ].filter(Boolean);

        const start = toLocalDateTime(appointment.startAt);
        const end = toLocalDateTime(appointment.endAt);

        return {
            id: String(appointment.id),
            title: appointment.title,
            date: start ? dateKey(start) : todayKey,
            time: start
                ? `${String(start.getHours()).padStart(2, '0')}:${String(start.getMinutes()).padStart(2, '0')}`
                : '09:00',
            endTime: end
                ? `${String(end.getHours()).padStart(2, '0')}:${String(end.getMinutes()).padStart(2, '0')}`
                : '10:00',
            calendarId: assignedCalendar ? String(assignedCalendar.id) : '',
            location: appointment.location ?? '',
            description: appointment.description ?? '',
            participants,
            visibility: appointment.visibility ?? 'protected',
            canEdit: appointment.permissions?.canWrite ?? false,
            canComment: appointment.permissions?.canComment ?? false,
        };
    }));

    return { calendars, appointments };
}
