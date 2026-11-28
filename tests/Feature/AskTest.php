<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Rag\LlmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** A fake LLM that records prompts and returns a fixed reply. */
    private function fakeLlm(string $reply): object
    {
        $fake = new class($reply) implements LlmClient
        {
            public array $prompts = [];

            public function __construct(private string $reply) {}

            public function complete(string $system, string $prompt): string
            {
                $this->prompts[] = $prompt;

                return $this->reply;
            }

            public function name(): string
            {
                return 'fake';
            }
        };
        $this->app->instance(LlmClient::class, $fake);

        return $fake;
    }

    public function test_it_answers_from_the_handbook_with_a_citation(): void
    {
        $response = $this->postJson('/ask', ['question' => 'How many days of annual leave do I get?'])->assertOk();

        $response->assertJson(['found' => true, 'model' => 'demo:scripted']);
        $this->assertStringContainsString('20 working days', $response->json('answer'));
        $cited = $response->json('cited.0');
        $this->assertSame('Kora Logistics Employee Handbook', $response->json('sources.'.($cited - 1).'.document'));
        $this->assertSame('Annual leave', $response->json('sources.'.($cited - 1).'.section'));
    }

    public function test_pdf_answers_cite_the_page(): void
    {
        $response = $this->postJson('/ask', ['question' => 'What happens if a parcel is damaged or lost?'])->assertOk();

        $source = $response->json('sources.'.($response->json('cited.0') - 1));
        $this->assertSame('Kora Refund Policy', $source['document']);
        $this->assertSame(2, $source['page']);
        $this->assertStringContainsString('48 hours', $response->json('answer'));
    }

    public function test_unrelated_questions_never_reach_the_llm(): void
    {
        $llm = $this->fakeLlm('This should not be used.');

        $this->postJson('/ask', ['question' => 'Who won the football world cup in 1994?'])
            ->assertOk()
            ->assertJson(['found' => false, 'cited' => [], 'timings_ms' => ['llm' => 0]]);

        $this->assertSame([], $llm->prompts);
    }

    public function test_model_saying_not_found_is_shown_as_not_found(): void
    {
        $this->fakeLlm('NOT_FOUND');

        $this->postJson('/ask', ['question' => 'How many days of annual leave do I get?'])
            ->assertOk()
            ->assertJson(['found' => false]);
    }

    public function test_invented_citations_are_stripped(): void
    {
        $this->fakeLlm('You get 20 days [1][12].');

        $this->postJson('/ask', ['question' => 'How many days of annual leave do I get?'])
            ->assertJson(['answer' => 'You get 20 days [1].', 'cited' => [1]]);
    }

    public function test_search_can_be_limited_to_chosen_documents(): void
    {
        $api = Document::where('title', 'Kora Delivery API Guide')->firstOrFail();
        $llm = $this->fakeLlm('Rate limit is 120 per minute [1].');

        $response = $this->postJson('/ask', ['question' => 'What is the API rate limit per minute?', 'document_ids' => [$api->id]])->assertOk();

        $this->assertSame(['Kora Delivery API Guide'], collect($response->json('sources'))->pluck('document')->unique()->values()->all());
        $this->assertStringNotContainsString('Handbook', $llm->prompts[0]);
    }

    public function test_questions_are_validated(): void
    {
        $this->postJson('/ask', ['question' => ''])->assertUnprocessable()->assertJsonValidationErrors('question');
        $this->postJson('/ask', ['question' => 'leave?', 'document_ids' => [999]])->assertJsonValidationErrors('document_ids.0');
    }

    public function test_home_page_shows_library_and_demo_notice(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Demo mode: scripted AI replies')
            ->assertSee('Kora Refund Policy')
            ->assertSee('3 pages');
    }

    public function test_cli_ask_command(): void
    {
        $this->artisan('docs:ask', ['question' => ['How', 'do', 'I', 'verify', 'a', 'webhook', 'signature?']])
            ->expectsOutputToContain('HMAC-SHA256')
            ->assertSuccessful();
    }
}
