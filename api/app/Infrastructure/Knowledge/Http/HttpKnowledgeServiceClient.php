<?php

declare(strict_types=1);

namespace App\Infrastructure\Knowledge\Http;

use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Knowledge\DTOs\KnowledgeServiceResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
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
        return $this->send('get', '/api/v1/knowledge/reference/'.$this->encodeReferencePath($reference), $filters, $requestId, retry: false);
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

        if ($response->failed()) {
            $this->logCall($method, $uri, $payload, $id, false, $startedAt, $response->status());
            $body = $response->json();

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
            $this->logCall($method, $uri, $payload, $id, false, $startedAt, $response->status());

            throw new KnowledgeServiceException('Knowledge service returned an invalid response.', 502);
        }

        $this->logCall($method, $uri, $payload, $id, true, $startedAt, $response->status(), $this->resultCount($body));

        return new KnowledgeServiceResult(
            data: (array) ($body['data'] ?? []),
            meta: (array) ($body['meta'] ?? []),
            requestId: $id,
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
}
