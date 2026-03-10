<?php

namespace App\Services;

use App\Models\PosHoldCart;

class PosHoldService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
    ) {
    }

    public function hold(array $payload, ?int $userId, ?string $label = null): PosHoldCart
    {
        return PosHoldCart::query()->create([
            'hold_number' => $this->numbers->nextHoldNumber(),
            'held_by' => $userId,
            'label' => $label,
            'payload' => $payload,
        ]);
    }

    public function listRecent(int $limit = 20, ?int $pharmacyId = null)
    {
        $query = PosHoldCart::query()->orderByDesc('id')->limit($limit);
        if ($pharmacyId !== null) {
            $query->where('pharmacy_id', $pharmacyId);
        }

        return $query->get();
    }

    public function consume(int $id, ?int $pharmacyId = null): ?PosHoldCart
    {
        $query = PosHoldCart::query()->whereKey($id);
        if ($pharmacyId !== null) {
            $query->where('pharmacy_id', $pharmacyId);
        }
        $row = $query->first();
        if (! $row) {
            return null;
        }
        $row->delete();

        return $row;
    }
}
