<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rag_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('trace_id')->index();
            $table->string('question_hash', 64);
            $table->string('embedding_model')->nullable();
            $table->string('llm_model')->nullable();
            $table->string('retrieval_strategy')->nullable();
            $table->unsignedInteger('retrieved_count')->default(0);
            $table->unsignedInteger('selected_count')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('status', 24)->index();
            $table->string('error_type')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('rag_run_documents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('rag_run_id');
            $table->string('document_id');
            $table->string('source_type')->nullable();
            $table->unsignedInteger('rank');
            $table->float('similarity_score')->nullable();
            $table->boolean('selected')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('rag_run_id')->references('id')->on('rag_runs')->cascadeOnDelete();
            $table->index(['document_id', 'source_type']);
            $table->index(['rag_run_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rag_run_documents');
        Schema::dropIfExists('rag_runs');
    }
};
