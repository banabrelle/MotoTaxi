<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** EF29 / EF31 : liste des utilisateurs, suspension et réactivation. */
class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'role'   => ['nullable', 'in:client,conducteur,administrateur'],
            'status' => ['nullable', 'in:active,suspended'],
            'q'      => ['nullable', 'string', 'max:60'],
        ]);

        $query = User::query();
        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        if (! empty($filters['status'])) {
            $query->where('account_status', $filters['status']);
        }
        if (! empty($filters['q'])) {
            $term = preg_quote($filters['q'], '/');
            $query->where(function ($w) use ($term) {
                $w->where('last_name', 'regex', "/{$term}/i")
                    ->orWhere('first_name', 'regex', "/{$term}/i")
                    ->orWhere('phone', 'regex', "/{$term}/i");
            });
        }

        return view('admin.users', [
            'users'   => $query->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function suspend(Request $request, string $id): RedirectResponse
    {
        return $this->setStatus($request, $id, User::STATUS_SUSPENDED, 'Compte suspendu.');
    }

    public function reactivate(Request $request, string $id): RedirectResponse
    {
        return $this->setStatus($request, $id, User::STATUS_ACTIVE, 'Compte réactivé.');
    }

    private function setStatus(Request $request, string $id, string $status, string $message): RedirectResponse
    {
        $user = User::find($id);
        abort_if(! $user, 404);

        if ($user->sid() === $request->user()->sid() || $user->isAdmin()) {
            return back()->with('error', 'Vous ne pouvez pas suspendre un compte administrateur.');
        }

        $user->account_status = $status;
        $user->save();

        return back()->with('success', $message);
    }
}
