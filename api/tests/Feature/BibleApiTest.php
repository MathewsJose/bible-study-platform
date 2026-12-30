<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Bible\Services\ScriptureReferenceBuilder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BibleApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('knowledge_service.base_url', 'http://knowledge.test');
        config()->set('bible.default_version', 'drb');

        Http::preventStrayRequests();
    }

    public function test_bible_endpoint_returns_a_chapter_from_knowledge_documents(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
        ]);

        $this->getJson('/bible?book=John&chapter=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.book', 'john')
            ->assertJsonPath('data.chapter', 1)
            ->assertJsonPath('data.version', 'drb')
            ->assertJsonPath('data.language', 'en')
            ->assertJsonPath('data.verses.0.verse', 1)
            ->assertJsonPath('data.verses.0.text', 'In the beginning was the Word.')
            ->assertJsonPath('data.sourceName', 'Douay-Rheims Bible')
            ->assertJsonPath('data.sourceType', 'bible_chapter')
            ->assertJsonPath('data.metadata.translation', 'douay_rheims');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/reference/John%201')
            && $request['source_type'] === 'bible_chapter'
            && $request['translation'] === 'douay_rheims');
        Http::assertSentCount(1);
    }

    public function test_bible_interest_does_not_call_history_or_teachings_sources(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/bible?book=John&chapter=1&interest=bible')
            ->assertOk()
            ->assertJsonPath('data.verses.0.reference', 'John 1:1');

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/retrieve'));
    }

    public function test_bible_endpoint_parses_chapter_content_when_structured_verses_are_missing(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'data' => [
                    'document' => [
                        'reference' => 'John 1',
                        'source_type' => 'bible_chapter',
                        'source_name' => 'Douay-Rheims Bible',
                        'content' => '[1] In the beginning was the Word. [2] The same was in the beginning with God.',
                        'metadata' => ['translation' => 'douay_rheims'],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/bible?book=John&chapter=1')
            ->assertOk()
            ->assertJsonPath('data.verses.1.verse', 2)
            ->assertJsonPath('data.verses.1.text', 'The same was in the beginning with God.');
    }

    public function test_bible_endpoint_validates_required_query_parameters(): void
    {
        Http::fake();

        $this->getJson('/bible?book=john')
            ->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid bible chapter request.')
            ->assertJsonStructure(['errors' => ['chapter']]);

        Http::assertNothingSent();
    }

    public function test_bible_endpoint_returns_not_found_for_missing_chapter(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'message' => 'Reference not found.',
                'errors' => ['reference' => ['No match.']],
            ], 404),
        ]);

        $this->getJson('/bible?book=acts&chapter=99')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Bible chapter not found.');

        Http::assertSentCount(1);
    }

    public function test_history_endpoint_returns_context_from_knowledge_documents(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('John 1:1 Historical Commentary', 'Historical note.', 'commentary', 'Haydock Commentary'),
            ])),
        ]);

        $this->getJson('/history?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.book', 'john')
            ->assertJsonPath('data.chapter', 1)
            ->assertJsonPath('data.verse', 1)
            ->assertJsonPath('data.history.summary', 'Historical note.')
            ->assertJsonPath('data.items.0', 'Historical note.')
            ->assertJsonPath('data.history.references.0.source_name', 'Haydock Commentary');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://knowledge.test/api/v1/knowledge/retrieve'
            && $request['query'] === 'John 1:1 historical context commentary'
            && $request['filters']['source_types'] === ['commentary', 'church_father', 'article']
            && $request['filters']['book'] === 'John');
        Http::assertSentCount(1);
    }

    public function test_history_interest_does_not_call_unrelated_sources(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/history?book=John&chapter=1&verse=1&interest=history')
            ->assertOk()
            ->assertJsonPath('data.history.availability.requested.0', 'commentary');

        Http::assertSent(fn (Request $request): bool => $request['filters']['source_types'] === ['commentary', 'church_father', 'article']);
        Http::assertSentCount(1);
    }

    public function test_history_endpoint_returns_safe_empty_payload_when_content_is_missing(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/history?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.history.summary', null)
            ->assertJsonPath('data.history.details', null)
            ->assertJsonPath('data.history.references', [])
            ->assertJsonPath('data.items', []);
    }

    public function test_history_retrieves_context_when_verse_text_is_missing_from_knowledge_service(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response(['message' => 'Not found.'], 404),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('John 1:1 Historical Commentary', 'Historical note.', 'commentary', 'Haydock Commentary'),
            ])),
        ]);

        $this->getJson('/history?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.history.summary', 'Historical note.');

        Http::assertSentCount(2);
    }

    public function test_teachings_endpoint_respects_source_availability(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('CCC 458', 'The Word became flesh for our salvation.', 'catechism', 'Catechism of the Catholic Church'),
            ])),
        ]);

        $this->getJson('/teachings?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.teachings.tradition', 'Catholic')
            ->assertJsonPath('data.teachings.summary', 'The Word became flesh for our salvation.')
            ->assertJsonPath('data.teachings.references.0.reference', 'CCC 458')
            ->assertJsonPath('data.teachings.availability.requested.0', 'catechism')
            ->assertJsonPath('data.teachings.availability.available.0', 'catechism')
            ->assertJsonPath('data.teachings.availability.unavailable.0', 'church_father');

        Http::assertSent(fn (Request $request): bool => $request['query'] === 'John 1:1 Catholic teaching doctrine'
            && $request['filters']['source_types'] === ['catechism', 'church_father', 'papal_document', 'council_document']);
        Http::assertSentCount(1);
    }

    public function test_teachings_interest_does_not_call_unrelated_sources(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/teachings?book=John&chapter=1&verse=1&interest=teachings')
            ->assertOk()
            ->assertJsonPath('data.teachings.availability.requested.0', 'catechism');

        Http::assertSent(fn (Request $request): bool => $request['filters']['source_types'] === ['catechism', 'church_father', 'papal_document', 'council_document']);
        Http::assertSentCount(1);
    }

    public function test_teachings_endpoint_returns_empty_payload_when_sources_are_unavailable(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/teachings?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.teachings.summary', null)
            ->assertJsonPath('data.teachings.references', [])
            ->assertJsonPath('data.teachings.availability.available', [])
            ->assertJsonPath('data.teachings.availability.unavailable.0', 'catechism');
    }

    public function test_teachings_retrieves_context_when_verse_text_is_missing_from_knowledge_service(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response(['message' => 'Not found.'], 404),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('CCC 458', 'The Word became flesh.', 'catechism', 'Catechism of the Catholic Church'),
            ])),
        ]);

        $this->getJson('/teachings?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.teachings.summary', 'The Word became flesh.');

        Http::assertSentCount(2);
    }

    public function test_study_endpoint_returns_combined_reader_payload(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::sequence()
                ->push($this->retrievalResponse([
                    $this->document('John 1:1 Historical Commentary', 'Historical note.', 'commentary', 'Haydock Commentary'),
                ]))
                ->push($this->retrievalResponse([
                    $this->document('CCC 458', 'The Word became flesh for our salvation.', 'catechism', 'Catechism of the Catholic Church'),
                ])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.bible.book', 'john')
            ->assertJsonPath('data.bible.verses.0.verse', 1)
            ->assertJsonPath('data.bible.sourceName', 'Douay-Rheims Bible')
            ->assertJsonPath('data.history.history.references.0.source_type', 'commentary')
            ->assertJsonPath('data.teachings.teachings.references.0.reference', 'CCC 458')
            ->assertJsonPath('data.meta.interest', 'study');

        Http::assertSentCount(3);
    }

    public function test_history_endpoint_preserves_wikipedia_source_text_and_attribution(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'data' => [
                    'document' => [
                        'reference' => 'John 2:1',
                        'content' => 'And the third day, there was a marriage in Cana of Galilee: and the mother of Jesus was there.',
                    ],
                ],
            ]),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                array_merge(
                    $this->document('John 2:1-11 [geographical]', 'Cana is in Galilee. Source text from Wikipedia: “Several villages in Galilee are possible candidates.”', 'article', 'Wikipedia'),
                    [
                        'metadata' => [
                            'context_category' => 'geographical',
                            'context_summary' => 'Cana is in Galilee.',
                            'source_article_title' => 'Wedding at Cana',
                            'source_url' => 'https://en.wikipedia.org/wiki/Wedding_at_Cana',
                            'source_excerpt' => 'Several villages in Galilee are possible candidates.',
                            'license' => 'CC BY-SA 4.0',
                            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                        ],
                    ],
                ),
            ])),
        ]);

        $this->getJson('/history?book=John&chapter=2&verse=1')
            ->assertOk()
            ->assertJsonPath('data.history.references.0.source_name', 'Wikipedia')
            ->assertJsonPath('data.history.references.0.content', 'Cana is in Galilee. Source text from Wikipedia: “Several villages in Galilee are possible candidates.”')
            ->assertJsonPath('data.history.references.0.metadata.context_category', 'geographical')
            ->assertJsonPath('data.history.references.0.metadata.source_url', 'https://en.wikipedia.org/wiki/Wedding_at_Cana')
            ->assertJsonPath('data.items.0', 'Cana is in Galilee.');
    }

    public function test_reader_returns_the_bible_verse_when_luke_has_no_history_or_teaching_matches(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'data' => [
                    'document' => [
                        'reference' => 'Luke 1',
                        'source_type' => 'bible_chapter',
                        'source_name' => 'Douay-Rheims Bible',
                        'content' => '[1] Because many have gone about to compile a narration of the things that have been accomplished among us;',
                        'metadata' => [
                            'translation' => 'douay_rheims',
                            'verses' => [[
                                'verse' => 1,
                                'reference' => 'Luke 1:1',
                                'text' => 'Because many have gone about to compile a narration of the things that have been accomplished among us;',
                            ]],
                        ],
                    ],
                ],
            ]),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::sequence()
                ->push($this->retrievalResponse([]))
                ->push($this->retrievalResponse([])),
        ]);

        $this->getJson('/study?book=Luke&chapter=1&verse=1&version=drb')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.bible.verses.0.reference', 'Luke 1:1')
            ->assertJsonPath('data.bible.verses.0.text', 'Because many have gone about to compile a narration of the things that have been accomplished among us;')
            ->assertJsonPath('data.bible.sourceName', 'Douay-Rheims Bible')
            ->assertJsonPath('data.history.history.availability.status', 'unavailable')
            ->assertJsonPath('data.history.history.references', [])
            ->assertJsonPath('data.history.items', [])
            ->assertJsonPath('data.teachings.teachings.availability.status', 'unavailable')
            ->assertJsonPath('data.teachings.teachings.references', [])
            ->assertJsonPath('data.teachings.items', []);

        Http::assertSentCount(3);
    }

    public function test_study_interest_bible_requests_only_bible_context(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1&interest=bible')
            ->assertOk()
            ->assertJsonPath('data.bible.verses.0.reference', 'John 1:1')
            ->assertJsonPath('data.history.history.availability.status', 'not_requested')
            ->assertJsonPath('data.teachings.teachings.availability.status', 'not_requested')
            ->assertJsonPath('data.meta.requested_interests.0', 'bible');

        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/retrieve'));
    }

    public function test_study_interest_history_requests_only_historical_context(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('John 1:1 Historical Commentary', 'Historical note.', 'commentary', 'Haydock Commentary'),
            ])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1&interest=history')
            ->assertOk()
            ->assertJsonPath('data.bible.metadata.availability.status', 'not_requested')
            ->assertJsonPath('data.history.items.0', 'Historical note.')
            ->assertJsonPath('data.teachings.teachings.availability.status', 'not_requested');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/retrieve')
            && $request['filters']['source_types'] === ['commentary', 'church_father', 'article']);
    }

    public function test_study_interest_teachings_requests_only_teaching_context(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response($this->retrievalResponse([
                $this->document('CCC 458', 'The Word became flesh for our salvation.', 'catechism', 'Catechism of the Catholic Church'),
            ])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1&interest=teachings')
            ->assertOk()
            ->assertJsonPath('data.bible.metadata.availability.status', 'not_requested')
            ->assertJsonPath('data.history.history.availability.status', 'not_requested')
            ->assertJsonPath('data.teachings.items.0', 'The Word became flesh for our salvation.');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/retrieve')
            && $request['filters']['source_types'] === ['catechism', 'church_father', 'papal_document', 'council_document']);
    }

    public function test_missing_interest_preserves_full_study_behavior(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::sequence()
                ->push($this->retrievalResponse([]))
                ->push($this->retrievalResponse([])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.meta.interest', 'study')
            ->assertJsonPath('data.meta.requested_interests.0', 'bible')
            ->assertJsonPath('data.meta.requested_interests.1', 'history')
            ->assertJsonPath('data.meta.requested_interests.2', 'teachings');

        Http::assertSentCount(3);
    }

    public function test_study_endpoint_retries_transient_infrastructure_404_from_pooled_retrieval(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response($this->bibleChapterResponse()),
            'knowledge.test/api/v1/knowledge/retrieve' => Http::sequence()
                ->push($this->retrievalResponse([
                    $this->document('John 1:1 Historical Commentary', 'Historical note.', 'commentary', 'Haydock Commentary'),
                ]))
                ->push('File not found.', 404)
                ->push($this->retrievalResponse([
                    $this->document('CCC 458', 'The Word became flesh for our salvation.', 'catechism', 'Catechism of the Catholic Church'),
                ])),
        ]);

        $this->getJson('/study?book=John&chapter=1&verse=1')
            ->assertOk()
            ->assertJsonPath('data.history.items.0', 'Historical note.')
            ->assertJsonPath('data.teachings.items.0', 'The Word became flesh for our salvation.');

        Http::assertSentCount(4);
    }

    public function test_invalid_interest_is_rejected_before_knowledge_calls(): void
    {
        Http::fake();

        $this->getJson('/study?book=John&chapter=1&verse=1&interest=alchemy')
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['interest']]);

        Http::assertNothingSent();
    }

    public function test_study_endpoint_returns_not_found_for_missing_bible_chapter(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'message' => 'Reference not found.',
                'errors' => ['reference' => ['No match.']],
            ], 404),
        ]);

        $this->getJson('/study?book=acts&chapter=99&verse=1')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Bible chapter not found.');
    }

    public function test_invalid_chapter_and_verse_are_rejected_before_knowledge_calls(): void
    {
        Http::fake();

        $this->getJson('/bible?book=John&chapter=0')->assertStatus(400);
        $this->getJson('/teachings?book=John&chapter=1&verse=0')->assertStatus(400);
        $this->getJson('/history?book=John&chapter=1&verse=0')->assertStatus(400);
        $this->getJson('/study?book=John&chapter=1&verse=0')->assertStatus(400);

        Http::assertNothingSent();
    }

    public function test_knowledge_service_timeout_returns_controlled_error(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::failedConnection(),
        ]);

        $this->getJson('/bible?book=John&chapter=1')
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Knowledge service unavailable.');
    }

    public function test_knowledge_service_4xx_response_is_controlled(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response(['message' => 'Invalid filters.'], 422),
        ]);

        $this->getJson('/history?book=John&chapter=1&verse=1')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Knowledge service request failed.');
    }

    public function test_knowledge_service_5xx_response_is_controlled(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/retrieve' => Http::response(['message' => 'Internal raw detail.'], 500),
        ]);

        $this->getJson('/teachings?book=John&chapter=1&verse=1')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Knowledge service unavailable.');
    }

    public function test_malformed_knowledge_service_response_is_controlled(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response('not-json'),
        ]);

        $this->getJson('/bible?book=John&chapter=1')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Knowledge service unavailable.');
    }

    public function test_deuterocanonical_reference_is_constructed_for_tobit(): void
    {
        Http::fake([
            'knowledge.test/api/v1/knowledge/reference/*' => Http::response([
                'data' => [
                    'document' => [
                        'reference' => 'Tobit 1',
                        'source_type' => 'bible_chapter',
                        'source_name' => 'Douay-Rheims Bible',
                        'content' => '[1] Tobias of the tribe and city of Nephthali.',
                        'metadata' => [
                            'translation' => 'douay_rheims',
                            'verses' => [
                                ['verse' => 1, 'reference' => 'Tobit 1:1', 'text' => 'Tobias of the tribe and city of Nephthali.'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/bible?book=Tobit&chapter=1')
            ->assertOk()
            ->assertJsonPath('data.verses.0.reference', 'Tobit 1:1');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/knowledge/reference/Tobit%201'));
    }

    public function test_scripture_references_are_constructed_deterministically(): void
    {
        $builder = new ScriptureReferenceBuilder;

        $expectedReferences = [
            'John 1:1' => ['book' => 'John', 'chapter' => 1, 'verse' => 1],
            'John 3:16' => ['book' => 'John', 'chapter' => 3, 'verse' => 16],
            'Tobit 1:1' => ['book' => 'Tobit', 'chapter' => 1, 'verse' => 1],
            'Judith 1:1' => ['book' => 'Judith', 'chapter' => 1, 'verse' => 1],
            'Wisdom 1:1' => ['book' => 'Wisdom', 'chapter' => 1, 'verse' => 1],
            'Sirach 1:1' => ['book' => 'Sirach', 'chapter' => 1, 'verse' => 1],
            'Baruch 1:1' => ['book' => 'Baruch', 'chapter' => 1, 'verse' => 1],
            '1 Maccabees 1:1' => ['book' => '1 Maccabees', 'chapter' => 1, 'verse' => 1],
            '2 Maccabees 1:1' => ['book' => '2 Maccabees', 'chapter' => 1, 'verse' => 1],
        ];

        foreach ($expectedReferences as $reference => $params) {
            $this->assertSame(
                $reference,
                $builder->verseReference($params['book'], $params['chapter'], $params['verse']),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function bibleChapterResponse(): array
    {
        return [
            'data' => [
                'document' => [
                    'reference' => 'John 1',
                    'source_type' => 'bible_chapter',
                    'source_name' => 'Douay-Rheims Bible',
                    'content' => '[1] In the beginning was the Word.',
                    'metadata' => [
                        'translation' => 'douay_rheims',
                        'source_url' => 'https://example.test/douay',
                        'license' => 'Public Domain',
                        'verses' => [
                            [
                                'verse' => 1,
                                'reference' => 'John 1:1',
                                'text' => 'In the beginning was the Word.',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $documents
     * @return array<string, mixed>
     */
    private function retrievalResponse(array $documents): array
    {
        return [
            'data' => [
                'context' => $documents,
                'diagnostics' => ['metrics' => ['context_documents' => count($documents)]],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $reference, string $content, string $sourceType, string $sourceName): array
    {
        return [
            'id' => md5($reference),
            'reference' => $reference,
            'title' => $reference,
            'source_type' => $sourceType,
            'source_name' => $sourceName,
            'tradition' => 'catholic',
            'content' => $content,
            'score' => 1.0,
        ];
    }
}
