<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    protected $fillable = ['title', 'filename', 'type', 'pages', 'characters'];

    protected function casts(): array
    {
        return ['pages' => 'integer', 'characters' => 'integer'];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class)->orderBy('chunk_index');
    }
}
