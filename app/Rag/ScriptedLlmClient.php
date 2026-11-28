<?php

namespace App\Rag;

/**
 * A fake LLM for demo mode and tests. It reads the same prompt a real model gets,
 * picks the source sentences that best match the question and quotes them with
 * [n] citations. If nothing matches it answers NOT_FOUND, like the system prompt asks.
 * No network, no API key, and it works on any document you upload.
 */
class ScriptedLlmClient implements LlmClient
{
    public function complete(string $system, string $prompt): string
    {
        preg_match('/<question>(.*?)<\/question>/s', $prompt, $q);
        $question = HashEmbedder::terms($q[1] ?? '');
        preg_match_all('/<source id="(\d+)" document="([^"]*)" location="([^"]*)">(.*?)<\/source>/s', $prompt, $sources, PREG_SET_ORDER);

        $candidates = [];
        foreach ($sources as [, $id, $document, $location, $content]) {
            // Like a reader, it uses the section heading as context for every sentence under it.
            $heading = HashEmbedder::terms(html_entity_decode($location));
            foreach (preg_split('/(?<=[.!?])\s+|\n+/', trim($content)) ?: [] as $position => $sentence) {
                $sentence = trim($sentence, " \t…");
                $own = array_unique(HashEmbedder::terms($sentence));
                $overlap = count(array_intersect(array_unique([...$own, ...$heading]), $question));
                if (array_intersect($own, $question) !== [] && mb_strlen($sentence) > 25) {
                    // Prefer more matching words, then higher-ranked sources, then earlier sentences.
                    $candidates[] = ['id' => (int) $id, 'document' => html_entity_decode($document), 'text' => $sentence,
                        'rank' => $overlap * 10 - (int) $id - $position * 0.1, 'overlap' => $overlap];
                }
            }
        }

        usort($candidates, fn ($a, $b) => $b['rank'] <=> $a['rank']);
        $best = $candidates[0] ?? null;

        if ($best === null || $best['overlap'] < min(2, count(array_unique($question)))) {
            return 'NOT_FOUND';
        }

        $picked = array_slice(array_filter($candidates, fn ($c) => $c['overlap'] >= max(1, $best['overlap'] - 1)), 0, 2);
        $lines = [];
        foreach (array_values($picked) as $i => $c) {
            $text = rtrim($c['text'], '.');
            $lines[] = $i === 0 ? "According to the {$c['document']}, ".lcfirst($text)." [{$c['id']}]." : "{$text} [{$c['id']}].";
        }

        return implode(' ', $lines);
    }

    public function name(): string
    {
        return 'demo:scripted';
    }
}
