import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

export interface HorseStable {
    id: string;
    name: string;
}

export interface HorseParent {
    id: string | null;
    name: string | null;
}

export interface Horse {
    id: string;
    name: string;
    birthdate: string | null;
    gender: string;
    breed: string | null;
    owner_id: string | null;
    stable: HorseStable | null;
    mother: HorseParent;
    father: HorseParent;
}

export function useHorses(horses: () => Horse[]) {
    const { t, locale } = useI18n();

    const horseCount = computed(() => horses().length);

    const mares = computed(() =>
        horses().filter((horse) => horse.gender === 'mare'),
    );

    const geldings = computed(() =>
        horses().filter((horse) => horse.gender === 'gelding'),
    );

    const stallions = computed(() =>
        horses().filter((horse) => horse.gender === 'stallion'),
    );

    /**
     * Formats a date according to the active frontend locale.
     */
    function formatDate(date: string | null): string {
        if (!date) {
            return t('horse.general.notSpecified');
        }

        const parsedDate = new Date(`${date}T00:00:00`);

        if (Number.isNaN(parsedDate.getTime())) {
            return t('horse.general.notSpecified');
        }

        return new Intl.DateTimeFormat(locale.value, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        }).format(parsedDate);
    }

    /**
     * Returns the translated gender label.
     */
    function genderLabel(gender: string | null): string {
        if (!gender) {
            return t('horse.general.notSpecified');
        }

        const normalizedGender = gender.toLowerCase();

        const genderKeys: Record<string, string> = {
            mare: 'horse.gender.mare',
            gelding: 'horse.gender.gelding',
            stallion: 'horse.gender.stallion',
        };

        const key = genderKeys[normalizedGender];

        return key ? t(key) : t('horse.general.notSpecified');
    }

    return {
        horseCount,
        mares,
        geldings,
        stallions,
        formatDate,
        genderLabel,
    };
}
