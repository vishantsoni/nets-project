<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmClient;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmClientPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_client');
    }

    public function view(User $user, SrmClient $client): bool
    {
        return $user->can('view_srm_client');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_client');
    }

    public function update(User $user, SrmClient $client): bool
    {
        return $user->can('update_srm_client');
    }

    public function delete(User $user, SrmClient $client): bool
    {
        return $user->can('delete_srm_client');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_client');
    }

    public function forceDelete(User $user, SrmClient $client): bool
    {
        return $user->can('force_delete_srm_client');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_client');
    }

    public function restore(User $user, SrmClient $client): bool
    {
        return $user->can('restore_srm_client');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_client');
    }

    public function replicate(User $user, SrmClient $client): bool
    {
        return $user->can('replicate_srm_client');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_client');
    }
}