<?php

return [
    // Force Ignition UI off outside local/testing environments.
    'enabled' => env('IGNITION_ENABLED', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
];
