<?php

declare(strict_types=1);

namespace App\Infrastructure\Knowledge\Http;

use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Knowledge\DTOs\KnowledgeServiceResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final readonly class HttpKnowledgeServiceClient implements KnowledgeServiceClientInterface
{
    public function search(string $query, array $filters = [], int $limit = 10, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('get', '/api/v1/knowledge/search', [
            'query' => $query,
            'limit' => $limit,
            ...$filters,
        ], $requestId);
    }

    public function resolveReference(string $reference, array $filters = [], ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('get', '/api/v1/knowledge/reference/'.$this->encodeReferencePath($reference), $filters, $requestId);
    }

    public function related(string $document, array $relationshipTypes = [], int $depth = 1, int $limit = 50, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('get', '/api/v1/knowledge/related/'.rawurlencode($document), [
            'relationship_types' => $relationshipTypes,
            'depth' => $depth,
            'limit' => $limit,
        ], $requestId);
    }

    public function retrieve(array $payload, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('post', '/api/v1/knowledge/retrieve', $payload, $requestId);
    }

    public function retrieveMany(array $payloads, ?string $requestId = null): array
    {
        if ($payloads === []) {
            return [];
        }

        $id = $requestId ?: (string) Str::uuid();
        $startedAt = array_fill_keys(array_keys($payloads), microtime(true));

        try {
            $responses = Http::pool(function (Pool $pool) use ($payloads, $id): array {
                $requests = [];

                foreach ($payloads as $key => $payload) {
                    $requests[$key] = $this->poolRequest($pool, $key, $id)
                        ->post($this->url('/api/v1/knowledge/retrieve'), $payload);
                }

                return $requests;
            });
        } catch (ConnectionException) {
            foreach ($payloads as $key => $payload) {
                $this->logCall('post', '/api/v1/knowledge/retrieve', $payload, $id, false, (float) $startedAt[$key]);
            }

            throw new KnowledgeServiceException('Knowledge service unavailable.', 503, [
                'service' => ['Unable to connect to the knowledge service.'],
            ]);
        }

        $results = [];

        foreach ($payloads as $key => $payload) {
            $response = $responses[$key] ?? null;

            if (! $response instanceof Response) {
                $this->logCall('post', '/api/v1/knowledge/retrieve', $payload, $id, false, (float) $startedAt[$key]);

                throw new KnowledgeServiceException('Knowledge service unavailable.', 503);
            }

            if ($this->isTransientInfrastructureResponse($response) && $this->retryAttempts(true) > 1) {
                $this->logCall('post', '/api/v1/knowledge/retrieve', $payload, $id, false, (float) $startedAt[$key], $response->status());
                $this->retrySleep();

                $results[$key] = $this->send('post', '/api/v1/knowledge/retrieve', $payload, $id);

                continue;
            }

            $results[$key] = $this->resultFromResponse(
                response: $response,
                method: 'post',
                uri: '/api/v1/knowledge/retrieve',
                payload: $payload,
                requestId: $id,
                startedAt: (float) $startedAt[$key],
            );
        }

        return $results;
    }

    public function answer(array $payload, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('post', '/api/v1/knowledge/answer', $payload, $requestId, retry: false);
    }

    public function runAgent(array $payload, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('post', '/api/v1/knowledge/agents/run', $payload, $requestId, retry: false);
    }

    public function agentExecution(string $executionId, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('get', '/api/v1/knowledge/agents/executions/'.rawurlencode($executionId), [], $requestId, retry: false);
    }

    public function replayAgentExecution(string $executionId, array $payload = [], ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('post', '/api/v1/knowledge/agents/executions/'.rawurlencode($executionId).'/replay', $payload, $requestId, retry: false);
    }

    public function agentReplay(string $replayId, ?string $requestId = null): KnowledgeServiceResult
    {
        return $this->send('get', '/api/v1/knowledge/agent-replays/'.rawurlencode($replayId), [], $requestId, retry: false);
    }

    public function health(?string $requestId = null): bool
    {
        try {
            $response = $this->request($requestId)->get('/up');

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $method, string $uri, array $payload, ?string $requestId, bool $retry = true): KnowledgeServiceResult
    {
        $id = $requestId ?: (string) Str::uuid();
        $attempts = $this->retryAttempts($retry);

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $startedAt = microtime(true);
            $request = $this->request($id);

            if ($retry) {
                $request = $request->retry(
                    times: (int) config('knowledge_service.retry_attempts', 2),
                    sleepMilliseconds: (int) config('knowledge_service.retry_sleep_ms', 150),
                    when: static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->serverError()),
                );
            }

            try {
                $response = $method === 'get'
                    ? $request->get($uri, $payload)
                    : $request->post($uri, $payload);
            } catch (ConnectionException $exception) {
                $this->logCall($method, $uri, $payload, $id, false, $startedAt);

                throw new KnowledgeServiceException('Knowledge service unavailable.', 503, [
                    'service' => ['Unable to connect to the knowledge service.'],
                ]);
            } catch (RequestException $exception) {
                $this->logCall($method, $uri, $payload, $id, false, $startedAt, $exception->response->status());
                $body = $exception->response->json();

                throw new KnowledgeServiceException(
                    message: is_array($body) && is_string($body['message'] ?? null)
                        ? $body['message']
                        : 'Knowledge service request failed.',
                    statusCode: $exception->response->status(),
                    errors: is_array($body) ? (array) ($body['errors'] ?? []) : [],
                );
            }

            if ($this->isTransientInfrastructureResponse($response) && $attempt < $attempts) {
                $this->logCall($method, $uri, $payload, $id, false, $startedAt, $response->status());
                $this->retrySleep();

                continue;
            }

            return $this->resultFromResponse(
                response: $response,
                method: $method,
                uri: $uri,
                payload: $payload,
                requestId: $id,
                startedAt: $startedAt,
            );
        }

        throw new KnowledgeServiceException('Knowledge service unavailable.', 503);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resultFromResponse(
        Response $response,
        string $method,
        string $uri,
        array $payload,
        string $requestId,
        float $startedAt
    ): KnowledgeServiceResult {
        if ($response->failed()) {
            $this->logCall($method, $uri, $payload, $requestId, false, $startedAt, $response->status());
            $body = $response->json();

            if (! is_array($body)) {
                throw new KnowledgeServiceException('Knowledge service unavailable.', 503);
            }

            throw new KnowledgeServiceException(
                message: is_array($body) && is_string($body['message'] ?? null)
                    ? $body['message']
                    : 'Knowledge service request failed.',
                statusCode: $response->status(),
                errors: is_array($body) ? (array) ($body['errors'] ?? []) : [],
            );
        }

        $body = $response->json();

        if (! is_array($body)) {
            $this->logCall($method, $uri, $payload, $requestId, false, $startedAt, $response->status());

            throw new KnowledgeServiceException('Knowledge service returned an invalid response.', 502);
        }

        $this->logCall($method, $uri, $payload, $requestId, true, $startedAt, $response->status(), $this->resultCount($body));

        return new KnowledgeServiceResult(
            data: (array) ($body['data'] ?? []),
            meta: (array) ($body['meta'] ?? []),
            requestId: $requestId,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function logCall(
        string $method,
        string $uri,
        array $payload,
        string $requestId,
        bool $success,
        float $startedAt,
        ?int $status = null,
        ?int $resultCount = null
    ): void {
        Log::info('Knowledge service call completed.', [
            'knowledge_operation' => $this->operationName($uri),
            'method' => strtoupper($method),
            'uri' => $uri,
            'reference' => $this->referenceFromUri($uri),
            'success' => $success,
            'status' => $status,
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'result_count' => $resultCount,
            'request_id' => $requestId,
            'filters' => array_intersect_key($payload, array_flip(['source_type', 'source_types', 'source_name', 'book', 'chapter', 'translation', 'language', 'tradition'])),
        ]);
    }

    private function operationName(string $uri): string
    {
        return match (true) {
            str_contains($uri, '/reference/') => 'reference',
            str_contains($uri, '/search') => 'search',
            str_contains($uri, '/retrieve') => 'retrieve',
            str_contains($uri, '/answer') => 'answer',
            str_contains($uri, '/related/') => 'related',
            str_contains($uri, '/agents/') => 'agent',
            default => 'unknown',
        };
    }

    private function referenceFromUri(string $uri): ?string
    {
        if (! str_contains($uri, '/reference/')) {
            return null;
        }

        return rawurldecode((string) Str::of($uri)->after('/reference/'));
    }

    private function encodeReferencePath(string $reference): string
    {
        return str_replace('%3A', ':', rawurlencode($reference));
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function resultCount(array $body): ?int
    {
        $data = (array) ($body['data'] ?? []);

        if (isset($data['results']) && is_array($data['results'])) {
            return count($data['results']);
        }

        if (isset($data['context']) && is_array($data['context'])) {
            return count($data['context']);
        }

        return isset($data['document']) ? 1 : null;
    }

    private function isTransientInfrastructureResponse(Response $response): bool
    {
        if ($response->status() !== 404) {
            return false;
        }

        if (str_contains($response->body(), 'File not found')) {
            return true;
        }

        $body = $response->json();

        if (! is_array($body)) {
            return true;
        }

        if (array_is_list($body)) {
            return in_array('File not found.', $body, true);
        }

        return ! is_string($body['message'] ?? null) && (array) ($body['errors'] ?? []) === [];
    }

    private function retryAttempts(bool $retry): int
    {
        if (! $retry) {
            return 1;
        }

        return max(2, (int) config('knowledge_service.retry_attempts', 2));
    }

    private function retrySleep(): void
    {
        $sleepMilliseconds = max(0, (int) config('knowledge_service.retry_sleep_ms', 150));

        if ($sleepMilliseconds > 0) {
            usleep($sleepMilliseconds * 1000);
        }
    }

    private function request(string $requestId): PendingRequest
    {
        $request = Http::baseUrl((string) config('knowledge_service.base_url'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('knowledge_service.connect_timeout', 2))
            ->timeout((int) config('knowledge_service.timeout', 10))
            ->withHeaders(['X-Request-ID' => $requestId]);

        $token = (string) config('knowledge_service.token', '');

        return $token === '' ? $request : $request->withToken($token);
    }

    private function poolRequest(Pool $pool, string|int $key, string $requestId): PendingRequest
    {
        $request = $pool->as((string) $key)
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('knowledge_service.connect_timeout', 2))
            ->timeout((int) config('knowledge_service.timeout', 10))
            ->withHeaders(['X-Request-ID' => $requestId]);

        $token = (string) config('knowledge_service.token', '');

        return $token === '' ? $request : $request->withToken($token);
    }

    private function url(string $uri): string
    {
        return rtrim((string) config('knowledge_service.base_url'), '/').'/'.ltrim($uri, '/');
    }
}
