<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatisticsService;
use Illuminate\View\View;

/** EF33 : statistiques d'activité (revenus, courses par statut, par jour, par quartier). */
class AdminDashboardController extends Controller
{
    public function index(StatisticsService $stats): View
    {
        return view('admin.dashboard', ['stats' => $stats->adminOverview()]);
    }
}
