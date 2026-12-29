<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

import AppLayout from '@Core/Layouts/AppLayout.vue';

type AccountStatus = 'active' | 'paused' | 'completed';
type Visibility = 'balance' | 'entries' | 'full';
type EntityType = 'user' | 'community';

interface CreditType {
    id: string;
    code: string;
    name: string;
    symbol: string | null;
    decimal_places: number;
    multiplier_allowed: boolean;
}

interface EntityOption {
    id: string;
    type: EntityType;
    name: string;
    description?: string | null;
}

interface AccountEntity {
    id: string;
    type: EntityType;
    name: string;
}

interface Participant {
    id: string;
    participant_type: EntityType;
    participant_id: string;
    name: string;
    visibility: Visibility;
    can_manage: boolean;
    can_credit: boolean;
    can_debit: boolean;
    can_manage_entries: boolean;
    can_manage_participants: boolean;
}

interface Organizer {
    id: string;
    organizer_type: EntityType;
    organizer_id: string;
    name: string;
}

interface RidingAccount {
    id: string;
    name: string;
    description: string | null;
    balance: string | number;
    status: AccountStatus;
    visibility: Visibility;
    allow_negative_balance: boolean; 
    expires_at: string | null;
    archived_at: string | null;
    archive_reason: string | null;

    credit_type: CreditType;

    owner: AccountEntity;
    beneficiary: {
        id: string;
        name: string;
        user_id: string | null;
    };

    organizers: Organizer[];
    participants: Participant[];

    total_credited: string | number;
    total_debited: string | number;
}

