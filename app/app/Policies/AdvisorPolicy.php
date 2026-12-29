<?php

namespace App\Policies;

use App\Models\User;

/** Maslahatchi bo'limi faqat administratorniki: unda API kalit, xarajat va odamlarning savollari bor. */
class AdvisorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->canUsePanel();
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user): bool
    {
        return $this->viewAny($user);
    }
}
