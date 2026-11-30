<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '@Modules/Auth/Layouts/AuthLayout.vue';

const { t } = useI18n();
const passwordVisible = ref(false);

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Anmelden | Equila" />

    <AuthLayout>
        <section class="sm-login">
            <div class="sm-login__eyebrow">{{ t('auth.general.label.happy_to_have_you').toUpperCase() }}</div>
            <h2>{{ t('auth.general.label.welcome_back') }}</h2>
            <p class="sm-login__description">
                {{ t('auth.general.label.log_in_and_open') }}
            </p>

            <v-form class="sm-login__form" @submit.prevent="submit">
                <div class="sm-login__field">
                    <label for="login">{{ t('auth.general.label.username_email') }}</label>
                    <v-text-field
                        id="login"
                        v-model="form.login"
                        :placeholder="t('auth.general.label.your_credentials')"
                        prepend-inner-icon="mdi-account-outline"
                        autocomplete="username"
                        :error-messages="form.errors.login"
                        :disabled="form.processing"
                        hide-details="auto"
                    />
                </div>

                <div class="sm-login__field">
                    <label for="password">{{ t('auth.general.label.password') }}</label>
                    <v-text-field
                        id="password"
                        v-model="form.password"
                        :placeholder="t('auth.general.label.your_password')"
                        prepend-inner-icon="mdi-lock-outline"
                        :append-inner-icon="passwordVisible ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                        :type="passwordVisible ? 'text' : 'password'"
                        autocomplete="current-password"
                        :error-messages="form.errors.password"
                        :disabled="form.processing"
                        hide-details="auto"
                        @click:append-inner="passwordVisible = !passwordVisible"
                    />
                </div>

                <v-checkbox
                    v-model="form.remember"
                    :label="t('auth.general.label.stay_logged_in')"
                    density="compact"
                    hide-details
                    :disabled="form.processing"
                />

                <v-btn
                    type="submit"
                    size="x-large"
                    block
                    rounded="lg"
                    class="sm-login__submit"
                    :loading="form.processing"
                    :disabled="!form.login || !form.password"
                >
                    {{ t('auth.general.label.login') }}
                    <v-icon icon="mdi-arrow-right" end />
                </v-btn>

                <v-alert
                    v-if="form.errors.login"
                    type="error"
                    variant="tonal"
                    density="compact"
                >
                    {{ form.errors.login }}
                </v-alert>
            </v-form>

            <div class="sm-login__security">
                <v-icon icon="mdi-shield-check-outline" />
                <span>{{ t('auth.general.label.your_data_are_secure') }}</span>
            </div>
        </section>
    </AuthLayout>
</template>
