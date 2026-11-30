<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** EF01 / EF02 : inscription d'un client ou d'un conducteur. */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::normalize($this->input('phone')) ?? $this->input('phone'),
            'email' => $this->filled('email') ? mb_strtolower(trim($this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'role'       => ['required', 'in:client,conducteur'],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name'  => ['required', 'string', 'max:60'],
            'phone'      => ['required', 'regex:/^\+237[62]\d{8}$/', function ($attribute, $value, $fail) {
                if (User::where('phone', $value)->exists()) {
                    $fail('Ce numéro de téléphone est déjà utilisé.');
                }
            }],
            'email'      => ['nullable', 'email', 'max:120', function ($attribute, $value, $fail) {
                if ($value && User::where('email', $value)->exists()) {
                    $fail('Cette adresse e-mail est déjà utilisée.');
                }
            }],
            'password'   => ['required', 'confirmed', Password::min(8)->letters()->numbers()],

            // Champs réservés aux conducteurs
            'license_number'          => ['required_if:role,conducteur', 'nullable', 'string', 'max:40'],
            'motorcycle_brand'        => ['required_if:role,conducteur', 'nullable', 'string', 'max:40'],
            'motorcycle_model'        => ['nullable', 'string', 'max:40'],
            'motorcycle_registration' => ['required_if:role,conducteur', 'nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Numéro invalide. Exemple : 6 70 00 00 00 ou +237670000000.',
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'prénom',
            'last_name'  => 'nom',
            'phone'      => 'téléphone',
            'email'      => 'e-mail',
            'password'   => 'mot de passe',
            'license_number' => 'numéro de permis',
            'motorcycle_brand' => 'marque de la moto',
            'motorcycle_registration' => 'immatriculation',
        ];
    }
}
