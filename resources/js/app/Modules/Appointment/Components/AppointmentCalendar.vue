<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppointmentCalendarToolbar from './AppointmentCalendarToolbar.vue';
import type {
    Appointment,
    AppointmentGroup,
    Calendar,
    CalendarDay,
    CalendarView,
} from '../Types/appointment';

const { t } = useI18n();

const props = defineProps<{
    calendarView: CalendarView;
    periodLabel: string;
    weekdayLabels: string[];
    viewDays: CalendarDay[];
    listAppointmentGroups: AppointmentGroup[];
    displayedDate: Date;
    hourHeight: number;
    appointmentsForDay: (key: string) => Appointment[];
    appointmentTimelineStyle: (
        appointment: Appointment,
        dayAppointments: Appointment[],
    ) => Record<string, string>;
    calendarFor: (id: string) => Calendar | undefined;
    formatDate: (date: Date, options: Intl.DateTimeFormatOptions) => string;
    handleDayClick: (day: CalendarDay) => void;
    openAppointmentDetails: (appointment: Appointment) => void;
    goToToday: () => void;
    previousYear: () => void;
    nextYear: () => void;
    shiftPeriod: (direction: number) => void;
}>();

const emit = defineEmits<{
    (event: 'change-view', view: CalendarView): void;
}>();

const timeViewScrollContainer = ref<HTMLElement | null>(null);
const hours = Array.from({ length: 24 }, (_, index) => index);

watch(
    () => [props.calendarView, props.displayedDate] as const,
    async ([view]) => {
        if (view !== 'day' && view !== 'week') {
            return;
        }

        await nextTick();

        if (timeViewScrollContainer.value) {
            const header = timeViewScrollContainer.value.querySelector<HTMLElement>(
                '.calendar-time-view__header',
            );

            timeViewScrollContainer.value.scrollTop =
                (header?.offsetHeight ?? 0) + 5 * props.hourHeight;
        }
    },
);
</script>

