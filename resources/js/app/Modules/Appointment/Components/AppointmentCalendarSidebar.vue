<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { Appointment, Calendar } from '../Types/appointment';

const { t } = useI18n();

const props = defineProps<{
    selectedDateLabel: string;
    selectedDayAppointments: Appointment[];
    calendars: Calendar[];
    calendarFor: (id: string) => Calendar | undefined;
    openAppointmentDialog: () => void;
    openAppointmentDetails: (appointment: Appointment) => void;
    openAddCalendarDialog: () => void;
    openEditCalendarDialog: (calendar: Calendar) => void;
    selectAllCalendars: () => void;
    deselectAllCalendars: () => void;
    toggleCalendar: (id: string) => void;
}>();
</script>

<template>
    <aside class="calendar-sidebar">
        <section class="sidebar-section selected-day-section">
            <div class="sidebar-section__header">
                <div>
                    <div class="sidebar-eyebrow">{{ t('appointment.sidebar.dayOverview') }}</div>
                    <h3>{{ props.selectedDateLabel }}</h3>
                </div>

                <v-btn
                    icon="mdi-plus"
                    size="small"
                    variant="tonal"
                    color="primary"
                    :aria-label="t('appointment.sidebar.addAppointment')"
                    @click="props.openAppointmentDialog"
                />
            </div>

            <div
                v-if="props.selectedDayAppointments.length"
                class="appointment-list"
            >
                <button
                    v-for="appointment in props.selectedDayAppointments"
                    :key="appointment.id"
                    type="button"
                    class="appointment-item"
                    @click="props.openAppointmentDetails(appointment)"
                >
                    <div class="appointment-item__content">
                        <div class="appointment-item__time">
                            {{ appointment.time }} – {{ appointment.endTime }}
                        </div>

                        <h4>{{ appointment.title }}</h4>

                        <div class="appointment-item__meta">
                            {{ props.calendarFor(appointment.calendarId)?.name }}
                        </div>

                        <div
                            v-if="appointment.location"
                            class="appointment-item__meta"
                        >
                            <v-icon size="14">mdi-map-marker-outline</v-icon>
                            {{ appointment.location }}
                        </div>
                    </div>

                    <v-icon
                        class="appointment-item__arrow"
                        size="18"
                    >
                        mdi-chevron-right
                    </v-icon>
                </button>
            </div>

            <div v-else class="empty-day">
                <v-icon size="30" color="secondary">
                    mdi-calendar-blank-outline
                </v-icon>
                <p>{{ t('appointment.sidebar.noneToday') }}</p>
                <v-btn
                    size="small"
                    variant="text"
                    color="primary"
                    @click="props.openAppointmentDialog"
                >{{ t('appointment.sidebar.addAppointment') }}
                </v-btn>
            </div>
        </section>

        <v-divider />

        <section class="sidebar-section">
            <div class="sidebar-section__header">
                <div>
                    <div class="sidebar-eyebrow">{{ t('appointment.sidebar.calendar') }}</div>
                    <h3>{{ t('appointment.sidebar.myCalendars') }}</h3>
                </div>

                <v-btn
                    icon="mdi-plus"
                    size="small"
                    variant="tonal"
                    :aria-label="t('appointment.sidebar.addCalendar')"
                    @click="props.openAddCalendarDialog"
                />
            </div>

            <div class="calendar-filter-actions">
                <button type="button" @click="props.selectAllCalendars">
                    {{ t('appointment.calendar.filters.selectAll') }}
                </button>
                <span>·</span>
                <button type="button" @click="props.deselectAllCalendars">
                    {{ t('appointment.sidebar.selectNone') }}
                </button>
            </div>

            <div class="calendar-filter-list">
                <div
                    v-for="calendar in props.calendars"
                    :key="calendar.id"
                    class="calendar-filter-item"
                >
                    <label class="calendar-filter-item__selection">
                        <input
                            type="checkbox"
                            :checked="calendar.enabled"
                            @change="props.toggleCalendar(calendar.id)"
                        >

                        <span
                            class="calendar-filter-item__color"
                            :style="{ backgroundColor: calendar.color }"
                        />

                        <span class="calendar-filter-item__name">
                            {{ calendar.name }}
                        </span>
                    </label>

                    <v-menu location="bottom end">
                        <template #activator="{ props: menuProps }">
                            <v-btn
                                v-bind="menuProps"
                                icon="mdi-dots-horizontal"
                                size="small"
                                variant="text"
                                :aria-label="t('appointment.actions.edit')"
                            />
                        </template>

                        <v-list density="compact">
                            <v-list-item
                                prepend-icon="mdi-pencil-outline"
                                :title="t('appointment.dialog.calendarEditTitle')"
                                @click="props.openEditCalendarDialog(calendar)"
                            />
                        </v-list>
                    </v-menu>
                </div>
            </div>
        </section>
    </aside>
</template>
