<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Driver;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** EF01 à EF03 : inscription, connexion, déconnexion. */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password'   => ['required', 'string'],
        ]);

        // On accepte le téléphone (principal) ou l'e-mail.
        $identifier = trim($data['identifier']);
        if (str_contains($identifier, '@')) {
            $credentials = ['email' => mb_strtolower($identifier), 'password' => $data['password']];
        } else {
            $credentials = ['phone' => Phone::normalize($identifier) ?? $identifier, 'password' => $data['password']];
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['identifier' => 'Identifiants incorrects.'])->onlyInput('identifier');
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Votre compte est suspendu. Contactez l\'administrateur.');
        }

        $request->session()->regenerate();   // protège contre la fixation de session

        return redirect()->intended($user->homeRoute());
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'phone'          => $data['phone'],
            'role'           => $data['role'],
            'account_status' => User::STATUS_ACTIVE,
            'password'       => $data['password'],
        ] + (! empty($data['email']) ? ['email' => $data['email']] : []));

        if ($data['role'] === User::ROLE_DRIVER) {
            try {
                Driver::create([
                    'user_id'             => $user->sid(),
                    'license_number'      => $data['license_number'],
                    'motorcycle'          => [
                        'brand'        => $data['motorcycle_brand'],
                        'model'        => $data['motorcycle_model'] ?? null,
                        'registration' => $data['motorcycle_registration'],
                    ],
                    'verification_status' => Driver::VERIF_PENDING,
                    'rating_average'      => 0,
                    'ratings_count'       => 0,
                ]);
            } catch (\Throwable $e) {
                $user->delete();   // pas de compte conducteur sans profil
                throw $e;
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        $message = $user->isDriver()
            ? 'Compte créé. Votre profil conducteur sera actif après validation par l\'administrateur.'
            : 'Bienvenue sur MotoTaxi !';

        return redirect($user->homeRoute())->with('success', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
