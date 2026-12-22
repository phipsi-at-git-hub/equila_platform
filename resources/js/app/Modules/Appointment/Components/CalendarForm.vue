<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { useCalendarForm } from '../Composables/useCalendarForm';

const props = defineProps<{
    form: ReturnType<typeof useCalendarForm>;
}>();

const { t } = useI18n();
const {
    calendarDialogOpen,
    calendarName,
    calendarColor,
    calendarColors,
    editingCalendarId,
    saveCalendar,
    removeCalendar,
} = props.form;
</script>

<template>
    <v-dialog v-model="calendarDialogOpen" max-width="420">
        <v-card>
            <v-card-title>
                {{ editingCalendarId
                    ? t('appointment.dialog.calendarEditTitle')
                    : t('appointment.dialog.calendarCreateTitle')
                }}
            </v-card-title>

            <v-card-text>
                <v-text-field
                    v-model="calendarName"
                     :label="t('appointment.dialog.calendarName')"
                    variant="outlined"
                    autofocus
                    @keydown.enter="saveCalendar"
                />

                <div class="color-picker">
                    <span>{{ t('appointment.dialog.calendarColor') }}</span>

                    <div class="color-picker__options">
                        <button
                            v-for="color in calendarColors"
                            :key="color"
                            type="button"
                            class="color-picker__option"
                            :class="{
                                'color-picker__option--selected':
                                    calendarColor === color,
                            }"
                            :style="{ backgroundColor: color }"
                            :aria-label="t('appointment.dialog.chooseColor', { color })"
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
                    {{ t('appointment.dialog.removeCalendar') }}
                </v-btn>
            </v-card-text>

            <v-card-actions>
                <v-spacer />
                <v-btn
                    variant="text"
                    @click="calendarDialogOpen = false"
                 >
                    {{ t('appointment.dialog.cancel') }}
                </v-btn>
                <v-btn
                    color="primary"
                    :disabled="!calendarName.trim()"
                    @click="saveCalendar"
                >
                    {{ t('appointment.dialog.save') }}
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
