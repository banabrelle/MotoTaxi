<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Neighborhood;
use App\Models\Rating;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jeu de données cohérent pour tests fonctionnels et de charge.
 *
 * Génère 500 conducteurs + 499 clients + l'administrateur = 1000 utilisateurs
 * si AdminSeeder a créé un seul administrateur.
 * Les données générées utilisent des téléphones préfixés par +237680 et peuvent
 * être relancées : les utilisateurs/conducteurs/quartiers sont réutilisés.
 */
class LoadTestSeeder extends Seeder
{
    private const PASSWORD = 'MotoTaxi@2026';

    private array $firstNames = [
        'Amina', 'Paul', 'Mariam', 'Jean', 'Fatima', 'Ibrahim', 'Claire', 'David',
        'Nadia', 'Samuel', 'Esther', 'Moussa', 'Grace', 'Daniel', 'Hawa', 'Pierre',
        'Alice', 'Bello', 'Ruth', 'Patrick', 'Hadja', 'Emmanuel', 'Sarah', 'Oumar',
    ];

    private array $lastNames = [
        'Hamadou', 'Aboubakar', 'Tchoumi', 'Ngaïssona', 'Mbang', 'Djoulde',
        'Tchana', 'Yaya', 'Moumi', 'Boubakari', 'Darma', 'Mbappe', 'Sali',
        'Njoya', 'Dairou', 'Fouda', 'Ousmanou', 'Abba', 'Talla', 'Garga',
    ];

    private array $comments = [
        'Conducteur ponctuel et très respectueux.',
        'Trajet agréable, conduite prudente. Je recommande.',
        'Service rapide et prix raisonnable.',
        'Bonne expérience, moto bien entretenue.',
        'Très bonne communication avec le conducteur.',
        'Le trajet s’est bien déroulé, merci.',
        'Conducteur professionnel et accueillant.',
        'Arrivée à destination sans difficulté.',
        'Service satisfaisant malgré un léger retard.',
        'Très bonne prestation, je referai appel à ce service.',
    ];

    public function run(): void
    {
        $this->command?->warn('Création du jeu de données MotoTaxi. Ne pas utiliser ces comptes en production.');

        $neighborhoods = Neighborhood::all()->values();
        if ($neighborhoods->count() < 10) {
            $this->call(NeighborhoodSeeder::class);
            $neighborhoods = Neighborhood::all()->values();
        }

        $clients = [];
        for ($i = 1; $i <= 499; $i++) {
            $clients[] = $this->makeUser($i, User::ROLE_CLIENT);
        }

        $drivers = [];
        for ($i = 1; $i <= 500; $i++) {
            $user = $this->makeUser($i, User::ROLE_DRIVER);
            $drivers[] = $this->makeDriver($user, $i);
        }

        // 300 courses terminées, chacune avec une évaluation.
        for ($i = 1; $i <= 300; $i++) {
            $client = $clients[($i - 1) % count($clients)];
            $driver = $drivers[($i * 7 - 1) % count($drivers)];
            $this->makeTrip($i, $client, $driver, $neighborhoods, Trip::COMPLETED);
        }

        // 10 courses en cours (5 démarrées, 5 acceptées).
        for ($i = 1; $i <= 10; $i++) {
            $client = $clients[($i + 300) % count($clients)];
            $driver = $drivers[($i + 300) % count($drivers)];
            $status = $i <= 5 ? Trip::IN_PROGRESS : Trip::ACCEPTED;
            $this->makeTrip(300 + $i, $client, $driver, $neighborhoods, $status);
        }

        // 25 réservations en attente, avec client et conducteur distincts.
        for ($i = 1; $i <= 25; $i++) {
            $client = $clients[($i + 320) % count($clients)];
            $driver = $drivers[($i + 320) % count($drivers)];
            $this->makePendingReservation($i, $client, $driver, $neighborhoods);
        }

        $this->command?->info('Jeu de données prêt : 500 conducteurs, 499 clients, 300 courses terminées évaluées, 10 courses actives et 25 réservations en attente.');
        $this->command?->warn('Comptes de test : mot de passe commun ' . self::PASSWORD);
    }

