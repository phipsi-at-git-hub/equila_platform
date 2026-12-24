<script setup lang="ts">
import {
    useAppFeedback,
    type FeedbackStatus,
} from '../Composables/useAppFeedback';

const { messages, dismiss } = useAppFeedback();

const statusIcons: Record<FeedbackStatus, string> = {
    success: 'mdi-check-circle-outline',
    idle: 'mdi-progress-clock',
    fail: 'mdi-alert-circle-outline',
    info: 'mdi-information-outline',
    warning: 'mdi-alert-outline',
};
</script>

<template>
    <div
        class="app-feedback-host"
        aria-live="polite"
        aria-relevant="additions removals"
    >
        <TransitionGroup name="feedback">
            <div
                v-for="message in messages"
                :key="message.id"
                class="app-feedback"
                :class="`app-feedback--${message.status}`"
                :role="
                    message.status === 'fail' || message.status === 'warning'
                        ? 'alert'
                        : 'status'
                "
            >
                <v-icon
                    class="app-feedback__icon"
                    :icon="statusIcons[message.status]"
                    size="21"
                />

                <span class="app-feedback__message">
                    {{ message.message }}
                </span>

                <v-btn
                    icon="mdi-close"
                    variant="text"
                    density="comfortable"
                    size="small"
                    aria-label="Meldung schließen"
                    class="app-feedback__close"
                    @click="dismiss(message.id)"
                />
            </div>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.app-feedback-host {
    position: fixed;
    z-index: 3000;
    right: 1.5rem;
    bottom: 1.5rem;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.75rem;
    width: min(26rem, calc(100vw - 2rem));
    pointer-events: none;
}

.app-feedback {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    width: 100%;
    min-height: 3.5rem;
    padding: 0.55rem 0.65rem 0.55rem 1rem;
    border: 1px solid rgba(var(--v-border-color), 0.12);
    border-left: 3px solid rgb(var(--v-theme-info));
    border-radius: 0.85rem;
    background: rgb(var(--v-theme-surface));
    color: rgb(var(--v-theme-on-surface));
    box-shadow: 0 5px 22px rgba(0, 0, 0, 0.14);
    pointer-events: auto;
}

.app-feedback--success {
    border-left-color: rgb(var(--v-theme-success));
}

.app-feedback--idle {
    border-left-color: rgb(var(--v-theme-primary));
}

.app-feedback--fail {
    border-left-color: rgb(var(--v-theme-error));
}

.app-feedback--warning {
    border-left-color: rgb(var(--v-theme-warning));
}

.app-feedback--info {
    border-left-color: rgb(var(--v-theme-info));
}

.app-feedback--success .app-feedback__icon {
    color: rgb(var(--v-theme-success));
}

.app-feedback--idle .app-feedback__icon {
    color: rgb(var(--v-theme-primary));
}

.app-feedback--fail .app-feedback__icon {
    color: rgb(var(--v-theme-error));
}

.app-feedback--warning .app-feedback__icon {
    color: rgb(var(--v-theme-warning));
}

.app-feedback--info .app-feedback__icon {
    color: rgb(var(--v-theme-info));
}

.app-feedback__message {
    flex: 1;
    min-width: 0;
    font-size: 0.875rem;
    line-height: 1.4;
}

.app-feedback__close {
    flex: 0 0 auto;
    opacity: 0.7;
}

.feedback-enter-active,
.feedback-leave-active,
.feedback-move {
    transition:
        opacity 180ms ease,
        transform 180ms ease;
}

.feedback-enter-from,
.feedback-leave-to {
    opacity: 0;
    transform: translateY(0.5rem);
}

.feedback-leave-active {
    position: absolute;
    right: 0;
}

@media (max-width: 767px) {
    .app-feedback-host {
        right: 1rem;
        bottom: max(1rem, env(safe-area-inset-bottom));
        left: 1rem;
        align-items: stretch;
        width: auto;
    }
}
</style>
