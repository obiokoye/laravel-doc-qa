<?php

namespace App\Rag;

/** Turns text into vectors. Similar meaning → nearby vectors. */
interface Embedder
{
    /**
     * @param  list<string>  $texts
     * @param  bool  $query  true for a search question, false for document chunks
     * @return list<list<float>> one unit-length vector per text
     */
    public function embed(array $texts, bool $query = false): array;

    /** Stored on every chunk, so vectors from different models are never compared. */
    public function name(): string;

    /** Cosine similarity below which a chunk counts as "not relevant". */
    public function defaultMinScore(): float;
}
