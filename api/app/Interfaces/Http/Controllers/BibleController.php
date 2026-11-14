<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\Bible\Services\BibleService;
use App\Application\Bible\UseCases\GetVerseUseCase;
use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Http\Controllers\Controller;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use App\Interfaces\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BibleController extends Controller
{
    public function __construct(
        private readonly GetVerseUseCase $useCase,
        private readonly BibleService $bibleService
    ) {}

    public function chapter(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'book' => ['required', 'string'],
            'chapter' => ['required', 'integer', 'min:1'],
            'language' => ['sometimes', 'string'],
            'version' => ['sometimes', 'string'],
            'interest' => ['sometimes', 'string', 'in:'.implode(',', KnowledgeInterest::values())],
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Invalid bible chapter request.', 400, $validator->errors());
        }

        try {
            $chapter = $this->bibleService->getBibleChapter(
                language: strtolower((string) $request->query('language', config('bible.default_language', 'en'))),
                version: strtolower((string) $request->query('version', config('bible.default_version', 'drb'))),
                book: (string) $request->query('book'),
                chapter: (int) $request->query('chapter')
            );
        } catch (KnowledgeServiceException $exception) {
            $status = $this->publicStatus($exception->statusCode);

            return ApiResponse::error(
                $status >= 500 ? 'Knowledge service unavailable.' : 'Knowledge service request failed.',
                $status
            );
        }

        if ($chapter === null) {
            return ApiResponse::error('Bible chapter not found.', 404);
        }

        return ApiResponse::success($chapter);
    }

    public function show(Request $request, string $book, string $chapter, string $verse): JsonResponse
    {
        $verseDTO = $this->useCase->execute($book, (int) $chapter, (int) $verse);

        if (! $verseDTO) {
            return ApiResponse::error('Verse not found.', 404);
        }

        return ApiResponse::success($verseDTO);
    }

    private function publicStatus(int $status): int
    {
        return match (true) {
            $status === 404 => 404,
            $status === 400 || $status === 422 => 400,
            default => 503,
        };
    }
}
