<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('visibility', 16)->default('public')->after('is_public');
            $table->string('access_password_hash')->nullable()->after('visibility');
            $table->index('visibility');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'access_password_hash']);
        });
    }
};
