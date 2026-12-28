<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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

defineProps<{
    accounts: RidingAccount[];
}>();

const { t, locale } = useI18n();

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

                    <v-icon icon="mdi-ticket-confirmation-outline" size="24" />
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
</style>
