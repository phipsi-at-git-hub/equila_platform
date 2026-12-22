<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { useAppointmentForm } from '../Composables/useAppointmentForm';
import type { Calendar } from '../Types/appointment';

const props = defineProps<{
    form: ReturnType<typeof useAppointmentForm>;
    calendars: Calendar[];
    calendarFor: (id: string) => Calendar | undefined;
    formatDate: (date: Date, options: Intl.DateTimeFormatOptions) => string;
    parseDate: (value: string) => Date;
}>();

const { t } = useI18n();
const {
    appointmentDialogOpen,
    editingAppointmentId,
    appointmentTitle,
    appointmentDate,
    appointmentTime,
    appointmentEndTime,
    appointmentCalendarId,
    appointmentLocation,
    appointmentDescription,
    detailDialogOpen,
    selectedAppointment,
    openEditAppointmentDialog,
    updateAppointmentStartTime,
    updateAppointmentEndTime,
    openNativePicker,
    saveAppointment,
    deleteAppointment,
    timeToMinutes,
} = props.form;

const { calendars, calendarFor, formatDate, parseDate } = props;
</script>

<template>
    <v-dialog v-model="appointmentDialogOpen" max-width="520">
        <v-card>
            <v-card-title>
                {{ editingAppointmentId !== null
                    ? t('appointment.dialog.editTitle')
                    : t('appointment.dialog.createTitle')
                }}
            </v-card-title>

            <v-card-text>
                <v-text-field
                    v-model="appointmentTitle"
                    :label="t('appointment.dialog.title')"
                    variant="outlined"
                    autofocus
                />

                <v-text-field
                    v-model="appointmentDate"
                    :label="t('appointment.dialog.date')"
                    type="date"
                    variant="outlined"
                    class="appointment-picker-field"
                >
                    <template #append-inner>
                        <v-icon
                            icon="mdi-calendar-month-outline"
                            class="appointment-picker-trigger"
                            @click="openNativePicker($event)"
                        />
                    </template>
                </v-text-field>

                <div class="dialog-time-fields">
                    <v-text-field
                        :model-value="appointmentTime"
                        :label="t('appointment.dialog.start')"
                        type="time"
                        variant="outlined"
                        class="appointment-picker-field"
                        @update:model-value="updateAppointmentStartTime"
                    >
                        <template #append-inner>
                            <v-icon
                                icon="mdi-clock-time-four-outline"
                                class="appointment-picker-trigger"
                                @click="openNativePicker($event)"
                            />
                        </template>
                    </v-text-field>

                    <v-text-field
                        :model-value="appointmentEndTime"
                        :label="t('appointment.dialog.end')"
                        type="time"
                        variant="outlined"
                        class="appointment-picker-field"
                        @update:model-value="updateAppointmentEndTime"
                    >
                        <template #append-inner>
                            <v-icon
                                icon="mdi-clock-time-four-outline"
                                class="appointment-picker-trigger"
                                @click="openNativePicker($event)"
                            />
                        </template>
                    </v-text-field>
                </div>

                <v-select
                    v-model="appointmentCalendarId"
                    :items="calendars"
                    item-title="name"
                    item-value="id"
                    :label="t('appointment.dialog.calendar')"
                    variant="outlined"
                />

                <v-text-field
                    v-model="appointmentLocation"
                    :label="t('appointment.dialog.location')"
                    variant="outlined"
                />

                <v-textarea
                    v-model="appointmentDescription"
                    :label="t('appointment.dialog.description')"
                    variant="outlined"
                    rows="3"
                />
            </v-card-text>

            <v-card-actions>
                <v-spacer />
                <v-btn
                    variant="text"
                    @click="appointmentDialogOpen = false"
                 >
                    {{ t('appointment.dialog.cancel') }}
                </v-btn>
                <v-btn
                    color="primary"
                    :disabled="
                        !appointmentTitle.trim()
                        || !appointmentCalendarId
                        || !appointmentDate
                        || timeToMinutes(appointmentEndTime) <= timeToMinutes(appointmentTime)
                    "
                    @click="saveAppointment"
                >
                    {{ editingAppointmentId !== null
                        ? t('appointment.dialog.saveChanges')
                        : t('appointment.dialog.save')
                    }}
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>

    <v-dialog v-model="detailDialogOpen" max-width="520">
        <v-card v-if="selectedAppointment">
            <v-card-title class="detail-dialog__title">
                {{ selectedAppointment.title }}
            </v-card-title>

            <v-card-text>
                <div class="detail-row">
                    <v-icon>mdi-calendar-outline</v-icon>
                    <span>
                        {{ formatDate(
                            parseDate(selectedAppointment.date),
                            {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric',
                            },
                        ) }}
                    </span>
                </div>

                <div class="detail-row">
                    <v-icon>mdi-clock-outline</v-icon>
                    <span>
                        {{ selectedAppointment.time }} – {{ selectedAppointment.endTime }}
                    </span>
                </div>

                <div class="detail-row">
                    <v-icon>mdi-calendar-blank</v-icon>
                    <span>
                        {{ calendarFor(selectedAppointment.calendarId)?.name }}
                    </span>
                </div>

                <div
                    v-if="selectedAppointment.location"
                    class="detail-row"
                >
                    <v-icon>mdi-map-marker-outline</v-icon>
                    <span>{{ selectedAppointment.location }}</span>
                </div>

                <div class="detail-row">
                    <v-icon>mdi-account-group-outline</v-icon>
                    <span>{{ selectedAppointment.participants.join(', ') }}</span>
                </div>

                <div class="detail-permissions">
                    <v-chip
                        :color="selectedAppointment.visibility === 'public'
                            ? 'success'
                            : selectedAppointment.visibility === 'protected'
                                ? 'info'
                                : 'warning'"
                        size="small"
                        variant="tonal"
                    >
                        {{ t(`appointment.visibility.${selectedAppointment.visibility}`) }}
                    </v-chip>

                    <v-chip
                        :color="selectedAppointment.canEdit ? 'primary' : 'warning'"
                        size="small"
                        variant="tonal"
                    >
                        {{ t(selectedAppointment.canEdit
                            ? 'appointment.permissions.write'
                            : 'appointment.permissions.writeDenied'
                        ) }}
                    </v-chip>

                    <v-chip
                        :color="selectedAppointment.canComment ? 'info' : 'warning'"
                        size="small"
                        variant="tonal"
                    >
                        {{ t(selectedAppointment.canComment
                            ? 'appointment.permissions.comment'
                            : 'appointment.permissions.commentDenied'
                        ) }}
                    </v-chip>
                </div>

                <div
                    v-if="selectedAppointment.description"
                    class="detail-description"
                >
                    <h4>{{ t('appointment.dialog.description') }}</h4>
                    <p>{{ selectedAppointment.description }}</p>
                </div>
            </v-card-text>

            <v-card-actions>
                <v-btn
                    color="primary"
                    variant="text"
                    prepend-icon="mdi-pencil-outline"
                    @click="openEditAppointmentDialog(selectedAppointment)"
                 >
                    {{ t('appointment.actions.edit') }}
                </v-btn>

                <v-btn
                    color="error"
                    variant="text"
                    prepend-icon="mdi-delete-outline"
                    @click="deleteAppointment(selectedAppointment.id)"
                 >
                    {{ t('appointment.actions.delete') }}
                </v-btn>

                <v-spacer />

                <v-btn
                    color="primary"
                    variant="text"
                    @click="detailDialogOpen = false"
                 >
                    {{ t('appointment.dialog.close') }}
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
