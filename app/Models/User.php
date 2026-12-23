<?php

namespace App\Models;

use App\Models\Concerns\ScopesToInstitute;
use App\Models\SrmAttendance;
use App\Models\SrmClient;
use App\Models\SrmFollowup;
use App\Models\SrmOrder;
use App\Models\SrmPayment;
use App\Models\SrmQuotation;
use App\Models\SrmVisit;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, HasRoles, ScopesToInstitute;

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'role',
        'institute_id',
        'assigned_cities',
        'daily_visit_target',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'assigned_cities' => 'array',
            'daily_visit_target' => 'integer',
        ];
    }

    public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'student' => $this->isStudent(),
            'admin' => $this->canAccessAdminPanel(),
            default => false,
        };
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->isAdmin() || $this->isInstitute() || $this->isTeacher();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isPlatformAdmin(): bool
    {
        return $this->isAdmin() || $this->isSuperAdmin();
    }

    public function hasInstitute(): bool
    {
        return filled($this->institute_id);
    }

    public function isInstitute(): bool
    {
        return $this->role === 'institute';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isSuperAdminSRM(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isCoordinator(): bool
    {
        return $this->hasRole('coordinator');
    }

    public function isSalesExecutive(): bool
    {
        return $this->hasRole('sales_executive');
    }

    public function isReadOnlyUser(): bool
    {
        return $this->hasRole('read_only_user');
    }

    public function assignedCities(): array
    {
        return is_array($this->assigned_cities) ? $this->assigned_cities : [];
    }

    public function srmClients()
    {
        return $this->hasMany(SrmClient::class, 'assigned_user_id');
    }

    public function srmVisits()
    {
        return $this->hasMany(SrmVisit::class, 'user_id');
    }

    public function srmFollowups()
    {
        return $this->hasMany(SrmFollowup::class, 'assigned_user_id');
    }

    public function srmAttendance()
    {
        return $this->hasMany(SrmAttendance::class, 'user_id');
    }

    public function srmQuotations()
    {
        return $this->hasMany(SrmQuotation::class, 'created_by');
    }

    public function srmOrders()
    {
        return $this->hasMany(SrmOrder::class, 'created_by');
    }

    public function srmPayments()
    {
        return $this->hasMany(SrmPayment::class, 'created_by');
    }
}
