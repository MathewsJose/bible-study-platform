<?php

namespace App\Application\Study\Services;

use App\Application\Bible\DTOs\BibleChapterDTO;
use App\Application\Bible\Services\BibleService;
use App\Application\History\DTOs\HistoricalContextDTO;
use App\Application\History\Services\HistoryService;
use App\Application\Knowledge\Contracts\KnowledgeServiceClientInterface;
use App\Application\Knowledge\DTOs\KnowledgeServiceResult;
use App\Application\Knowledge\Enums\KnowledgeInterest;
use App\Application\Knowledge\Services\KnowledgeSourceSelectionPolicy;
use App\Application\Teachings\DTOs\ChurchTeachingDTO;
use App\Application\Teachings\Services\TeachingsService;
use App\Infrastructure\Knowledge\Http\KnowledgeServiceException;
use Illuminate\Support\Arr;

class StudyService
{
    public function __construct(
        private readonly BibleService $bibleService,
        private readonly HistoryService $historyService,
        private readonly TeachingsService $teachingsService,
        private readonly KnowledgeServiceClientInterface $knowledge,
        private readonly KnowledgeSourceSelectionPolicy $sourceSelection
    ) {}

    /**
     * @return array{bible: array, history: array, teachings: array}|null
     */
    public function getStudyPayload(
        string $language,
        string $version,
        string $book,
        int $chapter,
        ?int $verse = null,
        KnowledgeInterest $interest = KnowledgeInterest::Study
    ): ?array {
        if ($this->sourceSelection->shouldRequest($interest, KnowledgeInterest::Bible)) {
            $bible = $this->bibleService->getBibleChapter($language, $version, $book, $chapter);

            if ($bible === null) {
                return null;
            }
        } else {
            $bible = null;
        }

        $verseText = $verse === null || $bible === null ? null : $this->selectedVerseText($bible, $verse);
        $documents = $this->retrieveRequestedContext($language, $book, $chapter, $verse, $verseText, $interest);

        if ($documents === null) {
            return null;
        }

        $historyPayload = $this->sourceSelection->shouldRequest($interest, KnowledgeInterest::History)
            ? $this->historyService->buildPayload($documents['history'] ?? [])
            : null;
        $teachingsPayload = $this->sourceSelection->shouldRequest($interest, KnowledgeInterest::Teachings)
            ? $this->teachingsService->buildPayload($documents['teachings'] ?? [])
            : null;

        return [
            'bible' => $bible === null ? $this->notRequestedBible($book, $chapter, $version, $language) : $this->bibleToArray($bible),
            'history' => $this->sourceSelection->shouldRequest($interest, KnowledgeInterest::History)
                ? $this->historyToArray(new HistoricalContextDTO(
                    book: strtolower(trim($book)),
                    chapter: $chapter,
                    verse: $verse,
                    history: $historyPayload['history'],
                    items: $historyPayload['items'],
                ))
                : [
                    'book' => strtolower(trim($book)),
                    'chapter' => $chapter,
                    'verse' => $verse,
                    'history' => $this->historyService->notRequestedPayload(),
                    'items' => [],
                ],
            'teachings' => $this->sourceSelection->shouldRequest($interest, KnowledgeInterest::Teachings)
                ? $this->teachingsToArray(new ChurchTeachingDTO(
                    book: strtolower(trim($book)),
                    chapter: $chapter,
                    verse: $verse,
                    teachings: $teachingsPayload['teachings'],
                    items: $teachingsPayload['items'],
                ))
                : [
                    'book' => strtolower(trim($book)),
                    'chapter' => $chapter,
                    'verse' => $verse,
                    'teachings' => $this->teachingsService->notRequestedPayload(),
                    'items' => [],
                ],
            'meta' => [
                'interest' => $interest->value,
                'requested_interests' => array_map(
                    static fn (KnowledgeInterest $component): string => $component->value,
                    $this->sourceSelection->studyComponents($interest)
                ),
            ],
        ];
    }

