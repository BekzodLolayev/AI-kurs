<?php

namespace App\Policies;

use App\Models\User;

/** Foydalanuvchi o'chirilmaydi, bloklanadi: uning kurslari va natijalari saqlanib qoladi. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Administrator o'zini bloklab yoki rolini olib qo'yib, paneldan ajralib qolmasin. */
    public function restrict(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $user->is($target);
    }
}
