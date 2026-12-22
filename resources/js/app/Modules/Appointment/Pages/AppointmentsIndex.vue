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

<style>
.appointment-demo {
    width: 100%;
    max-width: var(--sm-content-max-width);
    margin-inline: auto;
    padding: 28px 32px 40px;
    color: rgb(var(--v-theme-on-surface));
    font-size: 14px;
}

.appointment-demo * {
    box-sizing: border-box;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    margin-bottom: 32px;
}

.page-eyebrow,
.sidebar-eyebrow {
    margin-bottom: 6px;
    color: rgb(var(--v-theme-secondary));
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.1px;
}

.page-header h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 650;
    line-height: 1.3;
}

.page-header p {
    margin: 6px 0 0;
    color: rgb(var(--v-theme-secondary));
    font-size: 14px;
}

.calendar-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 16px;
}

.calendar-toolbar h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 650;
}

.sidebar-position {
    display: flex;
    align-items: center;
    gap: 12px;
    color: rgb(var(--v-theme-secondary));
    font-size: 13px;
}

.appointments-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    grid-template-areas: "calendar sidebar";
    align-items: start;
    gap: 20px;
}

.appointments-layout--left {
    grid-template-columns: 280px minmax(0, 1fr);
    grid-template-areas: "sidebar calendar";
}

.calendar-main {
    grid-area: calendar;
    min-width: 0;
}

.calendar-sidebar {
    grid-area: sidebar;
    min-width: 0;
    overflow: hidden;
    border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
    border-radius: 12px;
    background: rgb(var(--v-theme-surface));
}

.calendar-card {
    overflow: hidden;
    border-radius: 12px;
}

.calendar-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 22px 24px;
}

.calendar-card__header h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 650;
    text-transform: capitalize;
}

.calendar-card__header p {
    margin: 5px 0 0;
    color: rgb(var(--v-theme-secondary));
    font-size: 13px;
}

.calendar-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}

.calendar-navigation {
    display: flex;
    align-items: center;
    gap: 2px;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 6px;
    padding: 0 16px 16px;
}

.calendar-weekday {
    padding: 10px 0;
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
    font-weight: 650;
    text-align: center;
}

.calendar-day {
    display: flex;
    min-width: 0;
    min-height: 112px;
    flex-direction: column;
    overflow: hidden;
    border: 0;
    border-radius: var(--sm-radius-control);
    background: var(--sm-theme-surface-soft);
    cursor: pointer;
    transition: background-color 120ms ease, box-shadow 120ms ease;
}

.calendar-day:hover {
    box-shadow: inset 0 0 0 1px rgba(var(--v-theme-primary), 0.22);
}

/* Days outside the displayed month blend into the calendar card. */
.calendar-day--outside {
    background: transparent;
}

.calendar-day--outside .calendar-day__number {
    color: rgba(var(--v-theme-on-surface), 0.42);
}

/* Only the actual selected date in the displayed month is highlighted. */
.calendar-day--selected {
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary));
}

.calendar-day--selected:hover {
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary));
}

.calendar-day--today {
    box-shadow: inset 0 0 0 1px rgba(var(--v-theme-primary), 0.45);
}

.calendar-day--today .calendar-day__number {
    border-color: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-primary));
    font-weight: 700;
}

.calendar-day--selected .calendar-day__number {
    background: rgb(var(--v-theme-primary));
    color: white;
}

.calendar-day__header {
    display: flex;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 7px;
    pointer-events: none;
}

.calendar-day__weekday {
    display: none;
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
}

.calendar-day__number {
    display: flex;
    width: 30px;
    height: 30px;
    align-items: center;
    justify-content: center;
    border: 1px solid transparent;
    border-radius: 50%;
    font-size: 14px;
}

.calendar-day__appointments {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    gap: 4px;
    padding: 2px 5px 8px;
}

.calendar-event {
    display: flex;
    min-width: 0;
    align-items: flex-start;
    gap: 6px;
    padding: 5px 7px;
    border: 0;
    border-radius: 4px;
    background: transparent;
    color: rgb(var(--v-theme-on-surface));
    cursor: pointer;
    text-align: left;
}

.calendar-event:hover {
    background: rgba(var(--v-theme-on-surface), 0.045);
}

.calendar-event__dot {
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    margin-top: 4px;
    border-radius: 50%;
}

.calendar-event__content {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    gap: 2px;
}

