<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['schedule_id', 'opened_by', 'tanggal', 'mode', 'toleransi_menit', 'status', 'opened_at', 'closed_at'])]
class ClassSession extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(QrToken::class, 'session_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'session_id');
    }

    public function acceptingAttendance(): bool
    {
        // FR-DS-03: Attendance is accepted only while open, within the session tolerance, and no later than the scheduled end time.
        if ($this->status !== 'open') {
            return false;
        }

        $openedAt = Carbon::parse($this->getRawOriginal('opened_at'), 'Asia/Jakarta');
        $now = Carbon::now('Asia/Jakarta');
        $sessionDate = Carbon::parse($this->getRawOriginal('tanggal'), 'Asia/Jakarta')->toDateString();
        $scheduledEnd = Carbon::parse(
            $sessionDate.' '.$this->schedule->jam_selesai,
            'Asia/Jakarta',
        );
        $toleranceEnd = $openedAt->copy()->addMinutes($this->toleransi_menit);
        $scanDeadline = $scheduledEnd->lessThan($toleranceEnd)
            ? $scheduledEnd
            : $toleranceEnd;

        return $now->greaterThanOrEqualTo($openedAt)
            && $now->lessThanOrEqualTo($scanDeadline);
    }
}
