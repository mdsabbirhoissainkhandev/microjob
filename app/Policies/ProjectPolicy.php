<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(?User $user, Project $project): bool
    {
        if ($project->status === ProjectStatus::ACTIVE) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $user->id === $project->owner_id || $user->isAdmin();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id &&
            in_array($project->status, [ProjectStatus::DRAFT, ProjectStatus::PENDING_FUNDING], true);
    }

    public function submit(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id && $project->status === ProjectStatus::DRAFT;
    }

    public function cancel(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id &&
            in_array($project->status, [
                ProjectStatus::DRAFT,
                ProjectStatus::PENDING_FUNDING,
                ProjectStatus::PENDING_APPROVAL,
            ], true);
    }

    public function viewApplicants(User $user, Project $project): bool
    {
        return $user->id === $project->owner_id || $user->isAdmin();
    }
}
