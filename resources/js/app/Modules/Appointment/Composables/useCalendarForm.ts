import { computed, ref } from 'vue';
import type { Ref } from 'vue';
import type { Appointment, Calendar } from '../Types/appointment';

export const CALENDAR_COLORS = [
    '#5276B8',
    '#4C957A',
    '#C58B45',
    '#8873B7',
    '#B56C79',
    '#568F9E',
] as const;

export const DEFAULT_CALENDAR_COLOR = CALENDAR_COLORS[0];

export function useCalendarForm(
    calendars: Ref<Calendar[]>,
    calendarFor: (id: string) => Calendar | undefined,
    appointments: Ref<Appointment[]>,
) {
    const calendarDialogOpen = ref(false);
    const calendarName = ref('');
    const calendarColor = ref<string>(CALENDAR_COLORS[3]);
    const editingCalendarId = ref<string | null>(null);

    const editingCalendar = computed(() =>
        editingCalendarId.value
            ? calendarFor(editingCalendarId.value)
            : undefined,
    );

    function openAddCalendarDialog(): void {
        editingCalendarId.value = null;
        calendarName.value = '';
        calendarColor.value = CALENDAR_COLORS[3];
        calendarDialogOpen.value = true;
    }

    function openEditCalendarDialog(calendar: Calendar): void {
        editingCalendarId.value = calendar.id;
        calendarName.value = calendar.name;
        calendarColor.value = calendar.color;
        calendarDialogOpen.value = true;
    }

    function saveCalendar(): void {
        const name = calendarName.value.trim();

        if (!name) {
            return;
        }

        if (editingCalendar.value) {
            editingCalendar.value.name = name;
            editingCalendar.value.color = calendarColor.value;
        } else {
            calendars.value.push({
                id: `calendar-${Date.now()}`,
                name,
                color: calendarColor.value,
                enabled: true,
            });
        }

        calendarDialogOpen.value = false;
    }

    function removeCalendar(): void {
        const id = editingCalendarId.value;

        if (!id) {
            return;
        }

        calendars.value = calendars.value.filter(calendar => calendar.id !== id);
        appointments.value = appointments.value.filter(
            appointment => appointment.calendarId !== id,
        );
        calendarDialogOpen.value = false;
    }

    return {
        calendarDialogOpen,
        calendarColors: CALENDAR_COLORS,
        calendarName,
        calendarColor,
        editingCalendarId,
        editingCalendar,
        openAddCalendarDialog,
        openEditCalendarDialog,
        saveCalendar,
        removeCalendar,
    };
}
