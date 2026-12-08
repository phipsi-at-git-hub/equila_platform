import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

export interface AppointmentPerson {
    id: string | null;
    firstName: string | null;
    lastName: string | null;
}

export interface AppointmentHorse {
    id: string | null;
    name: string | null;
}

export interface AppointmentCalendar {
    id: string;
    name: string;
}

export interface AppointmentPermissions {
    canWrite: boolean;
    canComment: boolean;
}

export interface Appointment {
    id: string;
    title: string;
    description: string | null;
    startAt: string | null;
    endAt: string | null;
    location: string | null;

    visibility: 'public' | 'protected' | 'private';
    commentsEnabled: boolean;

    author: AppointmentPerson | null;
    sourceCalendar: AppointmentCalendar | null;
    calendars: AppointmentCalendar[];

    personParticipants: AppointmentPerson[];
    horseParticipants: AppointmentHorse[];

    permissions: AppointmentPermissions;
}

export interface AppointmentContext {
    type: 'personal' | 'stable' | 'club';
    id: string | null;
    name: string;
}

export interface AppointmentCalendarAccess extends AppointmentCalendar {
    visibility: 'public' | 'protected' | 'private';
    commentsEnabled: boolean;
    canWrite: boolean;
    canManage: boolean;
}

export function useAppointments(
    appointments: () => Appointment[],
) {
    const { t, locale } = useI18n();

    const appointmentCount = computed(() => appointments().length);

    const upcomingAppointments = computed(() => {
        const timestamp = Date.now();

        return appointments()
            .filter((appointment) => {
                const end = appointment.endAt
                    ? new Date(appointment.endAt).getTime()
                    : Number.NaN;

                return !Number.isNaN(end) && end >= timestamp;
            })
            .sort((a, b) =>
                new Date(a.startAt ?? '').getTime() -
                new Date(b.startAt ?? '').getTime(),
            );
    });

    const pastAppointments = computed(() => {
        const timestamp = Date.now();

        return appointments()
            .filter((appointment) => {
                const end = appointment.endAt
                    ? new Date(appointment.endAt).getTime()
                    : Number.NaN;

                return !Number.isNaN(end) && end < timestamp;
            })
            .sort((a, b) =>
                new Date(b.startAt ?? '').getTime() -
                new Date(a.startAt ?? '').getTime(),
            );
    });

    /**
     * Formats a date according to the active frontend locale.
     */
    function formatDate(date: string | null): string {
        if (!date) {
            return t('appointment.general.notSpecified');
        }

        const parsedDate = new Date(date);

        if (Number.isNaN(parsedDate.getTime())) {
            return t('appointment.general.notSpecified');
        }

        return new Intl.DateTimeFormat(locale.value, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        }).format(parsedDate);
    }

    /**
     * Formats a date and time according to the active frontend locale.
     */
    function formatDateTime(date: string | null): string {
        if (!date) {
            return t('appointment.general.notSpecified');
        }

        const parsedDate = new Date(date);

        if (Number.isNaN(parsedDate.getTime())) {
            return t('appointment.general.notSpecified');
        }

        return new Intl.DateTimeFormat(locale.value, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(parsedDate);
    }

    /**
     * Formats a time according to the active frontend locale.
     */
    function formatTime(date: string | null): string {
        if (!date) {
            return t('appointment.general.notSpecified');
        }

        const parsedDate = new Date(date);

        if (Number.isNaN(parsedDate.getTime())) {
            return t('appointment.general.notSpecified');
        }

        return new Intl.DateTimeFormat(locale.value, {
            hour: '2-digit',
            minute: '2-digit',
        }).format(parsedDate);
    }

    /**
     * Returns the translated visibility label.
     */
    function visibilityLabel(
        visibility: Appointment['visibility'],
    ): string {
        const keys: Record<Appointment['visibility'], string> = {
            public: 'appointment.visibility.public',
            protected: 'appointment.visibility.protected',
            private: 'appointment.visibility.private',
        };

        return t(keys[visibility]);
    }

    /**
     * Returns the full name of a person.
     */
    function personName(person: AppointmentPerson | null): string {
        if (!person) {
            return t('appointment.general.notSpecified');
        }

        const name = [
            person.firstName,
            person.lastName,
        ]
            .filter((part): part is string => Boolean(part?.trim()))
            .join(' ');

        return name || t('appointment.general.notSpecified');
    }

    /**
     * Returns the duration of an appointment in minutes.
     */
    function duration(appointment: Appointment): number {
        if (!appointment.startAt || !appointment.endAt) {
            return 0;
        }

        const start = new Date(appointment.startAt).getTime();
        const end = new Date(appointment.endAt).getTime();

        if (
            Number.isNaN(start) ||
            Number.isNaN(end) ||
            end <= start
        ) {
            return 0;
        }

        return Math.round((end - start) / 60000);
    }

    /**
     * Returns the translated appointment duration.
     */
    function durationLabel(appointment: Appointment): string {
        const minutes = duration(appointment);

        if (minutes <= 0) {
            return t('appointment.general.notSpecified');
        }

        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;

        if (hours === 0) {
            return t('appointment.duration.minutes', {
                count: remainingMinutes,
            });
        }

        if (remainingMinutes === 0) {
            return t('appointment.duration.hours', {
                count: hours,
            });
        }

        return t('appointment.duration.hoursAndMinutes', {
            hours,
            minutes: remainingMinutes,
        });
    }

    return {
        appointmentCount,
        upcomingAppointments,
        pastAppointments,
        formatDate,
        formatDateTime,
        formatTime,
        visibilityLabel,
        personName,
        duration,
        durationLabel,
    };
}
