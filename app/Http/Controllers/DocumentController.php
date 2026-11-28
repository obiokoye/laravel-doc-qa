<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\Chunk;
use App\Models\Document;
use App\Rag\DocumentIngestor;
use App\Rag\Embedder;
use App\Rag\VectorStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class DocumentController extends Controller
{
    public function index(Embedder $embedder, VectorStore $store): View
    {
        return view('app', [
            'documents' => Document::withCount('chunks')->latest('id')->get(),
            'chunkCount' => Chunk::count(),
            'demo' => config('docqa.demo'),
            'embedder' => $embedder->name(),
            'store' => $store->label(),
            'model' => config('docqa.demo') ? 'scripted demo replies' : config('docqa.llm.provider').':'.config('docqa.llm.model'),
        ]);
    }

    public function store(StoreDocumentRequest $request, DocumentIngestor $ingestor): RedirectResponse
    {
        $file = $request->file('file');

        try {
            $document = $ingestor->ingest($file->getRealPath(), $file->getClientOriginalName(), $request->validated('title'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', "Indexed “{$document->title}” into {$document->chunks_count} chunks.");
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete(); // chunks and their vectors cascade

        return back()->with('status', "Removed “{$document->title}”.");
    }
}
