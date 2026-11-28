<?php

namespace App\Rag;

use RuntimeException;
use Smalot\PdfParser\Parser;

/** Pulls plain text out of an uploaded file, page by page for PDFs. */
class TextExtractor
{
    /** @return list<array{page: int|null, text: string}> */
    public function extract(string $path, string $extension): array
    {
        $pages = match (strtolower($extension)) {
            'pdf' => $this->pdf($path),
            'txt', 'md', 'markdown' => [['page' => null, 'text' => $this->utf8((string) file_get_contents($path))]],
            default => throw new RuntimeException("Unsupported file type: .{$extension}"),
        };

        $pages = array_values(array_filter($pages, fn (array $p) => trim($p['text']) !== ''));

        if ($pages === []) {
            throw new RuntimeException('No text found in this file. Scanned PDFs need OCR first.');
        }

        return $pages;
    }

    /** @return list<array{page: int, text: string}> */
    private function pdf(string $path): array
    {
        $pages = [];

        foreach ((new Parser)->parseFile($path)->getPages() as $i => $page) {
            $text = preg_replace("/[ \t]+/", ' ', $this->utf8($page->getText()));
            // Re-join words hyphenated across a line break: "5-\nday" → "5-day".
            $text = preg_replace("/(\p{L}|\d)-\n(\p{Ll})/u", '$1-$2', $text);
            $pages[] = ['page' => $i + 1, 'text' => self::markHeadings($text)];
        }

        return $pages;
    }

    /**
     * PDFs have no markup, so guess headings: a short line with no closing punctuation,
     * after a finished sentence, followed by a capitalised line. They become "## " lines
     * so the chunker can cite "p. 2 · Damaged or lost parcels".
     */
    public static function markHeadings(string $text): string
    {
        $lines = explode("\n", str_replace("\r", '', $text));
        $out = [];

        foreach ($lines as $i => $line) {
            $line = trim($line);
            $previous = $i > 0 ? trim($lines[$i - 1]) : '';
            $next = trim($lines[$i + 1] ?? '');

            $isHeading = $line !== '' && mb_strlen($line) <= 60
                && preg_match('/^\p{Lu}/u', $line) === 1
                && preg_match('/[.,;:!?)\-]$/u', $line) === 0
                && ($previous === '' || preg_match('/[.!?:]$/u', $previous) === 1)
                && preg_match('/^\p{Lu}/u', $next) === 1;

            $out[] = $isHeading ? "\n## {$line}\n" : $line;
        }

        return implode("\n", $out);
    }

    private function utf8(string $text): string
    {
        $text = mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');

        return str_replace("\0", '', $text);
    }
}
