<?php

namespace App\Policies;

use App\Models\ApplicantApplication;
use App\Models\User;

class ApplicantApplicationPolicy
{
    public function view(User $user, ApplicantApplication $application): bool
    {
        if ($user->hasRole(['admin', 'staff', 'management'])) {
            return true;
        }

        return $application->applicant?->user_id === $user->id;
    }

    public function update(User $user, ApplicantApplication $application): bool
    {
        if ($user->hasRole(['admin', 'staff'])) {
            return true;
        }

        return $application->applicant?->user_id === $user->id
            && in_array($application->status, ['Draft', 'Requirements Incomplete'], true);
    }
}
