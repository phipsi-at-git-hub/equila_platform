import { computed } from 'vue';
import type { ComputedRef, Ref } from 'vue';
import type {
    Appointment,
    AppointmentGroup,
    Calendar,
    CalendarDay,
    CalendarView,
} from '../Types/appointment';
import { addDays, dateKey, parseDate, timeToMinutes } from './appointmentDate';
import { DEFAULT_CALENDAR_COLOR } from './useCalendarForm';

interface CalendarViewOptions {
    calendarView: Ref<CalendarView>;
    displayedDate: Ref<Date>;
    selectedDate: Ref<string>;
    visibleAppointments: ComputedRef<Appointment[]>;
    todayKey: string;
    weekLabel: (number: number) => string;
    formatDate: (date: Date, options: Intl.DateTimeFormatOptions) => string;
    calendarFor: (id: string) => Calendar | undefined;
}

export function useCalendarView(options: CalendarViewOptions) {
    const {
        calendarView,
        displayedDate,
        selectedDate,
        visibleAppointments,
        weekLabel,
        todayKey,
        formatDate,
        calendarFor,
    } = options;

    const hourHeight = 40;

    const selectedDateObject = computed(() => parseDate(selectedDate.value));
    const selectedDateLabel = computed(() => formatDate(selectedDateObject.value, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }));

    const selectedDayAppointments = computed(() =>
        visibleAppointments.value
            .filter(appointment => appointment.date === selectedDate.value)
            .sort((a, b) => a.time.localeCompare(b.time)),
    );

    const monthLabel = computed(() => formatDate(displayedDate.value, {
        month: 'long',
        year: 'numeric',
    }));

    const weekdayLabels = computed(() => {
        const monday = new Date(2024, 0, 1);
        return Array.from({ length: 7 }, (_, index) =>
            formatDate(addDays(monday, index), { weekday: 'short' }),
        );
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
                isToday: key === todayKey
                    && (calendarView.value !== 'month' || inCurrentMonth),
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
        const number = Math.ceil(
            (((value.getTime() - yearStart.getTime()) / 86400000) + 1) / 7,
        );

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

            const sameMonth = first.getMonth() === last.getMonth()
                && first.getFullYear() === last.getFullYear();
            const firstMonth = formatDate(first, {
                month: sameMonth ? 'long' : 'short',
            });
            const lastMonth = formatDate(last, { month: 'short' });
            const monthRange = sameMonth
                ? firstMonth
                : `${firstMonth} – ${lastMonth}`;
            const weekInfo = getIsoWeekInfo(first);

            return `${monthRange} ${weekInfo.year} · ${weekLabel(weekInfo.number)}`;
        }

        return monthLabel.value;
    });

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

    function appointmentsForDay(key: string): Appointment[] {
        return visibleAppointments.value
            .filter(appointment => appointment.date === key)
            .sort((a, b) => a.time.localeCompare(b.time));
    }

    function appointmentTimelineStyle(
        appointment: Appointment,
        dayAppointments: Appointment[],
    ): Record<string, string> {
        const start = timeToMinutes(appointment.time);
        const end = Math.max(start + 15, timeToMinutes(appointment.endTime));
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

        const group = groups.find(items =>
            items.some(item => item.id === appointment.id),
        ) ?? [appointment];
        const lanes: Array<{ end: number }> = [];
        const laneById = new Map<string, number>();

        for (const item of group) {
            const itemStart = timeToMinutes(item.time);
            const itemEnd = Math.max(itemStart + 15, timeToMinutes(item.endTime));
            let laneIndex = lanes.findIndex(lane => lane.end <= itemStart);

            if (laneIndex === -1) {
                laneIndex = lanes.length;
                lanes.push({ end: itemEnd });
            }

            lanes[laneIndex].end = itemEnd;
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
            borderLeftColor: calendarFor(appointment.calendarId)?.color ?? DEFAULT_CALENDAR_COLOR,
        };
    }

    return {
        hourHeight,
        selectedDateObject,
        selectedDateLabel,
        selectedDayAppointments,
        monthLabel,
        weekdayLabels,
        viewDays,
        periodLabel,
        listAppointmentGroups,
        appointmentsForDay,
        appointmentTimelineStyle,
    };
}
