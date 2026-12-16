<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@rentcamp.test',
            'password' => 'password',
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_crud_category_and_cannot_delete_category_with_items(): void
    {
        $this->actingAsAdmin();

        $catRes = $this->postJson('/api/categories', [
            'name' => 'Peralatan Tidur',
            'description' => 'Sleeping bag dan matras',
        ]);
        $catRes->assertStatus(201)->assertJsonPath('data.slug', 'peralatan-tidur');
        $catId = $catRes->json('data.id');

        $this->postJson('/api/items', [
            'category_id' => $catId,
            'code' => 'CMP-100',
            'name' => 'Sleeping Bag Polar',
            'daily_rate' => 25000,
            'total_stock' => 5,
            'available_stock' => 5,
            'condition_status' => 'baik',
        ])->assertStatus(201);

        $this->deleteJson("/api/categories/{$catId}")->assertStatus(422);
    }

    public function test_item_validation_rejects_available_stock_exceeding_total_stock(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Tenda', 'slug' => 'tenda']);

        $this->postJson('/api/items', [
            'category_id' => $category->id,
            'code' => 'CMP-101',
            'name' => 'Tenda Kapasitas 4',
            'daily_rate' => 75000,
            'total_stock' => 3,
            'available_stock' => 5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['available_stock']);
    }
}
