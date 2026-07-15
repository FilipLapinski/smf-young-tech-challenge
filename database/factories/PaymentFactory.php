<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'currency' => 'PLN',
            'method' => fake()->randomElement(['przelew', 'gotówka', 'karta']),
            'payment_date' => now()->subDays(fake()->numberBetween(0, 14)),
        ];
    }
}
