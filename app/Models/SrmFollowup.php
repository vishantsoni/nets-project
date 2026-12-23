<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SrmFollowup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'assigned_user_id',
        'due_date',
        'task',
        'source',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(SrmClient::class, 'client_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'Pending')->where('due_date', '<', now()->toDateString());
    }
}