interface Transaction {
    id: string;
    sequence_number: number;
    direction: 'credit' | 'debit';
    amount: string | number;
    balance_after: string | number;
    multiplier: string | number | null;
    type: string | null;
    comment: string | null;
    created_at: string;
    creator: {
        id: string;
        name: string;
    } | null;
    reversal_of: {
        id: string;
        sequence_number: number;
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedTransactions {
    data: Transaction[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: PaginationLink[];
    from: number | null;
    to: number | null;
}

interface Permissions {
    view_balance: boolean;
    view_entries: boolean;
    manage: boolean;
    credit: boolean;
    debit: boolean;
    manage_entries: boolean;
    manage_participants: boolean;
    archive: boolean;
    restore: boolean;
}

const props = defineProps<{
    account: RidingAccount;
    transactions: PaginatedTransactions;
    permissions: Permissions;

    owner_options: EntityOption[];
    beneficiary_options: {
        id: string;
        name: string;
    }[];
    participant_options: EntityOption[];
}>();

const { t, locale } = useI18n();

const activeTab = ref('overview');

const creditDialog = ref(false);
const debitDialog = ref(false);
const participantDialog = ref(false);
const ownerDialog = ref(false);
const beneficiaryDialog = ref(false);
const archiveDialog = ref(false);

const selectedParticipant = ref<Participant | null>(null);

const isArchived = computed(() => props.account.archived_at !== null);

const canManage = computed(
    () => props.permissions.manage && !isArchived.value,
);

const canCredit = computed(
    () => props.permissions.credit && !isArchived.value,
);

const canDebit = computed(
    () => props.permissions.debit && !isArchived.value,
);

const canManageParticipants = computed(
    () => props.permissions.manage_participants && !isArchived.value,
);

const maximumDecimalPlaces = computed(() =>
    Math.min(
        Math.max(props.account.credit_type.decimal_places, 0),
        2,
    ),
);

const amountStep = computed(() =>
    1 / (10 ** maximumDecimalPlaces.value),
);

const creditTypeLabel = computed(() => {
    const name = props.account.credit_type.name;
    const symbol = props.account.credit_type.symbol;

    return symbol
        ? `${name} (${symbol})`
        : name;
});

const amountFormatter = computed(() => new Intl.NumberFormat(locale.value, {
    minimumFractionDigits: props.account.credit_type.decimal_places,
    maximumFractionDigits: props.account.credit_type.decimal_places,
}));

function formatAmount(value: string | number): string {
    return amountFormatter.value.format(Number(value));
}

function validateAmountPrecision(value: unknown): true | string {
    if (value === null || value === undefined || value === '') {
        return true;
    }

    const normalizedValue = String(value).trim();
    const match = normalizedValue.match(/^\d+(?:\.(\d+))?$/);

    if (!match) {
        return locale.value.startsWith('de')
            ? 'Bitte gib einen gültigen positiven Zahlenwert ein.'
            : 'Please enter a valid positive number.';
    }

    const fraction = match[1] ?? '';

    if (fraction.length > maximumDecimalPlaces.value) {
        return locale.value.startsWith('de')
            ? `Für diese Einheit sind maximal ${maximumDecimalPlaces.value} Nachkommastellen erlaubt.`
            : `This unit allows a maximum of ${maximumDecimalPlaces.value} decimal places.`;
    }

    return true;
}

function formatDate(value: string | null): string {
    if (!value) {
        return t('personal.riding_accounts.label.no_expiration');
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat(locale.value, {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
}

function formatDateTime(value: string): string {
    return new Intl.DateTimeFormat(locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function statusColor(status: AccountStatus): string {
    switch (status) {
        case 'active':
            return 'success';
        case 'paused':
            return 'warning';
        case 'completed':
            return 'secondary';
    }
}

function statusLabel(status: AccountStatus): string {
    return t(`personal.riding_accounts.status.${status}`);
}

function transactionLabel(transaction: Transaction): string {
    if (transaction.type) {
        return t(
            `personal.riding_accounts.transaction_types.${transaction.type}`,
            transaction.type,
        );
    }

    return transaction.direction === 'credit'
        ? t('personal.riding_accounts.transaction.credit')
        : t('personal.riding_accounts.transaction.debit');
}

function transactionColor(direction: Transaction['direction']): string {
    return direction === 'credit' ? 'success' : 'error';
}

function transactionIcon(direction: Transaction['direction']): string {
    return direction === 'credit'
        ? 'mdi-arrow-down-left'
        : 'mdi-arrow-up-right';
}

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.visit(url, {
        preserveScroll: true,
        preserveState: true,
    });
}

/*
|--------------------------------------------------------------------------
| Master Data
|--------------------------------------------------------------------------
*/

const detailsForm = useForm({
    name: props.account.name,
    description: props.account.description ?? '',
    allow_negative_balance: props.account.allow_negative_balance, 
});

function saveDetails(): void {
    detailsForm.put(
        `/personal/riding-accounts/${props.account.id}`,
        {
            preserveScroll: true,
        },
    );
}

/*
|--------------------------------------------------------------------------
| Credits
|--------------------------------------------------------------------------
*/

const creditForm = useForm({
    amount: '',
    comment: '',
    expires_at: '',
    multiplier: '',
});

function submitCredit(): void {
    const precisionValidation = validateAmountPrecision(creditForm.amount);

    if (precisionValidation !== true) {
        creditForm.setError('amount', precisionValidation);
        return;
    }

    creditForm.transform((data) => ({
        ...data,
        expires_at: data.expires_at || null,
        multiplier: data.multiplier || null,
    })).post(
        `/personal/riding-accounts/${props.account.id}/credits`,
        {
            preserveScroll: true,
            onSuccess: () => {
                creditDialog.value = false;
                creditForm.reset();
            },
        },
    );
}

/*
|--------------------------------------------------------------------------
| Debits
|--------------------------------------------------------------------------
*/

const debitForm = useForm({
    amount: '',
    comment: '',
});

const debitMaximum = computed(() => {
    if (props.account.allow_negative_balance) {
        return undefined;
    }

    return Math.max(Number(props.account.balance), 0);
});

const debitExceedsBalance = computed(() => {
    const amount = Number(debitForm.amount);
    const balance = Number(props.account.balance);

    return !props.account.allow_negative_balance
        && debitForm.amount !== ''
        && Number.isFinite(amount)
        && amount > balance;
});

const debitWillBeNegative = computed(() => {
    const amount = Number(debitForm.amount);
    const balance = Number(props.account.balance);

    return props.account.allow_negative_balance
        && debitForm.amount !== ''
        && Number.isFinite(amount)
        && amount > balance;
});


function submitDebit(): void {
    const precisionValidation = validateAmountPrecision(debitForm.amount);

    if (precisionValidation !== true) {
        debitForm.setError('amount', precisionValidation);
        return;
    }

    if (debitExceedsBalance.value) {
        return;
    }

    debitForm.post(
        `/personal/riding-accounts/${props.account.id}/debits`,
        {
            preserveScroll: true,
            onSuccess: () => {
                debitDialog.value = false;
                debitForm.reset();
            },
        },
    );
}

/*
|--------------------------------------------------------------------------
| Owner
|--------------------------------------------------------------------------
*/

const ownerForm = useForm({
    owner_type: props.account.owner.type,
    owner_id: props.account.owner.id,
});

const selectedOwnerOptions = computed(() =>
    props.owner_options.filter(
        (option) => option.type === ownerForm.owner_type,
    ),
);

function saveOwner(): void {
    ownerForm.put(
        `/personal/riding-accounts/${props.account.id}/owner`,
        {
            preserveScroll: true,
            onSuccess: () => {
                ownerDialog.value = false;
            },
        },
    );
}

/*
|--------------------------------------------------------------------------
| Beneficiary
|--------------------------------------------------------------------------
*/

const beneficiaryForm = useForm({
    beneficiary_person_id: props.account.beneficiary.id,
});

function saveBeneficiary(): void {
    beneficiaryForm.put(
        `/personal/riding-accounts/${props.account.id}/beneficiary`,
        {
            preserveScroll: true,
            onSuccess: () => {
                beneficiaryDialog.value = false;
            },
        },
    );
}

/*
|--------------------------------------------------------------------------
| Participants
|--------------------------------------------------------------------------
*/

const participantForm = useForm({
    type: 'user' as EntityType,
    id: '',
    visibility: 'balance' as Visibility,
    can_manage: false,
    can_credit: false,
    can_debit: false,
    can_manage_entries: false,
    can_manage_participants: false,
});

const participantEditForm = useForm({
    visibility: 'balance' as Visibility,
    can_manage: false,
    can_credit: false,
    can_debit: false,
    can_manage_entries: false,
    can_manage_participants: false,
});

const availableParticipantOptions = computed(() =>
    props.participant_options.filter((option) => {
        return !props.account.participants.some(
            (participant) =>
                participant.participant_type === option.type
                && participant.participant_id === option.id,
        );
    }),
);

function openAddParticipant(): void {
    selectedParticipant.value = null;
    participantForm.reset();
    participantForm.type = 'user';
    participantForm.visibility = 'balance';
    participantDialog.value = true;
}

function openEditParticipant(participant: Participant): void {
    selectedParticipant.value = participant;

    participantEditForm.defaults({
        visibility: participant.visibility,
        can_manage: participant.can_manage,
        can_credit: participant.can_credit,
        can_debit: participant.can_debit,
        can_manage_entries: participant.can_manage_entries,
        can_manage_participants: participant.can_manage_participants,
    });

    participantEditForm.reset();

    participantDialog.value = true;
}

function submitParticipant(): void {
    if (selectedParticipant.value) {
        participantEditForm.put(
            `/personal/riding-accounts/${props.account.id}/participants/${selectedParticipant.value.id}`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    participantDialog.value = false;
                    selectedParticipant.value = null;
                },
            },
        );

        return;
    }

    participantForm.post(
        `/personal/riding-accounts/${props.account.id}/participants`,
        {
            preserveScroll: true,
            onSuccess: () => {
                participantDialog.value = false;
                participantForm.reset();
            },
        },
    );
}

function removeParticipant(participant: Participant): void {
    if (!window.confirm(t('personal.riding_accounts.confirm.remove_participant'))) {
        return;
    }

    router.delete(
        `/personal/riding-accounts/${props.account.id}/participants/${participant.id}`,
        {
            preserveScroll: true,
        },
    );
}

/*
|--------------------------------------------------------------------------
| Archive
|--------------------------------------------------------------------------
*/

const archiveForm = useForm({
    reason: '',
});

function archiveAccount(): void {
    archiveForm.post(
        `/personal/riding-accounts/${props.account.id}/archive`,
        {
            preserveScroll: true,
            onSuccess: () => {
                archiveDialog.value = false;
            },
        },
    );
}

function restoreAccount(): void {
    router.post(
        `/personal/riding-accounts/${props.account.id}/restore`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function paginationLabel(label: string): string|null {
    if (label.includes('previous')) {
        return t('navigation.general.pagination.previous');
    }

    if (label.includes('next')) {
        return t('navigation.general.pagination.next');
    }

    return Number.isInteger(Number(label)) ? label : null;
}
</script>

<template>
    <AppLayout :title="account.name">
        <div class="sm-page">
            <header class="sm-page-heading">
                <div>
                    <div class="sm-page-heading__eyebrow">
                        {{ t('personal.riding_accounts.label.eyebrow').toUpperCase() }}
                    </div>

                    <div class="d-flex flex-wrap align-center ga-3">
                        <h1>{{ account.name }}</h1>

                        <v-chip
                            size="small"
                            :color="statusColor(account.status)"
                            variant="tonal"
                        >
                            {{ statusLabel(account.status) }}
                        </v-chip>

                        <v-chip
                            v-if="isArchived"
                            size="small"
                            color="warning"
                            variant="tonal"
                        >
                            {{ t('personal.riding_accounts.archive.archived') }}
                        </v-chip>
                    </div>

                    <h2>{{ creditTypeLabel }}</h2>

                    <p v-if="account.description">
                        {{ account.description }}
                    </p>
                </div>

                <div class="d-flex flex-wrap ga-2">
                    <Link
                        href="/personal/riding-accounts"
                        class="text-decoration-none"
                        >
                        <v-btn 
                            variant="tonal"
                            prepend-icon="mdi-arrow-left"
                            >
                            {{ t('personal.riding_accounts.action.back') }}
                        </v-btn>
                    </Link>

                    <v-btn
                        v-if="canCredit"
                        color="success"
                        prepend-icon="mdi-plus"
                        @click="creditDialog = true"
                    >
                        {{ t('personal.riding_accounts.action.credit') }}
                    </v-btn>

                    <v-btn
                        v-if="canDebit"
                        color="error"
                        variant="tonal"
                        prepend-icon="mdi-minus"
                        @click="debitDialog = true"
                    >
                        {{ t('personal.riding_accounts.action.debit') }}
                    </v-btn>
                </div>
            </header>

            <v-alert
                v-if="isArchived"
                type="warning"
                variant="tonal"
                class="mb-6"
            >
                <div class="d-flex flex-wrap align-center justify-space-between ga-3">
                    <div>
                        <div class="font-weight-medium">
                            {{ t('personal.riding_accounts.archive.archived') }}
                        </div>

                        <div class="text-body-2">
                            {{ account.archive_reason
                                || t('personal.riding_accounts.archive.no_reason') }}
                        </div>
                    </div>

                    <v-btn
                        v-if="permissions.restore"
                        color="warning"
                        variant="flat"
                        @click="restoreAccount"
                    >
                        {{ t('personal.riding_accounts.action.restore') }}
                    </v-btn>
                </div>
            </v-alert>

            <v-tabs
                v-model="activeTab"
                color="primary"
                class="mb-5"
            >
                <v-tab value="overview">
                    <v-icon start icon="mdi-view-dashboard-outline" />
                    {{ t('personal.riding_accounts.tab.overview') }}
                </v-tab>

                <v-tab
                    v-if="permissions.view_entries"
                    value="transactions"
                >
                    <v-icon start icon="mdi-swap-horizontal" />
                    {{ t('personal.riding_accounts.tab.transactions') }}
                </v-tab>

                <v-tab
                    v-if="canManage || canManageParticipants"
                    value="manage"
                >
                    <v-icon start icon="mdi-cog-outline" />
                    {{ t('personal.riding_accounts.tab.manage') }}
                </v-tab>
            </v-tabs>

            <v-window v-model="activeTab">
                <!-- Overview -->
                <v-window-item value="overview">
                    <div class="detail-grid">
                        <section class="sm-panel pa-5 detail-balance">
                            <div class="text-overline text-medium-emphasis">
                                {{ t('personal.riding_accounts.label.available_balance') }}
                            </div>

                            <div class="detail-balance__amount">
                                {{ formatAmount(account.balance) }}
                            </div>

                            <div class="text-body-2 text-medium-emphasis">
                                {{ creditTypeLabel }}
                            </div>

                            <v-divider class="my-4" />

                            <div class="detail-stats">
                                <div>
                                    <span>{{ t('personal.riding_accounts.label.total_credited') }}</span>
                                    <strong class="text-success">
                                        {{ formatAmount(account.total_credited) }}
                                    </strong>
                                </div>

                                <div>
                                    <span>{{ t('personal.riding_accounts.label.total_debited') }}</span>
                                    <strong class="text-error">
                                        {{ formatAmount(account.total_debited) }}
                                    </strong>
                                </div>
                            </div>
                        </section>

                        <section class="sm-panel pa-5">
                            <h3 class="text-h6 mb-4">
                                {{ t('personal.riding_accounts.section.account_details') }}
                            </h3>

                            <div class="detail-list">
                                <div>
                                    <span>{{ t('personal.riding_accounts.label.owner') }}</span>
                                    <strong>{{ account.owner.name }}</strong>
                                </div>

                                <div>
                                    <span>{{ t('personal.riding_accounts.label.beneficiary') }}</span>
                                    <strong>{{ account.beneficiary.name }}</strong>
                                </div>

                                <div>
                                    <span>{{ t('personal.riding_accounts.label.valid_until') }}</span>
                                    <strong>{{ formatDate(account.expires_at) }}</strong>
                                </div>

                                <div>
                                    <span>{{ t('personal.riding_accounts.label.visibility') }}</span>
                                    <strong>
                                        {{ t(`personal.riding_accounts.visibility.${account.visibility}`) }}
                                    </strong>
                                </div>
                            </div>
                        </section>

                        <section class="sm-panel pa-5">
                            <div class="d-flex align-center justify-space-between mb-4">
                                <h3 class="text-h6">
                                    {{ t('personal.riding_accounts.section.organizers') }}
                                </h3>
                            </div>

                            <v-list
                                v-if="account.organizers.length"
                                density="compact"
                                class="pa-0"
                            >
                                <v-list-item
                                    v-for="organizer in account.organizers"
                                    :key="organizer.id"
                                    prepend-icon="mdi-account-star-outline"
                                    :title="organizer.name"
                                />
                            </v-list>

                            <p v-else class="text-medium-emphasis">
                                {{ t('personal.riding_accounts.label.no_organizer') }}
                            </p>
                        </section>

                        <section class="sm-panel pa-5">
                            <div class="d-flex align-center justify-space-between mb-4">
                                <h3 class="text-h6">
                                    {{ t('personal.riding_accounts.section.participants') }}
                                </h3>

                                <v-btn
                                    v-if="canManageParticipants"
                                    icon="mdi-plus"
                                    size="small"
                                    variant="tonal"
                                    @click="openAddParticipant"
                                />
                            </div>

                            <v-list
                                v-if="account.participants.length"
                                density="compact"
                                class="pa-0"
                            >
                                <v-list-item
                                    v-for="participant in account.participants"
                                    :key="participant.id"
                                    prepend-icon="mdi-account-outline"
                                    :title="participant.name"
                                    :subtitle="t(`personal.riding_accounts.visibility.${participant.visibility}`)"
                                >
                                    <template #append>
                                        <v-btn
                                            v-if="canManageParticipants"
                                            icon="mdi-pencil-outline"
                                            size="small"
                                            variant="text"
                                            @click="openEditParticipant(participant)"
                                        />
                                    </template>
                                </v-list-item>
                            </v-list>

                            <p v-else class="text-medium-emphasis">
                                {{ t('personal.riding_accounts.label.no_participants') }}
                            </p>
                        </section>
                    </div>
                </v-window-item>

                <!-- Transactions -->
                <v-window-item
                    v-if="permissions.view_entries"
                    value="transactions"
                >
                    <section class="sm-panel pa-4">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6">
                                    {{ t('personal.riding_accounts.section.transactions') }}
                                </h3>

                                <p class="text-body-2 text-medium-emphasis">
                                    {{ t('navigation.general.pagination.showing', {
                                        from: transactions.from ?? 0,
                                        to: transactions.to ?? 0,
                                        total: transactions.total,
                                    }) }}
                                </p>
                            </div>

                            <div class="d-flex ga-2">
                                <v-btn
                                    v-if="canCredit"
                                    color="success"
                                    variant="tonal"
                                    prepend-icon="mdi-plus"
                                    @click="creditDialog = true"
                                >
                                    {{ t('personal.riding_accounts.action.credit') }}
                                </v-btn>

                                <v-btn
                                    v-if="canDebit"
                                    color="error"
                                    variant="tonal"
                                    prepend-icon="mdi-minus"
                                    @click="debitDialog = true"
                                >
                                    {{ t('personal.riding_accounts.action.debit') }}
                                </v-btn>
                            </div>
                        </div>

                        <v-table>
                            <thead>
                                <tr>
                                    <th>{{ t('personal.riding_accounts.transaction.date') }}</th>
                                    <th>{{ t('personal.riding_accounts.transaction.type') }}</th>
                                    <th>{{ t('personal.riding_accounts.transaction.comment') }}</th>
                                    <th>{{ t('personal.riding_accounts.transaction.creator') }}</th>
                                    <th class="text-right">
                                        {{ t('personal.riding_accounts.transaction.amount') }}
                                    </th>
                                    <th class="text-right">
                                        {{ t('personal.riding_accounts.transaction.balance_after') }}
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="transaction in transactions.data"
                                    :key="transaction.id"
                                >
                                    <td class="text-no-wrap">
                                        {{ formatDateTime(transaction.created_at) }}
                                    </td>

                                    <td>
                                        <div class="d-flex align-center ga-2">
                                            <v-icon
                                                :icon="transactionIcon(transaction.direction)"
                                                :color="transactionColor(transaction.direction)"
                                            />

                                            <div>
                                                <div class="font-weight-medium">
                                                    {{ transactionLabel(transaction) }}
                                                </div>

                                                <div class="text-caption text-medium-emphasis">
                                                    #{{ transaction.sequence_number }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="transaction-comment">
                                        {{ transaction.comment || '—' }}

                                        <div
                                            v-if="transaction.reversal_of"
                                            class="text-caption text-medium-emphasis"
                                        >
                                            {{ t('personal.riding_accounts.transaction.reversal_of', {
                                                number: transaction.reversal_of.sequence_number,
                                            }) }}
                                        </div>
                                    </td>

                                    <td>
                                        {{ transaction.creator?.name || '—' }}
                                    </td>

                                    <td
                                        class="text-right text-no-wrap font-weight-medium"
                                        :class="`text-${transactionColor(transaction.direction)}`"
                                    >
                                        {{ transaction.direction === 'credit' ? '+' : '−' }}
                                        {{ formatAmount(transaction.amount) }}
                                    </td>

                                    <td class="text-right text-no-wrap">
                                        {{ formatAmount(transaction.balance_after) }}
                                    </td>
                                </tr>

                                <tr v-if="!transactions.data.length">
                                    <td colspan="6" class="text-center py-8 text-medium-emphasis">
                                        {{ t('personal.riding_accounts.empty.transactions') }}
                                    </td>
                                </tr>
                            </tbody>
                        </v-table>

                        <div
                            v-if="transactions.last_page > 1"
                            class="d-flex flex-wrap align-center justify-space-between ga-3 mt-4"
                        >
                            <span class="text-caption text-medium-emphasis">
                                {{ t('navigation.general.pagination.page', {
                                    current: transactions.current_page,
                                    last: transactions.last_page,
                                }) }}
                            </span>

                            <div class="d-flex flex-wrap ga-1">
                                <v-btn
                                    v-for="(link, index) in transactions.links"
                                    :key="index"
                                    size="small"
                                    :variant="link.active ? 'flat' : 'text'"
                                    :color="link.active ? 'primary' : undefined"
                                    :disabled="!link.url"
                                    @click="goToPage(link.url)"
                                >
                                    <span>{{ paginationLabel(link.label) }}</span>
                                </v-btn>
                            </div>
                        </div>
                    </section>
                </v-window-item>

                <!-- Manage -->
                <v-window-item
                    v-if="canManage || canManageParticipants"
                    value="manage"
                >
                    <div class="manage-grid">
                        <section
                            v-if="canManage"
                            class="sm-panel pa-5"
                        >
                            <h3 class="text-h6 mb-4">
                                {{ t('personal.riding_accounts.manage.general') }}
                            </h3>

                            <v-form @submit.prevent="saveDetails">
                                <v-text-field
                                    v-model="detailsForm.name"
                                    :label="t('personal.riding_accounts.form.name')"
                                    :error-messages="detailsForm.errors.name"
                                    variant="outlined"
                                    required
                                />

                                <v-textarea
                                    v-model="detailsForm.description"
                                    :label="t('personal.riding_accounts.form.description')"
                                    :error-messages="detailsForm.errors.description"
                                    variant="outlined"
                                    rows="3"
                                    auto-grow
                                />

                                <v-switch
                                    v-model="detailsForm.allow_negative_balance"
                                    :label="t('personal.riding_accounts.form.allow_negative_balance')"
                                    color="primary"
                                    hide-details
                                />

                                <div class="d-flex justify-end">
                                    <v-btn
                                        type="submit"
                                        color="primary"
                                        :loading="detailsForm.processing"
                                    >
                                        {{ t('personal.riding_accounts.action.save') }}
                                    </v-btn>
                                </div>
                            </v-form>

                        </section>

                        <section
                            v-if="canManage"
                            class="sm-panel pa-5"
                        >
                            <h3 class="text-h6 mb-4">
                                {{ t('personal.riding_accounts.manage.owner') }}
                            </h3>

                            <div class="d-flex align-center justify-space-between ga-3">
                                <div>
                                    <div class="font-weight-medium">
                                        {{ account.owner.name }}
                                    </div>

                                    <div class="text-caption text-medium-emphasis">
                                        {{ t(`personal.riding_accounts.entity_type.${account.owner.type}`) }}
                                    </div>
                                </div>

                                <v-btn
                                    variant="tonal"
                                    prepend-icon="mdi-pencil-outline"
                                    @click="ownerDialog = true"
                                >
                                    {{ t('personal.riding_accounts.action.edit') }}
                                </v-btn>
                            </div>
                        </section>

                        <section
                            v-if="canManage"
                            class="sm-panel pa-5"
                        >
                            <h3 class="text-h6 mb-4">
                                {{ t('personal.riding_accounts.manage.beneficiary') }}
                            </h3>

                            <div class="d-flex align-center justify-space-between ga-3">
                                <div>
                                    <div class="font-weight-medium">
                                        {{ account.beneficiary.name }}
                                    </div>

                                    <div class="text-caption text-medium-emphasis">
                                        {{ t('personal.riding_accounts.manage.beneficiary_hint') }}
                                    </div>
                                </div>

                                <v-btn
                                    variant="tonal"
                                    prepend-icon="mdi-pencil-outline"
                                    @click="beneficiaryDialog = true"
                                >
                                    {{ t('personal.riding_accounts.action.edit') }}
                                </v-btn>
                            </div>
                        </section>

                        <section
                            v-if="canManageParticipants"
                            class="sm-panel pa-5"
                        >
                            <div class="d-flex align-center justify-space-between mb-4">
                                <h3 class="text-h6">
                                    {{ t('personal.riding_accounts.manage.participants') }}
                                </h3>

                                <v-btn
                                    color="primary"
                                    prepend-icon="mdi-plus"
                                    @click="openAddParticipant"
                                >
                                    {{ t('personal.riding_accounts.action.add') }}
                                </v-btn>
                            </div>

                            <v-list
                                v-if="account.participants.length"
                                class="pa-0"
                            >
                                <v-list-item
                                    v-for="participant in account.participants"
                                    :key="participant.id"
                                    :title="participant.name"
                                    :subtitle="t(`personal.riding_accounts.visibility.${participant.visibility}`)"
                                >
                                    <template #append>
                                        <div class="d-flex ga-1">
                                            <v-btn
                                                icon="mdi-pencil-outline"
                                                size="small"
                                                variant="text"
                                                @click="openEditParticipant(participant)"
                                            />

                                            <v-btn
                                                icon="mdi-delete-outline"
                                                size="small"
                                                color="error"
                                                variant="text"
                                                @click="removeParticipant(participant)"
                                            />
                                        </div>
                                    </template>
                                </v-list-item>
                            </v-list>

                            <p v-else class="text-medium-emphasis">
                                {{ t('personal.riding_accounts.label.no_participants') }}
                            </p>
                        </section>

                        <section
                            v-if="permissions.archive && !isArchived"
                            class="sm-panel pa-5 manage-danger-zone"
                        >
                            <h3 class="text-h6 mb-2">
                                {{ t('personal.riding_accounts.manage.archive') }}
                            </h3>

                            <p class="text-body-2 text-medium-emphasis mb-4">
                                {{ t('personal.riding_accounts.manage.archive_hint') }}
                            </p>

                            <v-btn
                                color="warning"
                                variant="tonal"
                                prepend-icon="mdi-archive-outline"
                                @click="archiveDialog = true"
                            >
                                {{ t('personal.riding_accounts.action.archive') }}
                            </v-btn>
                        </section>
                    </div>
                </v-window-item>
            </v-window>
        </div>

        <!-- Credit dialog -->
        <v-dialog v-model="creditDialog" max-width="520">
            <v-card>
                <v-card-title>
                    {{ t('personal.riding_accounts.dialog.credit_title') }}
                </v-card-title>

                <v-card-text>
                    <v-form @submit.prevent="submitCredit">
                        <v-text-field
                            v-model="creditForm.amount"
                            :label="t('personal.riding_accounts.form.amount')"
                            :suffix="creditTypeLabel"
                            :error-messages="creditForm.errors.amount"
                            :rules="[validateAmountPrecision]"
                            type="number"
                            min="0"
                            step=1
                            inputmode="decimal"
                            variant="outlined"
                            required
                        />

                        <v-text-field
                            v-if="account.credit_type.multiplier_allowed"
                            v-model="creditForm.multiplier"
                            :label="t('personal.riding_accounts.form.multiplier')"
                            :error-messages="creditForm.errors.multiplier"
                            type="number"
                            min="1"
                            step="1"
                            variant="outlined"
                        />

                        <v-text-field
                            v-model="creditForm.expires_at"
                            :label="t('personal.riding_accounts.form.expires_at')"
                            :error-messages="creditForm.errors.expires_at"
                            type="date"
                            variant="outlined"
                            clearable
                        />

                        <v-textarea
                            v-model="creditForm.comment"
                            :label="t('personal.riding_accounts.form.comment')"
                            :error-messages="creditForm.errors.comment"
                            variant="outlined"
                            rows="2"
                        />
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="creditDialog = false"
                    >
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="success"
                        :loading="creditForm.processing"
                        @click="submitCredit"
                    >
                        {{ t('personal.riding_accounts.action.credit') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Debit dialog -->
        <v-dialog v-model="debitDialog" max-width="520">
            <v-card>
                <v-card-title>
                    {{ t('personal.riding_accounts.dialog.debit_title') }}
                </v-card-title>

                <v-card-text>
                    <v-form @submit.prevent="submitDebit">
                        <v-text-field
                            v-model="debitForm.amount"
                            :label="t('personal.riding_accounts.form.amount')"
                            :suffix="creditTypeLabel"
                            :error-messages="debitForm.errors.amount"
                            :rules="[validateAmountPrecision]"
                            :max="debitMaximum"
                            step="1"
                            type="number"
                            min="0"
                            inputmode="decimal"
                            variant="outlined"
                            required
                        />

                        <v-alert
                            v-if="debitExceedsBalance"
                            type="error"
                            variant="tonal"
                            density="compact"
                            class="mb-4"
                        >
                            {{ t('personal.riding_accounts.dialog.debit_not_allowed') }}
                        </v-alert>

                        <v-alert
                            v-else-if="debitWillBeNegative"
                            type="warning"
                            variant="tonal"
                            density="compact"
                            class="mb-4"
                        >
                            {{ t('personal.riding_accounts.dialog.debit_negative_balance') }}
                        </v-alert>

                        <v-textarea
                            v-model="debitForm.comment"
                            :label="t('personal.riding_accounts.form.comment')"
                            :error-messages="debitForm.errors.comment"
                            variant="outlined"
                            rows="2"
                        />
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="debitDialog = false"
                    >
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="error"
                        :loading="debitForm.processing"
                        :disabled="debitExceedsBalance"
                        @click="submitDebit"
                    >
                        {{ t('personal.riding_accounts.action.debit') }}
                    </v-btn>

                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Owner dialog -->
        <v-dialog v-model="ownerDialog" max-width="520">
            <v-card>
                <v-card-title>
                    {{ t('personal.riding_accounts.dialog.owner_title') }}
                </v-card-title>

                <v-card-text>
                    <v-select
                        v-model="ownerForm.owner_type"
                        :items="[
                            { title: t('personal.riding_accounts.entity_type.user'), value: 'user' },
                            { title: t('personal.riding_accounts.entity_type.community'), value: 'community' },
                        ]"
                        :label="t('personal.riding_accounts.form.owner_type')"
                        variant="outlined"
                    />

                    <v-select
                        v-model="ownerForm.owner_id"
                        :items="selectedOwnerOptions"
                        item-title="name"
                        item-value="id"
                        :label="t('personal.riding_accounts.form.owner')"
                        :error-messages="ownerForm.errors.owner_id"
                        variant="outlined"
                    />
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn variant="text" @click="ownerDialog = false">
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="primary"
                        :loading="ownerForm.processing"
                        @click="saveOwner"
                    >
                        {{ t('personal.riding_accounts.action.save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Beneficiary dialog -->
        <v-dialog v-model="beneficiaryDialog" max-width="520">
            <v-card>
                <v-card-title>
                    {{ t('personal.riding_accounts.dialog.beneficiary_title') }}
                </v-card-title>

                <v-card-text>
                    <v-select
                        v-model="beneficiaryForm.beneficiary_person_id"
                        :items="beneficiary_options"
                        item-title="name"
                        item-value="id"
                        :label="t('personal.riding_accounts.form.beneficiary')"
                        :error-messages="beneficiaryForm.errors.beneficiary_person_id"
                        variant="outlined"
                    />
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn variant="text" @click="beneficiaryDialog = false">
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="primary"
                        :loading="beneficiaryForm.processing"
                        @click="saveBeneficiary"
                    >
                        {{ t('personal.riding_accounts.action.save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Participant dialog -->
        <v-dialog v-model="participantDialog" max-width="620">
            <v-card>
                <v-card-title>
                    {{
                        selectedParticipant
                            ? t('personal.riding_accounts.dialog.participant_edit_title')
                            : t('personal.riding_accounts.dialog.participant_add_title')
                    }}
                </v-card-title>

                <v-card-text>
                    <template v-if="!selectedParticipant">
                        <v-select
                            v-model="participantForm.type"
                            :items="[
                                { title: t('personal.riding_accounts.entity_type.user'), value: 'user' },
                                { title: t('personal.riding_accounts.entity_type.community'), value: 'community' },
                            ]"
                            :label="t('personal.riding_accounts.form.participant_type')"
                            variant="outlined"
                        />

                        <v-select
                            v-model="participantForm.id"
                            :items="availableParticipantOptions.filter(option => option.type === participantForm.type)"
                            item-title="name"
                            item-value="id"
                            :label="t('personal.riding_accounts.form.participant')"
                            :error-messages="participantForm.errors.id"
                            variant="outlined"
                        />
                    </template>

                    <v-select
                        v-if="selectedParticipant"
                        v-model="participantEditForm.visibility"
                        :items="[
                            { title: t('personal.riding_accounts.visibility.balance'), value: 'balance' },
                            { title: t('personal.riding_accounts.visibility.entries'), value: 'entries' },
                            { title: t('personal.riding_accounts.visibility.full'), value: 'full' },
                        ]"
                        :label="t('personal.riding_accounts.form.visibility')"
                        variant="outlined"
                    />

                    <v-select
                        v-else
                        v-model="participantForm.visibility"
                        :items="[
                            { title: t('personal.riding_accounts.visibility.balance'), value: 'balance' },
                            { title: t('personal.riding_accounts.visibility.entries'), value: 'entries' },
                            { title: t('personal.riding_accounts.visibility.full'), value: 'full' },
                        ]"
                        :label="t('personal.riding_accounts.form.visibility')"
                        variant="outlined"
                    />

                    <div class="text-subtitle-2 mb-2">
                        {{ t('personal.riding_accounts.manage.permissions') }}
                    </div>

                    <template v-if="selectedParticipant">
                        <v-switch
                            v-model="participantEditForm.can_manage"
                            :label="t('personal.riding_accounts.permission.manage')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantEditForm.can_credit"
                            :label="t('personal.riding_accounts.permission.credit')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantEditForm.can_debit"
                            :label="t('personal.riding_accounts.permission.debit')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantEditForm.can_manage_entries"
                            :label="t('personal.riding_accounts.permission.manage_entries')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantEditForm.can_manage_participants"
                            :label="t('personal.riding_accounts.permission.manage_participants')"
                            color="primary"
                            hide-details
                        />
                    </template>

                    <template v-else>
                        <v-switch
                            v-model="participantForm.can_manage"
                            :label="t('personal.riding_accounts.permission.manage')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantForm.can_credit"
                            :label="t('personal.riding_accounts.permission.credit')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantForm.can_debit"
                            :label="t('personal.riding_accounts.permission.debit')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantForm.can_manage_entries"
                            :label="t('personal.riding_accounts.permission.manage_entries')"
                            color="primary"
                            hide-details
                        />

                        <v-switch
                            v-model="participantForm.can_manage_participants"
                            :label="t('personal.riding_accounts.permission.manage_participants')"
                            color="primary"
                            hide-details
                        />
                    </template>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="participantDialog = false"
                    >
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="primary"
                        :loading="participantForm.processing || participantEditForm.processing"
                        @click="submitParticipant"
                    >
                        {{ t('personal.riding_accounts.action.save') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Archive dialog -->
        <v-dialog v-model="archiveDialog" max-width="520">
            <v-card>
                <v-card-title>
                    {{ t('personal.riding_accounts.dialog.archive_title') }}
                </v-card-title>

                <v-card-text>
                    <p class="mb-4">
                        {{ t('personal.riding_accounts.dialog.archive_hint') }}
                    </p>

                    <v-textarea
                        v-model="archiveForm.reason"
                        :label="t('personal.riding_accounts.form.archive_reason')"
                        :error-messages="archiveForm.errors.reason"
                        variant="outlined"
                        rows="3"
                    />
                </v-card-text>

                <v-card-actions>
                    <v-spacer />

                    <v-btn
                        variant="text"
                        @click="archiveDialog = false"
                    >
                        {{ t('personal.riding_accounts.action.cancel') }}
                    </v-btn>

                    <v-btn
                        color="warning"
                        :loading="archiveForm.processing"
                        @click="archiveAccount"
                    >
                        {{ t('personal.riding_accounts.action.archive') }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </AppLayout>
</template>

<style scoped>
.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.detail-balance {
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.detail-balance__amount {
    margin-top: 0.5rem;
    font-size: clamp(2rem, 5vw, 3rem);
    font-weight: 700;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.detail-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.detail-stats > div,
.detail-list > div {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-stats span,
.detail-list span {
    color: rgb(var(--v-theme-on-surface-variant));
    font-size: 0.8rem;
}

.detail-stats strong,
.detail-list strong {
    font-weight: 600;
}

.detail-list {
    display: grid;
    gap: 1rem;
}

.manage-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.manage-danger-zone {
    border: 1px solid rgba(var(--v-theme-warning), 0.4);
}

.transaction-comment {
    min-width: 180px;
    max-width: 320px;
    white-space: normal;
}

@media (max-width: 800px) {
    .detail-grid,
    .manage-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 600px) {
    .detail-stats {
        grid-template-columns: minmax(0, 1fr);
    }

    :deep(.v-table) {
        overflow-x: auto;
    }
}
</style>
