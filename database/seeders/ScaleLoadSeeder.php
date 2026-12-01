<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Neighborhood;
use App\Models\Rating;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Services\DriverAvailabilityService;
use App\Support\Redis\RedisKeys;
use App\Support\Redis\RedisStore;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use MongoDB\BSON\UTCDateTime;
use RuntimeException;

/**
 * Jeu de charge P18 : porte le jeu de simulation à 2 000 conducteurs
 * et la collection trips à 300 000 documents au total.
 *
 * Les documents créés portent load_dataset=P18_SCALE_2026. Une relance
 * supprime uniquement les documents portant ce marqueur, puis les recrée.
 * Les données métier préexistantes et les anciennes données de démo ne sont
 * jamais supprimées.
 *
 * Les écritures MongoDB sont groupées par lots de 1 000 documents.
 */
class ScaleLoadSeeder extends Seeder
{
    private const DATASET = 'P18_SCALE_2026';
    private const TARGET_DRIVERS = 2000;
    private const TARGET_CLIENTS = 2000;
    private const TARGET_TRIPS_TOTAL = 300000;
    private const BATCH_SIZE = 1000;
    private const PASSWORD = 'MotoTaxi@P18-Load-2026';

    private array $firstNames = [
        'Amina', 'Paul', 'Mariam', 'Jean', 'Fatima', 'Ibrahim', 'Claire', 'David',
        'Nadia', 'Samuel', 'Esther', 'Moussa', 'Grace', 'Daniel', 'Hawa', 'Pierre',
        'Alice', 'Bello', 'Ruth', 'Patrick', 'Hadja', 'Emmanuel', 'Sarah', 'Oumar',
    ];

    private array $lastNames = [
        'Hamadou', 'Aboubakar', 'Tchoumi', 'Ngaissona', 'Mbang', 'Djoulde',
        'Tchana', 'Yaya', 'Moumi', 'Boubakari', 'Darma', 'Mbappe', 'Sali',
        'Njoya', 'Dairou', 'Fouda', 'Ousmanou', 'Abba', 'Talla', 'Garga',
    ];

    private array $comments = [
        'Conducteur ponctuel et respectueux.',
        'Trajet agreable, conduite prudente.',
        'Service rapide et prix raisonnable.',
        'Moto bien entretenue.',
        'Tres bonne communication.',
        'Le trajet s est bien deroule.',
        'Conducteur professionnel et accueillant.',
        'Arrivee a destination sans difficulte.',
        'Service satisfaisant.',
        'Tres bonne prestation.',
    ];

