<?php
// app/Http/Controllers/Identity/ProfileController.php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ProfileController
 */
final class ProfileController extends Controller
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

        $user->load([
            'loginEmail',
            'person.emails',
            'person.phoneNumbers',
            'person.addresses',
        ]);

        $person = $user->person;

        return Inertia::render('Identity/Profile/Pages/ProfileIndex', [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'login_email' => $user->loginEmail
                    ? [
                        'id' => $user->loginEmail->id,
                        'email' => $user->loginEmail->email,
                    ]
                    : null,
            ],

            'person' => $person
                ? [
                    'id' => $person->id,
                    'first_name' => $person->first_name,
                    'last_name' => $person->last_name,
                    'title' => $person->title,
                    'birth_date' => $person->birthdate,
                    'gender' => $person->gender,

                    'emails' => $person->emails
                        ->map(fn ($email) => [
                            'id' => $email->id,
                            'email' => $email->email,
                            'is_primary' => (bool) $email->pivot->is_primary,
                            'is_login' => $user->login_email_id === $email->id,
                        ])
                        ->values(),

                    'phone_numbers' => $person->phoneNumbers
                        ->map(fn ($phoneNumber) => [
                            'id' => $phoneNumber->id,
                            'phone_number' => $phoneNumber->phone_number,
                            'is_primary' => (bool) $phoneNumber->pivot->is_primary,
                        ])
                        ->values(),

                    'addresses' => $person->addresses
                        ->map(fn ($address) => [
                            'id' => $address->id,
                            'street' => $address->street,
                            'postal_code' => $address->postal_code,
                            'city' => $address->city,
                            'country' => $address->country,
                            'is_primary' => (bool) $address->pivot->is_primary,
                        ])
                        ->values(),
                ]
                : null,
        ]);
    }
}
