<?php

namespace App\Services\Member1_Siam;

/**
 * Pure distance-calculation helper (Feature 4).
 *
 * Implements the Haversine great-circle distance using the standard
 * earth radius of 6371 km. Accepts either Eloquent models exposing
 * `latitude` / `longitude` attributes or plain arrays / stdClass
 * objects with the same keys.
 *
 * Stateless and resolvable from the container.
 */
class DistanceService
{
    /** Mean earth radius in kilometres (WGS-84). */
    public const EARTH_RADIUS_KM = 6371.0;

    /**
     * Great-circle distance between two coordinates, in kilometres.
     *
     * @return float Distance in km (>= 0).
     */
    public function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $dLat    = deg2rad($lat2 - $lat1);
        $dLon    = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos($lat1Rad) * cos($lat2Rad) * sin($dLon / 2) ** 2;
        $c = 2 * asin(min(1.0, sqrt($a)));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Distance between two geo-located entities. Each argument may be:
     *   - an Eloquent model with latitude / longitude attributes,
     *   - a stdClass with public latitude / longitude properties,
     *   - an associative array with latitude / longitude keys.
     *
     * Returns null when either side has no usable coordinates.
     */
    public function distanceKmBetween(mixed $a, mixed $b): ?float
    {
        $coordsA = $this->extractCoords($a);
        $coordsB = $this->extractCoords($b);

        if ($coordsA === null || $coordsB === null) {
            return null;
        }

        return $this->haversineKm(
            $coordsA['latitude'],  $coordsA['longitude'],
            $coordsB['latitude'],  $coordsB['longitude'],
        );
    }

    /**
     * Pull latitude / longitude out of any of the supported shapes.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    protected function extractCoords(mixed $model): ?array
    {
        $lat = null;
        $lon = null;

        if (is_array($model)) {
            $lat = $model['latitude']  ?? null;
            $lon = $model['longitude'] ?? null;
        } elseif (is_object($model)) {
            // Eloquent models expose attributes via property access.
            $lat = $model->latitude  ?? null;
            $lon = $model->longitude ?? null;
        }

        if ($lat === null || $lon === null) {
            return null;
        }

        $latF = (float) $lat;
        $lonF = (float) $lon;

        // Reject zero-coord placeholders only if both are exactly zero
        // (a donor with latitude 0 / longitude 0 almost certainly has
        // no real geocoded location).
        if ($latF === 0.0 && $lonF === 0.0) {
            return null;
        }

        return ['latitude' => $latF, 'longitude' => $lonF];
    }
}
