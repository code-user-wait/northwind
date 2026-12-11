<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'author_id',
        'slug',
        'canonical_path',
        'published_version_id',
        'scheduled_version_id',
        'scheduled_publish_at',
        'is_public',
        'visibility',
        'published_at',
        'first_published_at',
        'version_counter',
        'comments_enabled',
        'series_id',
        'series_position',
    ];

    protected $hidden = [
        'access_password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'comments_enabled' => 'boolean',
            'scheduled_publish_at' => 'datetime',
            'published_at' => 'datetime',
            'first_published_at' => 'datetime',
            'version_counter' => 'integer',
            'series_position' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function draft(): HasOne
    {
        return $this->hasOne(ArticleDraft::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class);
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'published_version_id');
    }

    public function scheduledVersion(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'scheduled_version_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('is_primary', 'created_at');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function previewTokens(): HasMany
    {
        return $this->hasMany(PreviewToken::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->hasMany(Comment::class)->approved()->latest();
    }

    public function readingMinutes(): int
    {
        $text = strip_tags((string) $this->publishedVersion?->body_html);
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        if ($text === '') {
            return 1;
        }

        $cjk = preg_match_all('/[\x{4e00}-\x{9fff}]/u', $text);
        $latinWords = str_word_count(preg_replace('/[\x{4e00}-\x{9fff}]/u', ' ', $text) ?? '');

        $minutes = ($cjk / 350) + ($latinWords / 220);

        return max(1, (int) ceil($minutes));
    }

    public function coverVariant(): int
    {
        return (int) (crc32((string) $this->slug) % 6) + 1;
    }

    public function scopeListedPublicly(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->where('visibility', 'public')
            ->whereNotNull('published_version_id')
            ->whereNull('deleted_at');
    }

    /**
     * Kept for the existing listing queries: public, listed articles only.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $this->scopeListedPublicly($query);
    }

    /**
     * Published articles that may be reached by their direct URL. Private
     * articles still require an explicit ownership check in the controller.
     */
    public function scopeAccessiblePublished(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->whereIn('visibility', ['public', 'unlisted', 'password', 'private'])
            ->whereNotNull('published_version_id')
            ->whereNull('deleted_at');
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('author_id', $user->id);
    }

    public function isPublished(): bool
    {
        return $this->is_public && $this->published_version_id !== null;
    }

    public function statusLabel(): string
    {
        if ($this->trashed()) {
            return '已删除';
        }

        if ($this->isPublished()) {
            return $this->scheduled_version_id ? '已发布 · 有预约' : '已发布';
        }

        if ($this->scheduled_version_id) {
            return '预约首发';
        }

        if ($this->published_version_id) {
            return '已撤下';
        }

        return '草稿';
    }

    public function publicUrl(): ?string
    {
        return $this->canonical_path ? url('/'.$this->canonical_path) : null;
    }

    public function primaryCategory(): ?Category
    {
        return $this->categories()->wherePivot('is_primary', true)->first();
    }

    public function isListedPublicly(): bool
    {
        return $this->is_public && $this->visibility === 'public' && $this->published_version_id !== null;
    }

    public function visibilityLabel(): string
    {
        return [
            'public' => '公开',
            'unlisted' => '不列出',
            'password' => '密码保护',
            'private' => '私有',
        ][$this->visibility ?? 'public'] ?? '公开';
    }
}
