<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['article_id', 'category_id']);
        });

        DB::statement('ALTER TABLE article_category ADD COLUMN primary_article_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(is_primary = 1, article_id, NULL)) STORED');
        DB::statement('ALTER TABLE article_category ADD UNIQUE KEY uq_article_primary_category (primary_article_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('article_category');
    }
};