    public function run(): void
    {
        mt_srand(20261201);
        $startedAt = microtime(true);

        $this->command?->warn('Jeu de charge P18 : 2 000 conducteurs simules et 300 000 trajets au total.');
        $this->command?->warn('Les donnees personnelles existantes ne seront pas supprimees.');

        /** @var RedisStore $redis */
        $redis = app(RedisStore::class);
        if (! $redis->ping()) {
            throw new RuntimeException('Redis Cluster est inaccessible. Seeder interrompu.');
        }

        $this->removePreviousScaleDataset($redis);

        $neighborhoods = Neighborhood::all()->values()->all();
        if (count($neighborhoods) < 10) {
            $this->call(NeighborhoodSeeder::class);
            $neighborhoods = Neighborhood::all()->values()->all();
        }
        if (count($neighborhoods) < 2) {
            throw new RuntimeException('Il faut au moins deux quartiers dans MongoDB.');
        }

        $this->command?->info('Preparation des comptes conducteurs et clients...');
        $this->ensureDriverUsersAndProfiles();
        $this->ensureClientUsers();

        [$drivers, $clients] = $this->loadSimulationPools();
        if (count($drivers) !== self::TARGET_DRIVERS) {
            throw new RuntimeException('Le pool conducteur ne contient pas exactement 2 000 profils simules.');
        }
        if (count($clients) < 1) {
            throw new RuntimeException('Aucun client de simulation disponible.');
        }

        $existingTrips = Trip::count();
        $tripsToGenerate = max(0, self::TARGET_TRIPS_TOTAL - $existingTrips);

        $this->command?->info(sprintf(
            'Conducteurs simules : %d | Clients simules : %d | Courses deja presentes : %d | Courses a creer : %d',
            count($drivers), count($clients), $existingTrips, $tripsToGenerate
        ));

        if ($tripsToGenerate > 0) {
            $this->generateTrips($tripsToGenerate, $drivers, $clients, $neighborhoods);
        } else {
            $this->command?->info('La collection trips atteint deja 300 000 documents : aucun trajet supplementaire.');
        }

        $this->refreshRedisSimulation($drivers, $redis);

        $this->command?->newLine();
        $this->command?->info('JEU DE CHARGE TERMINE.');
        $this->command?->info('Conducteurs simules : ' . count($drivers));
        $this->command?->info('Trajets MongoDB : ' . Trip::count());
        $this->command?->info('Reservations MongoDB : ' . Reservation::count());
        $this->command?->info('Evaluations MongoDB : ' . Rating::count());
        $this->command?->info('Duree : ' . round(microtime(true) - $startedAt, 1) . ' secondes.');
        $this->command?->warn('Comptes P18 generes : mot de passe commun ' . self::PASSWORD . ' (usage local uniquement).');
    }

    private function removePreviousScaleDataset(RedisStore $redis): void
    {
        $oldDrivers = Driver::where('load_dataset', self::DATASET)->get();
        foreach ($oldDrivers as $driver) {
            $id = $driver->sid();
            $redis->geoRemove($id);
            $redis->deleteKeys(
                RedisKeys::status($id),
                RedisKeys::lastSeen($id),
                RedisKeys::lock($id),
            );
        }

        Rating::where('load_dataset', self::DATASET)->delete();
        Trip::where('load_dataset', self::DATASET)->delete();
        Reservation::where('load_dataset', self::DATASET)->delete();
        Driver::where('load_dataset', self::DATASET)->delete();
        User::where('load_dataset', self::DATASET)->delete();
    }

