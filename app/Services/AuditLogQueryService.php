<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class AuditLogQueryService
{
    // FR-LG-01, KAU-01
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query();

        if (filled($filters['action'] ?? null)) {
            $query->where('action', $filters['action']);
        }

        if (filled($filters['user_id'] ?? null)) {
            $query->where('user_id', $filters['user_id']);
        }

        if (filled($filters['entity_type'] ?? null)) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (filled($filters['entity_id'] ?? null)) {
            $query->where('entity_id', $filters['entity_id']);
        }

        if (filled($filters['date_from'] ?? null)) {
            $dateFrom = Carbon::parse($filters['date_from'], 'Asia/Jakarta')->startOfDay();
            $query->where('created_at', '>=', $dateFrom->toDateTimeString());
        }

        if (filled($filters['date_to'] ?? null)) {
            $dateTo = Carbon::parse($filters['date_to'], 'Asia/Jakarta')->endOfDay();
            $query->where('created_at', '<=', $dateTo->toDateTimeString());
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }
}