    private function makeUser(int $number, string $role): User
    {
        $phone = '+237680' . str_pad((string) ($role === User::ROLE_DRIVER ? $number : 500 + $number), 6, '0', STR_PAD_LEFT);
        $email = ($role === User::ROLE_DRIVER ? 'conducteur' : 'client') . $number . '@mototaxi.test';

        $user = User::where('phone', $phone)->first() ?? new User();
        $user->first_name = $this->firstNames[($number * 3) % count($this->firstNames)];
        $user->last_name = $this->lastNames[($number * 5) % count($this->lastNames)];
        $user->phone = $phone;
        $user->email = $email;
        $user->password = self::PASSWORD;
        $user->role = $role;
        $user->account_status = User::STATUS_ACTIVE;
        $user->save();

        return $user;
    }

    private function makeDriver(User $user, int $number): Driver
    {
        $driver = Driver::where('user_id', $user->sid())->first() ?? new Driver();
        $driver->user_id = $user->sid();
        $driver->license_number = 'PERMIS-MOTO-' . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
        $driver->motorcycle = [
            'brand' => ['Yamaha', 'Honda', 'TVS', 'Suzuki', 'Bajaj'][$number % 5],
            'model' => ['YBR 125', 'CG 125', 'Apache', 'EN 125', 'Boxer'][$number % 5],
            'registration' => 'AD-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT) . '-CM',
        ];
        $driver->verification_status = Driver::VERIF_VALIDATED;
        $driver->rating_average = 0;
        $driver->ratings_count = 0;
        $driver->save();

        return $driver;
    }

    private function makeTrip(int $number, User $client, Driver $driver, $neighborhoods, string $status): void
    {
        $reservationId = 'LOAD-RES-' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
        $tripId = 'LOAD-TRIP-' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);

        $reservation = Reservation::find($reservationId) ?? new Reservation();
        $reservation->_id = $reservationId;
        $reservation->client_id = $client->sid();
        $reservation->driver_id = $driver->sid();
        $reservation->status = Reservation::ACCEPTED;
        $reservation->is_active = in_array($status, [Trip::ACCEPTED, Trip::IN_PROGRESS], true);
        $requested = Carbon::now('Africa/Douala')->subDays(random_int(1, 25))->subMinutes(random_int(5, 600));
        $reservation->requested_at = $requested;
        $reservation->expires_at = $requested->copy()->addMinutes(30);
        $reservation->idempotency_key = 'LOAD-IDEM-' . $number;
        [$pickup, $destination, $pickupHood, $destinationHood, $price] = $this->routeData($neighborhoods);
        $reservation->pickup = $pickup;
        $reservation->destination = $destination;
        $reservation->estimated_price = $price;
        $reservation->payment_method = ['cash', 'orange_money', 'mtn_momo'][($number - 1) % 3];
        $reservation->trip_id = $tripId;
        $reservation->save();

        $acceptedAt = $requested->copy()->addMinutes(random_int(1, 8));
        $startedAt = in_array($status, [Trip::IN_PROGRESS, Trip::COMPLETED], true)
            ? $acceptedAt->copy()->addMinutes(random_int(2, 10)) : null;
        $completedAt = $status === Trip::COMPLETED
            ? $startedAt->copy()->addMinutes(random_int(8, 45)) : null;

        $trip = Trip::find($tripId) ?? new Trip();
        $trip->_id = $tripId;
        $trip->reservation_id = $reservationId;
        $trip->client_id = $client->sid();
        $trip->driver_id = $driver->sid();
        $trip->status = $status;
        $trip->pickup = $pickup;
        $trip->destination = $destination;
        $trip->estimated_price = $price;
        $trip->final_price = $status === Trip::COMPLETED ? max(300, $price + random_int(-100, 300)) : null;
        $trip->payment_method = $reservation->payment_method;
        $trip->payment_status = $status === Trip::COMPLETED && $number % 4 !== 0 ? 'paid' : 'unpaid';
        $trip->requested_at = $requested;
        $trip->accepted_at = $acceptedAt;
        $trip->started_at = $startedAt;
        $trip->completed_at = $completedAt;
        $trip->client_name_snapshot = $client->fullName();
        $trip->client_phone_snapshot = $client->phone;
        $driverUser = $driver->user();
        $trip->driver_name_snapshot = $driverUser?->fullName();
        $trip->driver_phone_snapshot = $driverUser?->phone;
        $trip->motorcycle_snapshot = $driver->motorcycle;
        $trip->pickup_neighborhood_snapshot = $this->snapshot($pickupHood);
        $trip->destination_neighborhood_snapshot = $this->snapshot($destinationHood);
        $trip->status_history = $this->history($status, $requested, $acceptedAt, $startedAt, $completedAt);
        $trip->save();

