<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function accept(User $user, Application $application): bool
    {
        return $user->id === $application->project->owner_id &&
            $application->status === ApplicationStatus::PENDING;
    }

    public function reject(User $user, Application $application): bool
    {
        return $user->id === $application->project->owner_id &&
            $application->status === ApplicationStatus::PENDING;
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $user->id === $application->tester_id &&
            $application->status === ApplicationStatus::PENDING;
    }
}
