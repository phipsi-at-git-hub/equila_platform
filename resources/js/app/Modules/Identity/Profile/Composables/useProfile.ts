import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

export interface ProfileEmail {
    id: string;
    email: string;
    is_primary: boolean;
    is_login: boolean;
}

export interface ProfilePhoneNumber {
    id: string;
    phone_number: string;
    is_primary: boolean;
}

export interface ProfileAddress {
    id: string;
    street: string | null;
    postal_code: string | null;
    city: string | null;
    country: string | null;
    is_primary: boolean;
}

export interface ProfileLoginEmail {
    id: string;
    email: string;
}

export interface ProfileUser {
    id: string;
    username: string;
    login_email: ProfileLoginEmail | null;
}

export interface ProfilePerson {
    id: string;
    first_name: string;
    last_name: string;
    title?: string | null;
    birth_date?: string | null;
    gender?: string | null;

    emails: ProfileEmail[];
    phone_numbers: ProfilePhoneNumber[];
    addresses: ProfileAddress[];

    avatar_url?: string | null;
}

export function useProfile(
    user: () => ProfileUser,
    person: () => ProfilePerson | null,
) {
    const { locale } = useI18n();

    const fullName = computed(() => {
        const profile = person();

        if (!profile) {
            return '';
        }

        return `${profile.first_name} ${profile.last_name}`.trim();
    });

    const displayName = computed(() =>
        fullName.value || user().username,
    );

    const initials = computed(() => {
        const profile = person();

        if (!profile) {
            return user().username.charAt(0).toUpperCase();
        }

        return `${profile.first_name?.charAt(0) ?? ''}${profile.last_name?.charAt(0) ?? ''}`.toUpperCase()
            || user().username.charAt(0).toUpperCase();
    });

    const formattedBirthDate = computed(() => {
        const birthDate = person()?.birth_date;

        if (!birthDate) {
            return null;
        }

        const [year, month, day] = birthDate.slice(0, 10).split('-').map(Number);

        const date = new Date(year, month - 1, day);

        return new Intl.DateTimeFormat(locale.value, {
            weekday: 'long',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        }).format(date);
    });

    const formattedAddresses = computed(() =>
        (person()?.addresses ?? []).map(address => ({
            ...address,
            formatted: [
                address.street,
                [address.postal_code, address.city].filter(Boolean).join(' '),
                address.country,
            ].filter(Boolean).join(', '),
        })),
    );

    return {
        fullName,
        displayName,
        initials,
        formattedBirthDate,
        formattedAddresses,
    };
}
