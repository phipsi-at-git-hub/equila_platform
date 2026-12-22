export type CalendarView = 'day' | 'week' | 'month' | 'list';

export type AppointmentVisibility = 'public' | 'protected' | 'private';

export interface Calendar {
    id: string;
    name: string;
    color: string;
    enabled: boolean;
}

export interface Appointment {
    id: string;
    title: string;
    date: string;
    time: string;
    endTime: string;
    calendarId: string;
    location: string;
    description?: string;
    participants: string[];
    visibility: AppointmentVisibility;
    canEdit: boolean;
    canComment: boolean;
}

export interface CalendarDay {
    date: Date;
    key: string;
    day: number;
    inCurrentMonth: boolean;
    isToday: boolean;
    isSelected: boolean;
}

export interface AppointmentGroup {
    key: string;
    date: Date;
    appointments: Appointment[];
}

export interface ControllerCalendar {
    id: string | number;
    name: string;
    color?: string | null;
    visibility?: string;
    commentsEnabled?: boolean;
    canWrite?: boolean;
    canManage?: boolean;
}

export interface ControllerAppointment {
    id: string | number;
    title: string;
    description?: string | null;
    startAt?: string | null;
    endAt?: string | null;
    location?: string | null;
    visibility?: AppointmentVisibility;
    commentsEnabled?: boolean;
    sourceCalendar?: { id: string | number; name: string } | null;
    calendars?: Array<{ id: string | number; name: string }>;
    personParticipants?: Array<{
        id: string | number | null;
        firstName?: string | null;
        lastName?: string | null;
    }>;
    horseParticipants?: Array<{ id: string | number | null; name?: string | null }>;
    permissions?: { canWrite?: boolean; canComment?: boolean };
}

export interface AppointmentContext {
    type: string;
    id: string | number;
    name: string;
}
