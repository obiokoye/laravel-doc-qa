<?php

namespace App\Rag;

/**
 * A local, deterministic embedder for demo mode and tests (no API key, no network).
 *
 * It uses the "hashing trick": each word stem (and each pair of neighbouring stems)
 * is hashed into one of N dimensions, then the vector is normalised. Texts that share
 * words end up close together. It understands no synonyms, so real embeddings
 * (PrismEmbedder) retrieve far better, but the pipeline around it is identical.
 */
class HashEmbedder implements Embedder
{
    private const STOPWORDS = [
        'a', 'an', 'the', 'and', 'or', 'but', 'if', 'of', 'to', 'in', 'on', 'at', 'for', 'by', 'with', 'from',
        'is', 'are', 'was', 'were', 'be', 'been', 'it', 'its', 'this', 'that', 'these', 'those', 'as', 'into',
        'i', 'you', 'your', 'we', 'our', 'they', 'their', 'he', 'she', 'my', 'me', 'us', 'do', 'does', 'did',
        'can', 'could', 'should', 'would', 'will', 'shall', 'may', 'might', 'must', 'what', 'which', 'who',
        'how', 'when', 'where', 'why', 'there', 'here', 'than', 'then', 'so', 'not', 'no', 'any', 'all',
        'up', 'out', 'about', 'get', 'got', 'have', 'has', 'had', 'per', 'each', 'also', 'only', 'more',
    ];

    public function __construct(private readonly int $dimensions = 768) {}

    public function embed(array $texts, bool $query = false): array
    {
        return array_map(fn (string $text) => $this->vector($text), $texts);
    }

    public function name(): string
    {
        return "local-hash-{$this->dimensions}";
    }

    public function defaultMinScore(): float
    {
        return 0.12;
    }

    /** @return list<string> lower-case word stems without stopwords */
    public static function terms(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $m);

        $terms = [];
        foreach ($m[0] as $word) {
            if (in_array($word, self::STOPWORDS, true) || (mb_strlen($word) < 2 && ! is_numeric($word))) {
                continue;
            }
            $terms[] = self::stem($word);
        }

        return $terms;
    }

    /** A tiny suffix stripper: "deliveries" → "deliver", "refunded" → "refund". */
    public static function stem(string $word): string
    {
        if (mb_strlen($word) <= 3 || is_numeric($word)) {
            return $word;
        }

        foreach (['ations' => '', 'ation' => '', 'ies' => 'y', 'ing' => '', 'ed' => '', 'es' => '', 's' => ''] as $suffix => $replacement) {
            if (str_ends_with($word, $suffix) && mb_strlen($word) - strlen($suffix) >= 3) {
                $word = substr($word, 0, -strlen($suffix)).$replacement;
                // "cancelled" → "cancell" → "cancel", "shipped" → "ship"
                if ($replacement === '' && preg_match('/([bdglmnprt])\1$/', $word) === 1) {
                    $word = substr($word, 0, -1);
                }
                break;
            }
        }

        return rtrim($word, 'e') ?: $word;
    }

    /** @return list<float> */
    private function vector(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);
        $terms = self::terms($text);

        foreach ($terms as $i => $term) {
            $this->add($vector, $term, 1.0);
            if (isset($terms[$i + 1])) {
                $this->add($vector, $term.' '.$terms[$i + 1], 0.5);
            }
        }

        // Sub-linear term frequency: a word repeated 10 times shouldn't dominate.
        $vector = array_map(fn (float $v) => $v === 0.0 ? 0.0 : ($v > 0 ? 1 : -1) * log(1 + abs($v)), $vector);
        $norm = sqrt(array_sum(array_map(fn (float $v) => $v * $v, $vector)));

        return $norm > 0 ? array_map(fn (float $v) => $v / $norm, $vector) : $vector;
    }

    /** @param  list<float>  $vector */
    private function add(array &$vector, string $feature, float $weight): void
    {
        $hash = crc32($feature);
        // A second bit of the hash picks the sign, so collisions cancel out instead of piling up.
        $vector[$hash % $this->dimensions] += (($hash >> 16) & 1 ? 1 : -1) * $weight;
    }
}
