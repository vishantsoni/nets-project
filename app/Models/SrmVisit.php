<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SrmVisit extends Model
{
    protected $fillable = [
        'client_id',
        'user_id',
        'visit_date',
        'kind',
        'outcome',
        'next_follow_up_date',
        'next_follow_up_note',
        'discussion_notes',
    ];

    protected static function booted()
    {
        static::saved(function ($visit) {
            if ($visit->next_follow_up_date && $visit->wasRecentlyCreated) {
                \App\Models\SrmFollowup::firstOrCreate([
                    'client_id' => $visit->client_id,
                    'assigned_user_id' => $visit->user_id,
                    'due_date' => $visit->next_follow_up_date,
                    'task' => 'Follow-up after ' . $visit->kind . ' on ' . $visit->visit_date,
                    'source' => $visit->kind,
                    'status' => 'Pending',
                ]);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(SrmClient::class, 'client_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function followup(): BelongsTo
    {
        return $this->hasOne(SrmFollowup::class, 'client_id')->where('source', 'Field Visit')->latestOfMany();
    }
}