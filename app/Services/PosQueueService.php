<?php

namespace App\Services;

use App\Models\PosCheckoutQueue;
use App\Support\CurrentPharmacy;
use Illuminate\Support\Str;
use Throwable;

class PosQueueService
{
    public function __construct(
        private readonly SaleService $sales,
    ) {
    }

    public function enqueueCheckout(array $payload, ?int $queuedBy, string $errorMessage): PosCheckoutQueue
    {
        $pharmacyId = app(CurrentPharmacy::class)->id();
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
            $payload['idempotency_key'] = $idempotencyKey;
        }

        $existing = PosCheckoutQueue::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existing && $existing->status === 'processed') {
            return $existing;
        }

        if ($existing) {
            $existing->update([
                'queued_by' => $queuedBy,
                'payload' => $payload,
                'status' => 'pending',
                'error_message' => $errorMessage,
            ]);

            return $existing->fresh();
        }

        return PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyId,
            'idempotency_key' => $idempotencyKey,
            'queued_by' => $queuedBy,
            'payload' => $payload,
            'status' => 'pending',
            'error_message' => $errorMessage,
        ]);
    }

    public function replayOne(PosCheckoutQueue $entry): PosCheckoutQueue
    {
        $currentPharmacy = app(CurrentPharmacy::class);
        $previousPharmacyId = $currentPharmacy->id();
        $currentPharmacy->set((int) $entry->pharmacy_id);

        $entry->status = 'processing';
        $entry->attempts += 1;
        $entry->save();

        try {
            $sale = $this->sales->complete($entry->payload ?? []);
            $entry->status = 'processed';
            $entry->sale_id = $sale->id;
            $entry->processed_at = now();
            $entry->error_message = null;
            $entry->save();
        } catch (Throwable $e) {
            $entry->status = 'failed';
            $entry->error_message = $e->getMessage();
            $entry->save();
        } finally {
            $currentPharmacy->set($previousPharmacyId);
        }

        return $entry->fresh();
    }

    public function replayPending(int $limit = 50, ?int $pharmacyId = null): int
    {
        $count = 0;
        $query = PosCheckoutQueue::query()
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('created_at')
            ->limit($limit);
        if ($pharmacyId !== null) {
            $query->where('pharmacy_id', $pharmacyId);
        }

        $query->get()
            ->each(function (PosCheckoutQueue $entry) use (&$count): void {
                $result = $this->replayOne($entry);
                if ($result->status === 'processed') {
                    $count++;
                }
            });

        return $count;
    }

    public function shouldQueueFallback(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        $transientMarkers = [
            'deadlock',
            'lock wait timeout',
            'try restarting transaction',
            'server has gone away',
            'lost connection',
            'connection refused',
            'sqlstate[08',
            'too many connections',
        ];

        foreach ($transientMarkers as $marker) {
            if (str_contains($message, $marker)) {
                return true;
            }
        }

        return false;
    }
}
