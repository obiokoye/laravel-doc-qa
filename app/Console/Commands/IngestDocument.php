<?php

namespace App\Console\Commands;

use App\Rag\DocumentIngestor;
use Illuminate\Console\Command;

class IngestDocument extends Command
{
    protected $signature = 'docs:ingest {path : A .pdf, .txt or .md file} {--title= : Display title}';

    protected $description = 'Chunk, embed and index a document';

    public function handle(DocumentIngestor $ingestor): int
    {
        $path = $this->argument('path');

        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $document = $ingestor->ingest($path, basename($path), $this->option('title'));
        $this->info("Indexed “{$document->title}” into {$document->chunks_count} chunks.");

        return self::SUCCESS;
    }
}
