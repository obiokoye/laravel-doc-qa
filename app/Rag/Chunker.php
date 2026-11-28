<?php

namespace App\Rag;

/**
 * Splits pages of text into overlapping chunks small enough to embed,
 * remembering the page number and the nearest markdown heading so answers can cite them.
 */
class Chunker
{
    public function __construct(
        private readonly int $maxChars = 900,
        private readonly int $overlapChars = 150,
    ) {}

    /**
     * @param  list<array{page: int|null, text: string}>  $pages
     * @return list<array{content: string, page: int|null, section: string|null}>
     */
    public function chunk(array $pages): array
    {
        $chunks = [];

        $section = null; // a section can run across pages

        foreach ($pages as $page) {
            $buffer = '';
            $bufferSection = $section;

            foreach ($this->paragraphs($page['text']) as $paragraph) {
                if (preg_match('/^#{1,6}\s+(.+)$/', $paragraph, $m) === 1) {
                    // A heading closes the current chunk so chunks don't straddle sections.
                    $this->flush($chunks, $buffer, $page['page'], $bufferSection);
                    $buffer = '';
                    $section = trim($m[1]);
                    $bufferSection = $section;

                    continue;
                }

                foreach ($this->pieces($paragraph) as $piece) {
                    if ($buffer !== '' && mb_strlen($buffer) + mb_strlen($piece) + 2 > $this->maxChars) {
                        $this->flush($chunks, $buffer, $page['page'], $bufferSection);
                        $buffer = $this->tail($buffer);
                    }

                    $buffer = $buffer === '' ? $piece : $buffer."\n\n".$piece;
                    $bufferSection ??= $section;
                }
            }

            $this->flush($chunks, $buffer, $page['page'], $bufferSection);
        }

        return $chunks;
    }

    /** @return list<string> */
    private function paragraphs(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Headings always stand alone, even without a blank line after them.
        $text = preg_replace('/^(#{1,6}\s+.+)$/m', "\n$1\n", $text);
        $parts = preg_split('/\n\s*\n/', $text) ?: [];

        return array_values(array_filter(array_map(
            fn (string $p) => trim(preg_replace('/[ \t]*\n[ \t]*/', ' ', $p)),
            $parts,
        ), fn (string $p) => $p !== ''));
    }

    /**
     * A paragraph longer than maxChars is split on sentence boundaries.
     *
     * @return list<string>
     */
    private function pieces(string $paragraph): array
    {
        if (mb_strlen($paragraph) <= $this->maxChars) {
            return [$paragraph];
        }

        $pieces = [];
        $current = '';

        foreach (preg_split('/(?<=[.!?])\s+/', $paragraph) ?: [] as $sentence) {
            if ($current !== '' && mb_strlen($current) + mb_strlen($sentence) + 1 > $this->maxChars) {
                $pieces[] = $current;
                $current = '';
            }
            // A single sentence longer than the limit is hard-wrapped.
            while (mb_strlen($sentence) > $this->maxChars) {
                $pieces[] = mb_substr($sentence, 0, $this->maxChars);
                $sentence = mb_substr($sentence, $this->maxChars);
            }
            $current = $current === '' ? $sentence : $current.' '.$sentence;
        }

        if ($current !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }

    /** The last ~overlapChars of a chunk, cut at a word boundary, carried into the next chunk. */
    private function tail(string $buffer): string
    {
        if ($this->overlapChars <= 0 || mb_strlen($buffer) <= $this->overlapChars) {
            return '';
        }

        $tail = mb_substr($buffer, -$this->overlapChars);
        $space = mb_strpos($tail, ' ');

        return $space === false ? $tail : '…'.ltrim(mb_substr($tail, $space));
    }

    /** @param  list<array{content: string, page: int|null, section: string|null}>  $chunks */
    private function flush(array &$chunks, string $buffer, ?int $page, ?string $section): void
    {
        $buffer = trim($buffer);

        if ($buffer !== '' && $buffer !== '…') {
            $chunks[] = ['content' => $buffer, 'page' => $page, 'section' => $section];
        }
    }
}
