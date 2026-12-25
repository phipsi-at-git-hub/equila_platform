<script setup lang="ts">
import { mergeProps } from 'vue';
import { useI18n } from 'vue-i18n';

import {
    useAppLocale,
} from '@Core/Localization/Composables/useAppLocale';

const { t } = useI18n();

const {
    locales,
    currentLocale,
    applyLocale,
} = useAppLocale();
</script>

<template>
    <v-menu location="bottom end" :close-on-content-click="true">
        <template #activator="{ props: menuProps }">
            <v-tooltip
                :text="t('application.general.tooltip.choose_locale')"
                location="bottom"
            >
                <template #activator="{ props: tooltipProps }">
                    <v-btn
                        v-bind="mergeProps(menuProps, tooltipProps)"
                        class="icon-button"
                        icon="mdi-translate"
                        variant="text"
                        :aria-label="t('application.general.tooltip.choose_locale')"
                    />
                </template>
            </v-tooltip>
        </template>

        <v-list density="compact" min-width="180">
            <v-list-subheader>
                {{ t('application.general.settings.choose_locale') }}
            </v-list-subheader>

            <v-list-item
                v-for="item in locales"
                :key="item.value"
                :active="currentLocale === item.value"
                :title="item.label"
                :subtitle="item.subtitle"
                :prepend-icon="
                    currentLocale === item.value
                        ? 'mdi-check-circle'
                        : 'mdi-circle-outline'
                "
                @click="applyLocale(item.value)"
            />
        </v-list>
    </v-menu>
</template>
