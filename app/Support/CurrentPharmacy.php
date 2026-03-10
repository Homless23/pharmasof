<?php

namespace App\Support;

use App\Models\Pharmacy;
use Illuminate\Support\Facades\Auth;
use Throwable;

class CurrentPharmacy
{
    private ?int $pharmacyId = null;

    public function set(?int $pharmacyId): void
    {
        $this->pharmacyId = $pharmacyId ?: null;
    }

    public function id(): ?int
    {
        if ($this->pharmacyId) {
            return $this->pharmacyId;
        }

        $user = Auth::user();
        if ($user && isset($user->pharmacy_id) && $user->pharmacy_id) {
            return (int) $user->pharmacy_id;
        }

        return $this->defaultId();
    }

    public function defaultId(): ?int
    {
        try {
            return Pharmacy::query()->value('id');
        } catch (Throwable) {
            return null;
        }
    }
}
