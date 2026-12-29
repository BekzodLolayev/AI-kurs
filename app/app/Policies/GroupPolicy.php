<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

/** Guruhni administrator tuzadi, kurator va o'qituvchi kuzatadi. */
class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canSeeResults();
    }

    public function view(User $user, Group $group): bool
    {
        return $user->canSeeResults() && Group::query()->visibleTo($user)->whereKey($group->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Tinglovchilar kursda qoladi, faqat guruhsiz bo'ladi. */
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