    /**
     * @return array{history?: list<array<string, mixed>>, teachings?: list<array<string, mixed>>}|null
     */
    private function retrieveRequestedContext(
        string $language,
        string $book,
        int $chapter,
        ?int $verse,
        ?string $verseText,
        KnowledgeInterest $interest
    ): ?array {
        $payloads = [];

        if ($this->sourceSelection->shouldRequest($interest, KnowledgeInterest::History)) {
            $payloads['history'] = $this->historyService->retrievalPayload($language, $book, $chapter, $verse, $verseText);
        }

        if ($this->sourceSelection->shouldRequest($interest, KnowledgeInterest::Teachings)) {
            $payloads['teachings'] = $this->teachingsService->retrievalPayload($language, $book, $chapter, $verse, $verseText);
        }

        if ($payloads === []) {
            return [];
        }

        try {
            $results = count($payloads) === 1
                ? $this->retrieveSingle($payloads)
                : $this->knowledge->retrieveMany($payloads);
        } catch (KnowledgeServiceException $exception) {
            if ($exception->statusCode === 404) {
                return [];
            }

            throw $exception;
        }

        $documents = [];
        foreach ($results as $interestKey => $result) {
            $allowedSourceTypes = $this->sourceSelection->sourceTypesFor(
                $interestKey === 'history' ? KnowledgeInterest::History : KnowledgeInterest::Teachings
            );
            $documents[$interestKey] = array_values(array_filter(
                (array) Arr::get($result->data, 'context', []),
                static fn (mixed $document): bool => is_array($document)
                    && in_array((string) ($document['source_type'] ?? ''), $allowedSourceTypes, true)
            ));
        }

        return $documents;
    }

    private function selectedVerseText(BibleChapterDTO $bible, int $verse): ?string
    {
        foreach ($bible->verses as $item) {
            if ((int) ($item['verse'] ?? 0) === $verse) {
                $text = trim((string) ($item['text'] ?? ''));

                return $text === '' ? null : $text;
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $payloads
     * @return array<string, KnowledgeServiceResult>
     */
    private function retrieveSingle(array $payloads): array
    {
        $key = (string) array_key_first($payloads);

        return [$key => $this->knowledge->retrieve($payloads[$key])];
    }

    private function bibleToArray(BibleChapterDTO $bible): array
    {
        return [
            'book' => $bible->book,
            'chapter' => $bible->chapter,
            'version' => $bible->version,
            'language' => $bible->language,
            'verses' => $bible->verses,
            'sourceName' => $bible->sourceName,
            'sourceType' => $bible->sourceType,
            'reference' => $bible->reference,
            'metadata' => $bible->metadata,
        ];
    }

    private function historyToArray(HistoricalContextDTO $history): array
    {
        return [
            'book' => $history->book,
            'chapter' => $history->chapter,
            'verse' => $history->verse,
            'history' => $history->history,
            'items' => $history->items,
            'itemSources' => $history->itemSources,
        ];
    }

    private function teachingsToArray(ChurchTeachingDTO $teachings): array
    {
        return [
            'book' => $teachings->book,
            'chapter' => $teachings->chapter,
            'verse' => $teachings->verse,
            'teachings' => $teachings->teachings,
            'items' => $teachings->items,
        ];
    }

    private function notRequestedBible(string $book, int $chapter, string $version, string $language): array
    {
        return [
            'book' => strtolower(trim($book)),
            'chapter' => $chapter,
            'version' => $version,
            'language' => $language,
            'verses' => [],
            'sourceName' => null,
            'sourceType' => null,
            'reference' => null,
            'metadata' => [
                'availability' => [
                    'status' => 'not_requested',
                    'requested' => [],
                    'available' => [],
                    'unavailable' => [],
                    'not_requested' => $this->sourceSelection->sourceTypesFor(KnowledgeInterest::Bible),
                    'failed' => [],
                ],
            ],
        ];
    }
}
