<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use App\Models\Renter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_many_items_and_user_has_one_renter(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'unit@rentcamp.test',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $renter = Renter::create([
            'user_id' => $user->id,
            'renter_code' => 'PNY-U001',
            'name' => $user->name,
        ]);

        $category = Category::create([
            'name' => 'Tenda',
            'slug' => 'tenda',
        ]);

        $item = Item::create([
            'category_id' => $category->id,
            'code' => 'CMP-U01',
            'name' => 'Tenda Dome',
            'daily_rate' => 50000,
            'total_stock' => 5,
            'available_stock' => 5,
            'condition_status' => 'baik',
        ]);

        $this->assertTrue($user->renter->is($renter));
        $this->assertCount(1, $category->items);
        $this->assertTrue($item->category->is($category));
    }

    public function test_rental_dates_are_cast_and_linked_to_renter(): void
    {
        $renter = Renter::create([
            'renter_code' => 'PNY-U002',
            'name' => 'Walk-in',
        ]);

        $rental = Rental::create([
            'rental_code' => 'RNT-UNIT-01',
            'renter_id' => $renter->id,
            'rental_date' => '2026-12-01',
            'due_date' => '2026-12-03',
            'status' => 'active',
        ]);

        $this->assertSame('2026-12-01', $rental->rental_date->toDateString());
        $this->assertSame('2026-12-03', $rental->due_date->toDateString());
        $this->assertTrue($rental->renter->is($renter));
    }
}
