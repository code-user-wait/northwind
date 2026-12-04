<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->foreign('published_version_id')
                ->references('id')
                ->on('article_versions')
                ->restrictOnDelete();

            $table->foreign('scheduled_version_id')
                ->references('id')
                ->on('article_versions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['published_version_id']);
            $table->dropForeign(['scheduled_version_id']);
        });
    }
};
