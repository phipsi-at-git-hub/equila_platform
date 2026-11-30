
<script setup lang="ts">
import { computed, mergeProps } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

type ContextType = 'personal' | 'club' | 'stable';

const { t } = useI18n();
const page = usePage();

const props = defineProps<{
    modelValue: ContextType;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: ContextType];
}>();

const contexts: Array<{
    value: ContextType;
    title: string;
    subtitle: string;
    icon: string;
    href: string;
}> = [
    {
        value: 'personal',
        title: 'Persönlicher Bereich',
        subtitle: 'Dein Bereich',
        icon: 'mdi-account-outline',
        href: '/personal',
    },
    {
        value: 'club',
        title: 'Reitverein Sonnental',
        subtitle: 'Verein',
        icon: 'mdi-account-group-outline',
        href: '/club',
    },
    {
        value: 'stable',
        title: 'Stall Sonnental',
        subtitle: 'Stall',
        icon: 'mdi-horse-variant',
        href: '/stable',
    },
];

/**
 * Resolve the active context from the current URL.
 *
 * Subpages inherit the context of their parent area.
 * Global pages such as Start and Community retain
 * the previously selected context.
 */
const activeContext = computed<ContextType>(() => {
    const path = page.url.split('?')[0].replace(/\/+$/, '') || '/';

    const routeContext = contexts.find((context) => {
        return path === context.href || path.startsWith(`${context.href}/`);
    });

    return routeContext?.value ?? props.modelValue;
});

const selected = computed(
    () => contexts.find((context) => context.value === activeContext.value) ?? contexts[0],
);

/**
 * Select a context and navigate to its dashboard.
 */
function selectContext(context: ContextType) {
    const target = contexts.find((item) => item.value === context);

    if (!target || activeContext.value === context) {
        return;
    }

    emit('update:modelValue', context);
    router.visit(target.href);
}
</script>

<template>
    <v-menu location="bottom start" :close-on-content-click="true">
        <template #activator="{ props: menuProps }">
            <v-tooltip
                :text="t('navigation.general.tooltip.choose_work_context')"
                location="bottom"
            >
                <template #activator="{ props: tooltipProps }">
                    <v-btn
                        v-bind="mergeProps(menuProps, tooltipProps)"
                        class="width-limited"
                        variant="text"
                        prepend-icon="mdi-domain"
                        append-icon="mdi-chevron-down"
                        rounded="lg"
                    >
                        <span class="text-truncate">
                            {{ selected.title }}
                        </span>
                    </v-btn>
                </template>
            </v-tooltip>
        </template>

        <v-list min-width="280" density="comfortable">
            <v-list-subheader>
                {{ t('navigation.general.label.work_context') }}
            </v-list-subheader>

            <v-list-item
                v-for="context in contexts"
                :key="context.value"
                :active="activeContext === context.value"
                :title="context.title"
                :subtitle="context.subtitle"
                :prepend-icon="context.icon"
                @click="selectContext(context.value)"
            />
        </v-list>
    </v-menu>
</template>
