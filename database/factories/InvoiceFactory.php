<?php

namespace Database\Factories;

use App\Models\Contractor;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'contractor_id' => Contractor::factory(),
            'invoice_number' => 'FV/' . fake()->numberBetween(1, 999) . '/' . now()->year,
            'issue_date' => now()->subDays(fake()->numberBetween(1, 30)),
            'sale_date' => now()->subDays(fake()->numberBetween(0, 5)),
            'total_amount' => fake()->randomFloat(2, 10, 10000),
            'currency' => 'PLN',
            'payment_method' => fake()->randomElement(['przelew', 'gotówka', 'karta']),
            'original_filename' => 'invoice.pdf',
            'raw_ocr_text' => 'Sample OCR text',
        ];
    }
}
