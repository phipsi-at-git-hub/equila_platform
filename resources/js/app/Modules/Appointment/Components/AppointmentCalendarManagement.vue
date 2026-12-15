<script setup lang="ts">
import { useCalendarManagement } from '../Composables/useCalendarManagement';

import type {
    AppointmentCalendarAccess,
    AppointmentContext,
} from '../Composables/useAppointments';

const props = defineProps<{
    context: AppointmentContext;
    calendars: AppointmentCalendarAccess[];
}>();

const emit = defineEmits<{
    create: [data: CalendarFormData];
    update: [calendarId: string, data: CalendarFormData];
    delete: [calendarId: string];
}>();

import type { CalendarFormData } from '../Composables/useCalendarManagement';

const {
    dialog,
    deleteDialog,
    form,
    selectedCalendar,
    canSubmit,
    openCreate,
    openEdit,
    openDelete,
    closeDialog,
    closeDeleteDialog,
    submit,
    confirmDelete,
} = useCalendarManagement(emit);
</script>

<template>
    <section class="sm-dashboard-section appointment-calendar-management">
        <div class="sm-section-heading">
            <div>
                <h2>{{ $t('appointment.calendarManagement.title') }}</h2>
                <p>{{ $t('appointment.calendarManagement.description') }}</p>
            </div>

            <v-btn
                color="primary"
                prepend-icon="mdi-calendar-plus"
                @click="openCreate"
            >
                {{ $t('appointment.calendarManagement.create') }}
            </v-btn>
        </div>

        <v-card variant="outlined">
            <v-card-text
                v-if="calendars.length"
                class="pa-0"
            >
                <v-list bg-color="transparent" class="pa-0">
                    <template
                        v-for="(calendar, index) in calendars"
                        :key="calendar.id"
                    >
                        <v-list-item class="appointment-calendar-management__item">
                            <template #prepend>
                                <v-avatar
                                    color="primary"
                                    variant="tonal"
                                >
                                    <v-icon icon="mdi-calendar-text" />
                                </v-avatar>
                            </template>

                            <v-list-item-title class="font-weight-medium">
                                {{ calendar.name }}
                            </v-list-item-title>

                            <v-list-item-subtitle class="mt-2">
                                <div class="d-flex flex-wrap ga-2">
                                    <v-chip
                                        size="x-small"
                                        variant="tonal"
                                        :color="
                                            calendar.visibility === 'public'
                                                ? 'success'
                                                : calendar.visibility === 'protected'
                                                    ? 'warning'
                                                    : 'secondary'
                                        "
                                    >
                                        {{ $t(`appointment.visibility.${calendar.visibility}`) }}
                                    </v-chip>

                                    <v-chip
                                        v-if="calendar.canManage"
                                        size="x-small"
                                        color="success"
                                        variant="tonal"
                                    >
                                        {{ $t('appointment.permissions.manage') }}
                                    </v-chip>

                                    <v-chip
                                        v-else-if="calendar.canWrite"
                                        size="x-small"
                                        color="info"
                                        variant="tonal"
                                    >
                                        {{ $t('appointment.permissions.write') }}
                                    </v-chip>

                                    <v-chip
                                        v-else
                                        size="x-small"
                                        variant="tonal"
                                    >
                                        {{ $t('appointment.permissions.read') }}
                                    </v-chip>
                                </div>
                            </v-list-item-subtitle>

                            <template
                                v-if="calendar.canManage"
                                #append
                            >
                                <v-menu>
                                    <template #activator="{ props: menuProps }">
                                        <v-btn
                                            v-bind="menuProps"
                                            icon="mdi-dots-vertical"
                                            variant="text"
                                            size="small"
                                            :aria-label="$t('appointment.calendarManagement.actions')"
                                        />
                                    </template>

                                    <v-list density="compact">
                                        <v-list-item
                                            prepend-icon="mdi-pencil-outline"
                                            :title="$t('appointment.calendarManagement.edit')"
                                            @click="openEdit(calendar)"
                                        />

                                        <v-list-item
                                            prepend-icon="mdi-delete-outline"
                                            :title="$t('appointment.calendarManagement.delete')"
                                            class="text-error"
                                            @click="openDelete(calendar)"
                                        />
                                    </v-list>
                                </v-menu>
                            </template>
                        </v-list-item>

                        <v-divider
                            v-if="index < calendars.length - 1"
                            inset
                        />
                    </template>
                </v-list>
            </v-card-text>

            <v-card-text
                v-else
                class="appointment-calendar-management__empty"
            >
                <v-avatar
                    color="secondary"
                    variant="tonal"
                    size="56"
                >
                    <v-icon
                        icon="mdi-calendar-blank-outline"
                        size="28"
                    />
                </v-avatar>

                <div class="text-body-1 font-weight-medium mt-3">
                    {{ $t('appointment.calendarManagement.empty.title') }}
                </div>

                <div class="text-body-2 text-medium-emphasis mt-1">
                    {{ $t('appointment.calendarManagement.empty.description') }}
                </div>
            </v-card-text>
        </v-card>

        <!-- Create / Edit calendar -->
        <v-dialog
            v-model="dialog"
            max-width="560"
            persistent
        >
            <v-card>
                <v-card-title>
                    {{
                        selectedCalendar
                            ? $t('appointment.calendarManagement.edit')
                            : $t('appointment.calendarManagement.create')
                    }}
                </v-card-title>

                <v-card-text>
                    <v-form @submit.prevent="submit">
                        <v-text-field
                            v-model="form.name"
                            :label="$t('appointment.calendarManagement.fields.name')"
                            variant="outlined"
                            maxlength="150"
                            counter
                            autofocus
                        />

                        <v-select
                            v-model="form.visibility"
                            :items="[
                                {
                                    title: $t('appointment.visibility.private'),
                                    value: 'private',
                                },
                                {
                                    title: $t('appointment.visibility.protected'),
                                    value: 'protected',
                                },
                                {
                                    title: $t('appointment.visibility.public'),
                                    value: 'public',
                                },
                            ]"
                            :label="$t('appointment.calendarManagement.fields.visibility')"
                            variant="outlined"
                        />

                        <v-switch
                            v-model="form.commentsEnabled"
                            :label="$t('appointment.calendarManagement.fields.commentsEnabled')"
                            color="primary"
                            hide-details
                        />
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="closeDialog"
                    >
                        {{ $t('appointment.general.cancel') }}
                    </v-btn>

                    <v-btn
                        color="primary"
                        :disabled="!canSubmit"
                        @click="submit"
                    >
                        {{ $t('appointment.general.save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Delete confirmation -->
        <v-dialog
            v-model="deleteDialog"
            max-width="440"
        >
            <v-card>
                <v-card-title>
                    {{ $t('appointment.calendarManagement.delete') }}
                </v-card-title>

                <v-card-text>
                    {{
                        $t('appointment.calendarManagement.deleteConfirmation', {
                            name: selectedCalendar?.name ?? '',
                        })
                    }}
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="closeDeleteDialog"
                    >
                        {{ $t('appointment.general.cancel') }}
                    </v-btn>

                    <v-btn
                        color="error"
                        variant="flat"
                        @click="confirmDelete"
                    >
                        {{ $t('appointment.general.delete') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </section>
</template>
