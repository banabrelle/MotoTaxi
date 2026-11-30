<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** EF30 : consulter et valider les profils conducteurs. */
class AdminDriverController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', 'in:pending,validated,rejected']]);

        $query = Driver::query();
        if (! empty($filters['status'])) {
            $query->where('verification_status', $filters['status']);
        }

        $drivers = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $users = User::whereIn('_id', $drivers->getCollection()->pluck('user_id')->all())->get()
            ->keyBy(fn (User $u) => $u->sid());

        return view('admin.drivers', ['drivers' => $drivers, 'users' => $users, 'filters' => $filters]);
    }

    public function validateDriver(string $id): RedirectResponse
    {
        return $this->setVerification($id, Driver::VERIF_VALIDATED, 'Conducteur validé.');
    }

    public function rejectDriver(string $id): RedirectResponse
    {
        return $this->setVerification($id, Driver::VERIF_REJECTED, 'Conducteur refusé.');
    }

    private function setVerification(string $id, string $status, string $message): RedirectResponse
    {
        $driver = Driver::find($id);
        abort_if(! $driver, 404);

        $driver->verification_status = $status;
        $driver->save();

        return back()->with('success', $message);
    }
}
