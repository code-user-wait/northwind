<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return $this->role === 'author';
    }

    /**
     * Admins and authors may both use the desk. Everything they can *see*
     * beyond that is decided per-query, not here.
     */
    public function canAccessAdmin(): bool
    {
        return $this->isAdmin() || $this->isAuthor();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function displayRole(): string
    {
        return match ($this->role) {
            'admin' => '管理员',
            'author' => '作者',
            default => (string) $this->role,
        };
    }
}
