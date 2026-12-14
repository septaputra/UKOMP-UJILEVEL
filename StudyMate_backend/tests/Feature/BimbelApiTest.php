<?php

namespace Tests\Feature;

use App\Models\Bimbel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BimbelApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_returns_published_bimbels_with_education_levels_and_pagination(): void
    {
        $first = $this->createBimbel([
            'name' => 'Bimbel API Satu',
            'name_normalized' => 'bimbel api satu',
            'phone' => '0811111111',
            'phone_normalized' => '0811111111',
            'logo_path' => 'bimbels/logos/logo.jpg',
            'display_order' => 1,
        ]);
        $first->educationLevels()->create(['education_level' => 'Universitas']);
        $this->createBimbel([
            'name' => 'Bimbel API Dua',
            'name_normalized' => 'bimbel api dua',
            'phone' => '0822222222',
            'phone_normalized' => '0822222222',
            'display_order' => 2,
        ]);
        $this->createBimbel([
            'name' => 'Bimbel Draft',
            'name_normalized' => 'bimbel draft',
            'phone' => '0833333333',
            'phone_normalized' => '0833333333',
            'status' => 'draft',
            'display_order' => 0,
        ]);

        $response = $this->getJson('/api/bimbels?per_page=1');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.name', 'Bimbel API Satu')
            ->assertJsonPath('data.0.category', 'offline')
            ->assertJsonPath('data.0.education_levels.0', 'Universitas')
            ->assertJsonPath('data.0.logo_url', 'http://localhost/storage/bimbels/logos/logo.jpg')
            ->assertJsonPath('data.0.poster_url', null)
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 2);
    }

    private function createBimbel(array $overrides = []): Bimbel
    {
        return Bimbel::query()->create(array_merge([
            'name' => 'Bimbel Test',
            'name_normalized' => 'bimbel test',
            'phone' => '0800000000',
            'phone_normalized' => '0800000000',
            'category' => 'offline',
            'description' => 'Deskripsi test',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'address' => 'Alamat test',
            'status' => 'published',
        ], $overrides));
    }
}
