import { reactive } from 'vue';

export type FeedbackStatus =
    | 'success'
    | 'idle'
    | 'fail'
    | 'info'
    | 'warning';

export interface FeedbackMessage {
    id: number;
    message: string;
    status: FeedbackStatus;
}

interface FeedbackOptions {
    status?: FeedbackStatus;
    duration?: number;
}

const DEFAULT_DURATION = 1800;

const messages = reactive<FeedbackMessage[]>([]);
const timers = new Map<number, ReturnType<typeof setTimeout>>();

let nextId = 1;

function clearTimer(id: number): void {
    const timer = timers.get(id);

    if (timer !== undefined) {
        clearTimeout(timer);
        timers.delete(id);
    }
}

function dismiss(id: number): void {
    clearTimer(id);

    const index = messages.findIndex(message => message.id === id);

    if (index !== -1) {
        messages.splice(index, 1);
    }
}

function show(
    message: string,
    options: FeedbackOptions = {},
): number {
    const id = nextId++;

    messages.push({
        id,
        message,
        status: options.status ?? 'info',
    });

    scheduleDismiss(
        id,
        options.duration ?? DEFAULT_DURATION,
    );

    return id;
}

function update(
    id: number,
    message: string,
    options: FeedbackOptions = {},
): void {
    const feedback = messages.find(item => item.id === id);

    if (!feedback) {
        return;
    }

    feedback.message = message;

    if (options.status) {
        feedback.status = options.status;
    }

    scheduleDismiss(
        id,
        options.duration ?? DEFAULT_DURATION,
    );
}

function scheduleDismiss(id: number, duration: number): void {
    clearTimer(id);

    if (duration <= 0) {
        return;
    }

    timers.set(
        id,
        setTimeout(() => dismiss(id), duration),
    );
}

export function useAppFeedback() {
    return {
        messages,
        show,
        update,
        dismiss,
    };
}
