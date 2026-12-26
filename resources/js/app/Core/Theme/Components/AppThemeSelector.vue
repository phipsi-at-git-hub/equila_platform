<script setup lang="ts">
import { mergeProps } from 'vue';
import { useI18n } from 'vue-i18n';

import { APP_THEME_OPTIONS } from '@Core/Theme/themes';
import { useAppTheme } from '@Core/Theme/Composables';

const { currentThemeFamily, applyTheme } = useAppTheme();
const { t } = useI18n();
</script>

<template>
    <v-menu location="bottom end" :close-on-content-click="true">
        <template #activator="{ props: menuProps }">
            <v-tooltip
                :text="t('application.general.tooltip.choose_theme')"
                location="bottom"
            >
                <template #activator="{ props: tooltipProps }">
                    <v-btn
                        v-bind="mergeProps(menuProps, tooltipProps)"
                        class="icon-button"
                        icon="mdi-palette-outline"
                        variant="text"
                        :aria-label="t('application.general.tooltip.choose_theme')"
                    />
                </template>
            </v-tooltip>
        </template>

        <v-list density="compact" min-width="220">
            <v-list-subheader>
                {{ t('application.general.settings.choose_theme') }}
            </v-list-subheader>

            <v-list-item
                v-for="theme in APP_THEME_OPTIONS"
                :key="theme.value"
                :active="currentThemeFamily === theme.value"
                :title="theme.title"
                :prepend-icon="
                    currentThemeFamily === theme.value
                        ? 'mdi-check-circle'
                        : 'mdi-circle-outline'
                "
                @click="applyTheme(theme.value)"
            />
        </v-list>
    </v-menu>
</template>
