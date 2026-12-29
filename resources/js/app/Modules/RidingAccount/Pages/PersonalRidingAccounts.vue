<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

interface RidingAccount {
    id: string;
    name: string;
    description: string | null;
    balance: string | number;
    status: 'active' | 'paused' | 'completed';
    visibility: string;
    expires_at: string | null;

    credit_type: {
        code: string;
        name: string;
        symbol: string | null;
        decimal_places: number;
    };

    total_credited: string | number;
    total_debited: string | number;

    beneficiary: {
        name: string;
    };

    organizers: {
        name: string;
    }[];
}

interface SelectionOption {
    id: string;
    type: 'user' | 'community';
    name: string;
    label: string;
}

interface CreditTypeOption {
    id: string;
    code: string;
    name: string;
    symbol: string | null;
    decimal_places: number;
    multiplier_allowed: boolean;
}

interface BeneficiaryOption {
    id: string;
    name: string;
    label: string;
    user_id: string | null;
}

interface ParticipantFormRow {
    selection: string;
    visibility: string;
}

interface PageProps {
    auth: {
        user: {
            id: string;
        } | null;
    };
}

const props = defineProps<{
    accounts: RidingAccount[];
    credit_type_options: CreditTypeOption[];
    owner_options: SelectionOption[];
    beneficiary_options: BeneficiaryOption[];
    organizer_options: SelectionOption[];
    participant_options: SelectionOption[];
}>();

const page = usePage<PageProps>();

const { t, locale } = useI18n();

const createDialog = ref(false);

const currentUserId = computed(
    () => page.props.auth.user?.id ?? '',
);

const ownerOptions = computed(() =>
    props.owner_options.map(option => ({
        ...option,
        value: `${option.type}:${option.id}`,
    })),
);

const organizerOptions = computed(() =>
    props.organizer_options.map(option => ({
        ...option,
        value: `${option.type}:${option.id}`,
    })),
);

const participantOptions = computed(() =>
    props.participant_options.map(option => ({
        ...option,
        value: `${option.type}:${option.id}`,
    })),
);

const visibilityOptions = computed(() => [
    {
        title: t('personal.riding_accounts.visibility.balance'),
        value: 'balance',
    },
    {
        title: t('personal.riding_accounts.visibility.entries'),
        value: 'entries',
    },
    {
        title: t('personal.riding_accounts.visibility.full'),
        value: 'full',
    },
]);

const form = useForm({
    name: '',
    description: '',
    credit_type_id: '',
    expires_at: null as string | null,
    owner_selection: '',
    beneficiary_person_id: '',
    organizers: [''] as string[],
    participants: [
        {
            selection: '',
            visibility: 'balance',
        },
    ] as ParticipantFormRow[],
    visibility: 'balance',
    allow_negative_balance: false,
});

function openCreateDialog(): void {
    form.reset();
    form.clearErrors();

    form.organizers = [''];
    form.participants = [
        {
            selection: '',
            visibility: 'balance',
        },
    ];

    form.owner_selection = currentUserId.value
        ? `user:${currentUserId.value}`
        : '';

    createDialog.value = true;
}

function closeCreateDialog(): void {
    createDialog.value = false;
    form.clearErrors();
}

function addOrganizer(): void {
    form.organizers.push('');
}

function removeOrganizer(index: number): void {
    form.organizers.splice(index, 1);

    if (form.organizers.length === 0) {
        form.organizers.push('');
    }
}

function addParticipant(): void {
    form.participants.push({
        selection: '',
        visibility: 'balance',
    });
}

function removeParticipant(index: number): void {
    form.participants.splice(index, 1);

    if (form.participants.length === 0) {
        form.participants.push({
            selection: '',
            visibility: 'balance',
        });
    }
}

function openNativePicker(event: MouseEvent): void {
    const target = event.currentTarget as HTMLElement | null;

    const input = target
        ?.closest('.v-input')
        ?.querySelector('input[type="date"]') as HTMLInputElement | null;

    if (!input) {
        return;
    }

    if (typeof input.showPicker === 'function') {
        input.showPicker();
        return;
    }

    input.click();
}