.calendar-event__time {
    color: rgb(var(--v-theme-secondary));
    font-size: 11px;
    font-weight: 600;
}

.calendar-event__title {
    overflow: hidden;
    font-size: 12px;
    font-weight: 550;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.calendar-grid--day {
    grid-template-columns: minmax(0, 1fr);
    padding-bottom: 20px;
}

.calendar-grid--day .calendar-day {
    min-height: 360px;
}

.calendar-grid--day .calendar-day__header {
    justify-content: flex-start;
    padding: 14px 18px;
}

.calendar-grid--day .calendar-day__weekday {
    display: inline;
}

.calendar-grid--day .calendar-day__appointments {
    gap: 8px;
    padding: 8px 18px 18px;
}

.calendar-grid--day .calendar-event {
    max-width: 520px;
    padding: 12px 14px;
}

.calendar-grid--day .calendar-event__title {
    font-size: 14px;
}

.calendar-grid--week {
    align-items: stretch;
}

.calendar-grid--week .calendar-day {
    min-height: 260px;
}

.calendar-grid--week .calendar-day__weekday {
    display: inline;
}

.calendar-grid--month {
    grid-template-columns: repeat(7, minmax(0, 1fr));
}

.calendar-time-view {
    max-height: 570px;
    overflow: auto;
    padding: 0 16px 16px;
}

.calendar-time-view__header,
.calendar-time-view__body {
    display: grid;
    grid-template-columns: 48px repeat(var(--time-view-columns), minmax(0, 1fr));
    column-gap: 6px;
}

.calendar-time-view--day {
    --time-view-columns: 1;
}

.calendar-time-view--week {
    --time-view-columns: 7;
}

.calendar-time-view__header {
    position: sticky;
    z-index: 4;
    top: 0;
    padding-bottom: 8px;
    background: rgb(var(--v-theme-surface));
}

.calendar-time-view__day-heading {
    display: flex;
    min-width: 0;
    min-height: 44px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 0;
    border-radius: var(--sm-radius-control);
    background: var(--sm-theme-surface-soft);
    color: inherit;
    cursor: pointer;
}

.calendar-time-view__day-heading:hover {
    background: rgba(var(--v-theme-on-surface), 0.045);
    box-shadow: inset 0 0 0 1px rgba(var(--v-theme-primary), 0.22);
}

.calendar-time-view__day-heading span {
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
}

.calendar-time-view__day-heading strong {
    display: grid;
    width: 28px;
    height: 28px;
    place-items: center;
    border: 1px solid transparent;
    border-radius: 50%;
    font-size: 13px;
}

.calendar-time-view__day-heading--today strong {
    border-color: rgb(var(--v-theme-primary));
    color: rgb(var(--v-theme-primary));
}

.calendar-time-view__day-heading--selected strong {
    background: rgb(var(--v-theme-primary));
    color: white;
}

.calendar-time-view__axis,
.calendar-time-view__day {
    position: relative;
    min-width: 0;
    height: calc(24 * var(--time-view-hour-height));
}

.calendar-time-view__axis {
    --time-view-hour-height: 40px;
}

.calendar-time-view__hour-label {
    height: var(--time-view-hour-height);
    padding-right: 7px;
    color: rgb(var(--v-theme-secondary));
    font-size: 10px;
    text-align: right;
    transform: translateY(-6px);
}

.calendar-time-view__day {
    --time-view-hour-height: 40px;
    display: block;
    min-height: 0;
    height: calc(24 * var(--time-view-hour-height));
    padding: 0;
    overflow: hidden;
    border-radius: var(--sm-radius-control);
    background: var(--sm-theme-surface-soft);
    cursor: default;
}

.calendar-time-view__day:hover {
    box-shadow: none;
}

.calendar-time-view--week .calendar-time-view__day {
    cursor: pointer;
    transition: box-shadow 120ms ease, background-color 120ms ease;
}

.calendar-time-view--week .calendar-time-view__day:hover {
    box-shadow: inset 0 0 0 1px rgba(var(--v-theme-primary), 0.22);
}

/* Reuse the month-view state classes without a separate time-view treatment. */
.calendar-time-view__day.calendar-day--today {
    box-shadow: inset 0 0 0 1px rgba(var(--v-theme-primary), 0.45);
}

.calendar-time-view__day.calendar-day--selected {
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary));
}

