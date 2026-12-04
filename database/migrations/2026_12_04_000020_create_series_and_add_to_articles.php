<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->collation('utf8mb4_bin')->unique();
            $table->text('description')->nullable();
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('series_id')->nullable()->after('canonical_path')->constrained('series')->nullOnDelete();
            $table->unsignedInteger('series_position')->nullable()->after('series_id');
            $table->index(['series_id', 'series_position']);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['series_id']);
            $table->dropIndex(['series_id', 'series_position']);
            $table->dropColumn(['series_id', 'series_position']);
        });

        Schema::dropIfExists('series');
    }
};
