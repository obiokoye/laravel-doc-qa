<?php

namespace Tests\Feature;

use App\Models\Chunk;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IngestTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_indexes_the_sample_documents(): void
    {
        $this->seed();

        $this->assertSame(3, Document::count());
        $pdf = Document::where('type', 'pdf')->firstOrFail();
        $this->assertSame(3, $pdf->pages);
        $this->assertSame([1, 2, 3], $pdf->chunks->pluck('page')->unique()->values()->all());
        $this->assertSame(0, Chunk::whereNull('embedding')->count());
        $this->assertTrue(Chunk::where('section', 'Annual leave')->exists());
    }

    public function test_uploading_a_markdown_file_chunks_and_embeds_it(): void
    {
        $file = UploadedFile::fake()->createWithContent('team-faq.md', "# Team FAQ\n\n## Lunch\n\nLunch is provided on Fridays at 13:00 in the canteen.");

        $this->post('/documents', ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('status', 'Indexed “Team FAQ” into 1 chunks.');

        $chunk = Chunk::firstOrFail();
        $this->assertSame('Lunch', $chunk->section);
        $this->assertSame('local-hash-768', $chunk->embedding_model);
        $this->assertArrayNotHasKey('embedding', $chunk->toArray());
    }

    public function test_uploads_are_validated(): void
    {
        $this->post('/documents', ['file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('file');
        $this->post('/documents', [])->assertSessionHasErrors('file');

        $this->assertSame(0, Document::count());
    }

    public function test_an_empty_file_is_rejected_with_a_message(): void
    {
        $this->post('/documents', ['file' => UploadedFile::fake()->createWithContent('blank.txt', "   \n ")])
            ->assertSessionHasErrors(['file']);

        $this->assertSame(0, Document::count());
    }

    public function test_deleting_a_document_removes_its_chunks(): void
    {
        $this->seed();
        $document = Document::firstOrFail();

        $this->delete("/documents/{$document->id}")->assertRedirect();

        $this->assertSame(0, Chunk::where('document_id', $document->id)->count());
    }

    public function test_cli_ingest_command(): void
    {
        $this->artisan('docs:ingest', ['path' => database_path('samples/kora-api-guide.md'), '--title' => 'API Guide'])
            ->expectsOutputToContain('Indexed “API Guide”')
            ->assertSuccessful();
    }
}