function submitCreateForm(): void {
    const [ownerType, ownerId] = form.owner_selection.split(':');

    form.transform(data => ({
        name: data.name,
        description: data.description || null,
        credit_type_id: data.credit_type_id,
        expires_at: data.expires_at || null,
        owner_type: ownerType,
        owner_id: ownerId,
        beneficiary_person_id: data.beneficiary_person_id,

        organizers: data.organizers
            .filter(Boolean)
            .map(value => {
                const [type, id] = value.split(':');

                return { type, id };
            }),

        participants: data.participants
            .filter(row => row.selection)
            .map(row => {
                const [type, id] = row.selection.split(':');

                return {
                    type,
                    id,
                    visibility: row.visibility,
                };
            }),

        visibility: data.visibility,
        allow_negative_balance: data.allow_negative_balance,
    })).post('/personal/riding-accounts', {
        preserveScroll: true,
        onSuccess: () => {
            createDialog.value = false;
            form.reset();
        },
    });
}

const barColors = [
    'primary',
    'success',
    'info',
    'warning',
    'secondary',
    'error',
    'teal',
    'indigo',
    'purple',
];

const accountColors = new Map<string, string>();

function getAccountColor(accountId: string): string {
    if (!accountColors.has(accountId)) {
        const color = barColors[Math.floor(Math.random() * barColors.length)];
        accountColors.set(accountId, color);
    }

    return accountColors.get(accountId)!;
}

function formatAmount(
    amount: string | number,
    decimalPlaces = 2,
): string {
    return new Intl.NumberFormat(locale.value, {
        minimumFractionDigits: decimalPlaces,
        maximumFractionDigits: decimalPlaces,
    }).format(Number(amount));
}

function formatCreditType(
    creditType: RidingAccount['credit_type'],
): string {
    return creditType.symbol
        ? `${creditType.name} (${creditType.symbol})`
        : creditType.name;
}

function formatDate(date: string | null): string {
    if (!date) {
        return t('personal.riding_accounts.label.no_expiration');
    }

    const [year, month, day] = date.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat(locale.value, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
}

function usagePercentage(account: RidingAccount): number {
    const credited = Number(account.total_credited);
    const debited = Number(account.total_debited);

    if (credited <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, (debited / credited) * 100));
}

function statusLabel(status: RidingAccount['status']): string {
    return t(`personal.riding_accounts.status.${status}`);
}

function statusColor(status: RidingAccount['status']): string {
    switch (status) {
        case 'active':
            return 'success';
        case 'paused':
            return 'warning';
        case 'completed':
            return 'secondary';
    }
}

function formatOrganizers(organizers: RidingAccount['organizers']): string {
    if (!organizers.length) {
        return t('personal.riding_accounts.label.no_organizer');
    }

    const names = organizers
        .slice(0, 2)
        .map(organizer => organizer.name);

    return names.join(', ') + (organizers.length > 2 ? ', …' : '');
}
</script>

