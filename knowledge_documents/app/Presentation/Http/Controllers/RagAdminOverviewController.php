<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Domain\Knowledge\Enums\EmbeddingStatus;
use App\Infrastructure\Knowledge\Persistence\KnowledgeDocumentRecord;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RagAdminOverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $documents = KnowledgeDocumentRecord::query()->count();
        $embeddingCounts = KnowledgeDocumentRecord::query()
            ->select('embedding_status', DB::raw('count(*) as aggregate'))
            ->groupBy('embedding_status')
            ->pluck('aggregate', 'embedding_status');

        return response()->json(['data' => [
            'documents' => ['total' => $documents],
            'embeddings' => [
                'ready' => (int) ($embeddingCounts[EmbeddingStatus::Ready->value] ?? 0),
                'pending' => (int) ($embeddingCounts[EmbeddingStatus::Pending->value] ?? 0),
                'failed' => (int) ($embeddingCounts[EmbeddingStatus::Failed->value] ?? 0),
                'models' => KnowledgeDocumentRecord::query()->whereNotNull('embedding_model')->distinct()->pluck('embedding_model')->values(),
                'dimensions' => KnowledgeDocumentRecord::query()->whereNotNull('embedding_dimensions')->distinct()->pluck('embedding_dimensions')->values(),
            ],
            'rag_runs' => [
                'available' => Schema::hasTable('rag_runs'),
                'total' => Schema::hasTable('rag_runs') ? DB::table('rag_runs')->count() : null,
            ],
        ]]);
    }
}
