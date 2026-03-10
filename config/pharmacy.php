<?php

return [
    'expiry_warning_days' => (int) env('PHARMACY_EXPIRY_WARNING_DAYS', 60),
    'rx_enforcement' => env('PHARMACY_RX_ENFORCEMENT', 'configurable'),
    'license_validation_url' => env('PHARMACY_LICENSE_URL'),
];
