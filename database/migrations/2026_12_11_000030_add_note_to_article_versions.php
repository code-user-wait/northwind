<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_versions', function (Blueprint $table) {
            // Optional "what changed in this publish" line, written by the
            // author and shown to readers as the article's update history.
            $table->string('note', 200)->nullable()->after('excerpt');
        });
    }

    public function down(): void
    {
        Schema::table('article_versions', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
