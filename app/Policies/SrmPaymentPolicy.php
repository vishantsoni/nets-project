<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmPayment;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmPaymentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_payment');
    }

    public function view(User $user, SrmPayment $payment): bool
    {
        return $user->can('view_srm_payment');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_payment');
    }

    public function update(User $user, SrmPayment $payment): bool
    {
        return $user->can('update_srm_payment');
    }

    public function delete(User $user, SrmPayment $payment): bool
    {
        return $user->can('delete_srm_payment');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_payment');
    }

    public function forceDelete(User $user, SrmPayment $payment): bool
    {
        return $user->can('force_delete_srm_payment');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_payment');
    }

    public function restore(User $user, SrmPayment $payment): bool
    {
        return $user->can('restore_srm_payment');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_payment');
    }

    public function replicate(User $user, SrmPayment $payment): bool
    {
        return $user->can('replicate_srm_payment');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_payment');
    }
}