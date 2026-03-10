<?php

namespace App\Services;

class CurrencyService
{
    public function __construct(private SettingService $settings)
    {
    }

    public function format(float $amount): string
    {
        $currency = $this->settings->get('system.currency', 'USD');
        
        if ($currency === 'NPR') {
            $rate = (float) $this->settings->get('system.currency_rate_npr', 135.0);
            $converted = $amount * $rate;
            return 'Rs ' . number_format($converted, 2);
        }

        return '$' . number_format($amount, 2);
    }
}
