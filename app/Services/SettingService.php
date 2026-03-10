<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\CurrentPharmacy;
use Throwable;

class SettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            $query = Setting::query()->where('key', $key);
            $pharmacyId = $this->currentPharmacyId();
            if ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            }
            $row = $query->first();
        } catch (Throwable) {
            return $default;
        }

        if (! $row) {
            return $default;
        }

        return $this->decode($row->value, $row->value_type);
    }

    public function set(string $key, mixed $value): void
    {
        [$encoded, $type] = $this->encode($value);
        $pharmacyId = $this->currentPharmacyId();

        try {
            Setting::query()->updateOrCreate(
                ['pharmacy_id' => $pharmacyId, 'key' => $key],
                ['value' => $encoded, 'value_type' => $type],
            );
        } catch (Throwable) {
            // Ignore writes before database installation.
        }
    }

    private function encode(mixed $value): array
    {
        return match (true) {
            is_bool($value) => [$value ? '1' : '0', 'bool'],
            is_int($value) => [(string) $value, 'int'],
            is_float($value) => ([(string) $value, 'float']),
            is_array($value), is_object($value) => [json_encode($value, JSON_THROW_ON_ERROR), 'json'],
            default => [(string) $value, 'string'],
        };
    }

    private function decode(?string $value, string $type): mixed
    {
        return match ($type) {
            'bool' => $value === '1',
            'int' => (int) $value,
            'float' => (float) $value,
            'json' => $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [],
            default => $value,
        };
    }

    private function currentPharmacyId(): ?int
    {
        try {
            /** @var CurrentPharmacy $current */
            $current = app(CurrentPharmacy::class);
            return $current->id();
        } catch (Throwable) {
            return null;
        }
    }
}
