<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\History\Services\HistoryService;
use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Http\Controllers\Controller;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use App\Interfaces\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HistoryController extends Controller
{
    public function __construct(private readonly HistoryService $historyService) {}

    public function show(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'book' => ['required', 'string'],
            'chapter' => ['required', 'integer', 'min:1'],
            'verse' => ['nullable', 'integer', 'min:1'],
            'language' => ['sometimes', 'string'],
            'version' => ['sometimes', 'string'],
            'rag_supplement' => ['sometimes', 'boolean'],
            'interest' => ['sometimes', 'string', 'in:'.implode(',', KnowledgeInterest::values())],
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Invalid historical context request.', 400, $validator->errors());
        }

        try {
            return ApiResponse::success($this->historyService->getHistoricalContext(
                language: strtolower((string) $request->query('language', config('bible.default_language', 'en'))),
                version: strtolower((string) $request->query('version', config('bible.default_version', 'drb'))),
                book: (string) $request->query('book'),
                chapter: (int) $request->query('chapter'),
                verse: $request->query->has('verse') ? (int) $request->query('verse') : null,
                ragSupplement: $request->boolean('rag_supplement')
            ));
        } catch (KnowledgeServiceException $exception) {
            $status = $this->publicStatus($exception->statusCode);

            return ApiResponse::error(
                $status >= 500 ? 'Knowledge service unavailable.' : 'Knowledge service request failed.',
                $status
            );
        }
    }

    private function publicStatus(int $status): int
    {
        return $status === 400 || $status === 422 ? 400 : 503;
    }
}
