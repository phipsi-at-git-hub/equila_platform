<?php
// app/Http/Controllers/RidingAccount/PersonalRidingAccountDetailController.php

declare(strict_types=1);

namespace App\Http\Controllers\RidingAccount;

use App\Http\Controllers\Controller;
use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\People\Person;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountParticipant;
use App\Services\RidingAccount\RidingAccountBookingService;
use App\Services\RidingAccount\RidingAccountPermissionService;
use App\Services\RidingAccount\RidingAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PersonalRidingAccountDetailController
 *
 * Handles the detail and management view of personal riding accounts.
 */
class PersonalRidingAccountDetailController extends Controller
{
    /**
     * __construct
     *
     * @param RidingAccountService $accountService
     * @param RidingAccountBookingService $bookingService
     * @param RidingAccountPermissionService $permissionService
     * @return void
     */
    public function __construct(
        private readonly RidingAccountService $accountService,
        private readonly RidingAccountBookingService $bookingService,
        private readonly RidingAccountPermissionService $permissionService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Detail view
    |--------------------------------------------------------------------------
    */
    /**
     * show
     *
     * Displays the account detail and management view.
     *
     * @param Request $request
     * @param string $accountId
     * @return Response
     */
    public function show(
        Request $request,
        string $accountId,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        $account = $this->accountService->getAccount(
            $user,
            $accountId,
        );

        $accountTotals = $this->bookingService->getAccountTotals(
            $user, 
            $accountId,
        );

        $permissions = $this->permissionService->getPermissions(
            $user,
            $account,
        );

        $transactions = null;

        if ($permissions['view_entries']) {
            $transactions = $this->bookingService->getEntries(
                $user,
                $accountId,
                25,
            );

            $transactions->through(
                fn ($entry) => [
                    'id' => $entry->id,
                    'sequence_number' => $entry->sequence_number,
                    'direction' => $entry->direction,
                    'amount' => $entry->amount,
                    'balance_after' => $entry->balance_after,
                    'type' => $entry->type,
                    'comment' => $entry->comment,
                    'created_at' => $entry->created_at?->toIso8601String(),

                    'creator' => [
                        'name' => $entry->creator?->username ?? '–',
                    ],

                    'reversal_of' => $entry->reversalOf
                        ? [
                            'id' => $entry->reversalOf->id,
                            'sequence_number' => $entry->reversalOf->sequence_number,
                        ]
                        : null,

                    'event' => $entry->event
                        ? [
                            'id' => $entry->event->id,
                            'name' => $entry->event->name ?? null,
                        ]
                        : null,
                ]
            );
        }

        return Inertia::render(
            'RidingAccount/Pages/PersonalRidingAccountDetail',
            [
                'account' => $this->mapAccount($account, $accountTotals),

                'transactions' => $transactions,

                'permissions' => $permissions,

                'owner_options' => $permissions['manage']
                    ? $this->accountService->getOwnerOptions()
                    : [],

                'beneficiary_options' => $permissions['manage']
                    ? $this->accountService->getBeneficiaryOptions()
                    : [],

                'participant_options' => $permissions['manage_participants']
                    ? $this->permissionService->getParticipantOptions()
                    : [],
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Account master data
    |--------------------------------------------------------------------------
    */
    /**
     * update
     *
     * Updates account master data.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function update(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'allow_negative_balance' => [
                'sometimes', 
                'boolean', 
            ], 
            'expires_at' => [
                'nullable',
                'date',
            ],
            'status' => [
                'sometimes',
                Rule::in(['active', 'paused', 'completed']),
            ],
            'visibility' => [
                'sometimes',
                Rule::in(['balance', 'entries', 'full']),
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->accountService->updateAccount(
            $user,
            $accountId,
            $validated,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.save')
        );
    }

    /**
     * updateOwner
     *
     * Updates the account owner.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function updateOwner(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'type' => [
                'required',
                Rule::in(['user', 'community']),
            ],
            'id' => [
                'required',
                'string',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->accountService->updateOwner(
            $user,
            $accountId,
            $validated['type'],
            $validated['id'],
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.save')
        );
    }

    /**
     * updateBeneficiary
     *
     * Updates the account beneficiary.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function updateBeneficiary(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'beneficiary_person_id' => [
                'required',
                'uuid',
                'exists:persons,id',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->accountService->updateBeneficiary(
            $user,
            $accountId,
            $validated['beneficiary_person_id'],
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.save')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Credits and debits
    |--------------------------------------------------------------------------
    */
    /**
     * credit
     *
     * Adds credit to the account.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function credit(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'expires_at' => [
                'nullable',
                'date',
            ],
            'multiplier' => [
                'nullable',
                'numeric',
                'gt:0',
            ],
            'event_id' => [
                'nullable',
                'uuid',
                'exists:events,id',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookingService->addCredit(
            actor: $user,
            accountId: $accountId,
            amount: $validated['amount'],
            comment: $validated['comment'] ?? null,
            expiresAt: $validated['expires_at'] ?? null,
            type: 'top_up',
            eventId: $validated['event_id'] ?? null,
            multiplier: $validated['multiplier'] ?? null,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.credit')
        );
    }

    /**
     * debit
     *
     * Debits the account.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function debit(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'event_id' => [
                'nullable',
                'uuid',
                'exists:events,id',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookingService->addDebit(
            actor: $user,
            accountId: $accountId,
            amount: $validated['amount'],
            comment: $validated['comment'] ?? null,
            type: 'debit',
            eventId: $validated['event_id'] ?? null,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.debit')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Participants
    |--------------------------------------------------------------------------
    */
    /**
     * storeParticipant
     *
     * Adds a participant to the account.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function storeParticipant(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'type' => [
                'required',
                Rule::in(['user', 'community']),
            ],
            'id' => [
                'required',
                'string',
            ],
            'visibility' => [
                'required',
                Rule::in(['balance', 'entries', 'full']),
            ],
            'can_manage' => [
                'sometimes',
                'boolean',
            ],
            'can_credit' => [
                'sometimes',
                'boolean',
            ],
            'can_debit' => [
                'sometimes',
                'boolean',
            ],
            'can_manage_entries' => [
                'sometimes',
                'boolean',
            ],
            'can_manage_participants' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->permissionService->addParticipant(
            $user,
            $accountId,
            $validated,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.add')
        );
    }

    /**
     * updateParticipant
     *
     * Updates a participant's permissions.
     *
     * @param Request $request
     * @param string $accountId
     * @param string $participantId
     * @return RedirectResponse
     */
    public function updateParticipant(
        Request $request,
        string $accountId,
        string $participantId,
    ): RedirectResponse {
        $validated = $request->validate([
            'visibility' => [
                'sometimes',
                Rule::in(['balance', 'entries', 'full']),
            ],
            'can_manage' => [
                'sometimes',
                'boolean',
            ],
            'can_credit' => [
                'sometimes',
                'boolean',
            ],
            'can_debit' => [
                'sometimes',
                'boolean',
            ],
            'can_manage_entries' => [
                'sometimes',
                'boolean',
            ],
            'can_manage_participants' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->permissionService->updateParticipant(
            $user,
            $accountId,
            $participantId,
            $validated,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.save')
        );
    }

    /**
     * destroyParticipant
     *
     * Removes a participant from the account.
     *
     * @param Request $request
     * @param string $accountId
     * @param string $participantId
     * @return RedirectResponse
     */
    public function destroyParticipant(
        Request $request,
        string $accountId,
        string $participantId,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $this->permissionService->removeParticipant(
            $user,
            $accountId,
            $participantId,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.save')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Archive and restore
    |--------------------------------------------------------------------------
    */
    /**
     * archive
     *
     * Archives the account.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function archive(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->accountService->archiveAccount(
            $user,
            $accountId,
            $validated['reason'] ?? null,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.archive')
        );
    }

    /**
     * restore
     *
     * Restores an archived account.
     *
     * @param Request $request
     * @param string $accountId
     * @return RedirectResponse
     */
    public function restore(
        Request $request,
        string $accountId,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->accountService->restoreAccount(
            $user,
            $accountId,
            $validated['reason'] ?? null,
        );

        return back()->with(
            'success',
            __('personal.riding_accounts.action.restore')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | View data
    |--------------------------------------------------------------------------
    */
    /**
     * mapAccount
     *
     * Maps the already-loaded account data to the frontend representation.
     *
     * @param RidingAccount $account
     * @return array
     */
    private function mapAccount(
        RidingAccount $account, 
        array $accountTotals,
    ): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'description' => $account->description,
            'balance' => $account->balance,
            'allow_negative_balance' => $account->allow_negative_balance, 
            'status' => $account->status,
            'visibility' => $account->visibility,
            'expires_at' => $account->expires_at?->toDateString(),

            'archived_at' => $account->archived_at?->toIso8601String(),
            'archive_reason' => $account->archive_reason,

            'credit_type' => [
                'id' => $account->creditType->id,
                'code' => $account->creditType->code,
                'name' => $account->creditType->name,
                'symbol' => $account->creditType->symbol,
                'decimal_places' => $account->creditType->decimal_places,
                'multiplier_allowed' => $account->creditType->multiplier_allowed,
            ],

            'total_credited' => $accountTotals['total_credited'],
            'total_debited' => $accountTotals['total_debited'], 

            'owner' => [
                'id' => $account->owner?->getKey(),
                'type' => $account->owner_type,
                'name' => $this->getEntityName($account->owner),
            ],

            'beneficiary' => [
                'id' => $account->beneficiary?->id,
                'name' => $this->getPersonName($account->beneficiary),
                'user_id' => $account->beneficiary?->user?->id,
            ],

            'organizers' => $account->organizers->map(
                fn ($organizer) => [
                    'id' => $organizer->id,
                    'type' => $organizer->organizer_type,
                    'entity_id' => $organizer->organizer_id,
                    'name' => $this->getEntityName($organizer->organizer),
                ]
            )->values(),

            'participants' => $account->participants->map(
                fn (RidingAccountParticipant $participant) => [
                    'id' => $participant->id,
                    'type' => $participant->participant_type,
                    'entity_id' => $participant->participant_id,
                    'name' => $this->getEntityName($participant->participant),
                    'visibility' => $participant->visibility,
                    'can_manage' => $participant->can_manage,
                    'can_credit' => $participant->can_credit,
                    'can_debit' => $participant->can_debit,
                    'can_manage_entries' => $participant->can_manage_entries,
                    'can_manage_participants' => $participant->can_manage_participants,
                ]
            )->values(),
        ];
    }

    /**
     * getEntityName
     *
     * @param mixed $entity
     * @return string
     */
    private function getEntityName(mixed $entity): string
    {
        if ($entity instanceof User) {
            return $entity->username ?: '–';
        }

        if ($entity instanceof Community) {
            return $entity->name ?: '–';
        }

        return '–';
    }

    /**
     * getPersonName
     *
     * @param ?Person $person
     * @return string
     */
    private function getPersonName(?Person $person): string
    {
        if ($person === null) {
            return '–';
        }

        return trim(
            $person->first_name . ' ' . $person->last_name
        ) ?: '–';
    }
}
