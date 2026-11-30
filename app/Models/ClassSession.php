<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['schedule_id', 'opened_by', 'tanggal', 'mode', 'toleransi_menit', 'status', 'opened_at', 'closed_at'])]
class ClassSession extends Model
{
    public $timestamps = false;

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
