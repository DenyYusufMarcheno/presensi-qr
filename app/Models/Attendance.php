<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'session_id',
    'student_id',
    'qr_token_id',
    'status',
    'checked_at',
    'latitude',
    'longitude',
    'gps_accuracy',
    'distance_m',
])]
class Attendance extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'gps_accuracy' => 'decimal:2',
            'distance_m' => 'decimal:2',
        ];
    }
}
