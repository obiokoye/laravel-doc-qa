<?php

namespace App\Rag;

use Prism\Prism\Facades\Prism;

class PrismLlmClient implements LlmClient
{
    public function __construct(
        private readonly string $provider,
        private readonly string $model,
    ) {}

    public function complete(string $system, string $prompt): string
    {
        return Prism::text()
            ->using($this->provider, $this->model)
            ->withSystemPrompt($system)
            ->withPrompt($prompt)
            ->usingTemperature(0.1) // answers should stick to the sources, not be creative
            ->withMaxTokens(800)
            ->asText()
            ->text;
    }

    public function name(): string
    {
        return "{$this->provider}:{$this->model}";
    }
}
