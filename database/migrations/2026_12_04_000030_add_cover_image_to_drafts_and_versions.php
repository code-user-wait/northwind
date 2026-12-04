<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_drafts', function (Blueprint $table) {
            $table->string('cover_image', 2048)->nullable()->after('excerpt');
        });

        Schema::table('article_versions', function (Blueprint $table) {
            $table->string('cover_image', 2048)->nullable()->after('excerpt');
        });
    }

    public function down(): void
    {
        Schema::table('article_drafts', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });

        Schema::table('article_versions', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });
    }
};