.calendar-time-view--week .calendar-time-view__day.calendar-day--selected {
    box-shadow: inset 0 0 0 2px rgb(var(--v-theme-primary));
}

.calendar-time-view__event {
    position: absolute;
    z-index: 2;
    right: 3px;
    left: 3px;
    display: flex;
    min-width: 0;
    min-height: 20px;
    flex-direction: column;
    overflow: hidden;
    padding: 4px 6px;
    border: 0;
    border-left: 3px solid;
    border-radius: 4px;
    background: rgba(var(--v-theme-primary), 0.10);
    color: rgb(var(--v-theme-on-surface));
    cursor: pointer;
    text-align: left;
}

.calendar-time-view__event:hover {
    filter: brightness(0.96);
}

.calendar-time-view__event-time,
.calendar-time-view__event small {
    overflow: hidden;
    color: rgb(var(--v-theme-secondary));
    font-size: 10px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.calendar-time-view__event strong {
    overflow: hidden;
    font-size: 11px;
    font-weight: 650;
    line-height: 1.3;
    text-overflow: ellipsis;
}

.sidebar-section {
    padding: 20px;
}

.sidebar-section__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.sidebar-section__header h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 650;
    line-height: 1.4;
}

.sidebar-eyebrow {
    margin-bottom: 5px;
    font-size: 10px;
}

.appointment-list {
    display: flex;
    flex-direction: column;
    margin-top: 12px;
}

.appointment-item {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 0;
    border: 0;
    border-bottom: 1px solid rgba(var(--v-border-color), 0.35);
    background: transparent;
    color: inherit;
    cursor: pointer;
    text-align: left;
}

.appointment-item:last-child {
    border-bottom: 0;
}

.appointment-item:hover .appointment-item__arrow {
    color: rgb(var(--v-theme-primary));
}

.appointment-item__content {
    min-width: 0;
    flex: 1;
}

.appointment-item__time {
    margin-bottom: 5px;
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
    font-weight: 600;
}

.appointment-item h4 {
    margin: 0 0 6px;
    font-size: 14px;
    font-weight: 650;
}

.appointment-item__meta {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 4px;
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
}

.appointment-item__arrow {
    flex: 0 0 auto;
    color: rgb(var(--v-theme-secondary));
}

.empty-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 28px 12px 12px;
    text-align: center;
}

.empty-day p {
    margin: 12px 0 5px;
    color: rgb(var(--v-theme-secondary));
    font-size: 13px;
}

.calendar-filter-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: 14px;
    color: rgb(var(--v-theme-secondary));
    font-size: 12px;
}

.calendar-filter-actions button {
    padding: 2px 0;
    background: transparent;
    color: rgb(var(--v-theme-primary));
    cursor: pointer;
    font: inherit;
}

.calendar-filter-list {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-top: 15px;
}

.calendar-filter-item {
    display: flex;
    min-height: 38px;
    align-items: center;
    gap: 8px;
}

.calendar-filter-item__selection {
    display: flex;
    min-width: 0;
    flex: 1;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}

.calendar-filter-item__selection input {
    width: 16px;
    height: 16px;
    margin: 0;
    accent-color: rgb(var(--v-theme-primary));
    cursor: pointer;
}

.calendar-filter-item__color {
    width: 10px;
    height: 10px;
    flex: 0 0 auto;
    border-radius: 50%;
}

.calendar-filter-item__name {
    overflow: hidden;
    flex: 1;
    font-size: 13px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.dialog-time-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

/* Use one consistent picker trigger in the Vuetify append-inner area. */
.appointment-picker-field input[type="date"],
.appointment-picker-field input[type="time"] {
    -webkit-appearance: none !important;
    appearance: none !important;
    box-sizing: border-box;
    flex: 1 1 0%;
    min-width: 0;
    width: 100%;
}

/* Chromium and Safari render their native picker button through this pseudo-element. */
.appointment-picker-field input[type="date"]::-webkit-calendar-picker-indicator,
.appointment-picker-field input[type="time"]::-webkit-calendar-picker-indicator {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    opacity: 0 !important;
    pointer-events: none !important;
    -webkit-appearance: none !important;
}

/* Hide additional WebKit date/time controls where a browser exposes them. */
.appointment-picker-field input[type="date"]::-webkit-inner-spin-button,
.appointment-picker-field input[type="date"]::-webkit-clear-button,
.appointment-picker-field input[type="time"]::-webkit-inner-spin-button,
.appointment-picker-field input[type="time"]::-webkit-clear-button {
    display: none !important;
    -webkit-appearance: none !important;
}

/* Firefox uses a separate pseudo-element for its native calendar indicator. */
.appointment-picker-field input[type="date"]::-moz-calendar-picker-indicator,
.appointment-picker-field input[type="time"]::-moz-calendar-picker-indicator {
    display: none !important;
    opacity: 0 !important;
    pointer-events: none !important;
}

.appointment-picker-field .v-field__append-inner {
    align-self: stretch;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex: 0 0 auto;
    margin-inline-start: auto;
}

.appointment-picker-trigger {
    cursor: pointer;
    opacity: var(--v-medium-emphasis-opacity);
}

.appointment-picker-trigger:hover {
    opacity: 1;
}

.detail-dialog__title {
    padding: 24px 24px 12px;
    font-size: 20px;
}

.detail-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 15px;
    font-size: 14px;
}

