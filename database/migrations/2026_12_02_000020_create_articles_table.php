<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('slug')->collation('utf8mb4_bin')->unique();
            $table->string('canonical_path')->collation('utf8mb4_bin')->nullable()->unique();
            $table->unsignedBigInteger('published_version_id')->nullable()->index();
            $table->unsignedBigInteger('scheduled_version_id')->nullable()->index();
            $table->timestamp('scheduled_publish_at')->nullable()->index();
            $table->boolean('is_public')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('first_published_at')->nullable();
            $table->unsignedInteger('version_counter')->default(0);
            $table->boolean('comments_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE articles ADD CONSTRAINT chk_articles_schedule_pair CHECK ((scheduled_version_id IS NULL AND scheduled_publish_at IS NULL) OR (scheduled_version_id IS NOT NULL AND scheduled_publish_at IS NOT NULL))');
        DB::statement('ALTER TABLE articles ADD CONSTRAINT chk_articles_public_pointer CHECK (is_public = 0 OR published_version_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