<template>
    <AppLayout :title="t('personal.riding_accounts.label.title')">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        {{ t('personal.riding_accounts.label.eyebrow').toUpperCase() }}
                    </div>

                    <h1>{{ t('personal.riding_accounts.label.title') }}</h1>

                    <h2>{{ t('personal.riding_accounts.label.subtitle') }}</h2>

                    <p>{{ t('personal.riding_accounts.label.description') }}</p>
                </div>
            </header>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('personal.riding_accounts.section.accounts') }}</h2>
                        <p>{{ t('personal.riding_accounts.section.accounts_description') }}</p>
                    </div>

                    <div class="d-flex align-center ga-3">
                        <v-btn
                            color="primary"
                            prepend-icon="mdi-plus"
                            @click="openCreateDialog"
                        >
                            {{ t('general.riding_accounts.action.create') }}
                        </v-btn>

                        <v-icon
                            icon="mdi-ticket-confirmation-outline"
                            size="24"
                        />
                    </div>
                </div>

                <div v-if="accounts.length" class="account-grid">
                    <Link
                        v-for="account in accounts"
                        :key="account.id"
                        :href="`/personal/riding-accounts/${account.id}`"
                        class="sm-navigation-card account-card"
                    >
                        <span class="sm-navigation-card__icon">
                            <v-icon
                                icon="mdi-ticket-confirmation-outline"
                                size="25"
                            />
                        </span>

                        <span class="sm-navigation-card__body account-card__body">
                            <span class="account-card__heading">
                                <span class="account-card__title">
                                    {{ account.name }}
                                </span>

                                <v-chip
                                    size="small"
                                    :color="statusColor(account.status)"
                                    variant="tonal"
                                >
                                    {{ statusLabel(account.status) }}
                                </v-chip>
                            </span>

                            <span class="account-card__persons">
                                <span class="account-card__person">
                                    <v-icon
                                        icon="mdi-account-heart-outline"
                                        size="20"
                                    />

                                    <span class="account-card__person-content">
                                        <span class="account-card__person-label">
                                            {{ t('personal.riding_accounts.label.beneficiary') }}
                                        </span>

                                        <span class="account-card__person-name">
                                            {{ account.beneficiary.name }}
                                        </span>
                                    </span>
                                </span>

                                <span class="account-card__person account-card__person--organizers">
                                    <v-icon
                                        icon="mdi-account-group-outline"
                                        size="20"
                                    />

                                    <span class="account-card__person-content">
                                        <span class="account-card__person-label">
                                            {{ t('personal.riding_accounts.label.organizers') }}
                                        </span>

                                        <span class="account-card__person-name">
                                            {{ formatOrganizers(account.organizers) }}
                                        </span>
                                    </span>
                                </span>
                            </span>

                            <span class="account-card__content">
                                <span class="account-card__balance">
                                    <span>
                                        <span class="text-caption text-medium-emphasis">
                                            {{ t('personal.riding_accounts.label.available_balance') }}
                                        </span>

                                        <span class="account-card__amount">
                                            {{ formatAmount(
                                                account.balance,
                                                account.credit_type.decimal_places,
                                            ) }}

                                            <span class="account-card__unit">
                                                {{ formatCreditType(account.credit_type) }}
                                            </span>
                                        </span>
                                    </span>
                                </span>

                                <v-progress-linear
                                    :model-value="usagePercentage(account)"
                                    :color="getAccountColor(account.id)"
                                    height="9"
                                    rounded
                                />

                                <span class="account-card__usage">
                                    <span>
                                        {{ formatAmount(
                                            account.total_debited,
                                            account.credit_type.decimal_places,
                                        ) }}
                                        {{ t('personal.riding_accounts.label.used') }}
                                    </span>

                                    <span>
                                        {{ formatAmount(
                                            account.total_credited,
                                            account.credit_type.decimal_places,
                                        ) }}
                                        {{ t('personal.riding_accounts.label.credited') }}
                                    </span>
                                </span>

                                <v-divider class="my-3" />

                                <span class="account-card__validity">
                                    <span class="text-medium-emphasis">
                                        {{ t('personal.riding_accounts.label.valid_until') }}
                                    </span>

                                    <span class="font-weight-medium">
                                        {{ formatDate(account.expires_at) }}
                                    </span>
                                </span>

                                <span
                                    v-if="account.description"
                                    class="account-card__description"
                                >
                                    {{ account.description }}
                                </span>
                            </span>
                        </span>

                        <v-icon
                            class="sm-navigation-card__arrow"
                            icon="mdi-arrow-up-right"
                            size="20"
                        />
                    </Link>
                </div>

                <div v-else class="sm-panel pa-6 text-center">
                    <v-icon
                        icon="mdi-ticket-outline"
                        size="48"
                        color="medium-emphasis"
                    />

                    <h3 class="text-h6 mt-3">
                        {{ t('personal.riding_accounts.empty.title') }}
                    </h3>

                    <p class="text-medium-emphasis mt-2">
                        {{ t('personal.riding_accounts.empty.description') }}
                    </p>
                </div>
            </section>

            <section class="sm-dashboard-section">
                <div class="sm-section-heading">
                    <div>
                        <h2>{{ t('personal.riding_accounts.section.notes') }}</h2>
                        <p>{{ t('personal.riding_accounts.section.notes_description') }}</p>
                    </div>
                </div>

                <div class="sm-panel pa-4 d-flex align-start ga-3">
                    <v-icon
                        icon="mdi-information-outline"
                        color="info"
                        size="24"
                    />

                    <p class="text-medium-emphasis">
                        {{ t('personal.riding_accounts.notes.description') }}
                    </p>
                </div>
            </section>
        </div>

        <v-dialog
            v-model="createDialog"
            max-width="900"
            persistent
            scrollable
        >
            <v-card>
                <v-card-title class="d-flex align-center justify-space-between">
                    <span>
                        {{ t('general.riding_accounts.dialog.create_title') }}
                    </span>

                    <v-btn
                        icon="mdi-close"
                        variant="text"
                        :disabled="form.processing"
                        @click="closeCreateDialog"
                    />
                </v-card-title>

                <v-divider />

                <v-card-text>
                    <v-form @submit.prevent="submitCreateForm">
                        <!-- General -->
                        <div class="text-subtitle-1 font-weight-medium mb-3">
                            {{ t('general.riding_accounts.section.general') }}
                        </div>

                        <v-row>
                            <v-col cols="12">
                                <v-text-field
                                    v-model="form.name"
                                    :label="t('personal.riding_accounts.form.name')"
                                    :error-messages="form.errors.name"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-ticket-confirmation-outline"
                                    required
                                />
                            </v-col>

                            <v-col cols="12">
                                <v-textarea
                                    v-model="form.description"
                                    :label="t('personal.riding_accounts.form.description')"
                                    :error-messages="form.errors.description"
                                    variant="outlined"
                                    rows="2"
                                    auto-grow
                                />
                            </v-col>
                        </v-row>

                        <!-- Account settings -->
                        <div class="text-subtitle-1 font-weight-medium mb-3">
                            {{ t('general.riding_accounts.section.settings') }}
                        </div>

                        <v-row>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.credit_type_id"
                                    :items="credit_type_options"
                                    item-title="name"
                                    item-value="id"
                                    :label="t('general.riding_accounts.form.credit_type')"
                                    :error-messages="form.errors.credit_type_id"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-scale-balance"
                                    required
                                >
                                    <template #item="{ props: itemProps, item }">
                                        <v-list-item
                                            v-bind="itemProps"
                                            :subtitle="item.raw.symbol || item.raw.code"
                                        />
                                    </template>
                                </v-select>
                            </v-col>

                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.expires_at"
                                    :label="t('personal.riding_accounts.form.expires_at')"
                                    :error-messages="form.errors.expires_at"
                                    type="date"
                                    variant="outlined"
                                    class="account-date-field"
                                >
                                    <template #append-inner>
                                        <v-icon
                                            icon="mdi-calendar-month-outline"
                                            class="account-date-trigger"
                                            @click="openNativePicker($event)"
                                        />
                                    </template>
                                </v-text-field>
                            </v-col>

                            <v-col cols="12">
                                <v-checkbox
                                    v-model="form.allow_negative_balance"
                                    :label="t('personal.riding_accounts.form.allow_negative_balance')"
                                    :error-messages="form.errors.allow_negative_balance"
                                    color="primary"
                                    hide-details="auto"
                                    class="mt-0"
                                />
                            </v-col>
                        </v-row>

                        <v-divider class="my-4" />

                        <!-- Responsibilities -->
                        <div class="text-subtitle-1 font-weight-medium mb-3">
                            {{ t('general.riding_accounts.section.responsibilities') }}
                        </div>

                        <v-row>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.owner_selection"
                                    :items="ownerOptions"
                                    item-title="label"
                                    item-value="value"
                                    :label="t('personal.riding_accounts.form.owner')"
                                    :error-messages="form.errors.owner_id"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-account-cog-outline"
                                    required
                                >
                                    <template #item="{ props: itemProps, item }">
                                        <v-list-item v-bind="itemProps">
                                            <template #prepend>
                                                <v-icon
                                                    :icon="item.raw.type === 'community'
                                                        ? 'mdi-domain'
                                                        : 'mdi-account-outline'"
                                                />
                                            </template>
                                        </v-list-item>
                                    </template>
                                </v-select>
                            </v-col>

                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.beneficiary_person_id"
                                    :items="beneficiary_options"
                                    item-title="label"
                                    item-value="id"
                                    :label="t('personal.riding_accounts.form.beneficiary')"
                                    :error-messages="form.errors.beneficiary_person_id"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-account-heart-outline"
                                    required
                                />
                            </v-col>
                        </v-row>

                        <!-- Organizers -->
                        <div class="d-flex align-center justify-space-between mb-3">
                            <div class="text-subtitle-2 font-weight-medium">
                                <v-icon
                                    icon="mdi-account-group-outline"
                                    class="mr-1"
                                />
                                {{ t('general.riding_accounts.section.organizers') }}
                            </div>

                            <v-btn
                                size="small"
                                variant="tonal"
                                color="primary"
                                prepend-icon="mdi-plus"
                                @click="addOrganizer"
                            >
                                {{ t('general.riding_accounts.action.add_organizer') }}
                            </v-btn>
                        </div>

                        <v-row
                            v-for="(_, index) in form.organizers"
                            :key="`organizer-${index}`"
                            align="center"
                            class="organizer-row"
                        >
                            <v-col cols="10">
                                <v-select
                                    v-model="form.organizers[index]"
                                    :items="organizerOptions"
                                    item-title="label"
                                    item-value="value"
                                    :label="t('general.riding_accounts.form.organizers')"
                                    :error-messages="form.errors.organizers"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-account-group-outline"
                                    hide-details="auto"
                                >
                                    <template #item="{ props: itemProps, item }">
                                        <v-list-item v-bind="itemProps">
                                            <template #prepend>
                                                <v-icon
                                                    :icon="item.raw.type === 'community'
                                                        ? 'mdi-domain'
                                                        : 'mdi-account-outline'"
                                                />
                                            </template>
                                        </v-list-item>
                                    </template>
                                </v-select>
                            </v-col>

                            <v-col cols="2" class="d-flex justify-center">
                                <v-btn
                                    icon="mdi-minus-circle-outline"
                                    color="error"
                                    variant="text"
                                    :aria-label="t('general.riding_accounts.action.remove_organizer')"
                                    @click="removeOrganizer(index)"
                                />
                            </v-col>
                        </v-row>

                        <v-divider class="my-4" />

                        <!-- Access right -->
                        <div class="text-subtitle-1 font-weight-medium mb-3">
                            {{ t('general.riding_accounts.section.access') }}
                        </div>

                        <v-row>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.visibility"
                                    :items="visibilityOptions"
                                    item-title="title"
                                    item-value="value"
                                    :label="t('personal.riding_accounts.form.visibility')"
                                    :error-messages="form.errors.visibility"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-eye-outline"
                                    required
                                />
                            </v-col>
                        </v-row>

                        <!-- Participants -->
                        <div class="d-flex align-center justify-space-between mb-3 mt-2">
                            <div class="text-subtitle-2 font-weight-medium">
                                <v-icon
                                    icon="mdi-account-multiple-outline"
                                    class="mr-1"
                                />
                                {{ t('general.riding_accounts.section.participants') }}
                            </div>

                            <v-btn
                                size="small"
                                variant="tonal"
                                color="primary"
                                prepend-icon="mdi-plus"
                                @click="addParticipant"
                            >
                                {{ t('general.riding_accounts.action.add_participant') }}
                            </v-btn>
                        </div>

                        <v-row
                            v-for="(_, index) in form.participants"
                            :key="`participant-${index}`"
                            align="center"
                            class="participant-row"
                        >
                            <v-col cols="12" sm="7">
                                <v-select
                                    v-model="form.participants[index].selection"
                                    :items="participantOptions"
                                    item-title="label"
                                    item-value="value"
                                    :label="t('personal.riding_accounts.form.participant')"
                                    :error-messages="form.errors.participants"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-account-multiple-outline"
                                    hide-details="auto"
                                >
                                    <template #item="{ props: itemProps, item }">
                                        <v-list-item v-bind="itemProps">
                                            <template #prepend>
                                                <v-icon
                                                    :icon="item.raw.type === 'community'
                                                        ? 'mdi-domain'
                                                        : 'mdi-account-outline'"
                                                />
                                            </template>
                                        </v-list-item>
                                    </template>
                                </v-select>
                            </v-col>

                            <v-col cols="10" sm="4">
                                <v-select
                                    v-model="form.participants[index].visibility"
                                    :items="visibilityOptions"
                                    item-title="title"
                                    item-value="value"
                                    :label="t('personal.riding_accounts.form.visibility')"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-eye-outline"
                                    hide-details="auto"
                                />
                            </v-col>

                            <v-col cols="2" sm="1" class="d-flex justify-center">
                                <v-btn
                                    icon="mdi-minus-circle-outline"
                                    color="error"
                                    variant="text"
                                    :aria-label="t('general.riding_accounts.action.remove_participant')"
                                    @click="removeParticipant(index)"
                                />
                            </v-col>
                        </v-row>
                    </v-form>
                </v-card-text>

                <v-divider />

                <v-card-actions class="pa-4">
                    <v-spacer />

                    <v-btn
                        variant="text"
                        :disabled="form.processing"
                        @click="closeCreateDialog"
                    >
                        {{ t('application.general.btn.cancel') }}
                    </v-btn>

                    <v-btn
                        color="primary"
                        :loading="form.processing"
                        :disabled="form.processing"
                        @click="submitCreateForm"
                    >
                        {{ t('general.riding_accounts.action.create') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </AppLayout>
</template>

<style scoped>
.account-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr));
    gap: 1rem;
    align-items: stretch;
}

