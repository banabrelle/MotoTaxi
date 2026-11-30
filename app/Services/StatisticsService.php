<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Support\Mongo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use MongoDB\BSON\UTCDateTime;

/**
 * Statistiques (Q4, Q5, EF33, EF34). Les agrégations MongoDB sont faites côté base
 * ($match / $group), et toutes les "journées" utilisent le fuseau Africa/Douala.
 */
class StatisticsService
{
    private function tz(): string
    {
        return config('mototaxi.timezone', 'Africa/Douala');
    }

    /** Début de la journée courante à Douala. */
    public function startOfToday(): Carbon
    {
        return Carbon::now($this->tz())->startOfDay();
    }

    /**
     * Q5 : revenu journalier d'un conducteur (somme de final_price des courses terminées),
     * jour par jour sur les $days derniers jours, du plus récent au plus ancien.
     *
     * @return array<int, array{day:string,total:int,count:int}>
     */
    public function driverDailyRevenue(string $driverId, int $days = 14): array
    {
        $from = $this->startOfToday()->subDays($days - 1);

        return $this->dailyCompleted(['driver_id' => $driverId], $from);
    }

    /** @return array{total:int,count:int} */
    public function driverToday(string $driverId): array
    {
        $rows = $this->dailyCompleted(['driver_id' => $driverId], $this->startOfToday());

        return ['total' => (int) ($rows[0]['total'] ?? 0), 'count' => (int) ($rows[0]['count'] ?? 0)];
    }

    /** Vue d'ensemble pour l'administrateur (EF33). */
    public function adminOverview(): array
    {
        $byStatus = [];
        foreach ($this->aggregate(Trip::class, [
            ['$group' => ['_id' => '$status', 'count' => ['$sum' => 1]]],
        ]) as $row) {
            $byStatus[$row['_id']] = (int) $row['count'];
        }

        $revenue = $this->aggregate(Trip::class, [
            ['$match' => ['status' => Trip::COMPLETED]],
            ['$group' => ['_id' => null, 'total' => ['$sum' => '$final_price']]],
        ]);

        $today = $this->dailyCompleted([], $this->startOfToday());

        return [
            'users' => [
                'clients'  => User::where('role', User::ROLE_CLIENT)->count(),
                'drivers'  => User::where('role', User::ROLE_DRIVER)->count(),
                'suspended' => User::where('account_status', User::STATUS_SUSPENDED)->count(),
            ],
            'drivers_pending'   => Driver::where('verification_status', Driver::VERIF_PENDING)->count(),
            'drivers_validated' => Driver::where('verification_status', Driver::VERIF_VALIDATED)->count(),
            'trips_by_status'   => $byStatus,
            'trips_total'       => array_sum($byStatus),
            'revenue_total'     => (int) ($revenue[0]['total'] ?? 0),
            'today'             => ['total' => (int) ($today[0]['total'] ?? 0), 'count' => (int) ($today[0]['count'] ?? 0)],
            'daily'             => $this->dailyCompleted([], $this->startOfToday()->subDays(13)),
            'by_neighborhood'   => $this->byNeighborhood(),
        ];
    }

    /**
     * Q4 : courses terminées par quartier, en comptant le quartier de DÉPART et celui d'ARRIVÉE.
     *
     * @return array<int, array{name:string,departures:int,arrivals:int}>
     */
    public function byNeighborhood(?Carbon $from = null, ?Carbon $to = null): array
    {
        $match = ['status' => Trip::COMPLETED];
        if ($from || $to) {
            $range = [];
            if ($from) {
                $range['$gte'] = new UTCDateTime($from);
            }
            if ($to) {
                $range['$lt'] = new UTCDateTime($to);
            }
            $match['completed_at'] = $range;
        }

        $rows = [];
        foreach (['pickup' => 'departures', 'destination' => 'arrivals'] as $side => $label) {
            $field = "{$side}_neighborhood_snapshot";
            foreach ($this->aggregate(Trip::class, [
                ['$match' => $match + [$field . '.code' => ['$exists' => true]]],
                ['$group' => ['_id' => '$' . $field . '.code', 'name' => ['$first' => '$' . $field . '.name'], 'count' => ['$sum' => 1]]],
            ]) as $row) {
                $code = (string) $row['_id'];
                $rows[$code] ??= ['name' => $row['name'] ?? $code, 'departures' => 0, 'arrivals' => 0];
                $rows[$code][$label] = (int) $row['count'];
            }
        }

        uasort($rows, fn ($a, $b) => ($b['departures'] + $b['arrivals']) <=> ($a['departures'] + $a['arrivals']));

        return array_values($rows);
    }

    /**
     * Liste filtrée des courses (EF32, EF34) : période, zone (quartier de départ OU d'arrivée), statut.
     *
     * @param array{status?:?string,from?:?string,to?:?string,neighborhood?:?string} $filters
     */
    public function tripsQuery(array $filters): Builder
    {
        $query = Trip::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['from'])) {
            $query->where('requested_at', '>=', Carbon::parse($filters['from'], $this->tz())->startOfDay());
        }
        if (! empty($filters['to'])) {
            $query->where('requested_at', '<=', Carbon::parse($filters['to'], $this->tz())->endOfDay());
        }
        if (! empty($filters['neighborhood'])) {
            $code = $filters['neighborhood'];
            $query->where(function ($w) use ($code) {
                $w->where('pickup_neighborhood_snapshot.code', $code)
                    ->orWhere('destination_neighborhood_snapshot.code', $code);
            });
        }

        return $query->orderByDesc('requested_at');
    }

    // ------------------------------------------------------------------ outils

    /**
     * Courses terminées regroupées par jour (fuseau Africa/Douala) à partir de $from.
     *
     * @param array<string,mixed> $extraMatch ex : ['driver_id' => '...']
     * @return array<int, array{day:string,total:int,count:int}>
     */
    private function dailyCompleted(array $extraMatch, Carbon $from): array
    {
        $rows = $this->aggregate(Trip::class, [
            ['$match' => $extraMatch + [
                'status'       => Trip::COMPLETED,
                'completed_at' => ['$gte' => new UTCDateTime($from)],
            ]],
            ['$group' => [
                '_id'   => ['$dateToString' => ['format' => '%Y-%m-%d', 'date' => '$completed_at', 'timezone' => $this->tz()]],
                'total' => ['$sum' => '$final_price'],
                'count' => ['$sum' => 1],
            ]],
            ['$sort' => ['_id' => -1]],
        ]);

        return array_map(fn ($r) => [
            'day'   => (string) $r['_id'],
            'total' => (int) $r['total'],
            'count' => (int) $r['count'],
        ], $rows);
    }

    /** @return array<int, array<string,mixed>> */
    private function aggregate(string $modelClass, array $pipeline): array
    {
        $result = $modelClass::raw(fn ($collection) => $collection->aggregate($pipeline)->toArray());

        return array_map([Mongo::class, 'row'], is_iterable($result) ? iterator_to_array($result, false) : []);
    }
}
