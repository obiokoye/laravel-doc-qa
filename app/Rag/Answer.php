<?php

namespace App\Rag;

final class Answer
{
    /**
     * @param  list<RetrievedChunk>  $sources  everything retrieved, best first (numbered from 1)
     * @param  list<int>  $cited  source numbers the answer actually cites
     * @param  array<string, float>  $timings  milliseconds per step
     */
    public function __construct(
        public readonly string $question,
        public readonly string $text,
        public readonly bool $found,
        public readonly array $sources,
        public readonly array $cited,
        public readonly array $timings,
        public readonly string $model,
        public readonly int $searched,
    ) {}

    public function toArray(): array
    {
        return [
            'question' => $this->question,
            'answer' => $this->text,
            'found' => $this->found,
            'cited' => $this->cited,
            'sources' => array_map(fn (RetrievedChunk $s) => $s->toArray(), $this->sources),
            'timings_ms' => $this->timings,
            'model' => $this->model,
            'chunks_searched' => $this->searched,
        ];
    }
}
