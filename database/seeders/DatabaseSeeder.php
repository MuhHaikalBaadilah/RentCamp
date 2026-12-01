<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Renter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun uji dummy (password: "password"). Jangan dipakai di produksi.
        User::create(['name' => 'Admin RentCamp', 'email' => 'admin@rentcamp.test', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Petugas RentCamp', 'email' => 'petugas@rentcamp.test', 'password' => 'password', 'role' => 'petugas']);
        $customer = User::create(['name' => 'Customer Uji', 'email' => 'customer@rentcamp.test', 'password' => 'password', 'role' => 'customer']);

        Renter::create(['user_id' => $customer->id, 'renter_code' => 'PNY-'.str_pad($customer->id, 4, '0', STR_PAD_LEFT), 'name' => $customer->name, 'phone' => '081200000001', 'address' => 'Palopo (data dummy)']);
        Renter::create(['renter_code' => 'PNY-W001', 'name' => 'Penyewa Walk-in', 'phone' => '081200000002', 'address' => 'Palopo (data dummy)']);

        // 5 kategori, 20 barang (sesuai PRD bagian 4): [nama, tarif/hari, stok]
        $catalog = [
            'Paket Dasar Camping' => [['Tenda (2-4 orang, 4-6 orang, atau family tent)', 75000, 10], ['Sleeping bag', 20000, 15], ['Matras camping / matras foil', 10000, 20], ['Lampu camping', 10000, 15]],
            'Peralatan Tidur' => [['Kasur angin (air bed)', 25000, 8], ['Bantal camping', 5000, 20], ['Bed cover atau selimut', 10000, 12]],
            'Peralatan Memasak' => [['Kompor portable + gas butana', 20000, 10], ['Nesting (alat masak camping)', 15000, 10], ['Ketel air', 8000, 8], ['Alat makan dan minum', 8000, 15]],
            'Peralatan Outdoor' => [['Kursi lipat camping', 10000, 15], ['Meja lipat camping', 15000, 8], ['Hammock (tempat tidur gantung)', 15000, 10], ['Tarp atau flysheet tambahan', 12000, 10]],
            'Perlengkapan Pendukung' => [['Carrier / ransel gunung', 30000, 8], ['Trekking pole', 10000, 12], ['Headlamp', 8000, 15], ['Power station portable', 50000, 4], ['Cooler box', 20000, 6]],
        ];

        $n = 1;
        foreach ($catalog as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName, 'slug' => Str::slug($categoryName)]);
            foreach ($items as [$name, $rate, $stock]) {
                Item::create([
                    'category_id' => $category->id,
                    'code' => 'CMP-'.str_pad($n++, 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'daily_rate' => $rate,
                    'total_stock' => $stock,
                    'available_stock' => $stock,
                    'condition_status' => 'baik',
                ]);
            }
        }
    }
}
