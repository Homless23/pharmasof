<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class LicenseService
{
    public function __construct(
        private readonly SettingService $settings,
    ) {
    }

    public function activate(string $licenseKey, string $licensedTo, ?CarbonImmutable $expiresAt = null): array
    {
        $payload = [
            'license_key' => $licenseKey,
            'licensed_to' => $licensedTo,
            'domain' => request()->getHost(),
            'activated_at' => now()->toIso8601String(),
            'expires_at' => $expiresAt?->toIso8601String(),
        ];

        $signature = $this->sign($payload);

        $this->settings->set('license.payload', $payload);
        $this->settings->set('license.signature', $signature);
        $this->settings->set('license.grace_days', 7);
        $this->settings->set('license.last_validated_at', now()->toIso8601String());

        return $payload;
    }

    public function validate(): bool
    {
        try {
            $payload = $this->settings->get('license.payload', []);
            $signature = (string) $this->settings->get('license.signature', '');
            if (! is_array($payload) || $payload === [] || $signature === '') {
                return false;
            }

            if (! hash_equals($signature, $this->sign($payload))) {
                return false;
            }

            $expiresAt = $payload['expires_at'] ?? null;
            if (! $expiresAt) {
                return $this->validateRemoteIfDue($payload);
            }

            $expiry = CarbonImmutable::parse($expiresAt);
            $graceDays = (int) $this->settings->get('license.grace_days', 7);
            if (now()->greaterThan($expiry->addDays($graceDays))) {
                return false;
            }

            return $this->validateRemoteIfDue($payload);
        } catch (Throwable) {
            return false;
        }
    }

    private function sign(array $payload): string
    {
        $secret = config('app.key');
        if (! is_string($secret) || trim($secret) === '') {
            throw new RuntimeException('APP_KEY is not set. License signing is unavailable.');
        }
        return hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $secret);
    }

    private function validateRemoteIfDue(array $payload): bool
    {
        $url = config('pharmacy.license_validation_url');
        if (! $url) {
            return true;
        }

        $lastValidated = (string) $this->settings->get('license.last_validated_at', '');
        $checkEveryHours = (int) $this->settings->get('license.remote_check_hours', 24);
        $maxOfflineDays = (int) $this->settings->get('license.max_offline_days', 7);

        if ($lastValidated !== '' && now()->diffInHours(CarbonImmutable::parse($lastValidated)) < $checkEveryHours) {
            return true;
        }

        try {
            $response = Http::timeout(8)->acceptJson()->post($url, [
                'domain' => request()->getHost(),
                'license_key' => $payload['license_key'] ?? null,
                'installed_at' => $payload['activated_at'] ?? null,
                'signature' => $this->sign($payload),
            ]);

            if ($response->successful() && (bool) $response->json('valid', false)) {
                $this->settings->set('license.last_validated_at', now()->toIso8601String());
                return true;
            }

            return false;
        } catch (Throwable) {
            if ($lastValidated === '') {
                return false;
            }

            return now()->lessThanOrEqualTo(CarbonImmutable::parse($lastValidated)->addDays($maxOfflineDays));
        }
    }
}
