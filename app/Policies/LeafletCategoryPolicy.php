<?php

namespace App\Policies;

use App\Models\LeafletCategory;
use App\Models\User;

class LeafletCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('categories.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('categories.manage');
    }

    public function update(User $user, LeafletCategory $category): bool
    {
        return $user->can('categories.manage');
    }

    /** Categories referenced by any leaflet (even archived) cannot be deleted. */
    public function delete(User $user, LeafletCategory $category): bool
    {
        return $user->can('categories.manage') && ! $category->isInUse();
    }
}
