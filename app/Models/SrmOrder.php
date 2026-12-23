<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SrmOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_no',
        'quotation_id',
        'client_id',
        'order_date',
        'item_description',
        'qty',
        'rate',
        'discount',
        'total',
        'paid_amount',
        'delivery_due',
        'notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'qty' => 'integer',
        'rate' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($order) {
            if (! $order->order_no) {
                $order->order_no = self::generateOrderNo();
            }
        });

        static::saved(function ($order) {
            $order->refreshStatusFromPayments();
        });
    }

    public static function generateOrderNo(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? (int) Str::after($last->order_no, 'O-') + 1 : 1;

        return 'O-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(SrmClient::class, 'client_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(SrmQuotation::class, 'quotation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SrmPayment::class, 'order_id');
    }

    public function subtotal(): float
    {
        return (float) $this->qty * (float) $this->rate;
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total - (float) $this->paid_amount);
    }

    public function refreshStatusFromPayments(): void
    {
        $paid = (float) $this->payments()->sum('amount');
        $total = (float) $this->total;

        if ($paid >= $total && $total > 0) {
            $this->status = 'Paid';
        } elseif ($paid > 0) {
            $this->status = 'Partially Paid';
        } else {
            $this->status = 'Confirmed';
        }

        $this->paid_amount = $paid;
        $this->saveQuietly();
    }
}