<?php

namespace App\Rag;

use Prism\Prism\Facades\Prism;

/** Real embeddings (Gemini gemini-embedding-001 or OpenAI text-embedding-3-small) via Prism PHP. */
class PrismEmbedder implements Embedder
{
    public function __construct(
        private readonly string $provider,
        private readonly string $model,
        private readonly int $dimensions = 768,
    ) {}

    public function embed(array $texts, bool $query = false): array
    {
        if ($texts === []) {
            return [];
        }

        $vectors = [];
        // Batches keep each request small and inside provider limits.
        foreach (array_chunk($texts, 50) as $batch) {
            $request = Prism::embeddings()->using($this->provider, $this->model)->fromArray($batch);

            // Ask for 768 dimensions so vectors fit the vector(768) column.
            $request->withProviderOptions($this->provider === 'openai'
                ? ['dimensions' => $this->dimensions]
                // Gemini embeds questions and documents slightly differently for better retrieval.
                : ['outputDimensionality' => $this->dimensions, 'taskType' => $query ? 'RETRIEVAL_QUERY' : 'RETRIEVAL_DOCUMENT']);

            foreach ($request->asEmbeddings()->embeddings as $embedding) {
                $vectors[] = Vectors::normalize($embedding->embedding);
            }
        }

        return $vectors;
    }

    public function name(): string
    {
        return "{$this->provider}:{$this->model}";
    }

    public function defaultMinScore(): float
    {
        return 0.45;
    }
}
