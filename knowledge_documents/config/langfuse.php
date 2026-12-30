<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('LANGFUSE_ENABLED', false),
    'public_key' => env('LANGFUSE_PUBLIC_KEY'),
    'secret_key' => env('LANGFUSE_SECRET_KEY'),
    'base_url' => rtrim((string) env('LANGFUSE_BASE_URL', 'https://cloud.langfuse.com'), '/'),
    'service_name' => env('OTEL_SERVICE_NAME', 'bible-study-knowledge-service'),
    'timeout' => (float) env('LANGFUSE_TIMEOUT', 2.0),
];
