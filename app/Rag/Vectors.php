<?php

namespace App\Rag;

use InvalidArgumentException;

/** Small vector helpers shared by the stores and embedders. */
final class Vectors
{
    /** @param  list<float>  $a  @param  list<float>  $b */
    public static function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            throw new InvalidArgumentException('Vectors must have the same number of dimensions.');
        }

        $dot = $na = $nb = 0.0;
        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $na += $value * $value;
            $nb += $b[$i] * $b[$i];
        }

        return $na > 0 && $nb > 0 ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    /** @param  list<float>  $v  @return list<float> */
    public static function normalize(array $v): array
    {
        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

        return $norm > 0 ? array_map(fn ($x) => (float) $x / $norm, $v) : array_map('floatval', $v);
    }

    /**
     * pgvector's text format: "[0.1,0.2,...]". Values are cast to float so nothing
     * but numbers can ever reach the SQL string.
     *
     * @param  list<float>  $v
     */
    public static function toPgLiteral(array $v): string
    {
        return '['.implode(',', array_map(fn ($x) => rtrim(rtrim(sprintf('%.8F', (float) $x), '0'), '.') ?: '0', $v)).']';
    }
}
