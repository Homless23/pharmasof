<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogService
{
    public function log(string $event, string $table, int $recordId, array $oldValues = [], array $newValues = [], ?int $userId = null, ?Request $request = null): void
    {
        $pharmacyId = $newValues['pharmacy_id'] ?? $oldValues['pharmacy_id'] ?? null;

        ActivityLog::query()->create([
            'pharmacy_id' => $pharmacyId,
            'user_id' => $userId,
            'event' => $event,
            'summary' => sprintf('%s %s #%d', ucfirst($event), rtrim(ucfirst($table), 's'), $recordId),
            'table_name' => $table,
            'record_id' => $recordId,
            'old_values' => $this->maskPii($oldValues),
            'new_values' => $this->maskPii($newValues),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }

    private function maskPii(array $values): array
    {
        $masked = $values;
        foreach ([
            'first_name',
            'last_name',
            'phone_number',
            'email',
            'address_line_1',
            'address_line_2',
            'medical_history',
            'allergies',
        ] as $key) {
            if (array_key_exists($key, $masked)) {
                $masked[$key] = '[MASKED]';
            }
        }

        return $masked;
    }
}
