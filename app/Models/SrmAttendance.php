<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SrmAttendance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'date',
        'check_in_time',
        'check_out_time',
        'min_visit_target',
    ];

    protected $casts = [
        'min_visit_target' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('date', $date);
    }
}