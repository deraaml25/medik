<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

class ChildPolicy
{
    /**
     * Menentukan apakah user dapat melihat/mengelola data anak.
     */
    public function view(User $user, Child $child): bool
    {
        return $user->id === $child->user_id;
    }

    public function update(User $user, Child $child): bool
    {
        return $user->id === $child->user_id;
    }

    public function delete(User $user, Child $child): bool
    {
        return $user->id === $child->user_id;
    }
}

