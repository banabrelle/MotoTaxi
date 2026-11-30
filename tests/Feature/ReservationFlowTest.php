<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\Driver;
use App\Models\Rating;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Services\DriverAvailabilityService;
use App\Services\DriverSearchService;
use App\Services\RatingService;
use App\Services\ReservationService;
use App\Services\TripService;
use App\Support\Mongo;
use App\Support\Redis\RedisKeys;
use App\Support\Redis\RedisStore;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Test d'INTÉGRATION : utilise vraiment MongoDB et Redis (ceux de ton .env).
 * Il crée ses propres données (numéros "+23769..." aléatoires) et les supprime à la fin.
 * Si MongoDB ou Redis ne répond pas, le test est ignoré (skipped).
 */
class ReservationFlowTest extends TestCase
{
    private array $userIds = [];
    private array $driverIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        try {
            User::count();
            $this->assertTrue(app(RedisStore::class)->ping());
        } catch (\Throwable $e) {
            $this->markTestSkipped('MongoDB ou Redis indisponible : ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        $redis = app(RedisStore::class);
        foreach ($this->driverIds as $id) {
            $redis->geoRemove($id);
            $redis->deleteKeys(RedisKeys::status($id), RedisKeys::lastSeen($id), RedisKeys::lock($id));
        }
        Reservation::whereIn('client_id', $this->userIds)->delete();
        Trip::whereIn('client_id', $this->userIds)->delete();
        Rating::whereIn('client_id', $this->userIds)->delete();
        Driver::whereIn('_id', $this->driverIds)->delete();
        User::whereIn('_id', $this->userIds)->delete();

        parent::tearDown();
    }

    private function makeUser(string $role): User
    {
        $user = User::create([
            'first_name' => 'Test', 'last_name' => Str::random(5),
            'phone' => '+23769' . random_int(1000000, 9999999),
            'password' => 'Test@1234', 'role' => $role, 'account_status' => 'active',
        ]);
        $this->userIds[] = $user->sid();

        return $user;
    }

    private function makeAvailableDriver(): Driver
    {
        $user = $this->makeUser(User::ROLE_DRIVER);
        $driver = Driver::create([
            'user_id' => $user->sid(), 'license_number' => 'T-' . Str::random(5),
            'motorcycle' => ['brand' => 'Test', 'model' => 'X', 'registration' => 'TT-000'],
            'verification_status' => 'validated', 'rating_average' => 0, 'ratings_count' => 0,
        ]);
        $this->driverIds[] = $driver->sid();

        $availability = app(DriverAvailabilityService::class);
        $availability->goAvailable($driver);
        $availability->updateLocation($driver, 13.5833, 7.3167);

        return $driver;
    }

    private function makeReservation(User $client, Driver $driver, ?string $key = null): Reservation
    {
        return app(ReservationService::class)->create(
            $client, $driver->sid(),
            ['label' => 'Départ', 'lat' => 7.3167, 'lng' => 13.5833],
            ['label' => 'Arrivée', 'lat' => 7.3300, 'lng' => 13.5900],
            'cash', $key ?? (string) Str::uuid()
        );
    }

    public function test_search_returns_only_free_fresh_drivers(): void
    {
        $driver = $this->makeAvailableDriver();
        $found = app(DriverSearchService::class)->nearby(13.5833, 7.3167, 1);
        $this->assertContains($driver->sid(), array_column($found, 'driver_id'));

        app(DriverAvailabilityService::class)->goOffline($driver);
        $found = app(DriverSearchService::class)->nearby(13.5833, 7.3167, 1);
        $this->assertNotContains($driver->sid(), array_column($found, 'driver_id'));
    }

    public function test_second_client_cannot_reserve_the_same_driver(): void
    {
        $driver = $this->makeAvailableDriver();
        $c1 = $this->makeUser(User::ROLE_CLIENT);
        $c2 = $this->makeUser(User::ROLE_CLIENT);

        $this->makeReservation($c1, $driver);

        $this->expectException(BusinessRuleException::class);
        $this->makeReservation($c2, $driver);
    }

    public function test_same_idempotency_key_returns_the_same_reservation(): void
    {
        $driver = $this->makeAvailableDriver();
        $client = $this->makeUser(User::ROLE_CLIENT);

        $a = $this->makeReservation($client, $driver, 'key-1');
        $b = $this->makeReservation($client, $driver, 'key-1');

        $this->assertSame($a->sid(), $b->sid());
        $this->assertSame(1, Reservation::where('client_id', $client->sid())->count());
    }

    public function test_reject_frees_the_driver_for_another_client(): void
    {
        $driver = $this->makeAvailableDriver();
        $c1 = $this->makeUser(User::ROLE_CLIENT);
        $c2 = $this->makeUser(User::ROLE_CLIENT);

        $r = $this->makeReservation($c1, $driver);
        app(ReservationService::class)->reject($driver, $r->sid());

        $this->assertSame('available', app(DriverAvailabilityService::class)->status($driver->sid()));
        $this->assertSame('pending', $this->makeReservation($c2, $driver)->status);
    }

    public function test_expired_request_is_expired_and_driver_released(): void
    {
        $driver = $this->makeAvailableDriver();
        $client = $this->makeUser(User::ROLE_CLIENT);

        $r = $this->makeReservation($client, $driver);
        Mongo::transition(Reservation::class, $r->sid(), [], ['expires_at' => now()->subMinute()]);

        $this->assertGreaterThanOrEqual(1, app(ReservationService::class)->expireDue(['client_id' => $client->sid()]));
        $this->assertSame('expired', Reservation::find($r->sid())->status);
        $this->assertFalse((bool) Reservation::find($r->sid())->is_active);
        $this->assertSame('available', app(DriverAvailabilityService::class)->status($driver->sid()));
    }

    public function test_full_trip_cancel_rules_and_single_rating(): void
    {
        $driver = $this->makeAvailableDriver();
        $client = $this->makeUser(User::ROLE_CLIENT);
        $reservations = app(ReservationService::class);
        $trips = app(TripService::class);

        // Acceptation -> la course est créée
        $trip = $reservations->accept($driver, $this->makeReservation($client, $driver)->sid());
        $this->assertSame('accepted', $trip->status);

        // Après l'acceptation, l'annulation est possible...
        $cancelled = $trips->cancelByClient($client, $trip->sid());
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('available', app(DriverAvailabilityService::class)->status($driver->sid()));

        // ... mais PAS après le démarrage
        $trip2 = $reservations->accept($driver, $this->makeReservation($client, $driver)->sid());
        $trips->start($driver, $trip2->sid());
        try {
            $trips->cancelByClient($client, $trip2->sid());
            $this->fail('Une course démarrée ne doit pas pouvoir être annulée.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(409, $e->status);
        }

        $done = $trips->complete($driver, $trip2->sid(), 500, true);
        $this->assertSame('completed', $done->status);
        $this->assertSame(500, $done->final_price);

        // Une seule note par client et par course
        $ratings = app(RatingService::class);
        $ratings->rate($client, $trip2->sid(), 5, 'Super');
        $this->assertEquals(5.0, Driver::find($driver->sid())->rating_average);

        $this->expectException(BusinessRuleException::class);
        $ratings->rate($client, $trip2->sid(), 1, null);
    }
}
