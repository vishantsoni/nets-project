<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Examination;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExaminationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        if ($user->isStudent()) {
            return true;
        }

        return $user->can('view_any_examination');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Examination $examination): bool
    {
        // स्टूडेंट किसी भी पब्लिश्ड और एक्टिव एग्जाम को देख सकता है
        if ($user->isStudent()) {
            return $examination->is_published && $examination->is_active;
        }

        return $user->can('view_examination');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_examination');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Examination $examination): bool
    {
        return $user->can('update_examination');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Examination $examination): bool
    {
        return $user->can('delete_examination');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_examination');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Examination $examination): bool
    {
        return $user->can('force_delete_examination');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_examination');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Examination $examination): bool
    {
        return $user->can('restore_examination');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_examination');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Examination $examination): bool
    {
        return $user->can('replicate_examination');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_examination');
    }
}
