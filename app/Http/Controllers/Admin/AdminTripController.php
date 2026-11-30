<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Neighborhood;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** EF32 / EF34 : consulter les courses, filtrées par période, zone (quartier départ OU arrivée) et statut. */
class AdminTripController extends Controller
{
    public function index(Request $request, StatisticsService $stats): View
    {
        $filters = $request->validate([
            'status'       => ['nullable', 'in:accepted,in_progress,completed,cancelled'],
            'from'         => ['nullable', 'date'],
            'to'           => ['nullable', 'date', 'after_or_equal:from'],
            'neighborhood' => ['nullable', 'string', 'max:40'],
        ]);

        return view('admin.trips', [
            'trips'         => $stats->tripsQuery($filters)->paginate(15)->withQueryString(),
            'filters'       => $filters,
            'neighborhoods' => Neighborhood::orderBy('name')->get(),
        ]);
    }
}
