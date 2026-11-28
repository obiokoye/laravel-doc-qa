<?php

namespace Tests\Unit;

use App\Rag\Chunker;
use App\Rag\TextExtractor;
use PHPUnit\Framework\TestCase;

class ChunkerTest extends TestCase
{
    public function test_it_keeps_the_nearest_heading_as_the_section(): void
    {
        $chunks = (new Chunker(900, 150))->chunk([['page' => null, 'text' => "# Handbook\n\nIntro text here.\n\n## Annual leave\n\nYou get 20 days.\n\n## Sick leave\n\nYou get 10 days."]]);

        $this->assertSame(['Handbook', 'Annual leave', 'Sick leave'], array_column($chunks, 'section'));
        $this->assertSame('You get 20 days.', $chunks[1]['content']);
    }

    public function test_long_text_is_split_under_the_limit_with_overlap(): void
    {
        $sentences = implode(' ', array_map(fn ($i) => "Sentence number {$i} talks about deliveries in Lagos.", range(1, 60)));
        $chunks = (new Chunker(300, 80))->chunk([['page' => 3, 'text' => $sentences]]);

        $this->assertGreaterThan(5, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(300 + 85, mb_strlen($chunk['content']));
            $this->assertSame(3, $chunk['page']);
        }
        // The second chunk starts with the tail of the first one.
        $this->assertStringStartsWith('…', $chunks[1]['content']);
    }

    public function test_pages_never_share_a_chunk(): void
    {
        $chunks = (new Chunker)->chunk([['page' => 1, 'text' => 'Page one text.'], ['page' => 2, 'text' => 'Page two text.']]);

        $this->assertSame([1, 2], array_column($chunks, 'page'));
    }

    public function test_pdf_style_headings_are_detected(): void
    {
        $text = TextExtractor::markHeadings("Intro sentence ends here.\nDamaged or lost parcels\nReport damage within 48 hours.\nThis line wraps and does\nNot count as a heading.");

        $this->assertStringContainsString('## Damaged or lost parcels', $text);
        $this->assertStringNotContainsString('## Not count', $text);
    }

    public function test_sections_carry_across_pages(): void
    {
        $chunks = (new Chunker)->chunk([['page' => 1, 'text' => "## Claims\n\nStart of claims."], ['page' => 2, 'text' => 'More about claims.']]);

        $this->assertSame(['Claims', 'Claims'], array_column($chunks, 'section'));
    }

    public function test_empty_text_gives_no_chunks(): void
    {
        $this->assertSame([], (new Chunker)->chunk([['page' => null, 'text' => "  \n\n "]]));
    }
}
