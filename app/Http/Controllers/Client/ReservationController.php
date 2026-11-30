<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** EF11, EF12, EF16 : demander une course, annuler une demande. */
class ReservationController extends Controller
{
    public function store(ReservationRequest $request, ReservationService $reservations): JsonResponse
    {
        $data = $request->validated();

        $reservation = $reservations->create(
            $request->user(),
            $data['driver_id'],
            [
                'label' => $data['pickup']['label'],
                'lat'   => (float) $data['pickup']['lat'],
                'lng'   => (float) $data['pickup']['lng'],
            ],
            [
                'label' => $data['destination']['label'],
                'lat'   => (float) $data['destination']['lat'],
                'lng'   => (float) $data['destination']['lng'],
            ],
            $data['payment_method'],
            $data['idempotency_key'],
        );

        return response()->json([
            'message'        => 'Demande envoyée au conducteur.',
            'reservation_id' => $reservation->sid(),
            'status'         => $reservation->status,
        ], 201);
    }

    public function cancel(Request $request, ReservationService $reservations, string $id): JsonResponse
    {
        $reservations->cancelPending($request->user(), $id);

        return response()->json(['message' => 'Demande annulée.']);
    }
}
