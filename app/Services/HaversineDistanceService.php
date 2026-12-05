<?php

namespace App\Services;

class HaversineDistanceService
{
    // FR-PR-03
    public function distanceMeters(
        float $latitudeA,
        float $longitudeA,
        float $latitudeB,
        float $longitudeB,
    ): float {
        $earthRadiusMeters = 6_371_000;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA))
            * cos(deg2rad($latitudeB))
            * sin($longitudeDelta / 2) ** 2;
        $centralAngle = 2 * asin(sqrt(min(1, max(0, $haversine))));

        return $earthRadiusMeters * $centralAngle;
    }
}
