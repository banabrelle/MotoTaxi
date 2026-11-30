<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** EF05 : consulter et modifier les informations autorisées de son profil. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', ['user' => $user, 'driver' => $user->driverProfile()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $driver = $user->driverProfile();

        $request->merge([
            'phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone'),
            'email' => $request->filled('email') ? mb_strtolower(trim($request->input('email'))) : null,
        ]);

        $rules = [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name'  => ['required', 'string', 'max:60'],
            'phone'      => ['required', 'regex:/^\+237[62]\d{8}$/', function ($a, $value, $fail) use ($user) {
                $other = User::where('phone', $value)->first();
                if ($other && $other->sid() !== $user->sid()) {
                    $fail('Ce numéro de téléphone est déjà utilisé.');
                }
            }],
            'email'      => ['nullable', 'email', 'max:120', function ($a, $value, $fail) use ($user) {
                $other = $value ? User::where('email', $value)->first() : null;
                if ($other && $other->sid() !== $user->sid()) {
                    $fail('Cette adresse e-mail est déjà utilisée.');
                }
            }],
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password'     => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ];

        if ($driver) {
            $rules += [
                'motorcycle_brand'        => ['required', 'string', 'max:40'],
                'motorcycle_model'        => ['nullable', 'string', 'max:40'],
                'motorcycle_registration' => ['required', 'string', 'max:20'],
            ];
        }

        $data = $request->validate($rules, ['phone.regex' => 'Numéro invalide. Exemple : 6 70 00 00 00.']);

        if (! empty($data['new_password']) && ! Hash::check((string) $data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mot de passe actuel incorrect.'])->withInput();
        }

        // Rôle et statut du compte ne sont JAMAIS modifiables ici (seuls les champs autorisés sont copiés).
        $user->first_name = $data['first_name'];
        $user->last_name = $data['last_name'];
        $user->phone = $data['phone'];
        if (! empty($data['email'])) {
            $user->email = $data['email'];   // (un e-mail vide laisse simplement l'ancienne valeur)
        }
        if (! empty($data['new_password'])) {
            $user->password = $data['new_password'];
        }
        $user->save();

        if ($driver) {
            $driver->motorcycle = [
                'brand'        => $data['motorcycle_brand'],
                'model'        => $data['motorcycle_model'] ?? null,
                'registration' => $data['motorcycle_registration'],
            ];
            $driver->save();
        }

        return back()->with('success', 'Profil mis à jour.');
    }
}
