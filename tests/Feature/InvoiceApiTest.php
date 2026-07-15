<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_upload_requires_file(): void
    {
        $response = $this->postJson('/api/faktury/upload');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_invoice_upload_rejects_unsupported_file_type(): void
    {
        $response = $this->postJson('/api/faktury/upload', [
            'file' => $this->uploadedTextFile(),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_invoice_list_returns_paginated_results(): void
    {
        Invoice::factory()->count(3)->create();

        $response = $this->getJson('/api/faktury');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_invoice_show_returns_with_relations(): void
    {
        $invoice = Invoice::factory()
            ->hasItems(2)
            ->hasPayments(1)
            ->create();

        $response = $this->getJson("/api/faktury/{$invoice->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'invoice_number',
                    'contractor',
                    'items',
                    'payments',
                ],
            ]);
    }

    public function test_invoice_show_returns_404_for_missing(): void
    {
        $response = $this->getJson('/api/faktury/99999');

        $response->assertStatus(404);
    }

    public function test_invoice_can_be_updated(): void
    {
        $invoice = Invoice::factory()->create();

        $response = $this->putJson("/api/faktury/{$invoice->id}", [
            'invoice_number' => 'FV/2025/001',
            'total_amount' => 100.50,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'invoice_number' => 'FV/2025/001',
        ]);
    }

    public function test_invoice_can_be_deleted(): void
    {
        $invoice = Invoice::factory()
            ->hasItems(2)
            ->hasPayments(1)
            ->create();

        $response = $this->deleteJson("/api/faktury/{$invoice->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Invoice deleted']);

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
    }

    private function uploadedTextFile(): \Illuminate\Http\UploadedFile
    {
        return \Illuminate\Http\UploadedFile::fake()->create('document.txt', 100, 'text/plain');
    }
}
