<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->collation('utf8mb4_bin')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('show_in_nav')->default(false);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE categories ADD COLUMN default_flag TINYINT UNSIGNED GENERATED ALWAYS AS (IF(is_default = 1, 1, NULL)) STORED');
        DB::statement('ALTER TABLE categories ADD UNIQUE KEY uq_categories_default (default_flag)');
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
