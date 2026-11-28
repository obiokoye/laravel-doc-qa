<?php

namespace Tests\Feature;

use App\Rag\PgVectorStore;
use App\Rag\VectorStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Runs only against PostgreSQL (the "pgvector" CI job). */
class PgVectorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Needs PostgreSQL with pgvector (DB_CONNECTION=pgsql).');
        }
    }

    public function test_pgvector_column_and_hnsw_index_exist(): void
    {
        $this->assertInstanceOf(PgVectorStore::class, app(VectorStore::class));
        $this->assertSame('vector', DB::selectOne("select udt_name from information_schema.columns where table_name = 'chunks' and column_name = 'embedding'")->udt_name);
        $this->assertNotNull(DB::selectOne("select indexname from pg_indexes where indexname = 'chunks_embedding_hnsw'"));
    }

    public function test_the_database_ranks_chunks_by_cosine_similarity(): void
    {
        $this->seed();

        $scores = collect($this->postJson('/ask', ['question' => 'How do I verify a webhook signature?'])->json('sources'))->pluck('score');

        $this->assertSame($scores->sortDesc()->values()->all(), $scores->all());
        $this->assertGreaterThan(0.2, $scores->first());
    }
}
