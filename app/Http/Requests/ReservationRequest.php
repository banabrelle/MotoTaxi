<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** EF11 : demande de course d'un client à un conducteur choisi. */
class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'driver_id'       => ['required', 'string', 'max:40'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'payment_method'  => ['required', 'in:cash,mobile_money'],

            'pickup'              => ['required', 'array'],
            'pickup.label'        => ['required', 'string', 'max:120'],
            'pickup.lat'          => ['required', 'numeric', 'between:-90,90'],
            'pickup.lng'          => ['required', 'numeric', 'between:-180,180'],

            'destination'         => ['required', 'array'],
            'destination.label'   => ['required', 'string', 'max:120'],
            'destination.lat'     => ['required', 'numeric', 'between:-90,90'],
            'destination.lng'     => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pickup.label'      => 'lieu de départ',
            'destination.label' => 'destination',
            'payment_method'    => 'mode de paiement',
        ];
    }
}
