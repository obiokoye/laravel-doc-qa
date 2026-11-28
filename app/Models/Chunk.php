<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chunk extends Model
{
    protected $fillable = ['chunk_index', 'content', 'page', 'section', 'embedding_model'];

    // Vectors are written by the VectorStore and never sent to the browser.
    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return ['chunk_index' => 'integer', 'page' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
