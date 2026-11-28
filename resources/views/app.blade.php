<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Doc Q&amp;A · Laravel + pgvector</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,300..900&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #0E1834; --ink-2: #26314f; --muted: #6b7591; --line: #e3e0d8; --paper: #f6f4ef; --card: #ffffff;
            --gold: #D9B45A; --gold-soft: #fbf3df; --green: #2F8F75; --green-soft: #e3f4ee; --crimson: #C23B4E;
            --radius: 14px; --mono: "DejaVu Sans Mono", ui-monospace, Menlo, Consolas, monospace;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: Archivo, system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--paper); color: var(--ink); font-size: 15px; line-height: 1.5; }
        button, input, textarea { font: inherit; color: inherit; }
        .app { display: grid; grid-template-rows: auto auto 1fr; height: 100vh; }

        /* Top bar */
        .top { display: flex; align-items: center; gap: 16px; padding: 14px 24px; background: var(--ink); color: #E9EDF6; }
        .brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mark { width: 36px; height: 36px; border-radius: 10px; background: var(--gold); display: grid; place-items: center; flex: none; }
        .brand h1 { margin: 0; font-size: 19px; font-variation-settings: "wdth" 125; font-weight: 800; letter-spacing: .2px; }
        .brand p { margin: 0; font-size: 12.5px; color: #9AA6C4; }
        .pills { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .pill { font-family: var(--mono); font-size: 11.5px; padding: 5px 10px; border-radius: 999px; border: 1px solid #2c3a63; color: #cfd6e8; white-space: nowrap; }
        .pill b { color: var(--gold); font-weight: 600; }
        .demo { background: var(--gold-soft); color: #6d531a; border-bottom: 1px solid #ecd9a6; padding: 7px 24px; font-size: 13px; display: flex; gap: 8px; align-items: center; }

        /* Layout */
        .main { display: grid; grid-template-columns: 330px 1fr; min-height: 0; }
        .library { border-right: 1px solid var(--line); background: #fbfaf7; padding: 20px; overflow-y: auto; }
        .library h2, .thread-head h2 { margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: 1.2px; color: var(--muted); font-weight: 700; }
        .lib-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 14px; }
        .count { font-family: var(--mono); font-size: 12px; color: var(--muted); }

        .upload { border: 1.5px dashed #cfc9ba; border-radius: var(--radius); padding: 14px; background: var(--card); display: grid; gap: 10px; }
        .upload.drag { border-color: var(--green); background: var(--green-soft); }
        .file-label { display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 14px; }
        .file-label span { color: var(--muted); font-size: 12.5px; display: block; }
        .file-label strong { display: block; font-weight: 650; }
        .upload input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .upload input[type=text] { width: 100%; border: 1px solid var(--line); border-radius: 9px; padding: 8px 10px; background: var(--paper); font-size: 13.5px; }
        .btn { border: 0; border-radius: 10px; padding: 9px 14px; font-weight: 700; cursor: pointer; background: var(--ink); color: #fff; }
        .btn:disabled { opacity: .5; cursor: default; }
        .btn.gold { background: var(--gold); color: var(--ink); }
        .flash { margin-top: 10px; font-size: 13px; padding: 8px 10px; border-radius: 9px; background: var(--green-soft); color: #1d6652; }
        .flash.err { background: #fbe9ec; color: var(--crimson); }

        .docs { list-style: none; margin: 16px 0 0; padding: 0; display: grid; gap: 8px; }
        .doc { display: grid; grid-template-columns: auto auto 1fr auto; gap: 10px; align-items: center; background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 10px 10px 10px 12px; }
        .doc input { accent-color: var(--green); width: 16px; height: 16px; margin: 0; }
        .type { font-family: var(--mono); font-size: 10px; font-weight: 700; padding: 3px 5px; border-radius: 5px; background: #eef0f6; color: var(--ink-2); }
        .type.pdf { background: #fbe9ec; color: var(--crimson); }
        .doc-title { font-weight: 650; font-size: 14px; line-height: 1.25; }
        .doc-meta { font-size: 12px; color: var(--muted); }
        .del { border: 0; background: none; color: #a5acbf; cursor: pointer; font-size: 18px; padding: 2px 6px; border-radius: 6px; }
        .del:hover { background: #fbe9ec; color: var(--crimson); }
        .lib-foot { margin-top: 16px; font-size: 12px; color: var(--muted); font-family: var(--mono); line-height: 1.7; }

        /* Thread */
        .chat { display: grid; grid-template-rows: 1fr auto; min-height: 0; }
        .thread { overflow-y: auto; padding: 24px clamp(16px, 4vw, 48px); scroll-behavior: smooth; }
        .inner { max-width: 820px; margin: 0 auto; display: grid; gap: 18px; }
        .empty { text-align: center; padding: 6vh 0 0; }
        .empty h3 { font-size: 28px; margin: 0 0 6px; font-variation-settings: "wdth" 125; font-weight: 800; }
        .empty p { color: var(--muted); margin: 0 auto 22px; max-width: 520px; }
        .chips { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
        .chip { border: 1px solid var(--line); background: var(--card); border-radius: 999px; padding: 8px 14px; cursor: pointer; font-size: 13.5px; }
        .chip:hover { border-color: var(--gold); background: var(--gold-soft); }

        .q { justify-self: end; max-width: 80%; background: var(--ink); color: #fff; padding: 10px 16px; border-radius: 16px 16px 4px 16px; font-weight: 550; }
        .a { background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); padding: 18px 20px; box-shadow: 0 1px 0 rgba(14,24,52,.03), 0 8px 24px -18px rgba(14,24,52,.35); }
        .a-head { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; font-weight: 700; margin-bottom: 8px; }
        .a-head .ok { width: 8px; height: 8px; border-radius: 50%; background: var(--green); }
        .a-head .no { width: 8px; height: 8px; border-radius: 50%; background: var(--crimson); }
        .a-text { font-size: 16.5px; line-height: 1.6; }
        .a-text.notfound { color: var(--ink-2); }
        .cite { border: 0; background: var(--gold); color: var(--ink); font-weight: 800; font-size: 11.5px; min-width: 20px; height: 20px; border-radius: 6px; padding: 0 5px; margin: 0 1px; cursor: pointer; vertical-align: 2px; }
        .steps { display: flex; flex-wrap: wrap; gap: 6px 16px; margin: 14px 0 4px; padding-top: 12px; border-top: 1px solid var(--line); font-family: var(--mono); font-size: 11.5px; color: var(--muted); }
        .steps b { color: var(--green); font-weight: 600; }
        .sources { display: grid; gap: 10px; margin-top: 12px; }
        .src { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; background: #fcfbf8; transition: box-shadow .3s, border-color .3s; }
        .src.cited { border-color: #e7cf8f; background: #fffcf3; }
        .src.flash-on { box-shadow: 0 0 0 3px rgba(217,180,90,.45); }
        .src.weak { opacity: .62; }
        .src-head { display: grid; grid-template-columns: auto 1fr auto; gap: 10px; align-items: center; }
        .num { width: 22px; height: 22px; border-radius: 6px; display: grid; place-items: center; font-size: 12px; font-weight: 800; background: #eceef4; color: var(--ink-2); }
        .src.cited .num { background: var(--gold); color: var(--ink); }
        .src-title { font-weight: 650; font-size: 13.5px; }
        .src-title small { color: var(--muted); font-weight: 500; margin-left: 6px; }
        .score { display: flex; align-items: center; gap: 8px; font-family: var(--mono); font-size: 11.5px; color: var(--muted); }
        .bar { width: 64px; height: 6px; border-radius: 4px; background: #eceae3; overflow: hidden; }
        .bar i { display: block; height: 100%; background: var(--green); border-radius: 4px; }
        .snippet { margin: 8px 0 0 32px; font-size: 13.5px; color: var(--ink-2); line-height: 1.55; }
        .snippet mark { background: #f6e7bd; color: inherit; border-radius: 3px; padding: 0 2px; }
        .more { border: 0; background: none; color: var(--green); font-weight: 650; cursor: pointer; padding: 0; font-size: 13px; }
        .loading { display: flex; gap: 10px; align-items: center; color: var(--muted); font-size: 14px; }
        .spin { width: 16px; height: 16px; border-radius: 50%; border: 2px solid #d9d5ca; border-top-color: var(--green); animation: spin .8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .composer { border-top: 1px solid var(--line); background: var(--paper); padding: 14px clamp(16px, 4vw, 48px) 18px; }
        .composer form { max-width: 820px; margin: 0 auto; display: flex; gap: 10px; align-items: flex-end; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 8px 8px 8px 16px; }
        .composer form:focus-within { border-color: var(--ink-2); }
        .composer textarea { flex: 1; border: 0; outline: 0; resize: none; padding: 8px 0; background: transparent; font-size: 15.5px; max-height: 140px; }
        .hint { max-width: 820px; margin: 6px auto 0; font-size: 12px; color: var(--muted); }

        @media (max-width: 860px) {
            .app { height: auto; min-height: 100vh; }
            .main { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
            .library { border-right: 0; border-bottom: 1px solid var(--line); padding: 12px 16px; }
            .library details:not([open]) .lib-body { display: none; }
            .pills .pill:not(.keep) { display: none; }
            .brand p { display: none; }
            .brand h1 { white-space: nowrap; }
            .demo { display: block; }
            .library details:not([open]) .lib-head { margin-bottom: 0; }
            .library summary { cursor: pointer; }
            .library summary h2::after { content: " ▾"; }
            .hint .keys { display: none; }
            .top { padding: 12px 16px; }
            .demo { padding: 7px 16px; }
            .thread { padding: 18px 16px; overflow: visible; }
            .chat { grid-template-rows: auto auto; }
            .composer { position: sticky; bottom: 0; padding: 10px 16px 14px; }
            .q { max-width: 92%; }
            .a { padding: 14px 15px; }
            .a-text { font-size: 15.5px; }
            .snippet { margin-left: 0; }
            .score .bar { width: 40px; }
            .empty { padding-top: 2vh; }
            .empty h3 { font-size: 23px; }
        }
        @media (min-width: 861px) { .library summary { pointer-events: none; list-style: none; } .library summary::-webkit-details-marker { display: none; } }
    </style>
</head>
<body>
<div class="app">
    <header class="top">
        <div class="brand">
            <div class="mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0E1834" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/><circle cx="11.5" cy="14" r="2.6"/><path d="m13.5 16 2.5 2.5"/></svg>
            </div>
            <div>
                <h1>Doc Q&amp;A</h1>
                <p>Ask your documents. Every answer cites its source.</p>
            </div>
        </div>
        <div class="pills">
            <span class="pill keep"><b>●</b> {{ $store }}</span>
            <span class="pill">embed <b>{{ $embedder }}</b></span>
            <span class="pill">llm <b>{{ $model }}</b></span>
        </div>
    </header>

    @if ($demo)
        <div class="demo" role="status"><strong>Demo mode: scripted AI replies.</strong> <span>Retrieval and citations are real; add a GEMINI_API_KEY for a live model.</span></div>
    @else
        <div></div>
    @endif

    <div class="main">
        <aside class="library">
            <details open>
                <summary class="lib-head"><h2>Library</h2><span class="count">{{ $documents->count() }} docs · {{ $chunkCount }} chunks</span></summary>
                <div class="lib-body">
                    <form class="upload" id="upload" method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="file-label">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#2F8F75" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 20h14"/></svg>
                            <span><strong id="file-name">Add a document</strong>PDF, .txt or .md · up to 5 MB</span>
                            <input type="file" name="file" id="file" accept=".pdf,.txt,.md" required>
                        </label>
                        <input type="text" name="title" placeholder="Title (optional)" maxlength="120">
                        <button class="btn" id="upload-btn" disabled>Upload and index</button>
                    </form>
                    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
                    @error('file')<div class="flash err">{{ $message }}</div>@enderror

                    <ul class="docs">
                        @forelse ($documents as $doc)
                            <li class="doc">
                                <input type="checkbox" class="scope" value="{{ $doc->id }}" checked aria-label="Search {{ $doc->title }}">
                                <span class="type {{ $doc->type }}">{{ strtoupper($doc->type) }}</span>
                                <div>
                                    <div class="doc-title">{{ $doc->title }}</div>
                                    <div class="doc-meta">{{ $doc->pages ? $doc->pages.' pages · ' : '' }}{{ $doc->chunks_count }} chunks</div>
                                </div>
                                <form method="post" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Remove this document and its vectors?')">
                                    @csrf @method('delete')
                                    <button class="del" title="Remove" aria-label="Remove {{ $doc->title }}">×</button>
                                </form>
                            </li>
                        @empty
                            <li class="doc-meta">No documents yet. Upload one, or run <code>php artisan db:seed</code> for the samples.</li>
                        @endforelse
                    </ul>
                    <div class="lib-foot">{{ config('docqa.embeddings.dimensions') }}-dim vectors · top {{ config('docqa.retrieval.top_k') }} chunks per question</div>
                </div>
            </details>
        </aside>

        <section class="chat">
            <div class="thread" id="thread">
                <div class="inner" id="inner">
                    <div class="empty" id="empty">
                        <h3>What do you want to know?</h3>
                        <p>Questions are embedded, matched against your document chunks by cosine similarity, and answered only from what's found.</p>
                        <div class="chips">
                            <button class="chip">How many days of annual leave do I get?</button>
                            <button class="chip">What happens if a parcel is damaged?</button>
                            <button class="chip">How do I verify a webhook signature?</button>
                            <button class="chip">What is the parental leave policy?</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="composer">
                <form id="ask">
                    <textarea id="question" rows="1" maxlength="500" placeholder="Ask about your documents…" aria-label="Question"></textarea>
                    <button class="btn gold" id="ask-btn">Ask</button>
                </form>
                <div class="hint" id="hint"></div>
            </div>
        </section>
    </div>
</div>

<script>
(() => {
    const $ = (s, el = document) => el.querySelector(s);
    const inner = $('#inner'), thread = $('#thread'), form = $('#ask'), input = $('#question'), btn = $('#ask-btn');
    const token = $('meta[name=csrf-token]').content;
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const scopes = () => [...document.querySelectorAll('.scope')];
    const selected = () => scopes().filter((c) => c.checked).map((c) => Number(c.value));

    const updateHint = () => {
        const all = scopes().length, on = selected().length;
        $('#hint').innerHTML = all === 0 ? 'Upload a document to start.' : `Searching ${on} of ${all} documents<span class="keys"> · Enter to ask, Shift+Enter for a new line</span>`;
    };
    scopes().forEach((c) => c.addEventListener('change', updateHint));
    updateHint();

    // Upload: show the chosen file, allow drag and drop.
    const file = $('#file'), up = $('#upload');
    file.addEventListener('change', () => {
        $('#file-name').textContent = file.files[0]?.name ?? 'Add a document';
        $('#upload-btn').disabled = !file.files.length;
    });
    ['dragover', 'dragenter'].forEach((e) => up.addEventListener(e, (ev) => { ev.preventDefault(); up.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach((e) => up.addEventListener(e, () => up.classList.remove('drag')));
    up.addEventListener('drop', (ev) => { ev.preventDefault(); file.files = ev.dataTransfer.files; file.dispatchEvent(new Event('change')); });
    up.addEventListener('submit', () => { $('#upload-btn').disabled = true; $('#upload-btn').textContent = 'Indexing…'; });

    const terms = (q) => [...new Set(q.toLowerCase().match(/[\p{L}\p{N}]{4,}/gu) ?? [])]
        .filter((w) => !['what', 'when', 'where', 'which', 'does', 'have', 'with', 'that', 'this', 'your', 'from', 'about', 'many'].includes(w));

    const highlight = (text, words) => {
        let html = esc(text);
        words.forEach((w) => {
            const stem = w.replace(/(ies|ing|ed|es|s)$/, '');
            if (stem.length < 3) return;
            html = html.replace(new RegExp(`\\b(${stem.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[\\p{L}]*)`, 'giu'), '<mark>$1</mark>');
        });
        return html;
    };

    const answerHtml = (text) => esc(text)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\[(\d+)\]/g, '<button class="cite" data-n="$1" title="Show source $1">$1</button>');

    const sourceCard = (s, i, cited, words, found) => {
        const n = i + 1, isCited = cited.includes(n), long = s.content.length > 280;
        const short = long ? s.content.slice(0, 280).replace(/\s+\S*$/, '') + '…' : s.content;
        const el = document.createElement('div');
        el.className = `src ${isCited ? 'cited' : ''} ${!found ? 'weak' : ''}`;
        el.dataset.n = n;
        el.innerHTML = `
            <div class="src-head">
                <span class="num">${n}</span>
                <span class="src-title">${esc(s.document)}<small>${esc(s.location)}</small></span>
                <span class="score" title="cosine similarity"><span class="bar"><i style="width:${Math.max(4, Math.round(Math.max(0, s.score) * 100))}%"></i></span>${s.score.toFixed(2)}</span>
            </div>
            <div class="snippet"><span class="txt">${highlight(short, words)}</span> ${long ? '<button class="more">more</button>' : ''}</div>`;
        el.querySelector('.more')?.addEventListener('click', (e) => { el.querySelector('.txt').innerHTML = highlight(s.content, words); e.target.remove(); });
        return el;
    };

    const scrollDown = () => requestAnimationFrame(() => {
        thread.scrollTop = thread.scrollHeight;
        if (window.matchMedia('(max-width: 860px)').matches) window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    });

    async function ask(question) {
        $('#empty')?.remove();
        const q = document.createElement('div');
        q.className = 'q'; q.textContent = question;
        const a = document.createElement('div');
        a.className = 'a'; a.innerHTML = '<div class="loading"><span class="spin"></span>Embedding the question and searching your documents…</div>';
        inner.append(q, a); scrollDown();
        btn.disabled = true;

        try {
            const res = await fetch('{{ route('ask') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ question, document_ids: selected() }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message ?? `Request failed (${res.status})`);
            render(a, data);
        } catch (err) {
            a.innerHTML = `<div class="a-head"><span class="no"></span>Error</div><div class="a-text notfound">${esc(err.message)}</div>`;
        } finally {
            btn.disabled = false; scrollDown();
        }
    }

    function render(a, d) {
        const words = terms(d.question), t = d.timings_ms;
        a.innerHTML = `
            <div class="a-head"><span class="${d.found ? 'ok' : 'no'}"></span>${d.found ? `Answer · ${d.cited.length} source${d.cited.length === 1 ? '' : 's'} cited` : 'Not in your documents'}</div>
            <div class="a-text ${d.found ? '' : 'notfound'}">${answerHtml(d.answer)}</div>
            <div class="steps">
                <span>① embed <b>${t.embed} ms</b></span>
                <span>② top ${d.sources.length} of ${d.chunks_searched} chunks <b>${t.search} ms</b></span>
                <span>③ ${d.found ? 'answer' : (t.llm ? 'model declined' : 'LLM skipped')} <b>${t.llm} ms</b></span>
            </div>
            <div class="sources"></div>`;
        const list = a.querySelector('.sources');
        d.sources.forEach((s, i) => list.append(sourceCard(s, i, d.cited, words, d.found)));
        a.querySelectorAll('.cite').forEach((c) => c.addEventListener('click', () => {
            const src = list.querySelector(`.src[data-n="${c.dataset.n}"]`);
            src.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            src.classList.add('flash-on'); setTimeout(() => src.classList.remove('flash-on'), 1200);
        }));
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const question = input.value.trim();
        if (question.length < 3 || btn.disabled) return;
        input.value = ''; input.style.height = '';
        ask(question);
    });
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
    input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = Math.min(140, input.scrollHeight) + 'px'; });
    document.querySelectorAll('.chip').forEach((c) => c.addEventListener('click', () => ask(c.textContent)));
})();
</script>
</body>
</html>
