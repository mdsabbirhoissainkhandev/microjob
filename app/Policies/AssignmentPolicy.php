<?php

namespace App\Policies;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->tester_id ||
            $user->id === $assignment->project->owner_id ||
            $user->isAdmin();
    }

    public function start(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->project->owner_id &&
            $assignment->status === AssignmentStatus::ACCEPTED;
    }

    public function submitDay(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->tester_id &&
            $assignment->status === AssignmentStatus::ACTIVE;
    }

    public function reviewDay(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->project->owner_id || $user->isAdmin();
    }

    public function requestCompletion(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->tester_id &&
            $assignment->status === AssignmentStatus::ACTIVE;
    }

    public function approve(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->project->owner_id &&
            $assignment->status === AssignmentStatus::COMPLETION_REQUESTED;
    }

    public function submitBug(User $user, Assignment $assignment): bool
    {
        return $user->id === $assignment->tester_id &&
            in_array($assignment->status, [AssignmentStatus::ACTIVE, AssignmentStatus::COMPLETION_REQUESTED], true);
    }
}
