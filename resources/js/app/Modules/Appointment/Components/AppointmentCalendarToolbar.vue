<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { CalendarView } from '../Types/appointment';

const { t } = useI18n();

withDefaults(defineProps<{
    calendarView: CalendarView;
    goToToday: () => void;
    previousYear: () => void;
    nextYear: () => void;
    shiftPeriod: (direction: number) => void;
}>(), {});
const emit = defineEmits<{ (event: 'change-view', view: CalendarView): void }>();
</script>

<template>
    <div class="calendar-controls">
        <div class="calendar-navigation">
            <v-btn
                icon="mdi-chevron-double-left"
                variant="text"
                size="small"
                :aria-label="t('appointment.navigation.previousYear')"
                @click="previousYear"
            />

            <v-btn
                icon="mdi-chevron-left"
                variant="text"
                :aria-label="t('appointment.navigation.previousPeriod')"
                @click="shiftPeriod(-1)"
            />

            <v-btn
                variant="outlined"
                size="small"
                @click="goToToday"
            >{{ t('appointment.calendar.today') }}
            </v-btn>

            <v-btn
                icon="mdi-chevron-right"
                variant="text"
                :aria-label="t('appointment.navigation.nextPeriod')"
                @click="shiftPeriod(1)"
            />

            <v-btn
                icon="mdi-chevron-double-right"
                variant="text"
                size="small"
                :aria-label="t('appointment.navigation.nextYear')"
                @click="nextYear"
            />
        </div>

        <v-btn-toggle
            :model-value="calendarView"
            mandatory
            density="comfortable"
            color="primary"
            variant="outlined"
            @update:model-value="emit('change-view', $event)"
        >
            <v-btn value="day">{{ t('appointment.views.day') }}</v-btn>
            <v-btn value="week">{{ t('appointment.views.week') }}</v-btn>
            <v-btn value="month">{{ t('appointment.views.month') }}</v-btn>
            <v-btn value="list">{{ t('appointment.views.list') }}</v-btn>
        </v-btn-toggle>
    </div>
</template>
