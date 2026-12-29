<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Article $article): bool
    {
        if ($user->hasRole(['super_admin', 'editor', 'sub_editor'])) {
            return true;
        }

        return $article->author_id === $user->id && $article->status === 'draft';
    }

    public function publish(User $user): bool
    {
        return $user->hasRole(['super_admin', 'editor']);
    }

    public function manageLeads(User $user): bool
    {
        return $user->hasRole(['super_admin', 'editor']);
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->hasRole(['super_admin', 'editor']);
    }
}
