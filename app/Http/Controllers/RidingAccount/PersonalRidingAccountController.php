<?php
// app/Http/Controllers/RidingAccount/PersonalRidingAccountController.php

declare(strict_types=1);

namespace App\Http\Controllers\RidingAccount;

use App\Http\Controllers\Controller;
use App\Models\Identity\User;
use App\Models\RidingAccount\RidingAccount;
use App\Services\RidingAccount\RidingAccountPermissionService;
use App\Services\RidingAccount\RidingAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PersonalRidingAccountController
 */
class PersonalRidingAccountController extends Controller
{
    /**
     * __construct
     *
     * @param RidingAccountService $ridingAccountService
     * @param RidingAccountPermissionService $permissionService
     * @return void
     */
    public function __construct(
        private readonly RidingAccountService $ridingAccountService,
        private readonly RidingAccountPermissionService $permissionService,
    ) {
    }

    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $accounts = $this->ridingAccountService->getPersonalAccounts($user);

        return Inertia::render(
            'RidingAccount/Pages/PersonalRidingAccounts',
            [
                'accounts' => $accounts->map(fn (RidingAccount $account) => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'description' => $account->description,
                    'balance' => $account->balance,
                    'status' => $account->status,
                    'visibility' => $account->visibility,
                    'expires_at' => $account->expires_at?->toDateString(),

                    'credit_type' => [
                        'code' => $account->creditType->code,
                        'name' => $account->creditType->name,
                        'symbol' => $account->creditType->symbol,
                        'decimal_places' => $account->creditType->decimal_places,
                    ],

                    'beneficiary' => [
                        'name' => $account->beneficiary
                            ? trim(
                                $account->beneficiary->first_name
                                . ' '
                                . $account->beneficiary->last_name
                            )
                            : '-',
                    ],

                    'total_credited' => $account->total_credited ?? 0,
                    'total_debited' => $account->total_debited ?? 0,

                    'organizers' => $account->organizers->map(
                        fn ($organizer) => [
                            'name' => $organizer->organizer?->name
                                ?? $organizer->organizer?->username
                                ?? '–',
                        ]
                    )->values(),

                    'recent_entries' => $account->entries->map(
                        fn ($entry) => [
                            'id' => $entry->id,
                            'date' => $entry->created_at->toDateString(),
                            'direction' => $entry->direction,
                            'amount' => $entry->amount,
                            'comment' => $entry->comment,
                        ]
                    )->values(),
                ])->values(),

                'credit_type_options' => $this->ridingAccountService
                    ->getCreditTypeOptions(),

                'owner_options' => $this->ridingAccountService
                    ->getOwnerOptions(),

                'beneficiary_options' => $this->ridingAccountService
                    ->getBeneficiaryOptions(),

                'organizer_options' => $this->permissionService
                    ->getParticipantOptions(),

                'participant_options' => $this->permissionService
                    ->getParticipantOptions(),
            ]
        );
    }

    /**
     * store
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'credit_type_id' => [
                'required',
                'uuid',
                Rule::exists('riding_account_credit_types', 'id')
                    ->where('is_active', true),
            ],
            'expires_at' => [
                'nullable',
                'date',
            ],
            'owner_type' => [
                'required',
                Rule::in(['user', 'community']),
            ],
            'owner_id' => [
                'required',
                'uuid',
            ],
            'beneficiary_person_id' => [
                'required',
                'uuid',
                Rule::exists('persons', 'id'),
            ],
            'organizers' => [
                'nullable',
                'array',
            ],
            'organizers.*.type' => [
                'required',
                Rule::in(['user', 'community']),
            ],
            'organizers.*.id' => [
                'required',
                'uuid',
            ],
            'participants' => [
                'nullable',
                'array',
            ],
            'participants.*.type' => [
                'required',
                Rule::in(['user', 'community']),
            ],
            'participants.*.id' => [
                'required',
                'uuid',
            ],
            'participants.*.visibility' => [
                'nullable',
                Rule::in(['balance', 'entries', 'full']),
            ],
            'participants.*.can_manage' => [
                'nullable',
                'boolean',
            ],
            'participants.*.can_credit' => [
                'nullable',
                'boolean',
            ],
            'participants.*.can_debit' => [
                'nullable',
                'boolean',
            ],
            'participants.*.can_manage_entries' => [
                'nullable',
                'boolean',
            ],
            'participants.*.can_manage_participants' => [
                'nullable',
                'boolean',
            ],
            'visibility' => [
                'required',
                Rule::in(['balance', 'entries', 'full']),
            ],
            'allow_negative_balance' => [
                'required',
                'boolean',
            ],
        ]);

        $this->ridingAccountService->createAccount($user, $data);

        return back()->with('success', 'Riding account created successfully.');
    }
}
