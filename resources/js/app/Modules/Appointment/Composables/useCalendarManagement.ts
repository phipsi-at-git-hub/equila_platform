import { computed, ref } from 'vue';

import type { AppointmentCalendarAccess } from './useAppointments';

export interface CalendarFormData {
    name: string;
    visibility: 'public' | 'protected' | 'private';
    commentsEnabled: boolean;
}

interface CalendarManagementEvents {
    create: (data: CalendarFormData) => void;
    update: (calendarId: string, data: CalendarFormData) => void;
    delete: (calendarId: string) => void;
}

const emptyForm = (): CalendarFormData => ({
    name: '',
    visibility: 'private',
    commentsEnabled: true,
});

export function useCalendarManagement(
    emit: CalendarManagementEvents,
) {
    const dialog = ref(false);
    const deleteDialog = ref(false);

    const selectedCalendar = ref<AppointmentCalendarAccess | null>(null);

    const form = ref<CalendarFormData>(emptyForm());

    const canSubmit = computed(() =>
        form.value.name.trim().length > 0 &&
        form.value.name.trim().length <= 150,
    );

    function openCreate(): void {
        selectedCalendar.value = null;
        form.value = emptyForm();
        dialog.value = true;
    }

    function openEdit(calendar: AppointmentCalendarAccess): void {
        if (!calendar.canManage) {
            return;
        }

        selectedCalendar.value = calendar;

        form.value = {
            name: calendar.name,
            visibility: calendar.visibility,
            commentsEnabled: calendar.commentsEnabled,
        };

        dialog.value = true;
    }

    function openDelete(calendar: AppointmentCalendarAccess): void {
        if (!calendar.canManage) {
            return;
        }

        selectedCalendar.value = calendar;
        deleteDialog.value = true;
    }

    function closeDialog(): void {
        dialog.value = false;
        selectedCalendar.value = null;
        form.value = emptyForm();
    }

    function closeDeleteDialog(): void {
        deleteDialog.value = false;
        selectedCalendar.value = null;
    }

    function submit(): void {
        if (!canSubmit.value) {
            return;
        }

        const data: CalendarFormData = {
            ...form.value,
            name: form.value.name.trim(),
        };

        if (selectedCalendar.value) {
            if (!selectedCalendar.value.canManage) {
                return;
            }

            emit.update(selectedCalendar.value.id, data);
        } else {
            emit.create(data);
        }

        closeDialog();
    }

    function confirmDelete(): void {
        const calendar = selectedCalendar.value;

        if (!calendar?.canManage) {
            return;
        }

        emit.delete(calendar.id);
        closeDeleteDialog();
    }

    return {
        dialog,
        deleteDialog,
        selectedCalendar,
        form,
        canSubmit,
        openCreate,
        openEdit,
        openDelete,
        closeDialog,
        closeDeleteDialog,
        submit,
        confirmDelete,
    };
}
