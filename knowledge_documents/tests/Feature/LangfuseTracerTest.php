<?php

declare(strict_types=1);

use App\Infrastructure\Observability\LangfuseTracer;

it('runs normally when Langfuse tracing is disabled', function (): void {
    config()->set('langfuse.enabled', false);

    $result = app(LangfuseTracer::class)->run('rag.test', [], static fn (): string => 'answer');

    expect($result)->toBe('answer');
});

it('does not initialize Langfuse when credentials are missing', function (): void {
    config()->set('langfuse.enabled', true);
    config()->set('langfuse.public_key', '');
    config()->set('langfuse.secret_key', '');

    $result = app(LangfuseTracer::class)->run('rag.test', [], static fn (): string => 'answer');

    expect($result)->toBe('answer');
});
