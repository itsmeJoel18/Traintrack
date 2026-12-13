<?php

namespace App\Policies;

use App\Models\TraineeDocument;
use App\Models\User;

class TraineeDocumentPolicy
{
    public function view(User $user, TraineeDocument $document): bool
    {
        if ($user->hasRole(['admin', 'staff', 'management'])) {
            return true;
        }

        return $document->applicant?->user_id === $user->id;
    }

    public function verify(User $user, TraineeDocument $document): bool
    {
        return $user->hasRole(['admin', 'staff']);
    }
}
