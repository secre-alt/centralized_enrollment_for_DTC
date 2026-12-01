<?php

return [
    // Only deployment-controlled proxy addresses may supply forwarded headers.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
