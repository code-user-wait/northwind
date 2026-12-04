<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TermSlug
{
    public function make(string $name, string $table, ?int $ignoreId = null): string
    {
        $base = trim((string) Str::slug($name), '-');
        $base = preg_replace('/-+/', '-', $base) ?: 'item-'.Str::lower((string) Str::ulid());
        $base = Str::limit($base, 160, '');

        $slug = $base;
        $suffix = 2;

        while (
            DB::table($table)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
