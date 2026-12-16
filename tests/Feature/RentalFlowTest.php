<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Renter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RentalFlowTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalogItem(int $stock = 5, string $condition = 'baik'): Item
    {
        $category = Category::create(['name' => 'Kemah', 'slug' => 'kemah']);

        return Item::create([
            'category_id' => $category->id,
            'code' => 'CMP-200',
            'name' => 'Tenda Dome 4P',
            'daily_rate' => 80000,
            'total_stock' => $stock,
            'available_stock' => $stock,
            'condition_status' => $condition,
        ]);
    }

    public function test_full_rental_and_return_flow_updates_stock_calculates_fine_and_blocks_double_return(): void
    {
        $item = $this->seedCatalogItem(5);

        $customerUser = User::create([
            'name' => 'Penyewa Satu',
            'email' => 'p1@rentcamp.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
        Renter::create([
            'user_id' => $customerUser->id,
            'renter_code' => 'PNY-0001',
            'name' => $customerUser->name,
        ]);

        $otherUser = User::create([
            'name' => 'Penyewa Dua',
            'email' => 'p2@rentcamp.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
        Renter::create([
            'user_id' => $otherUser->id,
            'renter_code' => 'PNY-0002',
            'name' => $otherUser->name,
        ]);

        $petugas = User::create([
            'name' => 'Petugas',
            'email' => 'petugas@rentcamp.test',
            'password' => 'password',
            'role' => 'petugas',
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@rentcamp.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // Customer membuat penyewaan 2 hari untuk 2 unit (2 * 80000 * 2 = 320000)
        Sanctum::actingAs($customerUser);
        $createRes = $this->postJson('/api/rentals', [
            'rental_date' => '2026-12-01',
            'due_date' => '2026-12-03',
            'items' => [['item_id' => $item->id, 'qty' => 2]],
        ]);
        $createRes->assertStatus(201)
            ->assertJsonPath('data.total_amount', 320000)
            ->assertJsonPath('data.status', 'active');

        $rentalId = $createRes->json('data.id');
        $rentalItemId = $createRes->json('data.items.0.id');
        $this->assertSame(3, $item->fresh()->available_stock);

        // Customer lain dilarang melihat transaksi ini (403)
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/rentals/{$rentalId}")->assertStatus(403);

        // Petugas memproses pengembalian terlambat 2 hari dengan kondisi baik
        Sanctum::actingAs($petugas);
        $returnRes = $this->patchJson("/api/rentals/{$rentalId}/return", [
            'returned_date' => '2026-12-05',
            'conditions' => [
                ['rental_item_id' => $rentalItemId, 'return_condition' => 'baik'],
            ],
        ]);
        $returnRes->assertStatus(200)
            ->assertJsonPath('data.status', 'late')
            ->assertJsonPath('data.fine_amount', 160000); // 2 hari * (2 * 80000) * 50%

        $this->assertSame(5, $item->fresh()->available_stock);

        // Pengembalian ganda ditolak 409
        $this->patchJson("/api/rentals/{$rentalId}/return", [
            'returned_date' => '2026-12-05',
        ])->assertStatus(409);

        // Admin tidak boleh menghapus barang yang pernah disewa (409)
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/items/{$item->id}")->assertStatus(409);
    }

    public function test_rental_rejects_invalid_dates_and_insufficient_stock(): void
    {
        $item = $this->seedCatalogItem(1);
        $customer = User::create([
            'name' => 'Cust',
            'email' => 'c@rentcamp.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
        Renter::create([
            'user_id' => $customer->id,
            'renter_code' => 'PNY-0009',
            'name' => $customer->name,
        ]);

        Sanctum::actingAs($customer);

        $this->postJson('/api/rentals', [
            'rental_date' => '2026-12-05',
            'due_date' => '2026-12-03',
            'items' => [['item_id' => $item->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['due_date']);

        $this->postJson('/api/rentals', [
            'rental_date' => '2026-12-01',
            'due_date' => '2026-12-03',
            'items' => [['item_id' => $item->id, 'qty' => 3]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }
}
