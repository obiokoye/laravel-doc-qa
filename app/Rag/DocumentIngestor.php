<?php

namespace App\Rag;

use App\Models\Document;
use Illuminate\Support\Facades\DB;

/**
 * The indexing half of RAG: extract text → chunk → embed → store vectors.
 */
class DocumentIngestor
{
    public function __construct(
        private readonly TextExtractor $extractor,
        private readonly Chunker $chunker,
        private readonly Embedder $embedder,
        private readonly VectorStore $store,
    ) {}

    public function ingest(string $path, string $filename, ?string $title = null): Document
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $pages = $this->extractor->extract($path, $extension);
        $chunks = $this->chunker->chunk($pages);
        // Embed before opening the transaction: it's the slow, network-bound step.
        $vectors = $this->embedder->embed(array_column($chunks, 'content'));

        return DB::transaction(function () use ($filename, $title, $extension, $pages, $chunks, $vectors) {
            $document = Document::create([
                'title' => $title ?: self::titleFrom($filename, $pages[0]['text']),
                'filename' => $filename,
                'type' => $extension === 'markdown' ? 'md' : $extension,
                'pages' => $pages[0]['page'] === null ? null : count($pages),
                'characters' => array_sum(array_map(fn ($p) => mb_strlen($p['text']), $pages)),
            ]);

            foreach ($chunks as $i => $chunk) {
                $row = $document->chunks()->create([
                    'chunk_index' => $i,
                    'content' => $chunk['content'],
                    'page' => $chunk['page'],
                    'section' => $chunk['section'] !== null ? mb_substr($chunk['section'], 0, 190) : null,
                    'embedding_model' => $this->embedder->name(),
                ]);
                $this->store->put($row, $vectors[$i]);
            }

            return $document->loadCount('chunks');
        });
    }

    /** A markdown "# Heading" on the first line, else "kora-refund-policy.pdf" → "Kora Refund Policy" */
    public static function titleFrom(string $filename, string $text = ''): string
    {
        if (preg_match('/\A\s*#\s+(.{3,120})$/m', $text, $m) === 1) {
            return trim($m[1]);
        }

        return ucwords(trim(preg_replace('/[-_\s]+/', ' ', pathinfo($filename, PATHINFO_FILENAME))));
    }
}
