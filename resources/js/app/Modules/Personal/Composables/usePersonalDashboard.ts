import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

import { useAuth } from '@Shared/Auth/Composables/useAuth';

export interface PersonalDashboardPerson {
    first_name: string;
    last_name: string;
}

export function usePersonalDashboard(
    getPerson: () => PersonalDashboardPerson | null,
) {
    const { t } = useI18n();
    const { user } = useAuth();

    const greetingName = computed(() => {
        return getPerson()?.first_name
            || user.value?.username
            || '';
    });

    const greeting = computed(() => {
        const hour = new Date().getHours();

        if (hour < 6) return t('application.general.label.goodNight');
        if (hour < 11) return t('application.general.label.goodMorning');
        if (hour < 18) return t('application.general.label.goodAfternoon');

        return t('application.general.label.goodEvening');
    });

    return {
        greeting,
        greetingName,
    };
}
