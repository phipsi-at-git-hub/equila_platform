import { computed, ref } from 'vue';
import type { Ref } from 'vue';
import type { Appointment, Calendar } from '../Types/appointment';

export function useCalendarManagement(
    calendars: Ref<Calendar[]>,
    calendarFor: (id: string) => Calendar | undefined,
    appointments: Ref<Appointment[]>,
) {
    const calendarDialogOpen = ref(false);
    const calendarName = ref('');
    const calendarColor = ref('#8873B7');
    const editingCalendarId = ref<string | null>(null);

    const editingCalendar = computed(() =>
        editingCalendarId.value
            ? calendarFor(editingCalendarId.value)
            : undefined,
    );

    function openAddCalendarDialog(): void {
        editingCalendarId.value = null;
        calendarName.value = '';
        calendarColor.value = '#8873B7';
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
