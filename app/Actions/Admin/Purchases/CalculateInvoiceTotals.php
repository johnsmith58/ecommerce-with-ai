<?php

namespace App\Actions\Admin\Purchases;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class CalculateInvoiceTotals
{
    /** @param list<array{unit_price:string,quantity:int}> $items
     * @return array{subtotal_cents:int,discount_type:string,discount_value:string,discount_cents:int,total_cents:int} */
    public function execute(array $items, string $type = 'fixed', string $value = '0'): array
    {
        if (! $items) {
            throw new InvalidArgumentException('An invoice needs at least one item.');
        }
        $subtotal = BigDecimal::zero()->toScale(2);
        foreach ($items as $item) {
            $price = BigDecimal::of($item['unit_price'])->toScale(2);
            if ($price->isNegative() || $item['quantity'] < 1) {
                throw new InvalidArgumentException('Invalid invoice item.');
            }
            $subtotal = $subtotal->plus($price->multipliedBy($item['quantity']));
        }
        $amount = BigDecimal::of($value)->toScale(2);
        if ($amount->isNegative() || ($type === 'percentage' && $amount->isGreaterThan(100)) || ($type === 'fixed' && $amount->isGreaterThan($subtotal))) {
            throw new InvalidArgumentException('Invalid invoice discount.');
        }
        $discount = match ($type) {
            'percentage' => $subtotal->multipliedBy($amount)->dividedBy(100, 2, RoundingMode::HalfUp),
            'fixed' => $amount,
            default => throw new InvalidArgumentException('Unknown discount type.'),
        };

        return ['subtotal_cents' => $subtotal->getUnscaledValue()->toInt(), 'discount_type' => $type, 'discount_value' => (string) $amount, 'discount_cents' => $discount->getUnscaledValue()->toInt(), 'total_cents' => $subtotal->minus($discount)->getUnscaledValue()->toInt()];
    }
}
