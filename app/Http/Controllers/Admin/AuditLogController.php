<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    // FR-LG-01, KAU-01
    public function index(Request $request, AuditLogQueryService $queryService): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'entity_type' => ['nullable', 'string', 'max:255'],
            'entity_id' => ['nullable', 'integer'],
        ]);

        return view('admin.audit.index', [
            'auditLogs' => $queryService->paginate($filters),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    // FR-LG-01
    public function show(AuditLog $auditLog): View
    {
        return view('admin.audit.show', [
            'auditLog' => $auditLog,
            'payload' => $this->redactPayload($auditLog->payload ?? []),
        ]);
    }

    private function redactPayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (
                str_contains($normalizedKey, 'token')
                || str_contains($normalizedKey, 'password')
                || str_contains($normalizedKey, 'file')
            ) {
                $payload[$key] = '[disembunyikan]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->redactPayload($value);
            }
        }

        return $payload;
    }
}
