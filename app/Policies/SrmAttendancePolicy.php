<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SrmAttendance;
use Illuminate\Auth\Access\HandlesAuthorization;

class SrmAttendancePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_srm_attendance');
    }

    public function view(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('view_srm_attendance');
    }

    public function create(User $user): bool
    {
        return $user->can('create_srm_attendance');
    }

    public function update(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('update_srm_attendance');
    }

    public function delete(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('delete_srm_attendance');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_srm_attendance');
    }

    public function forceDelete(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('force_delete_srm_attendance');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_srm_attendance');
    }

    public function restore(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('restore_srm_attendance');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_srm_attendance');
    }

    public function replicate(User $user, SrmAttendance $attendance): bool
    {
        return $user->can('replicate_srm_attendance');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_srm_attendance');
    }
}