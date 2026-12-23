<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    /** @return array<string,mixed> */
    public function definition(): array
    {
        return ['number' => fake()->unique()->bothify('INV-######??'), 'user_id' => User::factory(), 'customer_name' => fake()->name(), 'customer_email' => fake()->safeEmail(), 'purchased_at' => fake()->dateTimeBetween('-90 days'), 'subtotal_cents' => 0, 'discount_type' => 'fixed', 'discount_value' => '0', 'discount_cents' => 0, 'total_cents' => 0];
    }
}
