<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Application\Study\Services\StudyService;
use App\Http\Controllers\Controller;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use App\Interfaces\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudyController extends Controller
{
    public function __construct(private readonly StudyService $studyService) {}

    public function show(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'book' => ['required', 'string'],
            'chapter' => ['required', 'integer', 'min:1'],
            'verse' => ['nullable', 'integer', 'min:1'],
            'language' => ['sometimes', 'string'],
            'version' => ['sometimes', 'string'],
            'interest' => ['sometimes', 'string', 'in:'.implode(',', KnowledgeInterest::values())],
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Invalid study request.', 400, $validator->errors());
        }

        try {
            $payload = $this->studyService->getStudyPayload(
                language: strtolower((string) $request->query('language', config('bible.default_language', 'en'))),
                version: strtolower((string) $request->query('version', config('bible.default_version', 'drb'))),
                book: (string) $request->query('book'),
                chapter: (int) $request->query('chapter'),
                verse: $request->query->has('verse') ? (int) $request->query('verse') : null,
                interest: KnowledgeInterest::fromNullable(
                    $request->query->has('interest') ? (string) $request->query('interest') : null,
                    KnowledgeInterest::Study
                )
            );
        } catch (KnowledgeServiceException $exception) {
            $status = $this->publicStatus($exception->statusCode);

            return ApiResponse::error(
                $status >= 500 ? 'Knowledge service unavailable.' : 'Knowledge service request failed.',
                $status
            );
        }

        if ($payload === null) {
            return ApiResponse::error('Bible chapter not found.', 404);
        }

        return ApiResponse::success($payload);
    }

    private function publicStatus(int $status): int
    {
        return $status === 400 || $status === 422 ? 400 : 503;
    }

    public function showVerse(Request $request, string $book, string $chapter, string $verse): JsonResponse
    {
        $payload = $this->studyService->getStudyPayload(
            language: strtolower((string) $request->query('language', config('bible.default_language', 'en'))),
            version: strtolower((string) $request->query('version', config('bible.default_version', 'drb'))),
            book: $book,
            chapter: (int) $chapter,
            verse: (int) $verse,
            interest: KnowledgeInterest::Study
        );

        if ($payload === null) {
            return ApiResponse::error('Bible verse not found.', 404);
        }

        return ApiResponse::success($payload);
    }
}
