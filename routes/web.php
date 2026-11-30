<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDriverController;
use App\Http\Controllers\Admin\AdminNeighborhoodController;
use App\Http\Controllers\Admin\AdminTripController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\ClientDashboardController;
use App\Http\Controllers\Client\ClientTripController;
use App\Http\Controllers\Client\ReservationController;
use App\Http\Controllers\Driver\DriverDashboardController;
use App\Http\Controllers\Driver\DriverReservationController;
use App\Http\Controllers\Driver\DriverTripController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de MotoTaxi
|--------------------------------------------------------------------------
| Trois niveaux de protection :
|   - guest  : pages publiques (connexion, inscription)
|   - auth + active : utilisateur connecté ET compte non suspendu
|   - role:xxx : accès réservé à un rôle (client / conducteur / administrateur)
| Les routes JSON (fetch) utilisent la session + le jeton CSRF, comme les formulaires.
*/

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ------------------------------------------------------------- CLIENT
    Route::middleware('role:client')->prefix('client')->name('client.')->group(function () {
        Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
        Route::get('/drivers/nearby', [ClientDashboardController::class, 'nearby'])->name('drivers.nearby')->middleware('throttle:60,1');
        Route::get('/active', [ClientDashboardController::class, 'active'])->name('active')->middleware('throttle:60,1');

        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store')->middleware('throttle:10,1');
        Route::patch('/reservations/{id}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

        Route::get('/trips', [ClientTripController::class, 'index'])->name('trips.index');
        Route::get('/trips/{id}', [ClientTripController::class, 'show'])->name('trips.show');
        Route::patch('/trips/{id}/cancel', [ClientTripController::class, 'cancel'])->name('trips.cancel');
        Route::post('/trips/{id}/rating', [ClientTripController::class, 'rate'])->name('trips.rate');
    });

    // --------------------------------------------------------- CONDUCTEUR
    Route::middleware('role:conducteur')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/dashboard', [DriverDashboardController::class, 'index'])->name('dashboard');
        Route::post('/location', [DriverDashboardController::class, 'location'])->name('location')->middleware('throttle:30,1');
        Route::patch('/availability', [DriverDashboardController::class, 'availability'])->name('availability');
        Route::get('/active', [DriverDashboardController::class, 'active'])->name('active')->middleware('throttle:60,1');

        Route::patch('/reservations/{id}/accept', [DriverReservationController::class, 'accept'])->name('reservations.accept');
        Route::patch('/reservations/{id}/reject', [DriverReservationController::class, 'reject'])->name('reservations.reject');

        Route::get('/trips', [DriverTripController::class, 'index'])->name('trips.index');
        Route::patch('/trips/{id}/start', [DriverTripController::class, 'start'])->name('trips.start');
        Route::patch('/trips/{id}/complete', [DriverTripController::class, 'complete'])->name('trips.complete');
    });

    // ------------------------------------------------------ ADMINISTRATEUR
    Route::middleware('role:administrateur')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{id}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
        Route::patch('/users/{id}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

        Route::get('/drivers', [AdminDriverController::class, 'index'])->name('drivers.index');
        Route::patch('/drivers/{id}/validate', [AdminDriverController::class, 'validateDriver'])->name('drivers.validate');
        Route::patch('/drivers/{id}/reject', [AdminDriverController::class, 'rejectDriver'])->name('drivers.reject');

        Route::get('/trips', [AdminTripController::class, 'index'])->name('trips.index');

        Route::get('/neighborhoods', [AdminNeighborhoodController::class, 'index'])->name('neighborhoods.index');
        Route::post('/neighborhoods', [AdminNeighborhoodController::class, 'store'])->name('neighborhoods.store');
        Route::delete('/neighborhoods/{id}', [AdminNeighborhoodController::class, 'destroy'])->name('neighborhoods.destroy');
    });
});
