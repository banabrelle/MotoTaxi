<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Driver;
use App\Models\Rating;
use App\Models\Trip;
use App\Models\User;
use App\Support\Mongo;

/**
 * Évaluations (EF26, EF27, EF28).
 * Règles : seulement après une course terminée, par le client de cette course,
 * une seule note par client et par course (index unique + vérification).
 */
class RatingService
{
    public function rate(User $client, string $tripId, int $score, ?string $comment): Rating
    {
        $trip = Trip::find($tripId);

        if (! $trip || $trip->client_id !== $client->sid()) {
            throw new BusinessRuleException('Course introuvable.', 404);
        }

        if ($trip->status !== Trip::COMPLETED) {
            throw new BusinessRuleException('Vous pouvez noter uniquement une course terminée.', 409);
        }

        if (Rating::where('trip_id', $tripId)->where('client_id', $client->sid())->exists()) {
            throw new BusinessRuleException('Vous avez déjà noté cette course.', 409);
        }

        try {
            $rating = Rating::create([
                'trip_id'   => $tripId,
                'client_id' => $client->sid(),
                'driver_id' => $trip->driver_id,
                'score'     => $score,
                'comment'   => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
            ]);
        } catch (\Throwable $e) {
            if (Mongo::isDuplicateKey($e)) {
                throw new BusinessRuleException('Vous avez déjà noté cette course.', 409);
            }
            throw $e;
        }

        $this->recomputeDriverAverage($trip->driver_id);

        return $rating;
    }

    /** Recalcule la note moyenne à partir des évaluations (donnée dérivée, toujours recalculable). */
    public function recomputeDriverAverage(string $driverId): void
    {
        $count = Rating::where('driver_id', $driverId)->count();
        $average = $count > 0 ? round((float) Rating::where('driver_id', $driverId)->avg('score'), 2) : 0.0;

        Mongo::transition(Driver::class, $driverId, [], [
            'rating_average' => $average,
            'ratings_count'  => $count,
        ]);
    }
}
