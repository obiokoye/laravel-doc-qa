<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Rag\DocumentIngestor;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Indexes the three sample Kora Logistics documents in database/samples. */
    public function run(DocumentIngestor $ingestor): void
    {
        foreach (glob(database_path('samples/*.{md,pdf,txt}'), GLOB_BRACE) as $path) {
            if (Document::where('filename', basename($path))->exists()) {
                continue;
            }
            $document = $ingestor->ingest($path, basename($path));
            $this->command?->info("Indexed {$document->title}: {$document->chunks_count} chunks");
        }
    }
}
