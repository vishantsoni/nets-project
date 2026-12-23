<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmFollowup;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmFollowupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_followup');
    }

    public function view(User $user, SrmFollowup $followup): bool
    {
        return $user->can('view_srm_followup');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_followup');
    }

    public function update(User $user, SrmFollowup $followup): bool
    {
        return $user->can('update_srm_followup');
    }

    public function delete(User $user, SrmFollowup $followup): bool
    {
        return $user->can('delete_srm_followup');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_followup');
    }

    public function forceDelete(User $user, SrmFollowup $followup): bool
    {
        return $user->can('force_delete_srm_followup');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_followup');
    }

    public function restore(User $user, SrmFollowup $followup): bool
    {
        return $user->can('restore_srm_followup');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_followup');
    }

    public function replicate(User $user, SrmFollowup $followup): bool
    {
        return $user->can('replicate_srm_followup');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_followup');
    }
}