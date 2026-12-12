<?php

namespace App\Modules\Tracking\Actions;

use App\Models\User;
use App\Modules\Tracking\Models\RiderLocation;
use Illuminate\Support\Carbon;

/**
 * Stores a batch of GPS points from the rider app in a single insert and updates the
 * rider's last known position (which is what the live map reads).
 */
class RecordRiderLocationsAction
{
    /**
     * @param  list<array{lat: float, lng: float, accuracy?: ?float, speed?: ?float, heading?: ?float, recorded_at?: ?string}>  $points
     */
    public function execute(User $rider, array $points): int
    {
        if ($points === []) {
            return 0;
        }

        $now = now();
        $rows = [];

        foreach ($points as $point) {
            $recordedAt = isset($point['recorded_at']) ? Carbon::parse($point['recorded_at']) : $now;

            // Never trust device clocks in the future
            if ($recordedAt->gt($now)) {
                $recordedAt = $now;
            }

            $rows[] = [
                'rider_id' => $rider->id,
                'lat' => $point['lat'],
                'lng' => $point['lng'],
                'accuracy' => $point['accuracy'] ?? null,
                'speed' => $point['speed'] ?? null,
                'heading' => $point['heading'] ?? null,
                'recorded_at' => $recordedAt,
                'created_at' => $now,
            ];
        }

        RiderLocation::insert($rows);

        $latest = collect($rows)->sortBy('recorded_at')->last();

        if ($rider->last_location_at === null || $latest['recorded_at']->gte($rider->last_location_at)) {
            $rider->update([
                'last_lat' => $latest['lat'],
                'last_lng' => $latest['lng'],
                'last_location_at' => $latest['recorded_at'],
            ]);
        }

        return count($rows);
    }
}
