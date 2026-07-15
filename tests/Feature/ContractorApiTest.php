<?php

namespace Tests\Feature;

use App\Models\Contractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_contractor_can_be_created(): void
    {
        $response = $this->postJson('/api/kontrahenci', [
            'name' => 'Test Company',
            'address' => 'ul. Testowa 1, 00-001 Warszawa',
            'nip' => '1234567890',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Test Company');

        $this->assertDatabaseHas('contractors', [
            'name' => 'Test Company',
        ]);
    }

    public function test_contractor_creation_requires_name(): void
    {
        $response = $this->postJson('/api/kontrahenci', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_contractor_list_is_paginated(): void
    {
        Contractor::factory()->count(5)->create();

        $response = $this->getJson('/api/kontrahenci');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_contractor_can_be_shown(): void
    {
        $contractor = Contractor::factory()->create(['name' => 'Test Company']);

        $response = $this->getJson("/api/kontrahenci/{$contractor->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Test Company');
    }

    public function test_contractor_can_be_updated(): void
    {
        $contractor = Contractor::factory()->create();

        $response = $this->putJson("/api/kontrahenci/{$contractor->id}", [
            'name' => 'Updated Company',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Company');
    }

    public function test_contractor_can_be_deleted(): void
    {
        $contractor = Contractor::factory()->create();

        $response = $this->deleteJson("/api/kontrahenci/{$contractor->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Contractor deleted']);

        $this->assertDatabaseMissing('contractors', ['id' => $contractor->id]);
    }

    public function test_contractor_show_returns_404_for_missing(): void
    {
        $response = $this->getJson('/api/kontrahenci/99999');

        $response->assertStatus(404);
    }
}
