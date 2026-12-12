<?php

return [
    'enabled' => filter_var(
        env('ERROR_ALERT_ENABLED', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    'recipient' => env('ERROR_ALERT_RECIPIENT', 'randyfauzi24@gmail.com'),

    'cooldown_minutes' => (int) env('ERROR_ALERT_COOLDOWN_MINUTES', 30),

    'console_cooldown_minutes' => (int) env('ERROR_ALERT_CONSOLE_COOLDOWN_MINUTES', 60),

    'max_per_hour' => (int) env('ERROR_ALERT_MAX_PER_HOUR', 5),

    'max_per_day' => (int) env('ERROR_ALERT_MAX_PER_DAY', 20),

    'prune_days' => (int) env('ERROR_ALERT_PRUNE_DAYS', 30),

    'ignored_http_statuses' => [401, 403, 404, 419, 422, 429],
];
