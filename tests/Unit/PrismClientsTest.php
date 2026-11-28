<?php

namespace Tests\Unit;

use App\Rag\PrismEmbedder;
use App\Rag\PrismLlmClient;
use App\Rag\QuestionAnswerer;
use Prism\Prism\Embeddings\Request as EmbeddingsRequest;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Text\Request as TextRequest;
use Prism\Prism\ValueObjects\Embedding;
use Tests\TestCase;

/** The real-provider classes, tested with Prism's own fake (no network). */
class PrismClientsTest extends TestCase
{
    public function test_llm_client_sends_the_grounding_prompt_to_the_configured_model(): void
    {
        $fake = Prism::fake([TextResponseFake::make()->withText('You get 20 days [1].')]);

        $reply = (new PrismLlmClient('gemini', 'gemini-2.5-flash'))->complete(QuestionAnswerer::SYSTEM_PROMPT, 'Sources: ...');

        $this->assertSame('You get 20 days [1].', $reply);
        $fake->assertRequest(function (array $requests) {
            /** @var TextRequest $request */
            $request = $requests[0];
            $this->assertSame('gemini-2.5-flash', $request->model());
            $this->assertSame(0.1, $request->temperature());
            $this->assertStringContainsString('NOT_FOUND', $request->systemPrompts()[0]->content);
        });
    }

    public function test_embedder_asks_gemini_for_768_dimensions_and_normalises(): void
    {
        $fake = Prism::fake([EmbeddingsResponseFake::make()->withEmbeddings([Embedding::fromArray([3.0, 4.0])])]);

        $vectors = (new PrismEmbedder('gemini', 'gemini-embedding-001'))->embed(['How much leave?'], query: true);

        $this->assertEqualsWithDelta([0.6, 0.8], $vectors[0], 1e-9);
        $fake->assertRequest(function (array $requests) {
            /** @var EmbeddingsRequest $request */
            $request = $requests[0];
            $this->assertSame(['outputDimensionality' => 768, 'taskType' => 'RETRIEVAL_QUERY'], $request->providerOptions());
        });
    }
}
