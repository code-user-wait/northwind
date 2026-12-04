<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        'title',
        'excerpt',
        'cover_image',
        'body_markdown',
        'revision',
        'published_revision',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'published_revision' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
