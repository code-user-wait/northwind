<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewDraft(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function preview(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function update(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function publish(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function schedule(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function unpublish(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function restore(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function delete(User $user, Article $article): bool
    {
        return false;
    }

    private function owns(User $user, Article $article): bool
    {
        return $article->author_id === $user->id;
    }
}
