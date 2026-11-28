<?php

namespace App\Rag;

use App\Models\Chunk;

interface VectorStore
{
    /** Save a chunk's vector. The chunk row already exists. */
    public function put(Chunk $chunk, array $vector): void;

    /**
     * Nearest chunks to the vector by cosine similarity, best first.
     *
     * @param  list<int>|null  $documentIds  limit the search to these documents
     * @return list<RetrievedChunk>
     */
    public function search(array $vector, string $model, int $limit, ?array $documentIds = null): array;

    /** Human-readable name for the UI, e.g. "pgvector (HNSW, cosine)". */
    public function label(): string;
}