<template>
        <main class="calendar-main">
            <v-card class="calendar-card" variant="outlined">
                <div class="calendar-card__header">
                    <div>
                        <h3>{{ periodLabel }}</h3>
                        <p>
                            {{ calendarView === 'day'
                                ? t('appointment.views.dayLabel')
                                : calendarView === 'week'
                                    ? t('appointment.views.weekLabel')
                                    : t('appointment.views.monthLabel')
                            }}
                        </p>
                    </div>

                    <AppointmentCalendarToolbar
                        :calendar-view="calendarView"
                        :go-to-today="goToToday"
                        :previous-year="previousYear"
                        :next-year="nextYear"
                        :shift-period="shiftPeriod"
                        @change-view="emit('change-view', $event)"
                    />
                </div>

                <div v-if="calendarView === 'month'" class="calendar-grid calendar-grid--month">
                    <div
                        v-for="weekday in weekdayLabels"
                        :key="weekday"
                        class="calendar-weekday"
                    >
                        {{ weekday }}
                    </div>

                    <section
                        v-for="day in viewDays"
                        :key="day.key"
                        class="calendar-day"
                        :class="{
                            'calendar-day--outside': !day.inCurrentMonth,
                            'calendar-day--today': day.isToday,
                            'calendar-day--selected': day.isSelected && day.inCurrentMonth,
                        }"
                        role="button"
                        tabindex="0"
                        :aria-label="formatDate(day.date, {
                            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                        })"
                        @click="handleDayClick(day)"
                        @keydown.enter.prevent="handleDayClick(day)"
                        @keydown.space.prevent="handleDayClick(day)"
                    >
                        <div class="calendar-day__header">
                            <span class="calendar-day__number">{{ day.day }}</span>
                        </div>

                        <div class="calendar-day__appointments">
                            <button
                                v-for="appointment in appointmentsForDay(day.key).slice(0, 2)"
                                :key="appointment.id"
                                type="button"
                                class="calendar-event"
                                @click.stop="openAppointmentDetails(appointment)"
                            >
                                <span
                                    class="calendar-event__dot"
                                    :style="{
                                        backgroundColor:
                                            calendarFor(appointment.calendarId)?.color
                                            ?? 'currentColor',
                                    }"
                                />

                                <span class="calendar-event__content">
                                    <span class="calendar-event__time">
                                        {{ appointment.time }}
                                    </span>
                                    <span class="calendar-event__title">
                                        {{ appointment.title }}
                                    </span>
                                </span>
                            </button>

                            <div
                                v-if="appointmentsForDay(day.key).length > 2"
                                class="calendar-day__more"
                                :aria-label="t('appointment.list.more', { count: appointmentsForDay(day.key).length - 2 })"
                                :title="t('appointment.list.more', { count: appointmentsForDay(day.key).length - 2 })"
                            >
                                <v-icon size="14">mdi-dots-horizontal</v-icon>
                                <span>+{{ appointmentsForDay(day.key).length - 2 }}</span>
                            </div>
                        </div>
                    </section>
                </div>

                <div
                    v-else-if="calendarView === 'list'"
                    class="calendar-list"
                >
                    <div
                        v-if="listAppointmentGroups.length"
                        class="calendar-list__groups"
                    >
                        <section
                            v-for="group in listAppointmentGroups"
                            :key="group.key"
                            class="calendar-list__day"
                        >
                            <header class="calendar-list__day-header">
                                <div class="calendar-list__weekday">
                                    {{ formatDate(group.date, { weekday: 'long' }) }}
                                </div>

                                <div class="calendar-list__date">
                                    {{ formatDate(group.date, {
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    }) }}
                                </div>

                                <span class="calendar-list__count">
                                    {{ group.appointments.length }}
                                    {{ group.appointments.length === 1 ? t('appointment.list.countOne') : t('appointment.list.countOther') }}
                                </span>
                            </header>

                            <div class="calendar-list__appointments">
                                <button
                                    v-for="appointment in group.appointments"
                                    :key="appointment.id"
                                    type="button"
                                    class="calendar-list__appointment"
                                    @click="openAppointmentDetails(appointment)"
                                >
                                    <span class="calendar-list__time">
                                        {{ appointment.time }}
                                        <span>– {{ appointment.endTime }}</span>
                                    </span>

                                    <span
                                        class="calendar-list__color"
                                        :style="{
                                            backgroundColor:
                                                calendarFor(appointment.calendarId)?.color
                                                ?? 'currentColor',
                                        }"
                                    />

                                    <span class="calendar-list__content">
                                        <strong class="calendar-list__title">
                                            {{ appointment.title }}
                                        </strong>

                                        <span class="calendar-list__meta">
                                            <span class="calendar-list__meta-item">
                                                <v-icon size="14">mdi-calendar-blank-outline</v-icon>
                                                {{ calendarFor(appointment.calendarId)?.name }}
                                            </span>

                                            <span
                                                v-if="appointment.location"
                                                class="calendar-list__meta-item"
                                            >
                                                <v-icon size="14">mdi-map-marker-outline</v-icon>
                                                {{ appointment.location }}
                                            </span>

                                            <span class="calendar-list__meta-item">
                                                <v-icon size="14">mdi-account-group-outline</v-icon>
                                                {{ appointment.participants.join(', ') }}
                                            </span>
                                        </span>

                                        <span class="calendar-list__chips">
                                            <v-chip
                                                :color="appointment.visibility === 'public'
                                                    ? 'success'
                                                    : appointment.visibility === 'protected'
                                                        ? 'info'
                                                        : 'warning'"
                                                size="x-small"
                                                variant="tonal"
                                            >
                                                {{ t(`appointment.visibility.${appointment.visibility}`) }}
                                            </v-chip>

                                            <v-chip
                                                :color="appointment.canEdit ? 'primary' : 'warning'"
                                                size="x-small"
                                                variant="tonal"
                                            >
                                                {{ t(appointment.canEdit ? 'appointment.permissions.write' : 'appointment.permissions.writeDenied') }}
                                            </v-chip>

                                            <v-chip
                                                :color="appointment.canComment ? 'info' : 'warning'"
                                                size="x-small"
                                                variant="tonal"
                                            >
                                                {{ t(appointment.canComment ? 'appointment.permissions.comment' : 'appointment.permissions.commentDenied') }}
                                            </v-chip>
                                        </span>
                                    </span>

                                    <v-icon
                                        class="calendar-list__arrow"
                                        size="18"
                                    >
                                        mdi-chevron-right
                                    </v-icon>
                                </button>
                            </div>
                        </section>
                    </div>

                    <div
                        v-else
                        class="calendar-list__empty"
                    >
                        <v-icon size="36" color="secondary">
                            mdi-calendar-blank-outline
                        </v-icon>

                        <strong>{{ t('appointment.list.emptyPeriodTitle') }}</strong>

                        <span>
                            {{ t('appointment.list.emptyPeriodDescription') }}
                        </span>
                    </div>
                </div>

                <div
                    v-else
                    ref="timeViewScrollContainer"
                    class="calendar-time-view"
                    :class="`calendar-time-view--${calendarView}`"
                >
                    <div class="calendar-time-view__header">
                        <div class="calendar-time-view__axis-spacer" />
                        <button
                            v-for="day in viewDays"
                            :key="day.key"
                            type="button"
                            class="calendar-time-view__day-heading"
                            :class="{
                                'calendar-time-view__day-heading--today': day.isToday,
                                'calendar-time-view__day-heading--selected': day.isSelected,
                            }"
                            @click="handleDayClick(day)"
                        >
                            <span>{{ formatDate(day.date, { weekday: 'short' }) }}</span>
                            <strong>{{ day.day }}</strong>
                        </button>
                    </div>

                    <div class="calendar-time-view__body">
                        <div class="calendar-time-view__axis">
                            <div
                                v-for="hour in hours"
                                :key="hour"
                                class="calendar-time-view__hour-label"
                            >
                                {{ String(hour).padStart(2, '0') }}:00
                            </div>
                        </div>

                        <section
                            v-for="day in viewDays"
                            :key="day.key"
                            class="calendar-time-view__day calendar-day"
                            :class="{
                                'calendar-day--today': day.isToday,
                                'calendar-day--selected': day.isSelected,
                            }"
                            :aria-label="formatDate(day.date, {
                                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                            })"
                            @click="handleDayClick(day)"
                        >
                            <button
                                v-for="appointment in appointmentsForDay(day.key)"
                                :key="appointment.id"
                                type="button"
                                class="calendar-time-view__event"
                                :style="appointmentTimelineStyle(appointment, appointmentsForDay(day.key))"
                                @click.stop="openAppointmentDetails(appointment)"
                            >
                                <span class="calendar-time-view__event-time">
                                    {{ appointment.time }} – {{ appointment.endTime }}
                                </span>
                                <strong>{{ appointment.title }}</strong>
                                <small>{{ calendarFor(appointment.calendarId)?.name }}</small>
                            </button>
                        </section>
                    </div>
                </div>
            </v-card>
        </main>
</template>
