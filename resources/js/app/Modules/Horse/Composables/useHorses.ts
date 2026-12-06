import { computed } from 'vue';

export interface HorseStable {
    id: string;
    name: string;
}

export interface HorseParent {
    id: string | null;
    name: string | null;
}

export interface PersonalHorse {
    id: string;
    name: string;
    birthdate: string | null;
    gender: string;
    breed: string;
    owner_id: string | null;
    stable: HorseStable | null;
    mother: HorseParent;
    father: HorseParent;
}

export function useHorses(horses: PersonalHorse[]) {
    const horseCount = computed(() => horses.length);

    const mares = computed(() =>
        horses.filter(horse => horse.gender === 'mare')
    );

    const geldings = computed(() =>
        horses.filter(horse => horse.gender === 'gelding')
    );

    const stallions = computed(() =>
        horses.filter(horse => horse.gender === 'stallion')
    );

    function getGenderLabel(gender: string): string {
        const labels: Record<string, string> = {
            mare: 'Stute',
            gelding: 'Wallach',
            stallion: 'Hengst',
        };

        return labels[gender] ?? gender;
    }

    function getBirthYear(birthdate: string | null): string {
        if (!birthdate) {
            return '–';
        }

        return birthdate.substring(0, 4);
    }

    function getBirthdate(birthdate: string | null): string {
        if (!birthdate) {
            return '–';
        }

        return new Intl.DateTimeFormat('de-DE').format(
            new Date(`${birthdate}T00:00:00`)
        );
    }

    return {
        horseCount,
        mares,
        geldings,
        stallions,
        getGenderLabel,
        getBirthYear,
        getBirthdate,
    };
}
