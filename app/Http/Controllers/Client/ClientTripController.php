<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\RatingRequest;
use App\Models\Rating;
use App\Models\Trip;
use App\Services\RatingService;
use App\Services\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** EF16, EF24, EF26, EF27 : historique, annulation après acceptation, évaluation. */
class ClientTripController extends Controller
{
    public function index(Request $request): View
    {
        $trips = Trip::where('client_id', $request->user()->sid())
            ->orderByDesc('requested_at')
            ->paginate(10);

        $rated = Rating::whereIn('trip_id', $trips->getCollection()->map(fn (Trip $t) => $t->sid())->all())
            ->where('client_id', $request->user()->sid())
            ->pluck('trip_id')->all();

        return view('client.trips', ['trips' => $trips, 'rated' => $rated]);
    }

    public function show(Request $request, string $id): View
    {
        $trip = Trip::find($id);
        abort_if(! $trip || $trip->client_id !== $request->user()->sid(), 404);

        $rating = Rating::where('trip_id', $trip->sid())->where('client_id', $request->user()->sid())->first();

        return view('client.trip-show', ['trip' => $trip, 'rating' => $rating]);
    }

    /** EF16 : annulation d'une course acceptée (jamais après son démarrage). */
    public function cancel(Request $request, TripService $trips, string $id): JsonResponse
    {
        $trips->cancelByClient($request->user(), $id);

        return response()->json(['message' => 'Course annulée.']);
    }

    /** EF26 / EF27 / EF28 : une seule note par client et par course terminée. */
    public function rate(RatingRequest $request, RatingService $ratings, string $id): RedirectResponse
    {
        $data = $request->validated();
        $ratings->rate($request->user(), $id, (int) $data['score'], $data['comment'] ?? null);

        return redirect()->route('client.trips.show', $id)->with('success', 'Merci pour votre évaluation !');
    }
}
