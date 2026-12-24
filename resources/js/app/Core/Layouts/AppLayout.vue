<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';

import AppTopbar from '@Core/Navigation/Components/AppTopbar.vue';
import AppSidebar from '@Core/Navigation/Components/AppSidebar.vue';
import AppFeedbackHost from '@Core/Feedback/Components/AppFeedbackHost.vue';

const props = withDefaults(defineProps<{
    title?: string;
}>(), {
    title: 'Übersicht',
});

const navigationOpen = ref(false);
</script>

<template>
    <v-app class="sm-app">
        <Head :title="`${props.title} | Equila`" />

        <div class="sm-application">
            <AppTopbar
                @toggle-navigation="navigationOpen = !navigationOpen"
            />

            <div class="sm-shell">
                <AppSidebar class="sm-shell__sidebar" />

                <main class="sm-shell__main">
                    <slot />
                </main>
            </div>

            <v-navigation-drawer
                v-model="navigationOpen"
                temporary
                location="left"
                width="280"
                class="sm-mobile-drawer"
            >
                <AppSidebar />
            </v-navigation-drawer>
        </div>

        <AppFeedbackHost />
    </v-app>
</template>
