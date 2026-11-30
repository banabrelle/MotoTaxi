<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Rating;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Services\DriverSearchService;
use App\Services\ReservationService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Espace client : carte, recherche de conducteurs proches (Q1) et suivi de la demande / course (Q2). */
class ClientDashboardController extends Controller
{
    public function index(): View
    {
        return view('client.dashboard', [
            'config' => [
                'center'  => config('mototaxi.map.center'),
                'zoom'    => config('mototaxi.map.zoom'),
                'radius'  => config('mototaxi.search.default_radius_km'),
                'maxRadius' => config('mototaxi.search.max_radius_km'),
                'pricing' => config('mototaxi.pricing'),
                'currency' => config('mototaxi.currency'),
                'urls'    => [
                    'nearby'   => route('client.drivers.nearby'),
                    'active'   => route('client.active'),
                    'reserve'  => route('client.reservations.store'),
                    'trips'    => route('client.trips.index'),
                ],
            ],
        ]);
    }

    /** EF09 / EF10 : GET /client/drivers/nearby?lat=..&lng=..&radius=.. */
    public function nearby(Request $request, DriverSearchService $search): JsonResponse
    {
        $data = $request->validate([
            'lat'    => ['required', 'numeric', 'between:-90,90'],
            'lng'    => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.1', 'max:' . config('mototaxi.search.max_radius_km')],
        ]);

        $drivers = $search->nearby(
            (float) $data['lng'],
            (float) $data['lat'],
            (float) ($data['radius'] ?? config('mototaxi.search.default_radius_km'))
        );

        return response()->json(['drivers' => $drivers]);
    }

    /**
     * EF18 / EF23 / Q2 : état courant du client (interrogé toutes les 4 s par le navigateur).
     * state = none | pending | accepted | in_progress | completed | rejected | expired
     */
    public function active(Request $request, ReservationService $reservations): JsonResponse
    {
        $client = $request->user();
        $clientId = $client->sid();

        $reservations->expireDue(['client_id' => $clientId]);

        // Demande ou course en vie
        $reservation = Reservation::where('client_id', $clientId)->where('is_active', true)->first();

        if ($reservation && $reservation->status === Reservation::PENDING) {
            $driver = Driver::find($reservation->driver_id);

            return response()->json([
                'state'       => 'pending',
                'reservation' => Presenter::reservationForClient($reservation, $driver, $driver?->user()),
            ]);
        }

        if ($reservation && $reservation->trip_id) {
            $trip = Trip::find($reservation->trip_id);
            if ($trip) {
                return response()->json(['state' => $trip->status, 'trip' => Presenter::trip($trip, 'client')]);
            }
        }

        // Course tout juste terminée et pas encore notée
        $completed = Trip::where('client_id', $clientId)->where('status', Trip::COMPLETED)
            ->where('completed_at', '>=', now()->subMinutes(30))
            ->orderByDesc('completed_at')->first();

        if ($completed && ! Rating::where('trip_id', $completed->sid())->where('client_id', $clientId)->exists()) {
            return response()->json(['state' => 'completed', 'trip' => Presenter::trip($completed, 'client')]);
        }

        // Demande refusée ou expirée il y a moins de 2 minutes (pour informer le client une fois)
        $last = Reservation::where('client_id', $clientId)
            ->whereIn('status', [Reservation::REJECTED, Reservation::EXPIRED])
            ->where('updated_at', '>=', now()->subMinutes(2))
            ->orderByDesc('updated_at')->first();

        if ($last) {
            return response()->json(['state' => $last->status, 'reservation_id' => $last->sid()]);
        }

        return response()->json(['state' => 'none']);
    }
}
