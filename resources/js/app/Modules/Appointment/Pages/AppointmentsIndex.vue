<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@Core/Layouts/AppLayout.vue';

type CalendarView = 'day' | 'week' | 'month' | 'list';

interface Calendar {
    id: string;
    name: string;
    color: string;
    enabled: boolean;
}

type AppointmentVisibility = 'public' | 'protected' | 'private';

interface Appointment {
    id: string;
    title: string;
    date: string;
    time: string;
    endTime: string;
    calendarId: string;
    location: string;
    description?: string;
    participants: string[];
    visibility: AppointmentVisibility;
    canEdit: boolean;
    canComment: boolean;
}

interface CalendarDay {
    date: Date;
    key: string;
    day: number;
    inCurrentMonth: boolean;
    isToday: boolean;
    isSelected: boolean;
}

const today = new Date();

function dateKey(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function parseDate(key: string): Date {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
}

function formatDate(
    date: Date,
    options: Intl.DateTimeFormatOptions,
): string {
    return new Intl.DateTimeFormat('de-DE', options).format(date);
}

function addDays(date: Date, amount: number): Date {
    const result = new Date(date);
    result.setDate(result.getDate() + amount);
    return result;
}

const todayKey = dateKey(today);
const selectedDate = ref(todayKey);

const displayedDate = ref(
    new Date(today.getFullYear(), today.getMonth(), 1),
);

const calendarView = ref<CalendarView>('month');
const sidebarPosition = ref<'left' | 'right'>('right');

interface ControllerCalendar {
    id: string | number;
    name: string;
    color?: string | null;
    visibility?: string;
    commentsEnabled?: boolean;
    canWrite?: boolean;
    canManage?: boolean;
}

interface ControllerAppointment {
    id: string | number;
    title: string;
    description?: string | null;
    startAt?: string | null;
    endAt?: string | null;
    location?: string | null;
    visibility?: AppointmentVisibility;
    commentsEnabled?: boolean;
    sourceCalendar?: { id: string | number; name: string } | null;
    calendars?: Array<{ id: string | number; name: string }>;
    personParticipants?: Array<{ id: string | number | null; firstName?: string | null; lastName?: string | null }>;
    horseParticipants?: Array<{ id: string | number | null; name?: string | null }>;
    permissions?: { canWrite?: boolean; canComment?: boolean };
}

const props = defineProps<{
    context: { type: string; id: string | number; name: string };
    calendars: ControllerCalendar[];
    appointments: ControllerAppointment[];
}>();

function createCalendarColor(): string {
    const hue = Math.floor(Math.random() * 360);
    return `hsl(${hue} 38% 48%)`;
}

function toLocalDateTime(value?: string | null): Date | null {
    if (!value) return null;
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
}

function toDateKey(value?: string | null): string {
    const date = toLocalDateTime(value);
    return date ? dateKey(date) : todayKey;
}

function toTime(value?: string | null, fallback = '09:00'): string {
    const date = toLocalDateTime(value);
    return date
        ? `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
        : fallback;
}

const calendars = ref<Calendar[]>(props.calendars.map(calendar => ({
    id: String(calendar.id),
    name: calendar.name,
    color: calendar.color || createCalendarColor(),
    enabled: true,
})));

const appointments = ref<Appointment[]>(props.appointments.map(appointment => {
    const assignedCalendar = appointment.sourceCalendar
        ?? appointment.calendars?.[0]
        ?? null;
    const participants = [
        ...(appointment.personParticipants ?? []).map(person =>
            [person.firstName, person.lastName].filter(Boolean).join(' '),
        ),
        ...(appointment.horseParticipants ?? []).map(horse => horse.name ?? ''),
    ].filter(Boolean);

    return {
        id: String(appointment.id),
        title: appointment.title,
        date: toDateKey(appointment.startAt),
        time: toTime(appointment.startAt),
        endTime: toTime(appointment.endAt, '10:00'),
        calendarId: assignedCalendar ? String(assignedCalendar.id) : '',
        location: appointment.location ?? '',
        description: appointment.description ?? '',
        participants,
        visibility: appointment.visibility ?? 'protected',
        canEdit: appointment.permissions?.canWrite ?? false,
        canComment: appointment.permissions?.canComment ?? false,
    };
}));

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

interface AppointmentGroup {
    key: string;
    date: Date;
    appointments: Appointment[];
}

const listAppointmentGroups = computed<AppointmentGroup[]>(() => {
    const start = new Date(
        displayedDate.value.getFullYear(),
        displayedDate.value.getMonth(),
        displayedDate.value.getDate(),
    );

    const end = addDays(start, 28);

    const appointmentsInPeriod = visibleAppointments.value
        .filter(appointment => {
            const date = parseDate(appointment.date);

            return date >= start && date < end;
        })
        .sort((a, b) => {
            const dateComparison = a.date.localeCompare(b.date);

            return dateComparison !== 0
                ? dateComparison
                : a.time.localeCompare(b.time);
        });

    const groups = new Map<string, AppointmentGroup>();

    for (const appointment of appointmentsInPeriod) {
        let group = groups.get(appointment.date);

        if (!group) {
            group = {
                key: appointment.date,
                date: parseDate(appointment.date),
                appointments: [],
            };

            groups.set(appointment.date, group);
        }

        group.appointments.push(appointment);
    }

    return Array.from(groups.values());
});

const selectedDateObject = computed(() =>
    parseDate(selectedDate.value),
);

const selectedDateLabel = computed(() =>
    formatDate(selectedDateObject.value, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }),
);

const selectedDayAppointments = computed(() =>
    visibleAppointments.value
        .filter(appointment => appointment.date === selectedDate.value)
        .sort((a, b) => a.time.localeCompare(b.time)),
);

const monthLabel = computed(() =>
    formatDate(displayedDate.value, {
        month: 'long',
        year: 'numeric',
    }),
);

const weekdayLabels = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
const hours = Array.from({ length: 24 }, (_, index) => index);
const hourHeight = 40;
const timeViewScrollContainer = ref<HTMLElement | null>(null);

watch([calendarView, displayedDate], async ([view]) => {
    if (view !== 'day' && view !== 'week') {
        return;
    }

    await nextTick();

    if (timeViewScrollContainer.value) {
        const header = timeViewScrollContainer.value.querySelector<HTMLElement>(
            '.calendar-time-view__header',
        );
        timeViewScrollContainer.value.scrollTop =
            (header?.offsetHeight ?? 0) + 5 * hourHeight;
    }
});

const viewDays = computed<CalendarDay[]>(() => {
    const displayed = new Date(displayedDate.value);

    const firstOfMonth = new Date(
        displayed.getFullYear(),
        displayed.getMonth(),
        1,
    );

    let start: Date;
    let count: number;

    if (calendarView.value === 'day') {
        start = displayed;
        count = 1;
    } else if (calendarView.value === 'week') {
        const offset = (displayed.getDay() + 6) % 7;
        start = addDays(displayed, -offset);
        count = 7;
    } else {
        const offset = (firstOfMonth.getDay() + 6) % 7;
        const daysInMonth = new Date(
            displayed.getFullYear(),
            displayed.getMonth() + 1,
            0,
        ).getDate();

        start = addDays(firstOfMonth, -offset);
        count = Math.ceil((offset + daysInMonth) / 7) * 7;
    }

    return Array.from({ length: count }, (_, index) => {
        const date = addDays(start, index);
        const key = dateKey(date);

        const inCurrentMonth =
            date.getMonth() === displayed.getMonth()
            && date.getFullYear() === displayed.getFullYear();

        return {
            date,
            key,
            day: date.getDate(),
            inCurrentMonth,
            // In month view, "today" is shown only inside the actual current month.
            isToday:
                key === todayKey
                && (calendarView.value !== 'month' || inCurrentMonth),
            // Selection is always an exact date match, never a day-number match.
            isSelected: key === selectedDate.value,
        };
    });
});

function getIsoWeekInfo(date: Date): { number: number; year: number } {
    const value = new Date(Date.UTC(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
    ));
    const day = value.getUTCDay() || 7;
    value.setUTCDate(value.getUTCDate() + 4 - day);
    const year = value.getUTCFullYear();
    const yearStart = new Date(Date.UTC(year, 0, 1));
    const number = Math.ceil((((value.getTime() - yearStart.getTime()) / 86400000) + 1) / 7);

    return { number, year };
}

const periodLabel = computed(() => {
    if (calendarView.value === 'day') {
        return formatDate(displayedDate.value, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    if (calendarView.value === 'list') {
        const first = new Date(
            displayedDate.value.getFullYear(),
            displayedDate.value.getMonth(),
            displayedDate.value.getDate(),
        );
        const last = addDays(first, 27);

        return `${formatDate(first, {
            day: 'numeric',
            month: 'long',
        })} – ${formatDate(last, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })}`;
    }

    if (calendarView.value === 'week') {
        const first = viewDays.value[0]?.date;
        const last = viewDays.value[6]?.date;

        if (!first || !last) {
            return '';
        }

        const sameMonth =
            first.getMonth() === last.getMonth()
            && first.getFullYear() === last.getFullYear();
        const firstMonth = formatDate(first, {
            month: sameMonth ? 'long' : 'short',
        });
        const lastMonth = formatDate(last, { month: 'short' });
        const monthLabel = sameMonth
            ? firstMonth
            : `${firstMonth} – ${lastMonth}`;
        const weekInfo = getIsoWeekInfo(first);

        return `${monthLabel} ${weekInfo.year} · Woche ${weekInfo.number}`;
    }

    return monthLabel.value;
});

function appointmentsForDay(key: string): Appointment[] {
    return visibleAppointments.value
        .filter(appointment => appointment.date === key)
        .sort((a, b) => a.time.localeCompare(b.time));
}

function timeToMinutes(time: string): number {
    const [hours, minutes] = time.split(':').map(Number);
    return hours * 60 + minutes;
}

function appointmentTimelineStyle(
    appointment: Appointment,
    dayAppointments: Appointment[],
): Record<string, string> {
    const start = timeToMinutes(appointment.time);
    const end = Math.max(start + 15, timeToMinutes(appointment.endTime));

    // Build the connected overlap group so only appointments that collide
    // share the available horizontal space.
    const sorted = [...dayAppointments].sort((a, b) =>
        timeToMinutes(a.time) - timeToMinutes(b.time)
        || timeToMinutes(a.endTime) - timeToMinutes(b.endTime),
    );
    const groups: Appointment[][] = [];
    let currentGroup: Appointment[] = [];
    let groupEnd = -1;

    for (const item of sorted) {
        const itemStart = timeToMinutes(item.time);
        const itemEnd = Math.max(itemStart + 15, timeToMinutes(item.endTime));

        if (currentGroup.length && itemStart >= groupEnd) {
            groups.push(currentGroup);
            currentGroup = [];
            groupEnd = -1;
        }

        currentGroup.push(item);
        groupEnd = Math.max(groupEnd, itemEnd);
    }

    if (currentGroup.length) {
        groups.push(currentGroup);
    }

    const group = groups.find(items => items.some(item => item.id === appointment.id)) ?? [appointment];
    const lanes: Array<{ end: number; items: Appointment[] }> = [];
    const laneById = new Map<number, number>();

    for (const item of group) {
        const itemStart = timeToMinutes(item.time);
        const itemEnd = Math.max(itemStart + 15, timeToMinutes(item.endTime));
        let laneIndex = lanes.findIndex(lane => lane.end <= itemStart);

        if (laneIndex === -1) {
            laneIndex = lanes.length;
            lanes.push({ end: itemEnd, items: [] });
        }

        lanes[laneIndex].end = itemEnd;
        lanes[laneIndex].items.push(item);
        laneById.set(item.id, laneIndex);
    }

    const laneCount = Math.max(1, lanes.length);
    const width = 100 / laneCount;
    const lane = laneById.get(appointment.id) ?? 0;
    const duration = Math.max(15, end - start);

    return {
        top: `${(start / 60) * hourHeight}px`,
        height: `${Math.max(22, (duration / 60) * hourHeight - 2)}px`,
        left: `calc(${lane * width}% + 3px)`,
        width: `calc(${width}% - 6px)`,
        borderLeftColor: calendarFor(appointment.calendarId)?.color ?? '#5276B8',
    };
}

function appointmentDuration(start: string, end: string): number {
    return Math.max(1, timeToMinutes(end) - timeToMinutes(start));
}

function addMinutesToTime(time: string, minutes: number): string {
    const total = (timeToMinutes(time) + minutes) % (24 * 60);
    const normalized = (total + 24 * 60) % (24 * 60);
    const hours = String(Math.floor(normalized / 60)).padStart(2, '0');
    const remainingMinutes = String(normalized % 60).padStart(2, '0');

    return `${hours}:${remainingMinutes}`;
}

function calendarFor(id: string): Calendar | undefined {
    return calendars.value.find(calendar => calendar.id === id);
}

function selectDate(day: CalendarDay): void {
    selectedDate.value = day.key;

    // Keep the displayed period anchored to the date the user clicked.
    displayedDate.value = calendarView.value === 'month'
        ? new Date(day.date.getFullYear(), day.date.getMonth(), 1)
        : new Date(day.date);
}

function handleDayClick(day: CalendarDay): void {
    if (day.key === selectedDate.value) {
        openAppointmentDialog();
        return;
    }

    selectDate(day);
}

function shiftPeriod(direction: number): void {
    const date = new Date(displayedDate.value);

    if (calendarView.value === 'day') {
        date.setDate(date.getDate() + direction);
    } else if (calendarView.value === 'week') {
        date.setDate(date.getDate() + direction * 7);
    } else if (calendarView.value === 'list') {
        date.setDate(date.getDate() + direction * 28);
    } else {
        date.setMonth(date.getMonth() + direction);
    }

    // Navigation changes the visible period, not the selected date.
    displayedDate.value = date;
}

function previousYear(): void {
    const date = new Date(displayedDate.value);
    date.setFullYear(date.getFullYear() - 1);
    displayedDate.value = date;
}

function nextYear(): void {
    const date = new Date(displayedDate.value);
    date.setFullYear(date.getFullYear() + 1);
    displayedDate.value = date;
}

function goToToday(): void {
    selectedDate.value = todayKey;

    // Month view is anchored to the first day of the current month.
    // Day and week views must be anchored to the actual current date,
    // otherwise their visible period remains at the first of the month.
    displayedDate.value = calendarView.value === 'month'
        ? new Date(today.getFullYear(), today.getMonth(), 1)
        : new Date(today.getFullYear(), today.getMonth(), today.getDate());
}

function changeView(view: CalendarView): void {
    // Keep every view focused on the selected date. If there is no selection,
    // fall back to today. Month view is anchored to the first of that month;
    // day and week views are anchored to the exact date.
    const anchorDate = parseDate(selectedDate.value || todayKey);

    calendarView.value = view;
    displayedDate.value = view === 'month'
        ? new Date(anchorDate.getFullYear(), anchorDate.getMonth(), 1)
        : new Date(anchorDate.getFullYear(), anchorDate.getMonth(), anchorDate.getDate());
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

// Calendar editing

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

// Appointment creation and details

const appointmentDialogOpen = ref(false);
const editingAppointmentId = ref<string | null>(null);
const appointmentDurationMinutes = ref(60);
const appointmentTitle = ref('');
const appointmentDate = ref(todayKey);
const appointmentTime = ref('09:00');
const appointmentEndTime = ref('10:00');
const appointmentCalendarId = ref('personal');
const appointmentLocation = ref('');
const appointmentDescription = ref('');

const detailDialogOpen = ref(false);
const selectedAppointment = ref<Appointment | null>(null);

function openAppointmentDetails(appointment: Appointment): void {
    selectedAppointment.value = appointment;
    detailDialogOpen.value = true;
}

function openEditAppointmentDialog(appointment: Appointment): void {
    editingAppointmentId.value = appointment.id;
    appointmentTitle.value = appointment.title;
    appointmentDate.value = appointment.date;
    appointmentTime.value = appointment.time;
    appointmentEndTime.value = appointment.endTime;
    appointmentDurationMinutes.value = appointmentDuration(
        appointment.time,
        appointment.endTime,
    );
    appointmentCalendarId.value = appointment.calendarId;
    appointmentLocation.value = appointment.location;
    appointmentDescription.value = appointment.description ?? '';

    detailDialogOpen.value = false;
    appointmentDialogOpen.value = true;
}

function updateAppointmentStartTime(value: string | null): void {
    if (!value) {
        return;
    }

    appointmentTime.value = value;
    appointmentEndTime.value = addMinutesToTime(
        value,
        appointmentDurationMinutes.value,
    );
}

function updateAppointmentEndTime(value: string | null): void {
    if (!value) {
        return;
    }

    appointmentEndTime.value = value;
    const duration = timeToMinutes(value) - timeToMinutes(appointmentTime.value);

    if (duration > 0) {
        appointmentDurationMinutes.value = duration;
    }
}

function openNativePicker(event: MouseEvent): void {
    const icon = event.currentTarget as HTMLElement | null;
    const input = icon?.closest('.v-input')?.querySelector('input');

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    if (typeof input.showPicker === 'function') {
        input.showPicker();
        return;
    }

    input.focus();
    input.click();
}

function openAppointmentDialog(): void {
    editingAppointmentId.value = null;
    appointmentDurationMinutes.value = 60;
    appointmentTitle.value = '';
    appointmentDate.value = selectedDate.value;
    appointmentTime.value = '09:00';
    appointmentEndTime.value = '10:00';

    appointmentCalendarId.value =
        calendars.value.find(calendar => calendar.enabled)?.id
        ?? calendars.value[0]?.id
        ?? '';

    appointmentLocation.value = '';
    appointmentDescription.value = '';

    appointmentDialogOpen.value = true;
}

function saveAppointment(): void {
    if (
        !appointmentTitle.value.trim()
        || !appointmentCalendarId.value
        || !appointmentDate.value
        || timeToMinutes(appointmentEndTime.value) <= timeToMinutes(appointmentTime.value)
    ) {
        return;
    }

    const appointmentData = {
        title: appointmentTitle.value.trim(),
        date: appointmentDate.value,
        time: appointmentTime.value,
        endTime: appointmentEndTime.value,
        calendarId: appointmentCalendarId.value,
        location: appointmentLocation.value.trim(),
        description: appointmentDescription.value.trim(),
    };

    if (editingAppointmentId.value !== null) {
        const existingAppointment = appointments.value.find(
            appointment => appointment.id === editingAppointmentId.value,
        );

        if (existingAppointment) {
            Object.assign(existingAppointment, appointmentData);
        }
    } else {
        appointments.value.push({
            id: String(Date.now()),
            ...appointmentData,
        });
    }

    const date = parseDate(appointmentDate.value);

    selectedDate.value = appointmentDate.value;

    displayedDate.value = calendarView.value === 'month'
        ? new Date(date.getFullYear(), date.getMonth(), 1)
        : new Date(date);

    const calendar = calendarFor(appointmentCalendarId.value);

    if (calendar) {
        calendar.enabled = true;
    }

    appointmentDialogOpen.value = false;
}

function deleteAppointment(id: string): void {
    appointments.value = appointments.value.filter(
        appointment => appointment.id !== id,
    );

    detailDialogOpen.value = false;
    selectedAppointment.value = null;
}
</script>

<template>
    <Head title="Kalender" />

    <AppLayout>
        <div class="appointment-demo sm-page">
            <header class="page-header">
                <div>
                    <div class="page-eyebrow">TERMINVERWALTUNG</div>
                    <h1>Kalender</h1>
                    <p>Alle Termine und Kalender im Überblick.</p>
                </div>

                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="openAppointmentDialog"
                >
                    Neuer Termin
                </v-btn>
            </header>

            <div class="calendar-toolbar">
                <h2>Kalenderübersicht</h2>

                <div class="sidebar-position">
                    <span>Sidebar-Position</span>

                    <v-btn-toggle
                        v-model="sidebarPosition"
                        mandatory
                        density="comfortable"
                        variant="outlined"
                    >
                        <v-btn value="left" icon="mdi-dock-left" />
                        <v-btn value="right" icon="mdi-dock-right" />
                    </v-btn-toggle>
                </div>
            </div>

            <div
                class="appointments-layout"
                :class="`appointments-layout--${sidebarPosition}`"
            >
                <main class="calendar-main">
                    <v-card class="calendar-card" variant="outlined">
                        <div class="calendar-card__header">
                            <div>
                                <h3>{{ periodLabel }}</h3>
                                <p>
                                    {{ calendarView === 'day'
                                        ? 'Tagesansicht'
                                        : calendarView === 'week'
                                            ? 'Wochenansicht'
                                            : 'Monatsübersicht'
                                    }}
                                </p>
                            </div>

                            <div class="calendar-controls">
                                <div class="calendar-navigation">
                                    <v-btn
                                        icon="mdi-chevron-double-left"
                                        variant="text"
                                        size="small"
                                        aria-label="Vorheriges Jahr"
                                        @click="previousYear"
                                    />

                                    <v-btn
                                        icon="mdi-chevron-left"
                                        variant="text"
                                        aria-label="Vorheriger Zeitraum"
                                        @click="shiftPeriod(-1)"
                                    />

                                    <v-btn
                                        variant="outlined"
                                        size="small"
                                        @click="goToToday"
                                    >
                                        Heute
                                    </v-btn>

                                    <v-btn
                                        icon="mdi-chevron-right"
                                        variant="text"
                                        aria-label="Nächster Zeitraum"
                                        @click="shiftPeriod(1)"
                                    />

                                    <v-btn
                                        icon="mdi-chevron-double-right"
                                        variant="text"
                                        size="small"
                                        aria-label="Nächstes Jahr"
                                        @click="nextYear"
                                    />
                                </div>

                                <v-btn-toggle
                                    :model-value="calendarView"
                                    mandatory
                                    density="comfortable"
                                    color="primary"
                                    variant="outlined"
                                    @update:model-value="changeView"
                                >
                                    <v-btn value="day">Tag</v-btn>
                                    <v-btn value="week">Woche</v-btn>
                                    <v-btn value="month">Monat</v-btn>
                                    <v-btn value="list">Liste</v-btn>
                                </v-btn-toggle>
                            </div>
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
                                        :aria-label="`${appointmentsForDay(day.key).length - 2} weitere Termine`"
                                        :title="`${appointmentsForDay(day.key).length - 2} weitere Termine`"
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
                                            {{ group.appointments.length === 1 ? 'Termin' : 'Termine' }}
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
                                                        {{ appointment.visibility }}
                                                    </v-chip>

                                                    <v-chip
                                                        :color="appointment.canEdit ? 'primary' : 'warning'"
                                                        size="x-small"
                                                        variant="tonal"
                                                    >
                                                        {{ appointment.canEdit ? 'Bearbeiten erlaubt' : 'Bearbeiten nicht erlaubt' }}
                                                    </v-chip>

                                                    <v-chip
                                                        :color="appointment.canComment ? 'info' : 'warning'"
                                                        size="x-small"
                                                        variant="tonal"
                                                    >
                                                        {{ appointment.canComment ? 'Kommentieren erlaubt' : 'Kommentieren nicht erlaubt' }}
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

                                <strong>Keine Termine in diesem Zeitraum</strong>

                                <span>
                                    Für die kommenden vier Wochen sind in den ausgewählten Kalendern
                                    keine Termine eingetragen.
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

                <aside class="calendar-sidebar">
                    <section class="sidebar-section selected-day-section">
                        <div class="sidebar-section__header">
                            <div>
                                <div class="sidebar-eyebrow">TAGESÜBERSICHT</div>
                                <h3>{{ selectedDateLabel }}</h3>
                            </div>

                            <v-btn
                                icon="mdi-plus"
                                size="small"
                                variant="tonal"
                                color="primary"
                                aria-label="Termin hinzufügen"
                                @click="openAppointmentDialog"
                            />
                        </div>

                        <div
                            v-if="selectedDayAppointments.length"
                            class="appointment-list"
                        >
                            <button
                                v-for="appointment in selectedDayAppointments"
                                :key="appointment.id"
                                type="button"
                                class="appointment-item"
                                @click="openAppointmentDetails(appointment)"
                            >
                                <div class="appointment-item__content">
                                    <div class="appointment-item__time">
                                        {{ appointment.time }} – {{ appointment.endTime }}
                                    </div>

                                    <h4>{{ appointment.title }}</h4>

                                    <div class="appointment-item__meta">
                                        {{ calendarFor(appointment.calendarId)?.name }}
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
                            <p>Keine Termine an diesem Tag.</p>
                            <v-btn
                                size="small"
                                variant="text"
                                color="primary"
                                @click="openAppointmentDialog"
                            >
                                Termin hinzufügen
                            </v-btn>
                        </div>
                    </section>

                    <v-divider />

                    <section class="sidebar-section">
                        <div class="sidebar-section__header">
                            <div>
                                <div class="sidebar-eyebrow">KALENDER</div>
                                <h3>Meine Kalender</h3>
                            </div>

                            <v-btn
                                icon="mdi-plus"
                                size="small"
                                variant="tonal"
                                aria-label="Kalender hinzufügen"
                                @click="openAddCalendarDialog"
                            />
                        </div>

                        <div class="calendar-filter-actions">
                            <button type="button" @click="selectAllCalendars">
                                Alle auswählen
                            </button>
                            <span>·</span>
                            <button type="button" @click="deselectAllCalendars">
                                Keine auswählen
                            </button>
                        </div>

                        <div class="calendar-filter-list">
                            <div
                                v-for="calendar in calendars"
                                :key="calendar.id"
                                class="calendar-filter-item"
                            >
                                <label class="calendar-filter-item__selection">
                                    <input
                                        type="checkbox"
                                        :checked="calendar.enabled"
                                        @change="toggleCalendar(calendar.id)"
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
                                            aria-label="Kalender bearbeiten"
                                        />
                                    </template>

                                    <v-list density="compact">
                                        <v-list-item
                                            prepend-icon="mdi-pencil-outline"
                                            title="Kalender bearbeiten"
                                            @click="openEditCalendarDialog(calendar)"
                                        />
                                    </v-list>
                                </v-menu>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>

            <v-dialog v-model="appointmentDialogOpen" max-width="520">
                <v-card>
                    <v-card-title>{{ editingAppointmentId !== null ? 'Termin bearbeiten' : 'Neuer Termin' }}</v-card-title>

                    <v-card-text>
                        <v-text-field
                            v-model="appointmentTitle"
                            label="Titel"
                            variant="outlined"
                            autofocus
                        />

                        <v-text-field
                            v-model="appointmentDate"
                            label="Datum"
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
                                label="Beginn"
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
                                label="Ende"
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
                            label="Kalender"
                            variant="outlined"
                        />

                        <v-text-field
                            v-model="appointmentLocation"
                            label="Ort"
                            variant="outlined"
                        />

                        <v-textarea
                            v-model="appointmentDescription"
                            label="Beschreibung"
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
                            Abbrechen
                        </v-btn>
                        <v-btn
                            color="primary"
                            :disabled="!appointmentTitle.trim() || !appointmentCalendarId || !appointmentDate || timeToMinutes(appointmentEndTime) <= timeToMinutes(appointmentTime)"
                            @click="saveAppointment"
                        >
                            {{ editingAppointmentId !== null ? 'Änderungen speichern' : 'Speichern' }}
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
                                {{ selectedAppointment.visibility }}
                            </v-chip>

                            <v-chip
                                :color="selectedAppointment.canEdit ? 'primary' : 'warning'"
                                size="small"
                                variant="tonal"
                            >
                                {{ selectedAppointment.canEdit ? 'Bearbeiten erlaubt' : 'Bearbeiten nicht erlaubt' }}
                            </v-chip>

                            <v-chip
                                :color="selectedAppointment.canComment ? 'info' : 'warning'"
                                size="small"
                                variant="tonal"
                            >
                                {{ selectedAppointment.canComment ? 'Kommentieren erlaubt' : 'Kommentieren nicht erlaubt' }}
                            </v-chip>
                        </div>

                        <div
                            v-if="selectedAppointment.description"
                            class="detail-description"
                        >
                            <h4>Beschreibung</h4>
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
                            Bearbeiten
                        </v-btn>

                        <v-btn
                            color="error"
                            variant="text"
                            prepend-icon="mdi-delete-outline"
                            @click="deleteAppointment(selectedAppointment.id)"
                        >
                            Löschen
                        </v-btn>

                        <v-spacer />

                        <v-btn
                            color="primary"
                            variant="text"
                            @click="detailDialogOpen = false"
                        >
                            Schließen
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>

            <v-dialog v-model="calendarDialogOpen" max-width="420">
                <v-card>
                    <v-card-title>
                        {{ editingCalendarId ? 'Kalender bearbeiten' : 'Kalender hinzufügen' }}
                    </v-card-title>

                    <v-card-text>
                        <v-text-field
                            v-model="calendarName"
                            label="Kalendername"
                            variant="outlined"
                            autofocus
                            @keydown.enter="saveCalendar"
                        />

                        <div class="color-picker">
                            <span>Kalenderfarbe</span>

                            <div class="color-picker__options">
                                <button
                                    v-for="color in [
                                        '#5276B8',
                                        '#4C957A',
                                        '#C58B45',
                                        '#8873B7',
                                        '#B56C79',
                                        '#568F9E',
                                    ]"
                                    :key="color"
                                    type="button"
                                    class="color-picker__option"
                                    :class="{
                                        'color-picker__option--selected':
                                            calendarColor === color,
                                    }"
                                    :style="{ backgroundColor: color }"
                                    :aria-label="`Farbe ${color} auswählen`"
                                    @click="calendarColor = color"
                                />
                            </div>
                        </div>

                        <v-btn
                            v-if="editingCalendarId"
                            class="mt-5"
                            color="error"
                            variant="text"
                            prepend-icon="mdi-delete-outline"
                            @click="removeCalendar"
                        >
                            Kalender entfernen
                        </v-btn>
                    </v-card-text>

                    <v-card-actions>
                        <v-spacer />
                        <v-btn
                            variant="text"
                            @click="calendarDialogOpen = false"
                        >
                            Abbrechen
                        </v-btn>
                        <v-btn
                            color="primary"
                            :disabled="!calendarName.trim()"
                            @click="saveCalendar"
                        >
                            Speichern
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>
        </div>
    </AppLayout>
</template>
