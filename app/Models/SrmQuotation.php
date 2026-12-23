<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SrmQuotation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'quote_no',
        'client_id',
        'quote_date',
        'valid_until',
        'item_description',
        'qty',
        'rate',
        'discount',
        'total',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'qty' => 'integer',
        'rate' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($quotation) {
            if (! $quotation->quote_no) {
                $quotation->quote_no = self::generateQuoteNo();
            }
        });
    }

    public static function generateQuoteNo(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? (int) Str::after($last->quote_no, 'Q-') + 1 : 1;

        return 'Q-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(SrmClient::class, 'client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function order(): HasOne
    {
        return $this->hasOne(SrmOrder::class, 'quotation_id');
    }

    public function subtotal(): float
    {
        return (float) $this->qty * (float) $this->rate;
    }

    public function finalTotal(): float
    {
        return (float) $this->total;
    }
}