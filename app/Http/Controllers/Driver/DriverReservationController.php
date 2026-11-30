<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Services\ReservationService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** EF14 / EF15 : accepter ou refuser une demande. */
class DriverReservationController extends Controller
{
    public function accept(Request $request, ReservationService $reservations, string $id): JsonResponse
    {
        $trip = $reservations->accept($request->user()->driverProfile(), $id);

        return response()->json(['message' => 'Demande acceptée.', 'trip' => Presenter::trip($trip, 'driver')]);
    }

    public function reject(Request $request, ReservationService $reservations, string $id): JsonResponse
    {
        $reservations->reject($request->user()->driverProfile(), $id);

        return response()->json(['message' => 'Demande refusée.']);
    }
}
