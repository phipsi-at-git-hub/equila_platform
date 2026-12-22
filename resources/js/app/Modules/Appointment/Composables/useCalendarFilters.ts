import { computed } from 'vue';
import type { Ref } from 'vue';
import type { Appointment, Calendar } from '../Types/appointment';

export function useCalendarFilters(
    calendars: Ref<Calendar[]>,
    appointments: Ref<Appointment[]>,
) {
    const enabledCalendarIds = computed(() =>
        calendars.value
            .filter(calendar => calendar.enabled)
            .map(calendar => calendar.id),
    );

    const visibleAppointments = computed(() =>
        appointments.value.filter(appointment =>
            enabledCalendarIds.value.includes(appointment.calendarId),
        ),
    );

    function calendarFor(id: string): Calendar | undefined {
        return calendars.value.find(calendar => calendar.id === id);
    }

    function toggleCalendar(id: string): void {
        const calendar = calendarFor(id);

        if (calendar) {
            calendar.enabled = !calendar.enabled;
        }
    }

    function selectAllCalendars(): void {
        calendars.value.forEach(calendar => {
            calendar.enabled = true;
        });
    }

    function deselectAllCalendars(): void {
        calendars.value.forEach(calendar => {
            calendar.enabled = false;
        });
    }

    return {
        enabledCalendarIds,
        visibleAppointments,
        calendarFor,
        toggleCalendar,
        selectAllCalendars,
        deselectAllCalendars,
    };
}
