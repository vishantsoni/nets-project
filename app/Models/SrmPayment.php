<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SrmPayment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id',
        'client_id',
        'payment_date',
        'amount',
        'mode',
        'reference_no',
        'next_collection_followup_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(SrmOrder::class, 'order_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(SrmClient::class, 'client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}