    private function ensureDriverUsersAndProfiles(): void
    {
        $users = User::all();
        $simulated = $users->filter(fn (User $user) =>
            $user->role === User::ROLE_DRIVER && $this->isSimulatedEmail($user->email, 'conducteur')
        )->sortBy(fn (User $user) => (string) ($user->email ?? $user->sid()))->values();

        $existingDriverProfiles = Driver::all()->keyBy(fn (Driver $driver) => (string) $driver->user_id);
        $missing = max(0, self::TARGET_DRIVERS - $simulated->count());
        $baseNumber = $simulated->count();
        $passwordHash = Hash::make(self::PASSWORD);
        $now = $this->utc(Carbon::now('UTC'));

        $userBatch = [];
        $driverBatch = [];

        for ($i = 1; $i <= $missing; $i++) {
            $number = $baseNumber + $i;
            $suffix = str_pad((string) $number, 6, '0', STR_PAD_LEFT);
            $userId = 'P18-SCALE-DRIVER-USER-' . $suffix;
            $driverId = 'P18-SCALE-DRIVER-' . $suffix;

            $first = $this->firstNames[$number % count($this->firstNames)];
            $last = $this->lastNames[$number % count($this->lastNames)];

            $userBatch[] = [
                '_id' => $userId,
                'first_name' => $first,
                'last_name' => $last,
                'phone' => '+237689' . $suffix,
                'email' => 'p18-driver-' . $suffix . '@mototaxi.test',
                'password' => $passwordHash,
                'role' => User::ROLE_DRIVER,
                'account_status' => User::STATUS_ACTIVE,
                'load_dataset' => self::DATASET,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $driverBatch[] = $this->driverDocument($driverId, $userId, $number, $now);

            if (count($userBatch) >= self::BATCH_SIZE) {
                User::insert($userBatch);
                Driver::insert($driverBatch);
                $userBatch = [];
                $driverBatch = [];
            }
        }

        if ($userBatch !== []) {
            User::insert($userBatch);
            Driver::insert($driverBatch);
        }

        // Reparer aussi un eventuel compte de test historique sans profil conducteur.
        $allUsers = User::all();
        $allDrivers = Driver::all()->keyBy(fn (Driver $driver) => (string) $driver->user_id);
        $legacySimulated = $allUsers->filter(fn (User $user) =>
            $user->role === User::ROLE_DRIVER && $this->isSimulatedEmail($user->email, 'conducteur')
        )->take(self::TARGET_DRIVERS);

        $repairBatch = [];
        $index = 1;
        foreach ($legacySimulated as $user) {
            if (! $allDrivers->has($user->sid())) {
                $repairBatch[] = $this->driverDocument(
                    'P18-SCALE-LEGACY-DRIVER-' . str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                    $user->sid(),
                    $index,
                    $now
                );
                $index++;
            }
        }
        foreach (array_chunk($repairBatch, self::BATCH_SIZE) as $batch) {
            Driver::insert($batch);
        }
    }

    private function ensureClientUsers(): void
    {
        $users = User::all();
        $simulated = $users->filter(fn (User $user) =>
            $user->role === User::ROLE_CLIENT && $this->isSimulatedEmail($user->email, 'client')
        )->count();

        $missing = max(0, self::TARGET_CLIENTS - $simulated);
        if ($missing === 0) {
            return;
        }

        $passwordHash = Hash::make(self::PASSWORD);
        $now = $this->utc(Carbon::now('UTC'));
        $batch = [];

        for ($i = 1; $i <= $missing; $i++) {
            $number = $simulated + $i;
            $suffix = str_pad((string) $number, 6, '0', STR_PAD_LEFT);

            $batch[] = [
                '_id' => 'P18-SCALE-CLIENT-USER-' . $suffix,
                'first_name' => $this->firstNames[($number * 3) % count($this->firstNames)],
                'last_name' => $this->lastNames[($number * 5) % count($this->lastNames)],
                'phone' => '+237688' . $suffix,
                'email' => 'p18-client-' . $suffix . '@mototaxi.test',
                'password' => $passwordHash,
                'role' => User::ROLE_CLIENT,
                'account_status' => User::STATUS_ACTIVE,
                'load_dataset' => self::DATASET,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= self::BATCH_SIZE) {
                User::insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            User::insert($batch);
        }
    }

    private function driverDocument(string $driverId, string $userId, int $number, UTCDateTime $now): array
    {
        $brands = ['Yamaha', 'Honda', 'TVS', 'Suzuki', 'Bajaj'];
        $models = ['YBR 125', 'CG 125', 'Apache', 'EN 125', 'Boxer'];
        $index = $number % count($brands);

        return [
            '_id' => $driverId,
            'user_id' => $userId,
            'license_number' => 'P18-PERMIS-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT),
            'motorcycle' => [
                'brand' => $brands[$index],
                'model' => $models[$index],
                'registration' => 'P18-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT) . '-CM',
            ],
            'verification_status' => Driver::VERIF_VALIDATED,
            'rating_average' => 0.0,
            'ratings_count' => 0,
            'load_dataset' => self::DATASET,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /** @return array{0: array<int,array{model:Driver,user:User,id:string}>,1: array<int,User>} */
    private function loadSimulationPools(): array
    {
        $users = User::all();
        $simDriverUsers = $users->filter(fn (User $user) =>
            $user->role === User::ROLE_DRIVER && $this->isSimulatedEmail($user->email, 'conducteur')
        )->sortBy(fn (User $user) => (string) ($user->email ?? $user->sid()))->take(self::TARGET_DRIVERS)->values();

        $usersById = $users->keyBy(fn (User $user) => $user->sid());
        $driversByUser = Driver::all()->keyBy(fn (Driver $driver) => (string) $driver->user_id);

        $drivers = [];
        foreach ($simDriverUsers as $user) {
            $profile = $driversByUser->get($user->sid());
            if (! $profile) {
                continue;
            }
            $drivers[] = ['model' => $profile, 'user' => $user, 'id' => $profile->sid()];
        }

        $simClients = $users->filter(fn (User $user) =>
            $user->role === User::ROLE_CLIENT && $this->isSimulatedEmail($user->email, 'client')
        )->sortBy(fn (User $user) => (string) ($user->email ?? $user->sid()))->take(self::TARGET_CLIENTS)->values()->all();

        return [$drivers, $simClients];
    }

    private function generateTrips(int $count, array $drivers, array $clients, array $neighborhoods): void
    {
        $tripBatch = [];
        $reservationBatch = [];
        $ratingBatch = [];
        $driverStats = [];

        foreach ($drivers as $entry) {
            $driver = $entry['model'];
            $existingCount = (int) ($driver->ratings_count ?? 0);
            $driverStats[$entry['id']] = [
                'user_id' => (string) $driver->user_id,
                'sum' => (float) ($driver->rating_average ?? 0) * $existingCount,
                'count' => $existingCount,
            ];
        }

        $now = Carbon::now('Africa/Douala');
        $nowUtc = $this->utc(Carbon::now('UTC'));
        $paymentMethods = ['cash', 'orange_money', 'mtn_momo'];
        $batchCount = 0;
        $startedAt = microtime(true);

        for ($i = 1; $i <= $count; $i++) {
            $client = $clients[($i * 13 - 1) % count($clients)];
            $driverEntry = $drivers[($i * 7 - 1) % count($drivers)];
            $driver = $driverEntry['model'];
            $driverUser = $driverEntry['user'];
            $driverId = $driverEntry['id'];

            $tripId = 'P18-SCALE-TRIP-' . str_pad((string) $i, 7, '0', STR_PAD_LEFT);
            $reservationId = 'P18-SCALE-RES-' . str_pad((string) $i, 7, '0', STR_PAD_LEFT);
            $ratingId = 'P18-SCALE-RATING-' . str_pad((string) $i, 7, '0', STR_PAD_LEFT);

            $requested = $now->copy()->subDays(mt_rand(1, 365))->subMinutes(mt_rand(0, 1439));
            $accepted = $requested->copy()->addMinutes(mt_rand(1, 8));
            $started = $accepted->copy()->addMinutes(mt_rand(2, 10));
            $completed = $started->copy()->addMinutes(mt_rand(8, 45));

            [$pickup, $destination, $pickupHood, $destinationHood, $price] = $this->routeData($neighborhoods);
            $method = $paymentMethods[mt_rand(0, count($paymentMethods) - 1)];
            $finalPrice = max(300, $price + mt_rand(-100, 300));
            $score = mt_rand(3, 5);

            $requestedUtc = $this->utc($requested);
            $acceptedUtc = $this->utc($accepted);
            $startedUtc = $this->utc($started);
            $completedUtc = $this->utc($completed);

            $reservationBatch[] = [
                '_id' => $reservationId,
                'client_id' => $client->sid(),
                'driver_id' => $driverId,
                'status' => Reservation::ACCEPTED,
                'is_active' => false,
                'requested_at' => $requestedUtc,
                'accepted_at' => $acceptedUtc,
                'expires_at' => $this->utc($requested->copy()->addMinutes(30)),
                'idempotency_key' => 'P18-SCALE-IDEM-' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'trip_id' => $tripId,
                'pickup' => $pickup,
                'destination' => $destination,
                'estimated_price' => $price,
                'payment_method' => $method,
                'load_dataset' => self::DATASET,
                'created_at' => $requestedUtc,
                'updated_at' => $completedUtc,
            ];

            $tripBatch[] = [
                '_id' => $tripId,
                'reservation_id' => $reservationId,
                'client_id' => $client->sid(),
                'driver_id' => $driverId,
                'status' => Trip::COMPLETED,
                'pickup' => $pickup,
                'destination' => $destination,
                'estimated_price' => $price,
                'final_price' => $finalPrice,
                'payment_method' => $method,
                'payment_status' => mt_rand(1, 100) <= 90 ? 'paid' : 'unpaid',
                'requested_at' => $requestedUtc,
                'accepted_at' => $acceptedUtc,
                'started_at' => $startedUtc,
                'completed_at' => $completedUtc,
                'cancelled_at' => null,
                'cancelled_by' => null,
                'client_name_snapshot' => $client->fullName(),
                'client_phone_snapshot' => $client->phone,
                'driver_name_snapshot' => $driverUser->fullName(),
                'driver_phone_snapshot' => $driverUser->phone,
                'motorcycle_snapshot' => $driver->motorcycle ?? [],
                'pickup_neighborhood_snapshot' => $this->snapshot($pickupHood),
                'destination_neighborhood_snapshot' => $this->snapshot($destinationHood),
                'status_history' => [
                    ['status' => Trip::ACCEPTED, 'at' => $acceptedUtc, 'by' => 'P18_SCALE_SEED'],
                    ['status' => Trip::IN_PROGRESS, 'at' => $startedUtc, 'by' => 'P18_SCALE_SEED'],
                    ['status' => Trip::COMPLETED, 'at' => $completedUtc, 'by' => 'P18_SCALE_SEED'],
                ],
                'load_dataset' => self::DATASET,
                'created_at' => $requestedUtc,
                'updated_at' => $completedUtc,
            ];

            $ratingBatch[] = [
                '_id' => $ratingId,
                'trip_id' => $tripId,
                'client_id' => $client->sid(),
                'driver_id' => $driverId,
                'score' => $score,
                'comment' => $this->comments[($i - 1) % count($this->comments)],
                'load_dataset' => self::DATASET,
                'created_at' => $completedUtc,
                'updated_at' => $completedUtc,
            ];

            $driverStats[$driverId]['sum'] += $score;
            $driverStats[$driverId]['count']++;
            $batchCount++;

            if (count($tripBatch) >= self::BATCH_SIZE) {
                $this->flushTripBatch($tripBatch, $reservationBatch, $ratingBatch);
            }

            if ($batchCount % 10000 === 0) {
                $this->command?->info(sprintf(
                    'Progression : %d / %d trajets (%.1f %%)',
                    $batchCount,
                    $count,
                    ($batchCount / $count) * 100
                ));
            }
        }

        if ($tripBatch !== []) {
            $this->flushTripBatch($tripBatch, $reservationBatch, $ratingBatch);
        }

        $this->command?->info('Mise a jour des moyennes de notation des conducteurs...');
        foreach ($drivers as $entry) {
            $stats = $driverStats[$entry['id']];
            $countRatings = max(0, (int) $stats['count']);
            $average = $countRatings > 0 ? round($stats['sum'] / $countRatings, 2) : 0.0;

            Driver::where('user_id', $stats['user_id'])->update([
                'rating_average' => $average,
                'ratings_count' => $countRatings,
            ]);
        }

        $this->command?->info(sprintf(
            '%d trajets, reservations et evaluations inseres par lots en %.1f secondes.',
            $count,
            microtime(true) - $startedAt
        ));
    }

    private function flushTripBatch(array &$trips, array &$reservations, array &$ratings): void
    {
        if ($trips === []) {
            return;
        }

        Reservation::insert($reservations);
        Trip::insert($trips);
        Rating::insert($ratings);

        $trips = [];
        $reservations = [];
        $ratings = [];
    }

    private function routeData(array $neighborhoods): array
    {
        $a = $neighborhoods[mt_rand(0, count($neighborhoods) - 1)];
        $b = $neighborhoods[mt_rand(0, count($neighborhoods) - 1)];
        $center = config('mototaxi.map.center', [7.3167, 13.5833]);
        [$centerLat, $centerLng] = $center;

        $lat1 = $centerLat + mt_rand(-600, 600) / 10000;
        $lng1 = $centerLng + mt_rand(-600, 600) / 10000;
        $lat2 = $centerLat + mt_rand(-600, 600) / 10000;
        $lng2 = $centerLng + mt_rand(-600, 600) / 10000;

        $distance = max(1, sqrt(
            (($lat2 - $lat1) * 111) ** 2
            + (($lng2 - $lng1) * 111 * cos(deg2rad($centerLat))) ** 2
        ));

        $perKm = (int) config('mototaxi.pricing.per_km', 150);
        $factor = (float) config('mototaxi.pricing.road_factor', 1.3);
        $roundTo = max(1, (int) config('mototaxi.pricing.round_to', 50));
        $minimum = (int) config('mototaxi.pricing.min_fare', 300);
        $price = max($minimum, (int) (round(($distance * $perKm * $factor) / $roundTo) * $roundTo));

        return [
            [
                'label' => 'Depart - ' . $a->name,
                'location' => ['type' => 'Point', 'coordinates' => [$lng1, $lat1]],
            ],
            [
                'label' => 'Arrivee - ' . $b->name,
                'location' => ['type' => 'Point', 'coordinates' => [$lng2, $lat2]],
            ],
            $a,
            $b,
            $price,
        ];
    }

    private function snapshot(Neighborhood $hood): array
    {
        return [
            'code' => $hood->sid(),
            'name' => $hood->name,
            'city' => $hood->city,
        ];
    }

    private function utc(Carbon $date): UTCDateTime
    {
        return new UTCDateTime($date->getTimestamp() * 1000);
    }

    private function isSimulatedEmail(?string $email, string $legacyPrefix): bool
    {
        if ($email === null || $email === '') {
            return false;
        }

        if ($legacyPrefix === 'conducteur' && preg_match('/^conducteur\d+@mototaxi\.test$/', $email)) {
            return true;
        }
        if ($legacyPrefix === 'client' && preg_match('/^client\d+@mototaxi\.test$/', $email)) {
            return true;
        }

        $scalePrefix = $legacyPrefix === 'conducteur' ? 'driver' : $legacyPrefix;

        return str_starts_with($email, 'p18-' . $scalePrefix . '-')
            && str_ends_with($email, '@mototaxi.test');
    }

    private function refreshRedisSimulation(array $drivers, RedisStore $redis): void
    {
        $this->command?->info('Publication des 2 000 positions GPS dans Redis...');

        $center = config('mototaxi.map.center', [7.3167, 13.5833]);
        [$centerLat, $centerLng] = $center;
        $gpsRows = [];

        foreach ($drivers as $entry) {
            $gpsRows[] = [
                'id' => $entry['id'],
                'lng' => $centerLng + mt_rand(-600, 600) / 10000,
                'lat' => $centerLat + mt_rand(-600, 600) / 10000,
            ];
        }

        foreach (array_chunk($gpsRows, 400) as $chunk) {
            $args = ['GEOADD', RedisKeys::GEO];
            foreach ($chunk as $row) {
                $args[] = $row['lng'];
                $args[] = $row['lat'];
                $args[] = $row['id'];
            }
            $redis->raw($args);
        }

        $ttl = max(3600, (int) config('mototaxi.gps.last_seen_ttl', 120));
        foreach ($gpsRows as $row) {
            $redis->setStatus($row['id'], DriverAvailabilityService::AVAILABLE);
            $redis->setLastSeen($row['id'], time(), $ttl);
        }

        $this->command?->info('2 000 conducteurs places dans GEO et marques disponibles dans Redis.');
    }
}
