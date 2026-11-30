<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\StatisticsService;
use App\Services\TripService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** EF19, EF20, EF22, EF25 : démarrer, terminer, historique du conducteur (Q3) et revenu journalier (Q5). */
class DriverTripController extends Controller
{
    public function index(Request $request, StatisticsService $stats): View
    {
        $driverId = $request->user()->driverProfile()->sid();

        // Q3 : historique paginé, du plus récent au plus ancien (index driver_id + status + completed_at)
        $trips = Trip::where('driver_id', $driverId)
            ->where('status', Trip::COMPLETED)
            ->orderByDesc('completed_at')
            ->paginate(10);

        return view('driver.trips', [
            'trips' => $trips,
            'daily' => $stats->driverDailyRevenue($driverId, 14),   // Q5
        ]);
    }

    public function start(Request $request, TripService $trips, string $id): JsonResponse
    {
        $trip = $trips->start($request->user()->driverProfile(), $id);

        return response()->json(['message' => 'Course démarrée.', 'trip' => Presenter::trip($trip, 'driver')]);
    }

    public function complete(Request $request, TripService $trips, string $id): JsonResponse
    {
        $data = $request->validate([
            'final_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'paid'        => ['nullable', 'boolean'],
        ]);

        $trip = $trips->complete(
            $request->user()->driverProfile(),
            $id,
            isset($data['final_price']) ? (int) $data['final_price'] : null,
            (bool) ($data['paid'] ?? false),
        );

        return response()->json(['message' => 'Course terminée.', 'trip' => Presenter::trip($trip, 'driver')]);
    }
}
