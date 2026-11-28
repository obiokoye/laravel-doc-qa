<?php

/*
 * Document Q&A settings. Provider keys live in config/prism.php
 * (GEMINI_API_KEY, GROQ_API_KEY, OPENAI_API_KEY, ANTHROPIC_API_KEY).
 */

$provider = env('LLM_PROVIDER', 'gemini');

$chat = [
    'gemini' => ['model' => 'gemini-2.5-flash', 'key' => 'GEMINI_API_KEY'],
    'groq' => ['model' => 'llama-3.3-70b-versatile', 'key' => 'GROQ_API_KEY'],
    'openai' => ['model' => 'gpt-4o-mini', 'key' => 'OPENAI_API_KEY'],
    'anthropic' => ['model' => 'claude-haiku-4-5', 'key' => 'ANTHROPIC_API_KEY'],
];
$provider = array_key_exists($provider, $chat) ? $provider : 'gemini';

// Groq and Anthropic have no embeddings API, so embeddings default to Gemini.
$embeddingProvider = env('EMBEDDING_PROVIDER', $provider === 'openai' ? 'openai' : 'gemini');

$embeddings = [
    'gemini' => ['model' => 'gemini-embedding-001', 'key' => 'GEMINI_API_KEY'],
    'openai' => ['model' => 'text-embedding-3-small', 'key' => 'OPENAI_API_KEY'],
];
$embeddingProvider = array_key_exists($embeddingProvider, $embeddings) ? $embeddingProvider : 'gemini';

$demo = filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOL);

return [
    'llm' => [
        'provider' => $provider,
        'model' => env('LLM_MODEL') ?: $chat[$provider]['model'],
    ],

    'embeddings' => [
        'provider' => $embeddingProvider,
        'model' => env('EMBEDDING_MODEL') ?: $embeddings[$embeddingProvider]['model'],
        // Must match the vector(N) column. Changing it needs `php artisan migrate:fresh --seed`.
        'dimensions' => 768,
    ],

    // Demo mode when asked for, or automatically when a needed key is missing.
    'demo' => $demo || blank(env($chat[$provider]['key'])),
    'demo_embeddings' => $demo || blank(env($embeddings[$embeddingProvider]['key'])),

    // auto = pgvector on PostgreSQL, cosine in PHP on SQLite
    'vector_store' => env('VECTOR_STORE', 'auto'),

    'retrieval' => [
        'top_k' => (int) env('DOCQA_TOP_K', 4),
        // Below this cosine similarity we say "not in your documents" without calling the LLM.
        // Empty = the embedder's own default (local demo embeddings score lower than real ones).
        'min_score' => env('DOCQA_MIN_SCORE') !== null && env('DOCQA_MIN_SCORE') !== '' ? (float) env('DOCQA_MIN_SCORE') : null,
    ],

    'chunking' => [
        'max_chars' => 900,
        'overlap_chars' => 150,
    ],

    'uploads' => [
        'max_kb' => 5120,
        'mimes' => ['pdf', 'txt', 'md'],
    ],
];