.account-card {
    min-width: 0;
    height: 100%;
    color: inherit;
    text-decoration: none;
}

.account-card__body {
    width: 100%;
    min-width: 0;
}

.account-card__heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
}

.account-card__title {
    font-size: 1.125rem;
    font-weight: 600;
    line-height: 1.4;
}

.account-card__persons {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 1rem;
    width: 100%;
    margin-top: 0.75rem;
}

.account-card__person {
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
    min-width: 0;
}

.account-card__person--organizers {
    justify-content: flex-end;
    text-align: right;
}

.account-card__person--organizers .account-card__person-content {
    align-items: flex-end;
    text-align: right;
}

.account-card__person > .v-icon {
    flex-shrink: 0;
    margin-top: 0.1rem;
    color: rgb(var(--v-theme-primary));
}

.account-card__person-content {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 0.15rem;
}

.account-card__person-label {
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.75rem;
}

.account-card__person-name {
    font-size: 0.875rem;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.account-card__content {
    display: flex;
    flex-direction: column;
    width: 100%;
    min-width: 0;
    margin-top: 1rem;
}

.account-card__balance {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}

.account-card__amount {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 0.5rem;
    font-size: 1.75rem;
    font-weight: 600;
    line-height: 1.3;
}

.account-card__unit {
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.875rem;
    font-weight: 400;
}

.account-card__usage {
    display: flex;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.5rem;
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.75rem;
}

.account-card__validity {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
}

.account-card__description {
    display: block;
    margin-top: 1rem;
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.875rem;
}

.organizer-row,
.participant-row {
    margin-bottom: 0.25rem;
}

.account-date-field :deep(input::-webkit-calendar-picker-indicator) {
    display: none;
    opacity: 0;
    width: 0;
    height: 0;
}

.account-date-field :deep(input::-webkit-inner-spin-button) {
    display: none;
}

.account-date-trigger {
    cursor: pointer;
    opacity: 0.75;
}

.account-date-trigger:hover {
    opacity: 1;
}
</style>
