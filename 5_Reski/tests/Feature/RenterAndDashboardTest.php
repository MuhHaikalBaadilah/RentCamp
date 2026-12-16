<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use App\Models\Renter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RenterAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_manage_renters_and_view_dashboard_summary(): void
    {
        $petugas = User::create([
            'name' => 'Petugas',
            'email' => 'petugas@rentcamp.test',
            'password' => 'password',
            'role' => 'petugas',
        ]);
        Sanctum::actingAs($petugas);

        $category = Category::create(['name' => 'Lampu', 'slug' => 'lampu']);
        Item::create([
            'category_id' => $category->id,
            'code' => 'CMP-301',
            'name' => 'Headlamp LED',
            'daily_rate' => 10000,
            'total_stock' => 5,
            'available_stock' => 2,
            'condition_status' => 'baik',
        ]);

        $renterRes = $this->postJson('/api/renters', [
            'renter_code' => 'PNY-W010',
            'name' => 'Andi Walkin',
            'phone' => '081200001111',
            'address' => 'Palopo',
        ]);
        $renterRes->assertStatus(201);
        $renterId = $renterRes->json('data.id');

        Rental::create([
            'rental_code' => 'RNT-TEST-01',
            'renter_id' => $renterId,
            'handled_by' => $petugas->id,
            'rental_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'total_amount' => 20000,
            'status' => 'active',
        ]);

        // Penyewa yang memiliki transaksi tidak boleh dihapus
        $this->deleteJson("/api/renters/{$renterId}")->assertStatus(422);

        $this->getJson('/api/dashboard/summary')
            ->assertStatus(200)
            ->assertJsonPath('data.categories', 1)
            ->assertJsonPath('data.item_types', 1)
            ->assertJsonPath('data.total_available_stock', 2)
            ->assertJsonPath('data.active_rentals', 1)
            ->assertJsonCount(1, 'data.low_stock_items');
    }
}
