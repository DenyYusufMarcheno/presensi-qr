<?php

return [
    'radius_default' => 25,
    'opening_grace_minutes' => 15,
    'default_tolerance_minutes' => 10,
    'minimum_tolerance_minutes' => 1,
    'maximum_tolerance_minutes' => 180,
    'qr_rotation_seconds' => env('QR_ROTATION_SECONDS', 20),
    'gps_max_accuracy_m' => 50,
    'minimum_attendance_pct' => 90,
];
