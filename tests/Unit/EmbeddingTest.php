<?php

namespace Tests\Unit;

use App\Rag\HashEmbedder;
use App\Rag\Vectors;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EmbeddingTest extends TestCase
{
    public function test_hash_embeddings_are_deterministic_and_unit_length(): void
    {
        $embedder = new HashEmbedder(768);
        [$a, $b] = $embedder->embed(['Annual leave is 20 days', 'Annual leave is 20 days']);

        $this->assertCount(768, $a);
        $this->assertSame($a, $b);
        $this->assertEqualsWithDelta(1.0, sqrt(array_sum(array_map(fn ($v) => $v * $v, $a))), 1e-9);
    }

    public function test_related_text_is_closer_than_unrelated_text(): void
    {
        [$question, $leave, $webhooks] = (new HashEmbedder)->embed([
            'How many days of annual leave do I get?',
            'Full-time staff get 20 working days of paid annual leave per year.',
            'Each webhook is signed with HMAC-SHA256 in the Kora-Signature header.',
        ]);

        $this->assertGreaterThan(Vectors::cosine($question, $webhooks) + 0.1, Vectors::cosine($question, $leave));
    }

    public function test_stemming_matches_plurals_and_tenses(): void
    {
        $this->assertSame(HashEmbedder::stem('deliveries'), HashEmbedder::stem('delivery'));
        $this->assertSame(HashEmbedder::stem('refunded'), HashEmbedder::stem('refund'));
        $this->assertSame(['annual', 'leav'], HashEmbedder::terms('What is the annual leave?'));
    }

    public function test_cosine_rejects_mismatched_dimensions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Vectors::cosine([1.0, 0.0], [1.0]);
    }

    public function test_pg_literal_contains_only_numbers(): void
    {
        $this->assertSame('[0.5,-0.25,0,1]', Vectors::toPgLiteral([0.5, -0.25, 0.0, 1]));
    }
}
