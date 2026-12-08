<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('uploader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_path');
            $table->string('public_path')->nullable();
            $table->string('mime', 100);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('bytes');
            $table->char('checksum', 64);
            $table->string('alt_text', 255)->nullable();
            $table->string('status', 16)->default('private');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['uploader_id', 'created_at']);
            $table->index('status');
        });

        Schema::create('media_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('owner_type', 32);
            $table->unsignedBigInteger('owner_id');
            $table->string('role', 16)->default('inline');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['media_id', 'owner_type', 'owner_id', 'role']);
            $table->index(['owner_type', 'owner_id']);
        });

        Schema::table('article_drafts', function (Blueprint $table) {
            $table->foreignId('featured_media_id')->nullable()->after('cover_image')->constrained('media')->nullOnDelete();
        });

        Schema::table('article_versions', function (Blueprint $table) {
            $table->foreignId('featured_media_id')->nullable()->after('cover_image')->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('article_versions', function (Blueprint $table) {
            $table->dropForeign(['featured_media_id']);
            $table->dropColumn('featured_media_id');
        });

        Schema::table('article_drafts', function (Blueprint $table) {
            $table->dropForeign(['featured_media_id']);
            $table->dropColumn('featured_media_id');
        });

        Schema::dropIfExists('media_usages');
        Schema::dropIfExists('media');
    }
};