        if ($status === Trip::COMPLETED) {
            $score = random_int(3, 5);
            $rating = Rating::where('trip_id', $tripId)->where('client_id', $client->sid())->first() ?? new Rating();
            $rating->trip_id = $tripId;
            $rating->client_id = $client->sid();
            $rating->driver_id = $driver->sid();
            $rating->score = $score;
            $rating->comment = $this->comments[($number - 1) % count($this->comments)];
            $rating->save();
        }

        if ($status === Trip::COMPLETED) {
            $reservation->is_active = false;
            $reservation->save();
            $driver->ratings_count = (int) $driver->ratings_count + 1;
            $driver->rating_average = round((((float) $driver->rating_average * ((int) $driver->ratings_count - 1)) + $score) / (int) $driver->ratings_count, 2);
            $driver->save();
        }
    }

    private function makePendingReservation(int $number, User $client, Driver $driver, $neighborhoods): void
    {
        $id = 'LOAD-PENDING-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        $requested = Carbon::now('Africa/Douala')->subMinutes(random_int(1, 90));
        [$pickup, $destination, , , $price] = $this->routeData($neighborhoods);

        $reservation = Reservation::find($id) ?? new Reservation();
        $reservation->_id = $id;
        $reservation->client_id = $client->sid();
        $reservation->driver_id = $driver->sid();
        $reservation->status = Reservation::PENDING;
        $reservation->is_active = true;
        $reservation->requested_at = $requested;
        $reservation->expires_at = Carbon::now('Africa/Douala')->addMinutes(30);
        $reservation->idempotency_key = 'LOAD-PENDING-IDEM-' . $number;
        $reservation->pickup = $pickup;
        $reservation->destination = $destination;
        $reservation->estimated_price = $price;
        $reservation->payment_method = 'cash';
        $reservation->save();
    }

    private function routeData($neighborhoods): array
    {
        $a = $neighborhoods->random();
        $b = $neighborhoods->random();
        $center = config('mototaxi.map.center');
        [$lat0, $lng0] = $center;
        $lat1 = $lat0 + random_int(-120, 120) / 10000;
        $lng1 = $lng0 + random_int(-120, 120) / 10000;
        $lat2 = $lat0 + random_int(-120, 120) / 10000;
        $lng2 = $lng0 + random_int(-120, 120) / 10000;
        $distance = max(1, sqrt((($lat2 - $lat1) * 111) ** 2 + (($lng2 - $lng1) * 111 * cos(deg2rad($lat0))) ** 2));
        $price = max(300, (int) (round(($distance * 150 * 1.3) / 50) * 50));

        return [
            ['label' => 'Départ - ' . $a->name, 'location' => ['type' => 'Point', 'coordinates' => [$lng1, $lat1]]],
            ['label' => 'Arrivée - ' . $b->name, 'location' => ['type' => 'Point', 'coordinates' => [$lng2, $lat2]]],
            $a, $b, $price,
        ];
    }

    private function snapshot(Neighborhood $hood): array
    {
        return ['code' => $hood->sid(), 'name' => $hood->name, 'city' => $hood->city];
    }

    private function history(string $status, Carbon $requested, Carbon $accepted, ?Carbon $started, ?Carbon $completed): array
    {
        $history = [
            ['status' => Trip::ACCEPTED, 'at' => $accepted, 'by' => 'seed'],
        ];
        if ($started) {
            $history[] = ['status' => Trip::IN_PROGRESS, 'at' => $started, 'by' => 'seed'];
        }
        if ($completed) {
            $history[] = ['status' => Trip::COMPLETED, 'at' => $completed, 'by' => 'seed'];
        }

        return $history;
    }
}
