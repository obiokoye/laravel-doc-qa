<?php

namespace App\Providers;

use App\Rag\Chunker;
use App\Rag\Embedder;
use App\Rag\HashEmbedder;
use App\Rag\LlmClient;
use App\Rag\PgVectorStore;
use App\Rag\PhpVectorStore;
use App\Rag\PrismEmbedder;
use App\Rag\PrismLlmClient;
use App\Rag\QuestionAnswerer;
use App\Rag\ScriptedLlmClient;
use App\Rag\VectorStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Every RAG piece is an interface, so demo mode and tests just swap the bindings. */
    public function register(): void
    {
        $this->app->singleton(Embedder::class, fn () => config('docqa.demo_embeddings')
            ? new HashEmbedder(config('docqa.embeddings.dimensions'))
            : new PrismEmbedder(config('docqa.embeddings.provider'), config('docqa.embeddings.model'), config('docqa.embeddings.dimensions')));

        $this->app->singleton(LlmClient::class, fn () => config('docqa.demo')
            ? new ScriptedLlmClient
            : new PrismLlmClient(config('docqa.llm.provider'), config('docqa.llm.model')));

        $this->app->singleton(VectorStore::class, function () {
            $choice = config('docqa.vector_store');
            $pgsql = DB::connection()->getDriverName() === 'pgsql';

            return $choice === 'pgvector' || ($choice === 'auto' && $pgsql) ? new PgVectorStore : new PhpVectorStore;
        });

        $this->app->bind(Chunker::class, fn () => new Chunker(config('docqa.chunking.max_chars'), config('docqa.chunking.overlap_chars')));

        $this->app->bind(QuestionAnswerer::class, fn ($app) => new QuestionAnswerer(
            $app->make(Embedder::class),
            $app->make(VectorStore::class),
            $app->make(LlmClient::class),
            config('docqa.retrieval.top_k'),
            config('docqa.retrieval.min_score'),
        ));
    }

    public function boot(): void {}
}
