<?php

namespace App\Rag;

/** One search hit: a chunk, where it came from, and how similar it is to the question. */
final class RetrievedChunk
{
    public function __construct(
        public readonly int $chunkId,
        public readonly int $documentId,
        public readonly string $documentTitle,
        public readonly string $content,
        public readonly ?int $page,
        public readonly ?string $section,
        public readonly float $score,
    ) {}

    /** "p. 2", "Annual leave" or "" */
    public function location(): string
    {
        return match (true) {
            $this->page !== null && $this->section !== null => "p. {$this->page} · {$this->section}",
            $this->page !== null => "p. {$this->page}",
            default => $this->section ?? '',
        };
    }

    public function toArray(): array
    {
        return [
            'chunk_id' => $this->chunkId,
            'document_id' => $this->documentId,
            'document' => $this->documentTitle,
            'location' => $this->location(),
            'page' => $this->page,
            'section' => $this->section,
            'score' => round($this->score, 3),
            'content' => $this->content,
        ];
    }
}
