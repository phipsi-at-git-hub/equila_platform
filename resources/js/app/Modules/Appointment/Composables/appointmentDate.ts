export function dateKey(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function parseDate(key: string): Date {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
}

export function formatDate(
    date: Date,
    options: Intl.DateTimeFormatOptions,
    locale?: string,
): string {
    return new Intl.DateTimeFormat(locale, options).format(date);
}

export function addDays(date: Date, amount: number): Date {
    const result = new Date(date);
    result.setDate(result.getDate() + amount);
    return result;
}

export function timeToMinutes(value: string): number {
    const [hours, minutes] = value.split(':').map(Number);
    return (hours * 60) + minutes;
}

export function addMinutesToTime(value: string, minutes: number): string {
    const total = (timeToMinutes(value) + minutes) % (24 * 60);
    const normalized = (total + (24 * 60)) % (24 * 60);

    return `${String(Math.floor(normalized / 60)).padStart(2, '0')}:${String(normalized % 60).padStart(2, '0')}`;
}

export function appointmentDuration(start: string, end: string): number {
    return Math.max(15, timeToMinutes(end) - timeToMinutes(start));
}
