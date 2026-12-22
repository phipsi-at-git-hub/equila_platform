import { ref } from 'vue';
import type { CalendarDay, CalendarView } from '../Types/appointment';
import { parseDate } from './appointmentDate';

export function useCalendarNavigation(today: Date, todayKey: string) {
    const selectedDate = ref(todayKey);
    const displayedDate = ref(new Date(today.getFullYear(), today.getMonth(), 1));
    const calendarView = ref<CalendarView>('month');
    const sidebarPosition = ref<'left' | 'right'>('right');

    function selectDate(day: CalendarDay): void {
        selectedDate.value = day.key;
        displayedDate.value = calendarView.value === 'month'
            ? new Date(day.date.getFullYear(), day.date.getMonth(), 1)
            : new Date(day.date);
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
        displayedDate.value = calendarView.value === 'month'
            ? new Date(today.getFullYear(), today.getMonth(), 1)
            : new Date(today.getFullYear(), today.getMonth(), today.getDate());
    }

    function changeView(view: CalendarView): void {
        const anchorDate = parseDate(selectedDate.value || todayKey);

        calendarView.value = view;
        displayedDate.value = view === 'month'
            ? new Date(anchorDate.getFullYear(), anchorDate.getMonth(), 1)
            : new Date(anchorDate.getFullYear(), anchorDate.getMonth(), anchorDate.getDate());
    }

    return {
        selectedDate,
        displayedDate,
        calendarView,
        sidebarPosition,
        selectDate,
        shiftPeriod,
        previousYear,
        nextYear,
        goToToday,
        changeView,
    };
}
