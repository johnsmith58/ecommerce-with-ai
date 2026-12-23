<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $casts = ['purchased_at' => 'immutable_datetime:Y-m-d H:i', 'discount_value' => 'decimal:2'];

    protected $appends = ['subtotal', 'discount', 'total'];

    protected $hidden = ['subtotal_cents', 'discount_cents', 'total_cents'];

    /** @return HasMany<InvoiceItem,$this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public static function money(int|string $cents): string
    {
        return (string) BigDecimal::ofUnscaledValue($cents, 2);
    }

    public function getSubtotalAttribute(): string
    {
        return self::money($this->subtotal_cents);
    }

    public function getDiscountAttribute(): string
    {
        return self::money($this->discount_cents);
    }

    public function getTotalAttribute(): string
    {
        return self::money($this->total_cents);
    }
}
