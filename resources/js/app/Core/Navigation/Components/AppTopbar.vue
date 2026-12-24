<script setup lang="ts">
import { computed, mergeProps } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import { useNavigationScope } from '@Core/Navigation/Composables/useNavigationScope';

import AppStableSelector from './AppStableSelector.vue';
import AppClubSelector from './AppClubSelector.vue';
import AppThemeSelector from '@Core/Theme/Components/AppThemeSelector.vue';
import AppLocaleSelector from '@Core/Localization/Components/AppLocaleSelector.vue';

const { t } = useI18n();

const { scope } = useNavigationScope();

const emit = defineEmits<{
    'toggle-navigation': [];
}>();

const isPersonalActive = computed(() => scope.value === 'personal');
const isCommunityActive = computed(() => scope.value === 'community');

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header class="app-header">
        <div class="app-header__left">
            <v-tooltip
                :text="t('navigation.general.tooltip.open_navigation_menu')"
                location="bottom"
            >
                <template #activator="{ props }">
                    <v-btn
                        v-bind="props"
                        class="app-header__mobile-menu"
                        icon="mdi-menu"
                        variant="text"
                        :aria-label="t('navigation.general.tooltip.open_navigation_menu')"
                        @click="emit('toggle-navigation')"
                    />
                </template>
            </v-tooltip>

            <Link href="/personal" class="app-brand" :aria-label="t('navigation.general.description.personal')">
                <span class="app-brand__mark">
                    <v-icon icon="mdi-horse-variant" />
                </span>

                <span class="app-brand__name">{{ t('application.name') }}</span>
            </Link>

            <nav class="app-header__global-nav" :aria-label="t('navigation.general.description.main_navigation')">
                <v-tooltip
                    :text="t('navigation.general.tooltip.personal')"
                    location="bottom"
                >
                    <template #activator="{ props }">
                        <Link
                            v-bind="props"
                            href="/personal"
                            class="navigation-item app-header__link"
                            :class="{ 'navigation-item--active': isPersonalActive }"
                        >
                            <v-icon icon="mdi-account-outline" size="20" />
                            <span>{{ t('navigation.general.label.personal') }}</span>
                        </Link>
                    </template>
                </v-tooltip>

                <v-tooltip
                    :text="t('navigation.general.tooltip.community')"
                    location="bottom"
                >
                    <template #activator="{ props }">
                        <Link
                            v-bind="props"
                            href="/community"
                            class="navigation-item app-header__link"
                            :class="{ 'navigation-item--active': isCommunityActive }"
                        >
                            <v-icon icon="mdi-account-group-outline" size="20" />
                            <span>{{ t('navigation.general.label.community') }}</span>
                        </Link>
                    </template>
                </v-tooltip>
            </nav>
        </div>

        <div class="app-header__right">
            <AppStableSelector />

            <AppClubSelector />

            <v-tooltip
                :text="t('navigation.general.tooltip.notifications')"
                location="bottom"
            >
                <template #activator="{ props }">
                    <v-btn
                        v-bind="props"
                        class="icon-button"
                        icon="mdi-bell-outline"
                        variant="text"
                        :aria-label="t('navigation.general.tooltip.notifications')"
                    />
                </template>
            </v-tooltip>

            <AppThemeSelector />

            <AppLocaleSelector />

            <v-menu location="bottom end">
                <template #activator="{ props: menuProps }">
                    <v-tooltip
                        :text="t('navigation.general.tooltip.open_user_menu')"
                        location="bottom"
                    >
                        <template #activator="{ props: tooltipProps }">
                            <v-btn
                                v-bind="mergeProps(menuProps, tooltipProps)"
                                class="icon-button"
                                variant="text"
                                icon
                                :aria-label="t('navigation.general.tooltip.open_user_menu')"
                            >
                                <v-avatar size="34">
                                    <v-icon icon="mdi-account" />
                                </v-avatar>
                            </v-btn>
                        </template>
                    </v-tooltip>
                </template>

                <v-list density="compact" min-width="190">
                    <v-list-item
                        :title="t('navigation.general.label.my_profile')"
                        prepend-icon="mdi-account-outline"
                        @click="router.visit('/profile')"
                    />

                    <v-list-item
                        :title="t('navigation.general.label.my_achievements')"
                        prepend-icon="mdi-trophy-outline"
                        @click="router.visit('/achievements')"
                    />

                    <v-list-item
                        :title="t('navigation.general.label.settings')"
                        prepend-icon="mdi-cog-outline"
                        @click="router.visit('/personal/settings')"
                    />

                    <v-divider class="my-1" />

                    <v-list-item
                        :title="t('navigation.general.label.logout')"
                        prepend-icon="mdi-logout"
                        @click="logout"
                    />
                </v-list>
            </v-menu>
        </div>
    </header>
</template>
