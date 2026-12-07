<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VerificationLog;

class VerificationLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('verifications.view-any') || $user->can('verifications.view-own');
    }

    public function view(User $user, VerificationLog $log): bool
    {
        if ($user->can('verifications.view-any')) {
            return true;
        }

        return $user->can('verifications.view-own') && $log->leaflet && $log->leaflet->isOwnedBy($user);
    }
}
