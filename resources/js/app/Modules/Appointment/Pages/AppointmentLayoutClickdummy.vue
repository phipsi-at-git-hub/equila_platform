
<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@Core/Layouts/AppLayout.vue';

type CalendarView = 'day' | 'week' | 'month';

interface Calendar {
    id: string;
    name: string;
    color: string;
    enabled: boolean;
}

interface Appointment {
    id: number;
    title: string;
    date: string;
    time: string;
    endTime: string;
    calendarId: string;
    location: string;
    description?: string;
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

const calendars = ref<Calendar[]>([
    {
        id: 'personal',
        name: 'Persönlich',
        color: '#5276B8',
        enabled: true,
    },
    {
        id: 'stable',
        name: 'Gestüt Sonnenhof',
        color: '#4C957A',
        enabled: true,
    },
    {
        id: 'club',
        name: 'Reitverein',
        color: '#C58B45',
        enabled: true,
    },
]);

const appointments = ref<Appointment[]>([
    {
        id: 1,
        title: 'Tierarzt – Luna',
        date: dateKey(new Date(today.getFullYear(), today.getMonth(), 4)),
        time: '09:00',
        endTime: '10:00',
        calendarId: 'stable',
        location: 'Gestüt Sonnenhof',
        description: 'Regelmäßige Untersuchung und Impfkontrolle.',
    },
    {
        id: 2,
        title: 'Dressurtraining',
        date: dateKey(new Date(today.getFullYear(), today.getMonth(), 8)),
        time: '14:00',
        endTime: '15:30',
        calendarId: 'personal',
        location: 'Reithalle',
        description: 'Trainingseinheit mit anschließendem Feedback.',
    },
    {
        id: 3,
        title: 'Mitgliederversammlung',
        date: dateKey(new Date(today.getFullYear(), today.getMonth(), 12)),
        time: '18:00',
        endTime: '20:00',
        calendarId: 'club',
        location: 'Vereinsheim',
        description: 'Reguläre Mitgliederversammlung des Reitvereins.',
    },
    {
        id: 4,
        title: 'Stallbesprechung',
        date: todayKey,
        time: '10:00',
        endTime: '11:00',
        calendarId: 'stable',
        location: 'Gestüt Sonnenhof',
        description: 'Besprechung der aktuellen Stallorganisation.',
    },
    {
        id: 5,
        title: 'Springtraining',
        date: dateKey(new Date(today.getFullYear(), today.getMonth(), 20)),
        time: '15:00',
        endTime: '16:30',
        calendarId: 'personal',
        location: 'Außenplatz',
    },
    {
        id: 6,
        title: 'Vereinsturnier',
        date: dateKey(new Date(today.getFullYear(), today.getMonth(), 24)),
        time: '08:00',
        endTime: '17:00',
        calendarId: 'club',
        location: 'Turniergelände',
    },
]);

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
        start = addDays(firstOfMonth, -offset);
        count = 42;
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

const periodLabel = computed(() => {
    if (calendarView.value === 'day') {
        return formatDate(displayedDate.value, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    if (calendarView.value === 'week') {
        const first = viewDays.value[0]?.date;
        const last = viewDays.value[6]?.date;

        if (!first || !last) {
            return '';
        }

        return `${formatDate(first, {
            day: 'numeric',
            month: 'short',
        })} – ${formatDate(last, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })}`;
    }

    return monthLabel.value;
});

function appointmentsForDay(key: string): Appointment[] {
    return visibleAppointments.value
        .filter(appointment => appointment.date === key)
        .sort((a, b) => a.time.localeCompare(b.time));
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
    displayedDate.value = new Date(
        today.getFullYear(),
        today.getMonth(),
        1,
    );
}

function changeView(view: CalendarView): void {
    calendarView.value = view;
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

function openAppointmentDialog(): void {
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
    ) {
        return;
    }

    appointments.value.push({
        id: Date.now(),
        title: appointmentTitle.value.trim(),
        date: appointmentDate.value,
        time: appointmentTime.value,
        endTime: appointmentEndTime.value,
        calendarId: appointmentCalendarId.value,
        location: appointmentLocation.value.trim(),
        description: appointmentDescription.value.trim(),
    });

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

function deleteAppointment(id: number): void {
    appointments.value = appointments.value.filter(
        appointment => appointment.id !== id,
    );

    detailDialogOpen.value = false;
    selectedAppointment.value = null;
}
</script>

<template>
    <Head title="Kalender – Layout Clickdummy" />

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
                                </v-btn-toggle>
                            </div>
                        </div>

                        <div
                            class="calendar-grid"
                            :class="`calendar-grid--${calendarView}`"
                        >
                            <template v-if="calendarView !== 'day'">
                                <div
                                    v-for="weekday in weekdayLabels"
                                    :key="weekday"
                                    class="calendar-weekday"
                                >
                                    {{ weekday }}
                                </div>
                            </template>

                            <section
                                v-for="day in viewDays"
                                :key="day.key"
                                class="calendar-day"
                                :class="{
                                    'calendar-day--outside':
                                        calendarView === 'month' && !day.inCurrentMonth,
                                    'calendar-day--today': day.isToday,
                                    'calendar-day--selected':
                                        day.isSelected
                                        && (calendarView !== 'month' || day.inCurrentMonth),
                                }"
                                role="button"
                                tabindex="0"
                                :aria-label="formatDate(day.date, {
                                    weekday: 'long',
                                    day: 'numeric',
                                    month: 'long',
                                    year: 'numeric',
                                })"
                                @click="handleDayClick(day)"
                                @keydown.enter.prevent="handleDayClick(day)"
                                @keydown.space.prevent="handleDayClick(day)"
                            >
                                <div class="calendar-day__header">
                                    <span class="calendar-day__weekday">
                                        {{ formatDate(day.date, {
                                            weekday: 'short',
                                        }) }}
                                    </span>

                                    <span class="calendar-day__number">
                                        {{ day.day }}
                                    </span>
                                </div>

                                <div class="calendar-day__appointments">
                                    <button
                                        v-for="appointment in appointmentsForDay(day.key)"
                                        :key="appointment.id"
                                        type="button"
                                        class="calendar-event"
                                        @click.stop="openAppointmentDetails(appointment)"
                                        @keydown.enter.stop="openAppointmentDetails(appointment)"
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
                                </div>
                            </section>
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
                    <v-card-title>Neuer Termin</v-card-title>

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
                        />

                        <div class="dialog-time-fields">
                            <v-text-field
                                v-model="appointmentTime"
                                label="Beginn"
                                type="time"
                                variant="outlined"
                            />

                            <v-text-field
                                v-model="appointmentEndTime"
                                label="Ende"
                                type="time"
                                variant="outlined"
                            />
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
                            :disabled="!appointmentTitle.trim() || !appointmentCalendarId"
                            @click="saveAppointment"
                        >
                            Speichern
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
    grid-template-columns: minmax(0, 1fr) 340px;
    grid-template-areas: "calendar sidebar";
    align-items: start;
    gap: 20px;
}

.appointments-layout--left {
    grid-template-columns: 340px minmax(0, 1fr);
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
        grid-template-columns: minmax(0, 1fr) 300px;
    }

    .appointments-layout--left {
        grid-template-columns: 300px minmax(0, 1fr);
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

    .calendar-grid--week .calendar-day {
        min-height: 180px;
    }

    .dialog-time-fields {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>