.detail-row .v-icon {
    color: rgb(var(--v-theme-secondary));
}

.detail-description {
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid rgba(var(--v-border-color), 0.25);
}

.detail-description h4 {
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: 650;
}

.detail-description p {
    margin: 0;
    color: rgb(var(--v-theme-secondary));
    font-size: 14px;
    line-height: 1.6;
    white-space: pre-line;
}

.color-picker {
    display: flex;
    flex-direction: column;
    gap: 12px;
    font-size: 14px;
}

.color-picker__options {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.color-picker__option {
    width: 30px;
    height: 30px;
    border: 2px solid transparent;
    border-radius: 50%;
    cursor: pointer;
}

.color-picker__option--selected {
    outline: 2px solid rgb(var(--v-theme-primary));
    outline-offset: 3px;
}

@media (max-width: 1100px) {
    .appointments-layout {
        grid-template-columns: minmax(0, 1fr) 260px;
    }

    .appointments-layout--left {
        grid-template-columns: 260px minmax(0, 1fr);
    }

    .calendar-day {
        min-height: 90px;
    }

    .calendar-grid--week .calendar-day {
        min-height: 220px;
    }
}

@media (max-width: 800px) {
    .appointment-demo {
        padding: 20px 16px 32px;
    }

    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .calendar-toolbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .appointments-layout,
    .appointments-layout--left {
        grid-template-columns: minmax(0, 1fr);
        grid-template-areas:
            "calendar"
            "sidebar";
    }

    .calendar-card__header {
        align-items: flex-start;
        flex-direction: column;
    }

    .calendar-controls {
        width: 100%;
        justify-content: space-between;
    }

    .calendar-day {
        min-height: 72px;
    }

    .calendar-grid--week .calendar-day {
        min-height: 180px;
    }

    .calendar-day__appointments {
        padding-right: 3px;
        padding-left: 3px;
    }

    .calendar-event {
        padding: 4px;
    }

    .calendar-event__title {
        font-size: 11px;
    }
}

@media (max-width: 480px) {
    .calendar-controls {
        align-items: flex-start;
        flex-direction: column;
    }

    .calendar-navigation {
        width: 100%;
        justify-content: space-between;
    }

    .calendar-grid {
        padding-right: 5px;
        padding-left: 5px;
        gap: 4px;
    }

    .calendar-day {
        min-height: 60px;
    }

    .calendar-day__number {
        width: 26px;
        height: 26px;
        font-size: 12px;
    }

    .calendar-event {
        gap: 4px;
        padding: 3px;
    }

    .calendar-event__dot {
        width: 6px;
        height: 6px;
        flex-basis: 6px;
        margin-top: 3px;
    }

    .calendar-event__time {
        font-size: 10px;
    }

    .calendar-event__title {
        font-size: 10px;
    }

    .calendar-grid--week {
        overflow-x: auto;
        grid-template-columns: repeat(7, minmax(115px, 1fr));
    }

    .calendar-time-view {
        padding-right: 8px;
        padding-left: 8px;
    }

    .calendar-time-view--week .calendar-time-view__header,
    .calendar-time-view--week .calendar-time-view__body {
        min-width: 820px;
    }

    .calendar-grid--week .calendar-day {
        min-height: 180px;
    }

    .dialog-time-fields {
        grid-template-columns: 1fr;
        gap: 0;
    }
}


/************************************************
List view specific
*************************************************/
/* Four-week appointment list */
.calendar-list {
    min-height: 420px;
    padding: 8px 24px 24px;
    overflow-y: auto;
}

.calendar-list__groups {
    display: flex;
    flex-direction: column;
}

.calendar-list__day {
    padding: 20px 0 16px;
}

.calendar-list__day + .calendar-list__day {
    border-top: 1px solid var(--sm-border-color, rgba(128, 128, 128, 0.18));
}

.calendar-list__day-header {
    display: flex;
    align-items: baseline;
    gap: 9px;
    margin-bottom: 10px;
}

.calendar-list__weekday {
    font-size: 13px;
    font-weight: 600;
    color: var(--sm-text-primary, inherit);
}

.calendar-list__date {
    font-size: 13px;
    color: var(--sm-text-secondary, #777);
}

.calendar-list__count {
    margin-left: auto;
    font-size: 11px;
    color: var(--sm-text-secondary, #888);
}

.calendar-list__appointments {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.calendar-list__appointment {
    display: flex;
    align-items: center;
    gap: 14px;
    width: 100%;
    min-height: 58px;
    padding: 9px 12px;
    border-radius: 8px;
    border: 0;
    background: transparent;
    color: inherit;
    text-align: left;
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.calendar-list__appointment:hover {
    background: rgba(128, 128, 128, 0.08);
}

.calendar-list__time {
    flex: 0 0 105px;
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.calendar-list__time span {
    font-weight: 400;
    color: var(--sm-text-secondary, #888);
}

.calendar-list__color {
    flex: 0 0 3px;
    align-self: stretch;
    min-height: 32px;
    border-radius: 3px;
}

.calendar-list__content {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    gap: 4px;
}

.calendar-list__title {
    overflow: hidden;
    font-size: 13px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.calendar-list__meta {
    overflow: hidden;
    font-size: 11px;
    color: var(--sm-text-secondary, #888);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.calendar-list__separator {
    padding: 0 4px;
}

.calendar-list__arrow {
    flex: 0 0 auto;
    color: var(--sm-text-secondary, #999);
    opacity: 0;
    transition: opacity 0.15s ease;
}

.calendar-list__appointment:hover .calendar-list__arrow {
    opacity: 1;
}

.calendar-list__empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    min-height: 360px;
    padding: 32px;
    text-align: center;
}

.calendar-list__empty strong {
    font-size: 14px;
}

.calendar-list__empty span {
    max-width: 320px;
    font-size: 12px;
    line-height: 1.6;
    color: var(--sm-text-secondary, #888);
}

@media (max-width: 700px) {
    .calendar-list {
        padding-right: 12px;
        padding-left: 12px;
    }

    .calendar-list__appointment {
        gap: 9px;
        padding-right: 6px;
        padding-left: 6px;
    }

    .calendar-list__time {
        flex-basis: 88px;
        font-size: 11px;
    }

    .calendar-list__arrow {
        opacity: 1;
    }
}
.calendar-list__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 5px 16px;
    overflow: visible;
    white-space: normal;
}

.calendar-list__meta-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-width: 0;
}

.calendar-list__meta-item .v-icon {
    flex: 0 0 auto;
}

.calendar-list__chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-top: 5px;
}

.detail-permissions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 22px;
}



.calendar-grid--month {
    grid-template-columns: repeat(7, minmax(0, 1fr));
    grid-template-rows: auto;
    grid-auto-rows: 132px;
}

.calendar-grid--month .calendar-day {
    min-height: 0;
    height: 132px;
}

.calendar-grid--month .calendar-day__appointments {
    min-height: 0;
    flex: 1;
    overflow: hidden;
    gap: 2px;
    padding: 2px 5px 5px;
}

.calendar-grid--month .calendar-event {
    min-height: 0;
    padding: 3px 5px;
    gap: 5px;
}

.calendar-grid--month .calendar-event__content {
    gap: 1px;
}

.calendar-grid--month .calendar-event__time {
    font-size: 10px;
    line-height: 1.2;
}

.calendar-grid--month .calendar-event__title {
    font-size: 11px;
    line-height: 1.2;
}

.calendar-day__more {
    display: flex;
    min-height: 18px;
    align-items: center;
    gap: 3px;
    padding: 0 5px;
    color: rgb(var(--v-theme-secondary));
    font-size: 10px;
    font-weight: 600;
    line-height: 1;
}
</style>
