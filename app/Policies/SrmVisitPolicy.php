<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmVisit;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmVisitPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_visit');
    }

    public function view(User $user, SrmVisit $visit): bool
    {
        return $user->can('view_srm_visit');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_visit');
    }

    public function update(User $user, SrmVisit $visit): bool
    {
        return $user->can('update_srm_visit');
    }

    public function delete(User $user, SrmVisit $visit): bool
    {
        return $user->can('delete_srm_visit');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_visit');
    }

    public function forceDelete(User $user, SrmVisit $visit): bool
    {
        return $user->can('force_delete_srm_visit');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_visit');
    }

    public function restore(User $user, SrmVisit $visit): bool
    {
        return $user->can('restore_srm_visit');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_visit');
    }

    public function replicate(User $user, SrmVisit $visit): bool
    {
        return $user->can('replicate_srm_visit');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_visit');
    }
}