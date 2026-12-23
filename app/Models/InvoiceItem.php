<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['unit_price' => 'decimal:2', 'quantity' => 'integer'];

    protected $appends = ['line_total'];

    /** @return BelongsTo<Product,$this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getLineTotalAttribute(): string
    {
        return (string) BigDecimal::of($this->unit_price)->multipliedBy($this->quantity)->toScale(2);
    }
}
