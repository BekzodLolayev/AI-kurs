<?php

namespace App\Policies;

use App\Models\Concerns\BelongsToCourse;
use App\Models\User;

/** Modul, dars, fayl, test va savollar: huquq har doim kursning o'zidan kelib chiqadi. */
class CourseContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAuthor();
    }

    public function view(User $user, BelongsToCourse $item): bool
    {
        return (bool) $item->owningCourse()?->isVisibleTo($user);
    }

    /** Qaysi kursga qo'shilayotgani saqlash paytida alohida tekshiriladi (ContentResource). */
    public function create(User $user): bool
    {
        return $user->canAuthor();
    }

    public function update(User $user, BelongsToCourse $item): bool
    {
        return (bool) $item->owningCourse()?->isEditableBy($user);
    }

    public function delete(User $user, BelongsToCourse $item): bool
    {
        return $this->update($user, $item);
    }
}
