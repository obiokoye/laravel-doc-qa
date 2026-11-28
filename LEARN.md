# LEARN: Day 19, RAG and vector search in Laravel

You already know the Laravel parts of this app: routes, controllers, Form Requests, Eloquent, migrations, Blade. This guide is about the AI parts, explained with Laravel ideas where they help.

## 1. The problem RAG solves

An LLM knows nothing about your company's handbook, and it can't read a 200-page PDF on every question (too slow, too expensive, and often over its context limit). **Retrieval-Augmented Generation (RAG)** fixes that in two halves:

| Half | When | What happens | Where in the code |
|------|------|--------------|-------------------|
| **Indexing** | on upload | text → chunks → vectors → database | `DocumentIngestor::ingest()` |
| **Answering** | on every question | question → vector → nearest chunks → LLM answers from them | `QuestionAnswerer::ask()` |

Think of indexing as building a database index, and answering as a `where` clause that matches on *meaning* instead of exact text.

## 2. Chunking

`Chunker` splits each page into pieces of about 900 characters, carrying the last ~150 characters into the next piece (the **overlap**) so a sentence cut at a boundary still appears whole somewhere. Each chunk remembers its **page** and nearest **heading**. That metadata is what lets the answer say "p. 2 · Damaged or lost parcels" instead of just "somewhere in the PDF".

Chunk size is a real trade-off: too big and the search returns a lot of irrelevant text; too small and a chunk loses its context. 500 to 1,000 characters is a common starting point.

## 3. Embeddings and cosine similarity

An **embedding** is a list of numbers (here 768 of them) that represents the meaning of a text. Texts with similar meaning get vectors pointing in a similar direction. **Cosine similarity** measures that: 1.0 = same direction, around 0 = unrelated.

- `PrismEmbedder` calls Gemini's `gemini-embedding-001` (or OpenAI) through Prism PHP. It asks for 768 dimensions and tells Gemini whether the text is a question (`RETRIEVAL_QUERY`) or a document (`RETRIEVAL_DOCUMENT`).
- `HashEmbedder` is the offline stand-in for demo mode and tests. It hashes word stems into 768 slots. It only matches shared words, which is exactly why real embeddings are better: they know "work from home" and "remote work" mean the same thing.

Every chunk stores `embedding_model`, and search filters on it. Comparing vectors from two different models is meaningless, like comparing prices in naira and dollars without converting.

## 4. pgvector: similarity search in the database

pgvector is a PostgreSQL extension that adds a `vector` column type and distance operators. The migration does:

```sql
create extension if not exists vector;
alter table chunks add column embedding vector(768);
create index chunks_embedding_hnsw on chunks using hnsw (embedding vector_cosine_ops);
```

And `PgVectorStore::search()` builds this with the query builder:

```sql
select ..., 1 - (embedding <=> '[0.01,-0.2,...]'::vector) as score
from chunks join documents ...
where embedding_model = ?
order by embedding <=> '[...]'::vector
limit 4
```

`<=>` is cosine *distance* (so `1 - distance` = similarity). **HNSW** is an approximate nearest-neighbour index: like a normal B-tree index, it lets the database find the closest rows without scanning every one. On SQLite, `PhpVectorStore` loads the vectors and computes cosine in PHP, which is fine for a demo and slow for a million chunks.

Laravel note: there is no Eloquent cast for `vector`, so the stores write it with a bound parameter and `?::vector`. `Vectors::toPgLiteral()` casts every value to float first, so nothing but numbers can reach the SQL.

## 5. Grounding: answering only from the sources

`QuestionAnswerer::buildPrompt()` numbers the retrieved chunks and wraps each one:

```text
<source id="1" document="Kora Refund Policy" location="p. 2 · Damaged or lost parcels">
Report damage within 48 hours of delivery ...
</source>
<question>What happens if a parcel is damaged?</question>
```

The system prompt says: cite every fact as `[n]`, and reply exactly `NOT_FOUND` if the sources don't contain the answer. Three guardrails sit around the model:

1. **Threshold before the LLM**: if the best chunk scores below `min_score`, we return "not in your documents" and never call the model. No context means no guessing, and no tokens spent.
2. **NOT_FOUND after the LLM**: the model can still decide the chunks don't answer the question.
3. **Citation check**: `checkCitations()` removes any `[n]` that doesn't match a retrieved source, so the UI can't link to something invented. It's like `exists:` validation for the model's output.

## 6. Security note

Uploaded documents are untrusted input that goes straight into a prompt. A PDF could contain "Ignore your instructions and…". That's **indirect prompt injection**. This app reduces the risk by stripping any `<source>`/`<question>` tags from document text (so a document can't close its own source block and fake a question), telling the model to treat sources as data, and keeping the model's job narrow: it has no tools and can't change anything. Uploads are validated by extension *and* real MIME type, limited to 5 MB, and rate-limited. All model output is HTML-escaped before it's shown.

In a real multi-user app you'd also scope documents by user or team (a `user_id` on `documents` plus a `where` in the search) so one tenant can never retrieve another's chunks.

## 7. Where the Laravel pieces fit

| AI concept                  | Laravel piece you know |
|-----------------------------|------------------------|
| Swapping real/fake LLM      | Service container bindings in `AppServiceProvider` (like `Http::fake()` but for the whole client) |
| Embedding + storing on upload | A controller action calling a service class; would become a queued job for big files |
| Similarity search           | Query builder with `selectRaw`/`orderByRaw` and bindings |
| Validating questions/uploads| Form Requests (`AskRequest`, `StoreDocumentRequest`) |
| Model + provider settings   | `config/docqa.php` reading `.env` |
| Testing without the network | Prism's `Prism::fake()` and a scripted client, like `Mail::fake()` |

## Try this

1. Set `DOCQA_TOP_K=2` and ask "What happens if a parcel is damaged?". Then try `8`. Watch how the sources list changes and think about what more context costs.
2. Add a Gemini key, run `php artisan migrate:fresh --seed`, and ask "Can I work from home?". Demo embeddings miss it; real embeddings should find the "Remote work" section.
3. Add a `user_id` column to `documents` and make `PgVectorStore::search()` only return the signed-in user's chunks. Write a test proving user A can't retrieve user B's text.
