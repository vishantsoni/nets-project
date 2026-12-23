<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SrmClient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'city',
        'town_area',
        'address',
        'principal_director',
        'contact_person',
        'mobile',
        'email',
        'student_strength',
        'assigned_user_id',
        'coordinator_id',
        'products_interest',
        'notes',
    ];

    protected $casts = [
        'student_strength' => 'integer',
    ];

    public static function normalizeName(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    }

    public static function findByNameAndCity(string $name, string $city): ?self
    {
        return self::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
            ->whereRaw('LOWER(TRIM(city)) = ?', [mb_strtolower(trim($city))])
            ->first();
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(SrmVisit::class, 'client_id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(SrmFollowup::class, 'client_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(SrmQuotation::class, 'client_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(SrmOrder::class, 'client_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SrmPayment::class, 'client_id');
    }
}