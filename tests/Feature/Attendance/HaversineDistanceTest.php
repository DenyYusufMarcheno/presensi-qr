<?php

use App\Services\HaversineDistanceService;

test('haversine service calculates a known distance between coordinates', function () {
    $distance = app(HaversineDistanceService::class)->distanceMeters(
        0,
        0,
        0,
        1,
    );

    expect($distance)->toBeGreaterThan(111_194.4)
        ->toBeLessThan(111_195.5);
});
