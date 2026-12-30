<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Illuminate\Support\Facades\Log;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProviderBuilder;
use Throwable;

final class LangfuseTracer
{
    private ?TracerInterface $tracer = null;

    /** @param array<string, bool|int|float|string|array|null> $attributes */
    public function run(string $name, array $attributes, callable $operation): mixed
    {
        $tracer = $this->tracer();
        if ($tracer === null) {
            return $operation();
        }

        $span = $tracer->spanBuilder($name)->setAttributes($attributes)->startSpan();
        $scope = $span->activate();

        try {
            return $operation();
        } catch (Throwable $exception) {
            $span->setStatus(StatusCode::STATUS_ERROR, $exception::class);
            throw $exception;
        } finally {
            $scope->detach();
            $span->end();
        }
    }

    private function tracer(): ?TracerInterface
    {
        if ($this->tracer !== null) {
            return $this->tracer;
        }

        if (! (bool) config('langfuse.enabled')) {
            return null;
        }

        $publicKey = trim((string) config('langfuse.public_key'));
        $secretKey = trim((string) config('langfuse.secret_key'));
        if ($publicKey === '' || $secretKey === '') {
            return null;
        }

        try {
            $endpoint = (string) config('langfuse.base_url').'/api/public/otel/v1/traces';
            $transport = (new OtlpHttpTransportFactory())->create(
                $endpoint,
                'application/x-protobuf',
                [
                    'Authorization' => 'Basic '.base64_encode($publicKey.':'.$secretKey),
                    'x-langfuse-ingestion-version' => '4',
                ],
                timeout: (float) config('langfuse.timeout', 2.0),
                maxRetries: 0,
            );
            $exporter = new SpanExporter($transport);
            $provider = (new TracerProviderBuilder())
                ->addSpanProcessor(new SimpleSpanProcessor($exporter))
                ->build();
            $this->tracer = $provider->getTracer((string) config('langfuse.service_name'));

            return $this->tracer;
        } catch (Throwable $exception) {
            Log::warning('Langfuse tracing could not be initialized.', ['exception' => $exception::class]);

            return null;
        }
    }
}
