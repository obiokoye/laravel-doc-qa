<?php

namespace App\Rag;

use App\Models\Chunk;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL + pgvector. The database does the nearest-neighbour search:
 * `<=>` is pgvector's cosine distance operator and an HNSW index makes it fast.
 */
class PgVectorStore implements VectorStore
{
    public function put(Chunk $chunk, array $vector): void
    {
        DB::update('update chunks set embedding = ?::vector where id = ?', [Vectors::toPgLiteral($vector), $chunk->id]);
    }

    public function search(array $vector, string $model, int $limit, ?array $documentIds = null): array
    {
        $literal = Vectors::toPgLiteral($vector);

        $rows = DB::table('chunks')
            ->join('documents', 'documents.id', '=', 'chunks.document_id')
            ->where('chunks.embedding_model', $model)
            ->whereNotNull('chunks.embedding')
            ->when($documentIds !== null, fn ($q) => $q->whereIn('chunks.document_id', $documentIds))
            ->select('chunks.id', 'chunks.document_id', 'documents.title', 'chunks.content', 'chunks.page', 'chunks.section')
            ->selectRaw('1 - (chunks.embedding <=> ?::vector) as score', [$literal])
            ->orderByRaw('chunks.embedding <=> ?::vector', [$literal])
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row) => new RetrievedChunk(
            (int) $row->id, (int) $row->document_id, $row->title, $row->content,
            $row->page !== null ? (int) $row->page : null, $row->section, (float) $row->score,
        ))->all();
    }

    public function label(): string
    {
        return 'pgvector · HNSW cosine';
    }
}
