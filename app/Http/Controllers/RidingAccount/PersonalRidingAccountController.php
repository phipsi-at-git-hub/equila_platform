<?php
// app/Http/Controllers/RidingAccount/PersonalRidingAccountController.php

declare(strict_types=1);

namespace App\Http\Controllers\RidingAccount;

use App\Http\Controllers\Controller;
use App\Models\RidingAccount\RidingAccount;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PersonalRidingAccountController
 */
class PersonalRidingAccountController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $accounts = RidingAccount::query()
            ->where('beneficiary_person_id', $user->person_id)
            ->with([
                'creditType',
                'organizers.organizer',
            ])
            ->withSum([
                'entries as total_credited' => fn ($query) =>
                    $query->where('direction', 'credit'),
            ], 'amount')
            ->withSum([
                'entries as total_debited' => fn ($query) =>
                    $query->where('direction', 'debit'),
            ], 'amount')
            /*->with([
                'entries' => fn ($query) =>
                    $query->orderByDesc('sequence_number')->limit(5),
            ])*/
            ->orderBy('name')
            ->get();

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
            ]
        );
    }
}
