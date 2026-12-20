<?php

namespace Workbench\App\Policies;

use Workbench\App\Models\Post;
use Workbench\App\Models\User;

/**
 * The record's own policy, discovered by Laravel's model-to-policy convention.
 */
class PostPolicy
{
    public function view(User $user, Post $post): bool
    {
        return $user->can('view-post');
    }
}
