<?php

namespace App\Policies;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAuthor() || $user->canReview();
    }

    public function view(User $user, Course $course): bool
    {
        return $user->canUsePanel() && $course->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->canAuthor();
    }

    public function update(User $user, Course $course): bool
    {
        return $course->isEditableBy($user);
    }

    /** Faqat hali hech kim yozilmagan va guruhi yo'q qoralama o'chiriladi, qolganlari arxivlanadi. */
    public function delete(User $user, Course $course): bool
    {
        return $course->isManagedBy($user)
            && $course->status === CourseStatus::Draft
            && $course->enrollments()->doesntExist()
            && $course->groups()->doesntExist();
    }

    public function submit(User $user, Course $course): bool
    {
        return $course->isManagedBy($user) && $course->status === CourseStatus::Draft;
    }

    public function withdraw(User $user, Course $course): bool
    {
        return $course->teacher_id === $user->id && $course->status === CourseStatus::Review;
    }

    /** Tasdiqlash yoki izoh bilan qaytarish. */
    public function review(User $user, Course $course): bool
    {
        return $user->canReview() && $course->status === CourseStatus::Review;
    }

    public function archive(User $user, Course $course): bool
    {
        return $user->canReview() && $course->status === CourseStatus::Published;
    }

    public function restoreFromArchive(User $user, Course $course): bool
    {
        return $user->canReview() && $course->status === CourseStatus::Archived;
    }
}
