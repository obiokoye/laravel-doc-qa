<?php

namespace App\Rag;

use App\Models\Chunk;

/**
 * Zero-setup fallback for SQLite: vectors are stored as JSON and compared in PHP.
 * Fine for a few thousand chunks on your laptop; use pgvector for anything real.
 */
class PhpVectorStore implements VectorStore
{
    public function put(Chunk $chunk, array $vector): void
    {
        $chunk->forceFill(['embedding' => json_encode(array_map(fn ($v) => round($v, 6), $vector))])->save();
    }

    public function search(array $vector, string $model, int $limit, ?array $documentIds = null): array
    {
        return Chunk::query()
            ->with('document:id,title')
            ->where('embedding_model', $model)
            ->whereNotNull('embedding')
            ->when($documentIds !== null, fn ($q) => $q->whereIn('document_id', $documentIds))
            ->get()
            ->map(fn (Chunk $chunk) => new RetrievedChunk(
                $chunk->id, $chunk->document_id, $chunk->document->title, $chunk->content,
                $chunk->page, $chunk->section, Vectors::cosine($vector, json_decode($chunk->embedding, true)),
            ))
            ->sortByDesc(fn (RetrievedChunk $hit) => $hit->score)
            ->take($limit)
            ->values()
            ->all();
    }

    public function label(): string
    {
        return 'SQLite · cosine in PHP';
    }
}
