<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaUsage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'media_id',
        'owner_type',
        'owner_id',
        'role',
        'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'owner_id');
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(ArticleDraft::class, 'owner_id');
    }
}
