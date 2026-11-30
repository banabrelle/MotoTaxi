<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Neighborhood;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Référentiel des quartiers (collection neighborhoods) utilisé par Q4.
 * Le polygone est saisi en GeoJSON : coordonnées [longitude, latitude].
 */
class AdminNeighborhoodController extends Controller
{
    public function index(): View
    {
        return view('admin.neighborhoods', ['neighborhoods' => Neighborhood::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:80'],
            'city'    => ['required', 'string', 'max:80'],
            'polygon' => ['required', 'string'],
        ]);

        $polygon = json_decode($data['polygon'], true);

        if (! is_array($polygon) || ($polygon['type'] ?? null) !== 'Polygon' || empty($polygon['coordinates'][0]) || count($polygon['coordinates'][0]) < 4) {
            return back()->withInput()->withErrors(['polygon' => 'GeoJSON invalide : attendu {"type":"Polygon","coordinates":[[[lng,lat],...]]} avec un anneau fermé d\'au moins 4 points.']);
        }

        $ring = $polygon['coordinates'][0];
        if ($ring[0] !== end($ring)) {
            return back()->withInput()->withErrors(['polygon' => 'Le polygone doit être fermé : le dernier point doit être identique au premier.']);
        }

        if (Neighborhood::where('name', $data['name'])->where('city', $data['city'])->exists()) {
            return back()->withInput()->withErrors(['name' => 'Ce quartier existe déjà dans cette ville.']);
        }

        // Code lisible : NBH01, NBH02...
        $n = Neighborhood::count() + 1;
        do {
            $code = 'NBH' . str_pad((string) $n++, 2, '0', STR_PAD_LEFT);
        } while (Neighborhood::where('_id', $code)->exists());

        $hood = new Neighborhood(['name' => $data['name'], 'city' => $data['city'], 'polygon' => $polygon]);
        $hood->_id = $code;
        $hood->save();

        return back()->with('success', "Quartier {$code} ajouté.");
    }

    public function destroy(string $id): RedirectResponse
    {
        Neighborhood::where('_id', $id)->delete();

        return back()->with('success', 'Quartier supprimé (les courses déjà enregistrées gardent leur copie figée).');
    }
}
