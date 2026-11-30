<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Services\DriverAvailabilityService;
use App\Services\ReservationService;
use App\Services\StatisticsService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Espace conducteur : disponibilité (EF06), position GPS (EF07/EF08), demandes reçues (EF13) et course en cours. */
class DriverDashboardController extends Controller
{
    public function index(Request $request, DriverAvailabilityService $availability, StatisticsService $stats): View
    {
        $driver = $request->user()->driverProfile();
        abort_if(! $driver, 403);

        return view('driver.dashboard', [
            'driver' => $driver,
            'config' => [
                'center'  => config('mototaxi.map.center'),
                'zoom'    => config('mototaxi.map.zoom'),
                'currency' => config('mototaxi.currency'),
                'validated' => $driver->isValidated(),
                'urls' => [
                    'location'     => route('driver.location'),
                    'availability' => route('driver.availability'),
                    'active'       => route('driver.active'),
                    'reservations' => url('/driver/reservations'),
                    'trips'        => url('/driver/trips'),
                ],
            ],
        ]);
    }

    /** EF07 / EF08 : POST /driver/location {lat, lng} (envoyé toutes les 5 secondes). */
    public function location(Request $request, DriverAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $availability->updateLocation($request->user()->driverProfile(), (float) $data['lng'], (float) $data['lat']);

        return response()->json(['ok' => true]);
    }

    /** EF06 : PATCH /driver/availability {status: available|offline} */
    public function availability(Request $request, DriverAvailabilityService $availability): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:available,offline']]);
        $driver = $request->user()->driverProfile();

        $data['status'] === 'available' ? $availability->goAvailable($driver) : $availability->goOffline($driver);

        return response()->json(['status' => $availability->status($driver->sid())]);
    }

    /** Interrogé toutes les 4 s : statut, demande en attente, course active, revenu du jour. */
    public function active(Request $request, DriverAvailabilityService $availability, ReservationService $reservations, StatisticsService $stats): JsonResponse
    {
        $driver = $request->user()->driverProfile();
        $driverId = $driver->sid();

        $reservations->expireDue(['driver_id' => $driverId]);

        $payload = [
            'availability' => $availability->status($driverId),
            'validated'    => $driver->isValidated(),
            'rating'       => ['average' => round((float) $driver->rating_average, 1), 'count' => (int) $driver->ratings_count],
            'today'        => $stats->driverToday($driverId),
            'pending'      => null,
            'trip'         => null,
            'notice'       => null,
        ];

        $reservation = Reservation::where('driver_id', $driverId)->where('is_active', true)->first();

        if ($reservation && $reservation->status === Reservation::PENDING) {
            $payload['pending'] = Presenter::reservationForDriver($reservation, User::find($reservation->client_id));
        } elseif ($reservation && $reservation->trip_id) {
            $trip = Trip::find($reservation->trip_id);
            $payload['trip'] = $trip ? Presenter::trip($trip, 'driver') : null;
        } else {
            // Course annulée par le client il y a moins de 2 minutes : on prévient le conducteur.
            $cancelled = Trip::where('driver_id', $driverId)->where('status', Trip::CANCELLED)
                ->where('cancelled_at', '>=', now()->subMinutes(2))->orderByDesc('cancelled_at')->first();
            if ($cancelled) {
                $payload['notice'] = ['id' => $cancelled->sid(), 'message' => 'Le client a annulé la course.'];
            }
        }

        return response()->json($payload);
    }
}
