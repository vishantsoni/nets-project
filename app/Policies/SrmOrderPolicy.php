<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmOrder;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmOrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_order');
    }

    public function view(User $user, SrmOrder $order): bool
    {
        return $user->can('view_srm_order');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_order');
    }

    public function update(User $user, SrmOrder $order): bool
    {
        return $user->can('update_srm_order');
    }

    public function delete(User $user, SrmOrder $order): bool
    {
        return $user->can('delete_srm_order');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_order');
    }

    public function forceDelete(User $user, SrmOrder $order): bool
    {
        return $user->can('force_delete_srm_order');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_order');
    }

    public function restore(User $user, SrmOrder $order): bool
    {
        return $user->can('restore_srm_order');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_order');
    }

    public function replicate(User $user, SrmOrder $order): bool
    {
        return $user->can('replicate_srm_order');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_order');
    }
}