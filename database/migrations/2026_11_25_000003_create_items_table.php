<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories'); // restrict: kategori berisi barang tidak bisa dihapus
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->unsignedInteger('daily_rate');               // tarif sewa per hari (Rupiah)
            $table->unsignedInteger('total_stock')->default(0);
            $table->unsignedInteger('available_stock')->default(0);
            $table->string('condition_status', 30)->default('baik'); // baik | perlu_perawatan | rusak
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
