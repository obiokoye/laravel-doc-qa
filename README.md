# 📚 Laravel Doc Q&A

> **Day 19 of [30 Days of AI Agents](https://github.com/obiokoye)**: upload PDFs and markdown files, then ask questions in plain English. A Laravel 11 app finds the relevant passages with pgvector and answers only from them, citing the document, page and section.

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)
![pgvector](https://img.shields.io/badge/PostgreSQL-pgvector-4169E1?logo=postgresql&logoColor=white)
![Tests](https://github.com/obiokoye/laravel-doc-qa/actions/workflows/tests.yml/badge.svg)
![License](https://img.shields.io/badge/license-MIT-green)

![Doc Q&A answering "What happens if a parcel is damaged?" from page 2 of a PDF, with the cited source and its similarity score](docs/screenshot.png)

The sample library is three documents from **Kora Logistics**, a fictional Lagos delivery company: an employee handbook (markdown), a delivery API guide (markdown) and a 3-page refund policy (PDF).

```text
$ php artisan docs:ask "How much leave can I carry over?"

According to the Kora Logistics Employee Handbook, you can carry over up to 5 unused days
into the next year; anything above that is lost on 31 March [1].

+---+----------------------------------+--------------+-------+-------+
| # | Document                         | Where        | Score | Cited |
+---+----------------------------------+--------------+-------+-------+
| 1 | Kora Logistics Employee Handbook | Annual leave | 0.213 | ✓     |
+---+----------------------------------+--------------+-------+-------+
embed 0.2ms · search 12.2ms over 20 chunks · llm 7.3ms
```

## What it shows

- **RAG end to end in Laravel**: extract text (PDF pages via `smalot/pdfparser`, markdown, plain text) → split into overlapping chunks → embed → store → embed the question → nearest-neighbour search → answer from the top chunks.
- **pgvector in PostgreSQL**: a `vector(768)` column, an **HNSW** index with `vector_cosine_ops`, and a query that orders by the `<=>` cosine distance operator. The database does the similarity search, not PHP.
- **Citations you can check**: every chunk keeps its page number and nearest heading (headings are even guessed in PDFs), the model must cite sources as `[1]`, and citations pointing at a source that wasn't retrieved are stripped before the answer reaches the UI.
- **"I don't know" as a feature**: if no chunk passes a similarity threshold, the app answers "not in your documents" **without calling the LLM**. If the model can't answer from the sources, it replies `NOT_FOUND` and the UI says so.
- **Prompt-injection hygiene**: document text is treated as untrusted data, wrapped in `<source>` tags that a document can't forge, and the system prompt tells the model never to follow instructions inside them.
- **Swappable parts**: `Embedder`, `VectorStore` and `LlmClient` are interfaces bound in `AppServiceProvider`. Prism PHP talks to Gemini, Groq, OpenAI or Anthropic; vectors live in pgvector or, with zero setup, SQLite.
- **Tests without API keys**: 34 PHPUnit tests (scripted LLM, local embeddings, Prism's fake for the real clients). CI runs them on SQLite (PHP 8.2 and 8.3) and against a real **pgvector** PostgreSQL service.

## Quick start

Needs PHP 8.2+ (with `pdo_sqlite`, `mbstring` and `fileinfo`) and Composer. SQLite is the default, so there is nothing else to install.

```bash
git clone https://github.com/obiokoye/laravel-doc-qa.git
cd laravel-doc-qa
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # indexes the three sample documents
php artisan serve
```

Open http://localhost:8000 and click a suggested question, or upload your own PDF.

For a live model, paste a free Gemini key from https://aistudio.google.com/apikey into `GEMINI_API_KEY=` in `.env`, then re-index so the documents get real embeddings: `php artisan migrate:fresh --seed`.

### Windows

Use [Laravel Herd](https://herd.laravel.com/windows) (includes PHP and Composer) or your existing WAMP PHP 8.2+. In Command Prompt:

```bat
git clone https://github.com/obiokoye/laravel-doc-qa.git
cd laravel-doc-qa
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate --seed
php artisan serve
```

If you see `could not find driver`, enable `extension=pdo_sqlite` (and `extension=fileinfo`) in your `php.ini`, then run the migrate step again.

### Use pgvector (PostgreSQL)

The easiest way is Docker:

```bash
docker run -d --name docqa-db -p 5432:5432 -e POSTGRES_PASSWORD=secret -e POSTGRES_DB=docqa pgvector/pgvector:pg16
```

Then in `.env` replace `DB_CONNECTION=sqlite` with:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=docqa
DB_USERNAME=postgres
DB_PASSWORD=secret
```

and run `php artisan migrate:fresh --seed`. The migration enables the `vector` extension and creates the HNSW index. The header pill changes from `SQLite · cosine in PHP` to `pgvector · HNSW cosine`.

## Command line

```bash
php artisan docs:ingest path/to/contract.pdf --title="Supplier contract"
php artisan docs:ask "What is the notice period?"
```

## Demo mode

With `DEMO_MODE=true`, or automatically when the provider has no key, the app shows **"Demo mode: scripted AI replies"** and uses:

- `HashEmbedder`: local embeddings using the hashing trick (word stems hashed into 768 dimensions). It matches shared words, not meaning, so "work from home" won't find "remote work". Real embeddings will.
- `ScriptedLlmClient`: reads the same prompt a real model gets and quotes the best-matching sentences with `[n]` citations, or answers `NOT_FOUND`.

Chunking, pgvector search, thresholds, citation checks and the UI are all real. These are the same fakes the tests use, and they work on any document you upload.

Each chunk is tagged with the embedding model that made its vector (`local-hash-768` or `gemini:gemini-embedding-001`), and search only compares vectors from the current model. After switching between demo and a real key, re-index with `php artisan migrate:fresh --seed`.

## Providers

| `LLM_PROVIDER` | Key variable        | Answer model              | Embeddings                      | Free tier |
|----------------|---------------------|---------------------------|---------------------------------|-----------|
| `gemini`       | `GEMINI_API_KEY`    | `gemini-2.5-flash`        | `gemini-embedding-001`          | ✅ |
| `groq`         | `GROQ_API_KEY`      | `llama-3.3-70b-versatile` | Gemini (needs `GEMINI_API_KEY`) | ✅ |
| `openai`       | `OPENAI_API_KEY`    | `gpt-4o-mini`             | `text-embedding-3-small`        | ❌ |
| `anthropic`    | `ANTHROPIC_API_KEY` | `claude-haiku-4-5`        | Gemini (needs `GEMINI_API_KEY`) | ❌ |

Groq and Anthropic have no embeddings API, so embeddings come from Gemini unless you set `EMBEDDING_PROVIDER=openai`. If the embeddings key is missing, the local demo embedder is used. Override models with `LLM_MODEL` and `EMBEDDING_MODEL`. Both real embedders are asked for 768 dimensions to fit the `vector(768)` column.

| Variable          | Default | What it does |
|-------------------|---------|--------------|
| `VECTOR_STORE`    | `auto`  | `auto` = pgvector on PostgreSQL, PHP cosine on SQLite |
| `DOCQA_TOP_K`     | `4`     | Chunks retrieved per question |
| `DOCQA_MIN_SCORE` | empty   | Similarity threshold; empty = 0.45 for real embeddings, 0.12 for demo ones |

## Project structure

```text
app/Rag/
  TextExtractor.php       # PDF pages / markdown / text → plain text (+ PDF heading detection)
  Chunker.php             # overlapping ~900-char chunks with page + section
  Embedder.php            # interface: PrismEmbedder (Gemini/OpenAI), HashEmbedder (demo)
  VectorStore.php         # interface: PgVectorStore (<=> + HNSW), PhpVectorStore (SQLite)
  DocumentIngestor.php    # extract → chunk → embed → store, in a transaction
  QuestionAnswerer.php    # embed → search → threshold → prompt → LLM → check citations
  LlmClient.php           # interface: PrismLlmClient, ScriptedLlmClient (demo)
app/Http/Controllers/     # DocumentController (library, upload, delete), AskController (JSON)
app/Http/Requests/        # StoreDocumentRequest, AskRequest
app/Console/Commands/     # docs:ingest, docs:ask
app/Providers/AppServiceProvider.php   # demo vs real bindings
config/docqa.php          # providers, thresholds, chunk size
database/migrations/      # documents + chunks (vector(768) + HNSW on PostgreSQL)
database/samples/         # the Kora Logistics sample documents
resources/views/app.blade.php          # the whole UI (Blade + vanilla JS)
tests/                    # PHPUnit, no network or API key
```

## How to extend

- **Another file type**: add a branch to `TextExtractor::extract()` (e.g. `.docx` with `phpoffice/phpword`) and its extension to `docqa.uploads.mimes`.
- **Another vector database**: implement `VectorStore` (`put`, `search`, `label`) for Qdrant or Pinecone and bind it in `AppServiceProvider`.
- **Big uploads**: move `DocumentIngestor::ingest()` into a queued job so embedding runs in the background.
- **Hybrid search**: combine the vector score with PostgreSQL full-text search (`ts_rank`) so exact codes like `KR-7Q2M9` are never missed.

## Run tests

```bash
php artisan test
```

To include the two pgvector tests, point the `DB_*` variables at a PostgreSQL database where the `vector` extension is available and run the same command.

New to RAG? **[LEARN.md](LEARN.md)** explains how it works, step by step, in Laravel terms.

---

MIT © Nicholas Okoye
