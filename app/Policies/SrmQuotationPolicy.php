<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmQuotation;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmQuotationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_quotation');
    }

    public function view(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('view_srm_quotation');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_quotation');
    }

    public function update(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('update_srm_quotation');
    }

    public function delete(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('delete_srm_quotation');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_quotation');
    }

    public function forceDelete(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('force_delete_srm_quotation');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_quotation');
    }

    public function restore(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('restore_srm_quotation');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_quotation');
    }

    public function replicate(User $user, SrmQuotation $quotation): bool
    {
        return $user->can('replicate_srm_quotation');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_quotation');
    }
}