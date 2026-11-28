<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pgsql = DB::connection()->getDriverName() === 'pgsql';

        if ($pgsql) {
            DB::statement('create extension if not exists vector');
        }

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('filename');
            $table->string('type', 10);
            $table->unsignedInteger('pages')->nullable();
            $table->unsignedInteger('characters')->default(0);
            $table->timestamps();
        });

        Schema::create('chunks', function (Blueprint $table) use ($pgsql) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->text('content');
            $table->unsignedInteger('page')->nullable();
            $table->string('section', 191)->nullable();
            $table->string('embedding_model', 100)->index();
            if (! $pgsql) {
                $table->longText('embedding')->nullable(); // JSON array, compared in PHP
            }
            $table->timestamps();
        });

        if ($pgsql) {
            $dimensions = (int) config('docqa.embeddings.dimensions', 768);
            DB::statement("alter table chunks add column embedding vector({$dimensions})");
            // HNSW: approximate nearest-neighbour index for cosine distance (<=>).
            DB::statement('create index chunks_embedding_hnsw on chunks using hnsw (embedding vector_cosine_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chunks');
        Schema::dropIfExists('documents');
    }
};
