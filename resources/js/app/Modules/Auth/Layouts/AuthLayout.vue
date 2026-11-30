<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppThemeSelector from '@Core/Theme/Components/AppThemeSelector.vue';
import AppLocaleSelector from '@Core/Localization/Components/AppLocaleSelector.vue';

const { t } = useI18n();
</script>

<template>
    <v-app class="sm-app">
        <div class="sm-auth-layout">
            <section class="sm-auth-visual">
                <div class="sm-auth-visual__orb sm-auth-visual__orb--one"></div>
                <div class="sm-auth-visual__orb sm-auth-visual__orb--two"></div>

                <a href="/" class="sm-brand sm-brand--auth">
                    <span class="sm-brand__mark">
                        <v-icon icon="mdi-horse-variant" />
                    </span>
                    <span class="sm-brand__name">{{ t('application.name') }}</span>
                </a>

                <div class="sm-auth-visual__message">
                    <div class="sm-auth-visual__eyebrow">{{ t('application.general.label.slogan_short').toUpperCase() }}</div>
                    <h1>{{ t('application.general.label.slogan_long') }}</h1>
                    <p>
                        {{ t('application.general.label.slogan_descriptive') }}
                    </p>

                    <div class="sm-auth-visual__benefits">
                        <div>
                            <v-icon icon="mdi-horse-variant" />
                            <span>{{ t('application.general.label.slogan_people') }}</span>
                        </div>
                        <div>
                            <v-icon icon="mdi-account-group-outline" />
                            <span>{{ t('application.general.label.slogan_community') }}</span>
                        </div>
                        <div>
                            <v-icon icon="mdi-calendar-check-outline" />
                            <span>{{ t('application.general.label.slogan_activities') }}</span>
                        </div>
                    </div>
                </div>

                <div class="sm-auth-visual__footer">
                    <span>{{ t('application.name') }}</span>
                    <span>{{ t('application.general.label.slogan_for_us') }}</span>
                </div>
            </section>

            <main class="sm-auth-content">
                <div class="sm-auth-content__toolbar">
                    <AppThemeSelector />

                    <AppLocaleSelector />
                </div>

                <div class="sm-auth-content__inner">
                    <div class="sm-auth-mobile-brand sm-brand">
                        <span class="sm-brand__mark">
                            <v-icon icon="mdi-horse-variant" />
                        </span>
                        <span class="sm-brand__name">Equila</span>
                    </div>

                    <slot />
                </div>

                <footer class="sm-auth-content__footer">
                    <span>© {{ new Date().getFullYear() }} {{ t('application.name') }}</span>
                    <span>{{ t('application.general.label.slogan_your_community') }}</span>
                </footer>
            </main>
        </div>
    </v-app>
</template>
