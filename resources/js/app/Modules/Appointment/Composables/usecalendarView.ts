import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

import type {
    Appointment,
    AppointmentCalendarAccess,
    AppointmentContext,
} from './useAppointments';

export function useCalendarView(
    appointments: () => Appointment[],
    calendars: () => AppointmentCalendarAccess[],
    context: () => AppointmentContext,
) {
    const { t, locale } = useI18n();

    function dateKey(date: Date): string {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function parseAppointmentDate(appointment: Appointment): Date | null {
        if (!appointment.startAt) {
            return null;
        }

        const date = new Date(appointment.startAt);

        return Number.isNaN(date.getTime()) ? null : date;
    }

    const today = dateKey(new Date());
    const selectedDate = ref(today);

    const displayedMonth = ref(
        new Date(new Date().getFullYear(), new Date().getMonth(), 1),
    );

    const selectedCalendarIds = ref<string[]>(
        calendars().map((calendar) => calendar.id),
    );

    const calendarWeekdays = computed(() => {
        const monday = new Date(2024, 0, 1);

        return Array.from({ length: 7 }, (_, index) => {
            const date = new Date(monday);
            date.setDate(monday.getDate() + index);

            return new Intl.DateTimeFormat(locale.value, {
                weekday: 'short',
            }).format(date);
        });
    });

    const displayedMonthLabel = computed(() =>
        new Intl.DateTimeFormat(locale.value, {
            month: 'long',
            year: 'numeric',
        }).format(displayedMonth.value),
    );

    const calendarDays = computed(() => {
        const firstDay = new Date(
            displayedMonth.value.getFullYear(),
            displayedMonth.value.getMonth(),
            1,
        );

        const mondayOffset = (firstDay.getDay() + 6) % 7;
        const gridStart = new Date(firstDay);

        gridStart.setDate(firstDay.getDate() - mondayOffset);

        return Array.from({ length: 42 }, (_, index) => {
            const date = new Date(gridStart);
            date.setDate(gridStart.getDate() + index);

            return {
                date: dateKey(date),
                day: date.getDate(),
                outside: date.getMonth() !== displayedMonth.value.getMonth(),
            };
        });
    });

    /**
     * Returns all appointments authorized by the backend.
     *
     * Personal calendars can additionally be filtered by selected calendars.
     * Stable and club calendars display all appointments supplied by the backend.
     */
    const calendarAppointments = computed(() => {
        const source = appointments();

        if (context().type !== 'personal') {
            return source;
        }

        return source.filter((appointment) => {
            const appointmentCalendarIds = new Set([
                ...appointment.calendars.map((calendar) => calendar.id),
                ...(appointment.sourceCalendar
                    ? [appointment.sourceCalendar.id]
                    : []),
            ]);

            if (appointmentCalendarIds.size === 0) {
                return true;
            }

            return [...appointmentCalendarIds].some((id) =>
                selectedCalendarIds.value.includes(id),
            );
        });
    });

    const selectedDayAppointments = computed(() =>
        calendarAppointments.value
            .filter((appointment) => {
                const date = parseAppointmentDate(appointment);

                return date !== null && dateKey(date) === selectedDate.value;
            })
            .sort((a, b) =>
                new Date(a.startAt ?? '').getTime() -
                new Date(b.startAt ?? '').getTime(),
            ),
    );

    const appointmentDates = computed(() => {
        const dates = new Set<string>();

        calendarAppointments.value.forEach((appointment) => {
            const date = parseAppointmentDate(appointment);

            if (date) {
                dates.add(dateKey(date));
            }
        });

        return dates;
    });

    function hasAppointment(date: string): boolean {
        return appointmentDates.value.has(date);
    }

    function goToToday(): void {
        const currentDate = new Date();

        selectedDate.value = dateKey(currentDate);

        displayedMonth.value = new Date(
            currentDate.getFullYear(),
            currentDate.getMonth(),
            1,
        );
    }

    function previousYear(): void {
        displayedMonth.value = new Date(
            displayedMonth.value.getFullYear() - 1,
            displayedMonth.value.getMonth(),
            1,
        );
    }

    function previousMonth(): void {
        displayedMonth.value = new Date(
            displayedMonth.value.getFullYear(),
            displayedMonth.value.getMonth() - 1,
            1,
        );
    }

    function nextMonth(): void {
        displayedMonth.value = new Date(
            displayedMonth.value.getFullYear(),
            displayedMonth.value.getMonth() + 1,
            1,
        );
    }

    function nextYear(): void {
        displayedMonth.value = new Date(
            displayedMonth.value.getFullYear() + 1,
            displayedMonth.value.getMonth(),
            1,
        );
    }

    function selectCalendarDate(date: string): void {
        selectedDate.value = date;
    }

    function toggleCalendar(calendarId: string): void {
        if (selectedCalendarIds.value.includes(calendarId)) {
            selectedCalendarIds.value = selectedCalendarIds.value.filter(
                (id) => id !== calendarId,
            );

            return;
        }

        selectedCalendarIds.value = [...selectedCalendarIds.value, calendarId];
    }

    function selectAllCalendars(): void {
        selectedCalendarIds.value = calendars().map((calendar) => calendar.id);
    }

    function deselectAllCalendars(): void {
        selectedCalendarIds.value = [];
    }

    const selectedDateLabel = computed(() => {
        const [year, month, day] = selectedDate.value.split('-').map(Number);

        return new Intl.DateTimeFormat(locale.value, {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }).format(new Date(year, month - 1, day));
    });

    function appointmentTime(appointment: Appointment): string {
        if (!appointment.startAt) {
            return t('appointment.general.notSpecified');
        }

        const date = new Date(appointment.startAt);

        if (Number.isNaN(date.getTime())) {
            return t('appointment.general.notSpecified');
        }

        return new Intl.DateTimeFormat(locale.value, {
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    }

    function visibilityLabel(visibility: Appointment['visibility']): string {
        const keys: Record<Appointment['visibility'], string> = {
            public: 'appointment.visibility.public',
            protected: 'appointment.visibility.protected',
            private: 'appointment.visibility.private',
        };

        return t(keys[visibility]);
    }

    return {
        today,
        selectedDate,
        displayedMonth,
        selectedCalendarIds,
        calendarWeekdays,
        displayedMonthLabel,
        calendarDays,
        selectedDayAppointments,
        hasAppointment,
        previousYear,
        previousMonth,
        nextMonth,
        nextYear,
        goToToday,
        selectCalendarDate,
        toggleCalendar,
        selectAllCalendars,
        deselectAllCalendars,
        selectedDateLabel,
        appointmentTime,
        visibilityLabel,
    };
}
